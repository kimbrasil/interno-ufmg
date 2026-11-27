/**
 * Mapa Interativo do Transporte Interno UFMG
 * Vanilla JavaScript + Leaflet.js + Leaflet Ant Path
 *
 * Cada linha possui uma ou mais "rotas" (variantes de trajeto). A interface chama
 * showRoute(linhaId, rotaId) para desenhar exatamente o trajeto daquele horário.
 *
 * @package Interno_UFMG
 */

(function () {
	'use strict';

	var InternoUFMG = {
		map: null,
		routesLayer: null,
		stopsLayer: null,
		data: { linhas: [], pontos: {} },
		markers: {},
		activePath: null,
		state: { lineId: null, rotaId: null, dia: null, hora: null },

		/**
		 * Inicializa o mapa.
		 *
		 * @param {string|HTMLElement} containerId ID ou elemento do container.
		 */
		init: function (containerId) {
			var container = typeof containerId === 'string' ? document.getElementById(containerId) : containerId;
			if (!container || typeof L === 'undefined') {
				return;
			}
			if (this.map) {
				this.map.invalidateSize();
				return;
			}

			var config = window.internoUfmgConfig || {};
			var center = config.center || { lat: -19.869, lng: -43.9664, zoom: 15 };

			var bounds = L.latLngBounds([-19.892, -43.985], [-19.855, -43.95]);

			this.map = L.map(container, {
				center: [center.lat, center.lng],
				zoom: center.zoom,
				minZoom: 12,
				maxZoom: 19,
				maxBounds: bounds,
				maxBoundsViscosity: 0.7,
				zoomControl: true,
				scrollWheelZoom: true
			});

			L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
				maxZoom: 19,
				attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors'
			}).addTo(this.map);

			this.routesLayer = L.layerGroup().addTo(this.map);
			this.stopsLayer = L.layerGroup().addTo(this.map);

			this.loadData();
		},

		/**
		 * Carrega os dados do payload embutido ou, na ausência dele, da API.
		 */
		loadData: function () {
			var self = this;
			var el = document.getElementById('interno-ufmg-payload');

			if (el && el.textContent) {
				try {
					var parsed = JSON.parse(el.textContent);
					self.applyData(parsed);
					return;
				} catch (e) {
					console.error('[Interno UFMG] Payload embutido inválido:', e);
				}
			}

			var config = window.internoUfmgConfig || {};
			var endpoint = config.restUrl || (config.ajaxUrl ? config.ajaxUrl + '?action=interno_get_rotas' : '/wp-json/interno-ufmg/v1/rotas');

			fetch(endpoint, { headers: { Accept: 'application/json' } })
				.then(function (r) {
					if (!r.ok) {
						throw new Error('HTTP ' + r.status);
					}
					return r.json();
				})
				.then(function (result) {
					var payload = (result && result.success !== undefined) ? result.data : result;
					self.applyData(payload || {});
				})
				.catch(function (error) {
					console.error('[Interno UFMG] Erro ao carregar rotas:', error);
				});
		},

		/**
		 * Armazena os dados e desenha o estado inicial.
		 *
		 * @param {Object} payload Payload com linhas e pontos.
		 */
		applyData: function (payload) {
			this.data.linhas = payload.linhas || [];
			this.data.pontos = payload.pontos || {};

			this.renderStops();

			window.dispatchEvent(new CustomEvent('interno_ufmg_data_loaded', {
				detail: { linhas: this.data.linhas, pontos: this.data.pontos, mapInstance: this.map }
			}));

			var panel = document.querySelector('.interno-line-panel.active');
			if (panel) {
				var linhaId = panel.getAttribute('data-line-id');
				var rotaId = panel.getAttribute('data-rota-inicial');
				if (linhaId && rotaId) {
					this.showRoute(linhaId, rotaId, { fit: true });
				}
			}
		},

		/**
		 * Localiza uma linha pelo identificador.
		 *
		 * @param {string|number} lineId Identificador da linha.
		 * @return {Object|null}
		 */
		getLine: function (lineId) {
			var alvo = String(lineId);
			for (var i = 0; i < this.data.linhas.length; i++) {
				if (String(this.data.linhas[i].id) === alvo) {
					return this.data.linhas[i];
				}
			}
			return null;
		},

		/**
		 * Desenha todos os marcadores de parada.
		 */
		renderStops: function () {
			var self = this;
			this.stopsLayer.clearLayers();
			this.markers = {};

			Object.keys(this.data.pontos).forEach(function (chave) {
				var p = self.data.pontos[chave];
				if (!p || !p.lat || !p.lng) {
					return;
				}

				var icon = L.divIcon({
					html: '<div class="interno-map-pin"><span class="pin-inner"></span></div>',
					className: 'interno-stop-pin-wrapper',
					iconSize: [18, 18],
					iconAnchor: [9, 9],
					popupAnchor: [0, -10]
				});

				var marker = L.marker([p.lat, p.lng], { icon: icon, title: p.nome });
				marker.bindPopup(self.buildStopPopup(p));

				self.markers[chave] = marker;
				if (p.idParada) {
					self.markers[p.idParada] = marker;
				}
				if (p.id) {
					self.markers[String(p.id)] = marker;
				}
			});
		},

		/**
		 * Conteúdo do popup de uma parada.
		 *
		 * @param {Object} ponto Parada.
		 * @return {string}
		 */
		buildStopPopup: function (ponto) {
			var html = '<div class="interno-popup-content">';
			if (ponto.idParada) {
				html += '<span class="interno-popup-code">' + this.escape(ponto.idParada) + '</span>';
			}
			html += '<h4>' + this.escape(ponto.nome) + '</h4>';
			if (ponto.referencia) {
				html += '<p>' + this.escape(ponto.referencia) + '</p>';
			}
			var linhas = [];
			this.data.linhas.forEach(function (linha) {
				var passa = false;
				Object.keys(linha.rotas || {}).forEach(function (idRota) {
					var it = linha.rotas[idRota].itinerario || [];
					for (var i = 0; i < it.length; i++) {
						if (String(it[i].idParada) === String(ponto.idParada)) {
							passa = true;
							break;
						}
					}
				});
				if (passa) {
					linhas.push(linha);
				}
			});

			if (linhas.length) {
				html += '<div class="interno-popup-lines"><strong>Linhas:</strong> ';
				linhas.forEach(function (linha) {
					html += '<span class="interno-line-pill" style="background-color:' + this.escape(linha.cor) + '">' + this.escape(linha.numero) + '</span>';
				}, this);
				html += '</div>';
			}

			return html + '</div>';
		},

		/**
		 * Exibe o trajeto de uma rota específica.
		 *
		 * @param {string|number} lineId  Linha.
		 * @param {string}        rotaId  Identificador da rota.
		 * @param {Object}        options Opções ({ fit: boolean, hora: string }).
		 */
		showRoute: function (lineId, rotaId, options) {
			options = options || {};
			var linha = this.getLine(lineId);
			if (!linha || !rotaId || !linha.rotas || !linha.rotas[rotaId]) {
				return;
			}

			var rota = linha.rotas[rotaId];
			this.state = {
				lineId: String(lineId),
				rotaId: String(rotaId),
				dia: rota.categoriaDia,
				hora: options.hora || null
			};

			this.routesLayer.clearLayers();
			this.activePath = null;

			var coords = this.getRouteCoordinates(rota, linha);
			if (coords.length >= 2) {
				this.activePath = this.createPath(coords, linha.cor, this.describeRoute(linha, rota, options.hora));
				this.activePath.addTo(this.routesLayer);
			}

			// Partida combinada: desenha tracejado os trechos exclusivos das variantes
			// que o traçado principal não cobre (ex.: desvio até o BH-Tec).
			if (rota.combinada && rota.componentes && rota.principal) {
				this.drawComponentOverlays(linha, rota);
			}

			this.showOnlyStops(rota);

			if (false !== options.fit) {
				if (this.activePath) {
					var b = this.activePath.getBounds();
					if (b.isValid()) {
						this.map.fitBounds(b, { padding: [30, 30], maxZoom: 16 });
					}
				} else if (coords.length) {
					this.map.fitBounds(L.latLngBounds(coords), { padding: [30, 30], maxZoom: 16 });
				}
			}

			window.dispatchEvent(new CustomEvent('interno_ufmg_route_changed', {
				detail: { linha: linha, rota: rota, hora: options.hora || null }
			}));
		},

		/**
		 * Exibe o trajeto padrão de todas as linhas.
		 */
		showAllRoutes: function () {
			var self = this;
			this.routesLayer.clearLayers();
			this.activePath = null;

			this.data.linhas.forEach(function (linha) {
				var categoria = self.currentDayCategory();
				var rotaId = self.defaultRouteFor(linha, categoria);
				if (!rotaId) {
					return;
				}
				var coords = self.getRouteCoordinates(linha.rotas[rotaId], linha);
				if (coords.length >= 2) {
					self.createPath(coords, linha.cor, self.escape(linha.numero) + ' — ' + self.escape(linha.rotas[rotaId].nome)).addTo(self.routesLayer);
				}
			});

			this.showOnlyStops(null);
			this.centerCampus();
			this.state = { lineId: null, rotaId: null, dia: null, hora: null };
		},

		/**
		 * Rota padrão de uma linha para uma categoria de dia.
		 *
		 * @param {Object} linha     Linha.
		 * @param {string} categoria Categoria do dia.
		 * @return {string|null}
		 */
		defaultRouteFor: function (linha, categoria) {
			var ids = (linha.rotas_por_dia || {})[categoria] || [];
			if (!ids.length) {
				var cats = linha.categorias || [];
				ids = cats.length ? (linha.rotas_por_dia || {})[cats[0]] || [] : [];
			}
			if (!ids.length) {
				return null;
			}
			for (var i = 0; i < ids.length; i++) {
				var rota = linha.rotas[ids[i]];
				if (rota && rota.slug === 'principal') {
					return ids[i];
				}
			}
			return ids[0];
		},

		/**
		 * Categoria do dia atual (vinda do PHP, com fallback local).
		 *
		 * @return {string}
		 */
		currentDayCategory: function () {
			if (window.internoUfmgConfig && window.internoUfmgConfig.dayCat) {
				return window.internoUfmgConfig.dayCat;
			}
			var d = new Date().getDay();
			if (d === 0) {
				return 'domingos';
			}
			return d === 6 ? 'sabados' : 'dias_uteis';
		},

		/**
		 * Coordenadas [lat, lng] de uma rota, com fallback pelas paradas.
		 *
		 * @param {Object} rota  Rota.
		 * @param {Object} linha Linha.
		 * @return {Array}
		 */
		getRouteCoordinates: function (rota, linha) {
			var coords = [];
			if (rota.coordenadas && rota.coordenadas.length) {
				rota.coordenadas.forEach(function (pt) {
					coords.push([pt[0], pt[1]]);
				});
			}

			if (coords.length < 2) {
				(rota.itinerario || []).forEach(function (p) {
					if (p.lat && p.lng) {
						coords.push([p.lat, p.lng]);
					}
				});
			}

			return coords;
		},

		/**
		 * Cria a camada de traçado animado.
		 *
		 * @param {Array}  coords Coordenadas [lat, lng].
		 * @param {string} color  Cor.
		 * @param {string} label  Rótulo do popup.
		 * @return {Object} Camada Leaflet.
		 */
		createPath: function (coords, color, label, options) {
			options = options || {};
			var weight = options.weight || 5;
			var opacity = options.opacity || 0.9;
			var path;

			if (options.simple) {
				path = L.polyline(coords, {
					color: color,
					weight: weight,
					opacity: opacity,
					dashArray: options.dashArray || '8 8'
				});
			} else if (L.polyline.antPath) {
				path = L.polyline.antPath(coords, {
					color: color,
					pulseColor: '#FFFFFF',
					delay: 800,
					dashArray: [12, 22],
					weight: weight,
					opacity: opacity,
					hardwareAccelerated: true
				});
			} else {
				path = L.polyline(coords, { color: color, weight: weight, opacity: opacity });
			}

			if (label) {
				path.bindPopup(label);
			}
			return path;
		},

		/**
		 * Desenha os trechos exclusivos das variantes de uma partida combinada.
		 *
		 * @param {Object} linha Linha.
		 * @param {Object} rota  Rota combinada.
		 */
		drawComponentOverlays: function (linha, rota) {
			var principal = linha.rotas[rota.principal];
			if (!principal) {
				return;
			}

			var cobertas = {};
			(principal.itinerario || []).forEach(function (p) {
				cobertas[String(p.idParada)] = true;
			});

			rota.componentes.forEach(function (idRota) {
				if (idRota === rota.principal) {
					return;
				}

				var componente = linha.rotas[idRota];
				if (!componente) {
					return;
				}

				var adiciona = (componente.itinerario || []).some(function (p) {
					return !cobertas[String(p.idParada)];
				});
				if (!adiciona) {
					return;
				}

				var coords = this.getRouteCoordinates(componente, linha);
				if (coords.length < 2) {
					return;
				}

				this.createPath(
					coords,
					linha.cor,
					'<strong>' + this.escape(componente.nome) + '</strong>',
					{ simple: true, weight: 4, opacity: 0.7 }
				).addTo(this.routesLayer);
			}, this);
		},

		/**
		 * Texto descritivo do trajeto exibido.
		 *
		 * @param {Object} linha Linha.
		 * @param {Object} rota  Rota.
		 * @param {string} hora  Horário selecionado.
		 * @return {string}
		 */
		describeRoute: function (linha, rota, hora) {
			var texto = this.escape(linha.numero) + ' — ' + this.escape(rota.nome);
			if (hora) {
				texto += ' (' + this.escape(hora) + ')';
			}
			if (rota.combinada) {
				texto += '<br><span style="font-size:11px;">Atende: ' + this.escape(rota.badge) + '</span>';
			}
			return '<strong>' + texto + '</strong>';
		},

		/**
		 * Exibe apenas as paradas do trajeto atual (ou todas, quando nulo).
		 *
		 * @param {Object|null} rota Rota ou null.
		 */
		showOnlyStops: function (rota) {
			var self = this;
			this.stopsLayer.clearLayers();

			var permitidos = null;
			if (rota) {
				permitidos = {};
				(rota.itinerario || []).forEach(function (p) {
					permitidos[String(p.idParada)] = true;
					permitidos[String(p.id)] = true;
				});
			}

			Object.keys(this.markers).forEach(function (chave) {
				if (permitidos && !permitidos[chave]) {
					return;
				}
				self.markers[chave].addTo(self.stopsLayer);
			});
		},

		/**
		 * Foca uma parada e abre seu popup.
		 *
		 * @param {string|number} pontoId Código ou ID da parada.
		 */
		focusStop: function (pontoId) {
			var marker = this.markers[String(pontoId)];
			if (!marker) {
				return;
			}
			if (!this.stopsLayer.hasLayer(marker)) {
				marker.addTo(this.stopsLayer);
			}
			this.map.setView(marker.getLatLng(), Math.max(this.map.getZoom(), 17));
			marker.openPopup();
		},

		/**
		 * Recentraliza no campus.
		 */
		centerCampus: function () {
			var center = (window.internoUfmgConfig && window.internoUfmgConfig.center) || { lat: -19.869, lng: -43.9664, zoom: 15 };
			this.map.setView([center.lat, center.lng], center.zoom);
		},

		/**
		 * Escapa texto para HTML.
		 *
		 * @param {string} str Texto.
		 * @return {string}
		 */
		escape: function (str) {
			return String(str === null || str === undefined ? '' : str)
				.replace(/&/g, '&amp;')
				.replace(/</g, '&lt;')
				.replace(/>/g, '&gt;')
				.replace(/"/g, '&quot;');
		}
	};

	window.InternoUFMGMap = InternoUFMG;

	document.addEventListener('DOMContentLoaded', function () {
		var container = document.getElementById('interno-ufmg-map');
		if (container) {
			InternoUFMG.init(container);
		}
	});
})();
