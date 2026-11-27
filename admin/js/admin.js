/**
 * Scripts administrativos do Interno UFMG
 * Mapa de pontos, color picker e repetidor de trajetos (rotas) por linha.
 */

(function ($) {
	'use strict';

	$(document).ready(function () {
		if ($.fn.wpColorPicker) {
			$('.interno-color-field').wpColorPicker();
		}

		initPontoMap();
		initRotasManager();
	});

	/* =====================================================================
	 * 1. MAPA DO PONTO DE PARADA
	 * ===================================================================== */
	function initPontoMap() {
		var container = document.getElementById('interno-ponto-map');
		if (!container || typeof L === 'undefined') {
			return;
		}

		var cfg = (window.internoAdminData && window.internoAdminData.defaultCenter) || { lat: -19.869, lng: -43.9664, zoom: 15 };
		var latInput = document.getElementById('interno_ponto_lat');
		var lngInput = document.getElementById('interno_ponto_lng');
		if (!latInput || !lngInput) {
			return;
		}

		var savedLat = parseFloat(latInput.value);
		var savedLng = parseFloat(lngInput.value);
		var hasSaved = !isNaN(savedLat) && !isNaN(savedLng);

		var map = L.map(container).setView(
			hasSaved ? [savedLat, savedLng] : [cfg.lat, cfg.lng],
			hasSaved ? 17 : cfg.zoom
		);

		L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
			maxZoom: 19,
			attribution: '&copy; <a href="https://openstreetmap.org/copyright">OpenStreetMap</a>'
		}).addTo(map);

		var marker = null;

		function setMarker(lat, lng, pan) {
			var cleanLat = Number(lat).toFixed(6);
			var cleanLng = Number(lng).toFixed(6);

			latInput.value = cleanLat;
			lngInput.value = cleanLng;

			if (!marker) {
				marker = L.marker([cleanLat, cleanLng], { draggable: true }).addTo(map);
				marker.on('dragend', function (e) {
					var pos = e.target.getLatLng();
					setMarker(pos.lat, pos.lng, false);
				});
			} else {
				marker.setLatLng([cleanLat, cleanLng]);
			}

			if (pan) {
				map.panTo([cleanLat, cleanLng]);
			}
		}

		if (hasSaved) {
			setMarker(savedLat, savedLng, false);
		}

		map.on('click', function (e) {
			setMarker(e.latlng.lat, e.latlng.lng, false);
		});

		function handleManualInput() {
			var lat = parseFloat(latInput.value);
			var lng = parseFloat(lngInput.value);
			if (!isNaN(lat) && !isNaN(lng)) {
				setMarker(lat, lng, true);
			}
		}

		$(latInput).on('change', handleManualInput);
		$(lngInput).on('change', handleManualInput);

		$('#interno-reset-coords').on('click', function () {
			map.setView([cfg.lat, cfg.lng], cfg.zoom);
			setMarker(cfg.lat, cfg.lng, true);
		});

		setTimeout(function () {
			map.invalidateSize();
		}, 250);
	}

	/* =====================================================================
	 * 2. REPETIDOR DE TRAJETOS (ROTAS)
	 * ===================================================================== */
	function initRotasManager() {
		var manager = document.getElementById('interno-rotas-manager');
		if (!manager) {
			return;
		}

		var list = document.getElementById('interno-rotas-list');
		var template = document.getElementById('interno-rota-template');
		var i18n = (window.internoAdminData && window.internoAdminData.i18n) || {};

		if (!list || !template) {
			return;
		}

		var nextIndex = list.querySelectorAll('.interno-rota-card').length;

		function reindex() {
			list.querySelectorAll('.interno-rota-card').forEach(function (card, idx) {
				card.querySelector('.interno-rota-seq').textContent = (idx + 1);
			});
		}

		function addCard() {
			var html = template.innerHTML.replace(/__INDEX__/g, String(nextIndex));
			nextIndex++;
			var wrapper = document.createElement('div');
			wrapper.innerHTML = html.trim();
			var card = wrapper.firstElementChild;
			list.appendChild(card);
			reindex();
			return card;
		}

		// Adicionar trajeto
		document.getElementById('btn-add-rota').addEventListener('click', function () {
			var card = addCard();
			card.scrollIntoView({ behavior: 'smooth', block: 'center' });
			var nome = card.querySelector('.interno-rota-nome');
			if (nome) {
				nome.focus();
			}
		});

		// Remover trajeto
		list.addEventListener('click', function (e) {
			var btn = e.target.closest('.interno-rota-remove');
			if (!btn) {
				return;
			}
			if (!window.confirm(i18n.confirmRemove || 'Remover este trajeto?')) {
				return;
			}
			var card = btn.closest('.interno-rota-card');
			if (list.querySelectorAll('.interno-rota-card').length <= 1) {
				// Nunca deixa a linha sem nenhum trajeto: limpa o cartão.
				card.querySelectorAll('input[type="hidden"]').forEach(function (i) { i.remove(); });
				card.querySelectorAll('.interno-time-chip').forEach(function (c) { c.remove(); });
				card.querySelectorAll('.interno-itinerario-item').forEach(function (i) { i.remove(); });
				card.querySelector('.interno-rota-nome').value = '';
				card.querySelector('.interno-rota-geojson').value = '';
				reindex();
				return;
			}
			card.remove();
			reindex();
		});

		/* --------------------------- Horários --------------------------- */
		function normalizeTime(str) {
			var parts = String(str).split(':');
			if (parts.length < 2) {
				return null;
			}
			return parts[0].padStart(2, '0') + ':' + parts[1].padStart(2, '0');
		}

		function isValidTime(str) {
			return /^([01]?\d|2[0-3]):[0-5]\d$/.test(str);
		}

		function addTimeChip(card, value, silent) {
			var time = normalizeTime(value);
			if (!time || !isValidTime(time)) {
				if (!silent) {
					window.alert(i18n.invalidTime || 'Horário inválido.');
				}
				return false;
			}

			var grid = card.querySelector('.interno-rota-times');
			var exists = false;
			grid.querySelectorAll('.interno-time-chip').forEach(function (chip) {
				if (chip.getAttribute('data-time') === time) {
					exists = true;
				}
			});
			if (exists) {
				if (!silent) {
					window.alert(i18n.timeExists || 'Horário já adicionado.');
				}
				return false;
			}

			var prefix = card.querySelector('.interno-rota-nome').getAttribute('name').replace('[nome]', '');
			var chip = document.createElement('div');
			chip.className = 'interno-time-chip';
			chip.setAttribute('data-time', time);
			chip.innerHTML = '<span class="dashicons dashicons-clock"></span>'
				+ '<strong>' + time + '</strong>'
				+ '<button type="button" class="interno-remove-time" title="' + (i18n.remove || 'Remover') + '">&times;</button>'
				+ '<input type="hidden" name="' + prefix + '[horarios][]" value="' + time + '" />';
			grid.appendChild(chip);

			sortTimes(card);
			return true;
		}

		function sortTimes(card) {
			var grid = card.querySelector('.interno-rota-times');
			var chips = Array.prototype.slice.call(grid.querySelectorAll('.interno-time-chip'));
			chips.sort(function (a, b) {
				return a.getAttribute('data-time').localeCompare(b.getAttribute('data-time'));
			});
			chips.forEach(function (chip) {
				grid.appendChild(chip);
			});
		}

		list.addEventListener('click', function (e) {
			var card = e.target.closest('.interno-rota-card');
			if (!card) {
				return;
			}

			if (e.target.closest('.interno-rota-btn-add-time')) {
				var input = card.querySelector('.interno-rota-time-input');
				if (input && input.value) {
					if (addTimeChip(card, input.value)) {
						input.value = '';
						input.focus();
					}
				}
				return;
			}

			if (e.target.closest('.interno-rota-btn-add-bulk')) {
				var area = card.querySelector('.interno-rota-bulk-input');
				if (!area) {
					return;
				}
				String(area.value).split(/[\s,;\n\r]+/).forEach(function (item) {
					if (item.trim()) {
						addTimeChip(card, item.trim(), true);
					}
				});
				area.value = '';
				return;
			}

			var removeTime = e.target.closest('.interno-remove-time');
			if (removeTime) {
				var chip = removeTime.closest('.interno-time-chip');
				chip.remove();
			}
		});

		list.addEventListener('keydown', function (e) {
			if (e.key !== 'Enter') {
				return;
			}
			var input = e.target.closest('.interno-rota-time-input');
			if (!input) {
				return;
			}
			e.preventDefault();
			var card = input.closest('.interno-rota-card');
			if (input.value && addTimeChip(card, input.value)) {
				input.value = '';
			}
		});

		/* -------------------------- Itinerário -------------------------- */
		function reindexPontos(card) {
			card.querySelectorAll('.interno-rota-pontos .interno-itinerario-item').forEach(function (item, idx) {
				var num = item.querySelector('.interno-seq-num');
				if (num) {
					num.textContent = idx + 1;
				}
			});
		}

		list.addEventListener('click', function (e) {
			var card = e.target.closest('.interno-rota-card');
			if (!card) {
				return;
			}

			if (e.target.closest('.interno-rota-btn-add-ponto')) {
				var picker = card.querySelector('.interno-rota-ponto-picker');
				var option = picker.options[picker.selectedIndex];
				if (!option || !option.value) {
					return;
				}

				var prefix = card.querySelector('.interno-rota-nome').getAttribute('name').replace('[nome]', '');
				var lista = card.querySelector('.interno-rota-pontos');
				var li = document.createElement('li');
				li.className = 'interno-itinerario-item';
				li.setAttribute('data-id', option.value);
				li.innerHTML = '<span class="interno-seq-num"></span>'
					+ '<span class="interno-ponto-title">' + option.textContent.trim() + '</span>'
					+ '<div class="interno-item-actions">'
					+ '  <button type="button" class="button button-small btn-move-up">&#9650;</button>'
					+ '  <button type="button" class="button button-small btn-move-down">&#9660;</button>'
					+ '  <button type="button" class="button button-small btn-remove-ponto">&times;</button>'
					+ '</div>'
					+ '<input type="hidden" name="' + prefix + '[pontos][]" value="' + option.value + '" />';
				lista.appendChild(li);
				reindexPontos(card);
				updatePreview(card, true);
				picker.selectedIndex = 0;
				return;
			}

			if (e.target.closest('.btn-move-up')) {
				var itemUp = e.target.closest('.interno-itinerario-item');
				var prev = itemUp.previousElementSibling;
				if (prev) {
					itemUp.parentNode.insertBefore(itemUp, prev);
					reindexPontos(card);
					updatePreview(card, true);
				}
				return;
			}

			if (e.target.closest('.btn-move-down')) {
				var itemDown = e.target.closest('.interno-itinerario-item');
				var next = itemDown.nextElementSibling;
				if (next) {
					itemDown.parentNode.insertBefore(next, itemDown);
					reindexPontos(card);
					updatePreview(card, true);
				}
				return;
			}

			if (e.target.closest('.btn-remove-ponto')) {
				e.target.closest('.interno-itinerario-item').remove();
				reindexPontos(card);
				updatePreview(card, true);
			}
		});

		/* ----------------------------- Mapa ----------------------------- */
		var maps = new WeakMap();

		function getMap(card) {
			if (maps.has(card)) {
				return maps.get(card);
			}

			var el = card.querySelector('.interno-rota-preview-map');
			if (!el || typeof L === 'undefined') {
				return null;
			}

			var cfg = (window.internoAdminData && window.internoAdminData.defaultCenter) || { lat: -19.869, lng: -43.9664, zoom: 15 };
			var map = L.map(el).setView([cfg.lat, cfg.lng], 14);
			L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
				maxZoom: 19,
				attribution: '&copy; OpenStreetMap'
			}).addTo(map);

			var state = { map: map, line: null, markers: L.layerGroup().addTo(map) };
			maps.set(card, state);

			setTimeout(function () {
				map.invalidateSize();
			}, 250);

			return state;
		}

		function coordsFromGeoJSON(text) {
			if (!text) {
				return [];
			}
			try {
				var geo = JSON.parse(text);
			} catch (err) {
				return [];
			}
			var geometry = geo.geometry || geo;
			if (!geometry || !geometry.coordinates) {
				return [];
			}
			var out = [];
			if (geometry.type === 'LineString') {
				geometry.coordinates.forEach(function (c) {
					out.push([c[1], c[0]]);
				});
			} else if (geometry.type === 'MultiLineString') {
				geometry.coordinates.forEach(function (part) {
					part.forEach(function (c) {
						out.push([c[1], c[0]]);
					});
				});
			}
			return out;
		}

		function pontosDaRota(card) {
			var all = (window.internoAdminData && window.internoAdminData.allPontos) || [];
			var index = {};
			all.forEach(function (p) {
				index[String(p.id)] = p;
			});

			var out = [];
			card.querySelectorAll('.interno-rota-pontos .interno-itinerario-item').forEach(function (item) {
				var p = index[item.getAttribute('data-id')];
				if (p && p.lat && p.lng) {
					out.push([p.lat, p.lng]);
				}
			});
			return out;
		}

		function updatePreview(card, useFallback) {
			var state = getMap(card);
			if (!state) {
				return;
			}

			var input = card.querySelector('.interno-rota-geojson');
			var status = card.querySelector('.interno-status-msg');
			var coords = coordsFromGeoJSON(input ? input.value : '');

			if (input && input.value.trim() !== '') {
				if (coords.length >= 2) {
					if (status) {
						status.textContent = i18n.geoJsonValid || 'GeoJSON válido.';
						status.className = 'interno-status-msg success';
					}
				} else {
					if (status) {
						status.textContent = i18n.geoJsonInvalid || 'GeoJSON inválido.';
						status.className = 'interno-status-msg error';
					}
					if (!useFallback) {
						return;
					}
				}
			}

			if (coords.length < 2 && useFallback) {
				coords = pontosDaRota(card);
			}

			state.markers.clearLayers();
			if (state.line) {
				state.line.remove();
				state.line = null;
			}

			if (coords.length >= 2) {
				state.line = L.polyline(coords, {
					color: $('.interno-color-field').val() || '#003366',
					weight: 4
				}).addTo(state.markers);
				state.map.fitBounds(state.line.getBounds(), { padding: [20, 20] });
			} else if (coords.length === 1) {
				state.map.setView(coords[0], 16);
			}

			pontosDaRota(card).forEach(function (pt) {
				L.circleMarker(pt, { radius: 4, color: '#003366', fillOpacity: 0.9 }).addTo(state.markers);
			});
		}

		list.addEventListener('click', function (e) {
			var btn = e.target.closest('.interno-rota-btn-preview');
			if (!btn) {
				return;
			}
			updatePreview(btn.closest('.interno-rota-card'), true);
		});

		list.addEventListener('input', function (e) {
			if (e.target.classList.contains('interno-rota-geojson')) {
				var card = e.target.closest('.interno-rota-card');
				var status = card.querySelector('.interno-status-msg');
				var coords = coordsFromGeoJSON(e.target.value);
				if (!e.target.value.trim()) {
					if (status) {
						status.textContent = '';
						status.className = 'interno-status-msg';
					}
					return;
				}
				if (status) {
					status.textContent = coords.length >= 2
						? (i18n.geoJsonValid || 'GeoJSON válido.')
						: (i18n.geoJsonInvalid || 'GeoJSON inválido.');
					status.className = 'interno-status-msg ' + (coords.length >= 2 ? 'success' : 'error');
				}
			}
		});

		reindex();

		// Desenha o traçado já cadastrado em cada trajeto.
		list.querySelectorAll('.interno-rota-card').forEach(function (card) {
			updatePreview(card, true);
		});
	}
})(jQuery);
