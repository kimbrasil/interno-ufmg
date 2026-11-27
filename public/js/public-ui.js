/**
 * Interface pública do Interno UFMG
 * Abas por período, filtros de trajeto, chips de horário, itinerário e próximos ônibus.
 *
 * Regra central: qualquer seleção (aba do dia, filtro de trajeto ou horário)
 * resolve um `idRota` e atualiza simultaneamente o mapa e o itinerário.
 *
 * @package Interno_UFMG
 */

(function () {
	'use strict';

	var state = {
		linhas: [],
		pontos: {},
		activeLineId: null,
		dia: {},
		rota: {},
		hora: {},
		chips: {}
	};

	document.addEventListener('DOMContentLoaded', function () {
		initFromPayload();
		initLineSelector();
		initScheduleTabs();
		initVariantFilters();
		initScheduleChips();
		initNextBuses();
		syncInitialState();
	});

	/**
	 * =========================================================================
	 * DADOS
	 * =========================================================================
	 */
	function initFromPayload() {
		var el = document.getElementById('interno-ufmg-payload');
		if (!el || !el.textContent) {
			return;
		}
		try {
			var data = JSON.parse(el.textContent);
			state.linhas = data.linhas || [];
			state.pontos = data.pontos || {};
		} catch (e) {
			console.error('[Interno UFMG] Payload inválido:', e);
		}
	}

	function getLine(lineId) {
		var alvo = String(lineId);
		for (var i = 0; i < state.linhas.length; i++) {
			if (String(state.linhas[i].id) === alvo) {
				return state.linhas[i];
			}
		}
		return null;
	}

	function getRota(lineId, rotaId) {
		var linha = getLine(lineId);
		if (!linha || !linha.rotas) {
			return null;
		}
		return linha.rotas[rotaId] || null;
	}

	function defaultRotaForDia(lineId, dia) {
		var linha = getLine(lineId);
		if (!linha) {
			return null;
		}
		var ids = (linha.rotas_por_dia || {})[dia] || [];
		for (var i = 0; i < ids.length; i++) {
			var rota = linha.rotas[ids[i]];
			if (rota && rota.slug === 'principal') {
				return ids[i];
			}
		}
		return ids.length ? ids[0] : null;
	}

	function escapeHtml(str) {
		return String(str === null || str === undefined ? '' : str)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;');
	}

	/**
	 * =========================================================================
	 * SINCRONIZAÇÃO MAPA + ITINERÁRIO
	 * =========================================================================
	 */

	/**
	 * Aplica um trajeto: atualiza o mapa, o itinerário e o destaque dos chips.
	 *
	 * @param {string} lineId Linha.
	 * @param {string} rotaId Rota.
	 * @param {string} [hora] Horário selecionado.
	 * @param {boolean} [fit] Ajustar o zoom ao trajeto.
	 */
	function applyRoute(lineId, rotaId, hora, fit) {
		if (!rotaId) {
			return;
		}

		state.activeLineId = String(lineId);
		state.rota[lineId] = String(rotaId);
		state.hora[lineId] = hora || null;

		var rota = getRota(lineId, rotaId);
		var linha = getLine(lineId);
		if (!rota || !linha) {
			return;
		}

		state.dia[lineId] = rota.categoriaDia;

		renderItinerary(lineId, rota, hora);
		highlightChips(lineId, rotaId, hora);
		syncVariantButtons(lineId, rota);
		updateCaption(linha, rota, hora);

		if (window.InternoUFMGMap && typeof window.InternoUFMGMap.showRoute === 'function') {
			window.InternoUFMGMap.showRoute(lineId, rotaId, { fit: false !== fit, hora: hora || null });
		}
	}

	/**
	 * Redesenha a lista de paradas do painel da linha.
	 *
	 * @param {string} lineId Linha.
	 * @param {Object} rota   Rota.
	 * @param {string} [hora] Horário de partida selecionado.
	 */
	function renderItinerary(lineId, rota, hora) {
		var painel = document.getElementById('line-panel-' + lineId);
		if (!painel) {
			return;
		}

		var lista = painel.querySelector('[data-role="itinerary-list"]');
		var contador = painel.querySelector('[data-role="itinerary-count"]');
		var contexto = painel.querySelector('[data-role="itinerary-context"]');
		var linha = getLine(lineId);
		var cor = linha ? linha.cor : '#003366';
		var itens = rota.itinerario || [];

		if (contador) {
			contador.textContent = itens.length === 1
				? '1 parada'
				: itens.length + ' paradas';
		}

		if (contexto) {
			var periodo = rotaPeriodoLabel(rota.categoriaDia);
			var nomeTrajeto = nomeTrajetoRelevante(rota.nome, periodo);

			var texto = nomeTrajeto ? 'Trajeto ' + nomeTrajeto + ' — ' + periodo : periodo;
			if (hora) {
				texto = 'Partida ' + hora + ' · ' + texto;
			}
			contexto.textContent = texto;
		}

		if (!lista) {
			return;
		}

		if (!itens.length) {
			lista.innerHTML = '<li class="itinerary-empty">Nenhuma parada configurada para este trajeto.</li>';
			return;
		}

		var html = '';
		itens.forEach(function (ponto, idx) {
			var horaParada = '';
			if (hora && typeof ponto.tempo === 'number') {
				horaParada = somarMinutos(hora, ponto.tempo);
			}
			html += '<li class="interno-timeline-item" data-ponto-id="' + escapeHtml(ponto.idParada) + '" tabindex="0" role="button">';
			html += '  <div class="timeline-bullet-col">';
			html += '    <span class="timeline-bullet" style="background-color:' + escapeHtml(cor) + ';">' + (idx + 1) + '</span>';
			html += '    <span class="timeline-line"></span>';
			html += '  </div>';
			html += '  <div class="timeline-info-col">';
			html += '    <strong class="timeline-ponto-title">' + escapeHtml(ponto.nome) + '</strong>';
			if (ponto.referencia) {
				html += '    <span class="timeline-ponto-ref">' + escapeHtml(ponto.referencia) + '</span>';
			}
			html += '  </div>';
			html += '  <div class="timeline-action-col">';
			if (horaParada) {
				html += '    <span class="timeline-stop-time">' + escapeHtml(horaParada) + '</span>';
			}
			html += '    <span class="dashicons dashicons-location-alt"></span>';
			html += '  </div>';
			html += '</li>';
		});

		lista.innerHTML = html;
		bindTimeline(painel);
	}

	/**
	 * Monta o rótulo "linha · trajeto · período" sem repetir texto igual.
	 */
	function nomeTrajetoRelevante(nome, periodo) {
		if (!nome) {
			return '';
		}
		var singular = periodo.replace(/s$/, '');
		return (nome === periodo || nome === singular) ? '' : nome;
	}

	function descreverTrajeto(linha, rota, hora, categoria) {
		var periodo = rotaPeriodoLabel(categoria || rota.categoriaDia);
		var nome = nomeTrajetoRelevante(rota.nome, periodo);
		var partes = [linha.numero];

		if (nome) {
			partes.push(nome);
		}
		partes.push(periodo);

		var texto = partes.join(' · ');
		if (hora) {
			texto = 'Partida ' + hora + ' — ' + texto;
		}
		return texto;
	}

	function rotaPeriodoLabel(categoria) {
		if (categoria === 'sabados') {
			return 'Sábados';
		}
		if (categoria === 'ferias_recesso') {
			return 'Férias e Recessos';
		}
		if (categoria === 'domingos') {
			return 'Domingos e Feriados';
		}
		return 'Dias Úteis';
	}

	function somarMinutos(hora, minutos) {
		var partes = String(hora).split(':');
		if (partes.length < 2) {
			return '';
		}
		var total = parseInt(partes[0], 10) * 60 + parseInt(partes[1], 10) + (minutos || 0);
		total = total % (24 * 60);
		var h = Math.floor(total / 60);
		var m = total % 60;
		return (h < 10 ? '0' : '') + h + ':' + (m < 10 ? '0' : '') + m;
	}

	/**
	 * Marca o chip/horário correspondente como selecionado.
	 */
	function highlightChips(lineId, rotaId, hora) {
		var painel = document.getElementById('line-panel-' + lineId);
		if (!painel) {
			return;
		}

		// Limpa a seleção dos outros painéis para não deixar destaque residual.
		document.querySelectorAll('.departure-chip.is-selected').forEach(function (chip) {
			if (!painel.contains(chip)) {
				chip.classList.remove('is-selected');
				chip.setAttribute('aria-pressed', 'false');
			}
		});

		painel.querySelectorAll('.departure-chip').forEach(function (chip) {
			// Só um horário concreto recebe destaque; ao trocar de período/trajeto
			// o destaque é sempre limpo para não sugerir uma partida específica.
			var ativo = !!hora
				&& chip.getAttribute('data-rota') === String(rotaId)
				&& chip.getAttribute('data-hora') === hora;

			chip.classList.toggle('is-selected', ativo);
			chip.setAttribute('aria-pressed', ativo ? 'true' : 'false');
		});
	}

	/**
	 * Mantém o botão de filtro de trajeto alinhado com a rota ativa.
	 */
	function syncVariantButtons(lineId, rota) {
		var painel = document.getElementById('line-panel-' + lineId);
		if (!painel) {
			return;
		}

		painel.querySelectorAll('.sublinha-filter-btn').forEach(function (btn) {
			var alvo = btn.getAttribute('data-rota');
			var ativo = alvo === String(rota.idRota) || alvo === 'all';
			btn.classList.toggle('active', alvo === String(rota.idRota));
		});
	}

	function updateCaption(linha, rota, hora) {
		var caption = document.getElementById('interno-map-caption');
		if (!caption) {
			return;
		}
		caption.textContent = descreverTrajeto(linha, rota, hora, rota.categoriaDia);
	}

	function bindTimeline(painel) {
		painel.querySelectorAll('.interno-timeline-item').forEach(function (item) {
			if (item.dataset.bound === '1') {
				return;
			}
			item.dataset.bound = '1';

			function ativar() {
				painel.querySelectorAll('.interno-timeline-item').forEach(function (el) {
					el.classList.remove('focused');
				});
				item.classList.add('focused');

				if (window.InternoUFMGMap && typeof window.InternoUFMGMap.focusStop === 'function') {
					window.InternoUFMGMap.focusStop(item.getAttribute('data-ponto-id'));
				}
				var mapa = document.getElementById('interno-ufmg-map');
				if (mapa && window.innerWidth < 768) {
					mapa.scrollIntoView({ behavior: 'smooth', block: 'center' });
				}
			}

			item.addEventListener('click', ativar);
			item.addEventListener('keydown', function (e) {
				if (e.key === 'Enter' || e.key === ' ') {
					e.preventDefault();
					ativar();
				}
			});
		});
	}

	/**
	 * =========================================================================
	 * SELETOR DE LINHAS
	 * =========================================================================
	 */
	function initLineSelector() {
		var botoes = document.querySelectorAll('.interno-line-pill-btn');
		if (!botoes.length) {
			return;
		}

		botoes.forEach(function (btn) {
			btn.addEventListener('click', function () {
				var lineId = this.getAttribute('data-line-id');

				botoes.forEach(function (b) {
					b.classList.remove('active');
					b.setAttribute('aria-pressed', 'false');
				});
				this.classList.add('active');
				this.setAttribute('aria-pressed', 'true');

				if (lineId === 'all') {
					if (window.InternoUFMGMap && typeof window.InternoUFMGMap.showAllRoutes === 'function') {
						window.InternoUFMGMap.showAllRoutes();
					}
					var caption = document.getElementById('interno-map-caption');
					if (caption) {
						caption.textContent = 'Todas as linhas';
					}
					return;
				}

				document.querySelectorAll('.interno-line-panel').forEach(function (painel) {
					painel.style.display = 'none';
					painel.classList.remove('active');
				});

				var painel = document.getElementById('line-panel-' + lineId);
				if (painel) {
					painel.style.display = 'block';
					painel.classList.add('active');

					var dia = painel.getAttribute('data-aba-inicial');
					var rota = painel.getAttribute('data-rota-inicial') || defaultRotaForDia(lineId, dia);
					applyRoute(lineId, rota, null, true);
				}
			});
		});
	}

	/**
	 * =========================================================================
	 * ABAS DE PERÍODO
	 * =========================================================================
	 */
	function initScheduleTabs() {
		var botoes = document.querySelectorAll('.interno-tab-btn');
		if (!botoes.length) {
			return;
		}

		botoes.forEach(function (btn) {
			btn.addEventListener('click', function () {
				var dia = this.getAttribute('data-dia');
				var lineId = this.getAttribute('data-line-id');
				var coluna = this.closest('.interno-column-schedules');
				if (!coluna) {
					return;
				}

				coluna.querySelectorAll('.interno-tab-btn').forEach(function (b) {
					b.classList.remove('active');
					b.setAttribute('aria-selected', 'false');
				});
				this.classList.add('active');
				this.setAttribute('aria-selected', 'true');

				var paineis = coluna.querySelectorAll('.interno-tab-pane');
				paineis.forEach(function (p) {
					p.style.display = 'none';
					p.classList.remove('active');
				});

				var alvo = document.getElementById('tab-' + dia + '-' + lineId);
				if (alvo) {
					alvo.style.display = 'block';
					alvo.classList.add('active');

					// Reseta o filtro de trajetos do período.
					var todos = alvo.querySelector('.sublinha-filter-btn[data-rota="all"]');
					if (todos) {
						todos.classList.add('active');
					}
					alvo.querySelectorAll('.sublinha-filter-btn:not([data-rota="all"])').forEach(function (b) {
						b.classList.remove('active');
					});
					alvo.querySelectorAll('.departure-chip').forEach(function (c) {
						c.style.display = '';
					});
					alvo.querySelectorAll('.schedule-hour-row').forEach(function (r) {
						r.style.display = '';
					});
				}

				var rota = defaultRotaForDia(lineId, dia);
				if (rota) {
					applyRoute(lineId, rota, null, true);
				} else {
					var caption = document.getElementById('interno-map-caption');
					var linha = getLine(lineId);
					if (caption && linha) {
						caption.textContent = linha.numero + ' · sem operação em ' + rotaPeriodoLabel(dia);
					}
				}
			});
		});
	}

	/**
	 * =========================================================================
	 * FILTRO DE TRAJETOS
	 * =========================================================================
	 */
	function initVariantFilters() {
		document.querySelectorAll('.sublinha-filter-btn').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var lineId = this.getAttribute('data-line-id');
				var dia = this.getAttribute('data-dia');
				var rotaId = this.getAttribute('data-rota');

				var barra = this.closest('.interno-sublinhas-filter-bar');
				if (barra) {
					barra.querySelectorAll('.sublinha-filter-btn').forEach(function (b) {
						b.classList.remove('active');
					});
				}
				this.classList.add('active');

				var painel = document.getElementById('tab-' + dia + '-' + lineId);
				if (painel) {
					filtrarChips(painel, rotaId === 'all' ? null : rotaId);
				}

				var alvo = (rotaId === 'all') ? defaultRotaForDia(lineId, dia) : rotaId;
				if (alvo) {
					applyRoute(lineId, alvo, null, true);
				}
			});
		});
	}

	function filtrarChips(painel, rotaId) {
		painel.querySelectorAll('.schedule-hour-row').forEach(function (row) {
			var visiveis = 0;
			row.querySelectorAll('.departure-chip').forEach(function (chip) {
				// Uma partida combinada atende várias rotas: basta conter a rota filtrada.
				var rotas = String(chip.getAttribute('data-rotas') || chip.getAttribute('data-rota') || '')
					.split(',')
					.filter(Boolean);
				var mostrar = !rotaId || rotas.indexOf(String(rotaId)) !== -1;
				chip.style.display = mostrar ? '' : 'none';
				if (mostrar) {
					visiveis++;
				}
			});
			row.style.display = visiveis ? '' : 'none';
		});
	}

	/**
	 * =========================================================================
	 * CHIPS DE HORÁRIO → TRAJETO
	 * =========================================================================
	 */
	function initScheduleChips() {
		document.querySelectorAll('.departure-chip').forEach(function (chip) {
			function selecionar() {
				var lineId = chip.getAttribute('data-line-id');
				var rotaId = chip.getAttribute('data-rota');
				var hora = chip.getAttribute('data-hora');
				if (lineId && rotaId) {
					applyRoute(lineId, rotaId, hora, false);
				}
			}

			chip.addEventListener('click', selecionar);
			chip.addEventListener('keydown', function (e) {
				if (e.key === 'Enter' || e.key === ' ') {
					e.preventDefault();
					selecionar();
				}
			});
		});
	}

	/**
	 * =========================================================================
	 * PRÓXIMOS ÔNIBUS EM TEMPO REAL
	 * =========================================================================
	 */
	function initNextBuses() {
		var grid = document.getElementById('interno-proximas-grid');
		if (!grid) {
			return;
		}

		var clock = document.getElementById('interno-live-clock');
		var i18n = (window.internoUfmgConfig && window.internoUfmgConfig.i18n) || {};

		function dayCategory() {
			if (window.internoUfmgConfig && window.internoUfmgConfig.dayCat) {
				return window.internoUfmgConfig.dayCat;
			}
			var d = new Date().getDay();
			if (d === 0) {
				return 'domingos';
			}
			return d === 6 ? 'sabados' : 'dias_uteis';
		}

		function formatCountdown(diff) {
			if (diff <= 1) {
				return i18n.partindoAgora || 'Partindo agora';
			}
			if (diff < 60) {
				return (i18n.emMinutos || 'Em %d min').replace('%d', diff);
			}
			var h = Math.floor(diff / 60);
			var m = diff % 60;
			return (i18n.emHorasMinutos || 'Em %dh %dmin').replace('%d', h).replace('%d', m);
		}

		function coletarPartidas(linhas, categoria) {
			var lista = [];
			linhas.forEach(function (linha) {
				var horarios = (linha.horarios || {})[categoria] || [];
				horarios.forEach(function (dep) {
					var partes = String(dep.hora).split(':');
					if (partes.length < 2) {
						return;
					}
					var rota = (linha.rotas || {})[dep.idRota];
					var origem = linha.nome;
					if (rota && rota.itinerario && rota.itinerario.length && rota.itinerario[0].nome) {
						origem = rota.itinerario[0].nome;
					}
					lista.push({
						lineId: String(linha.id),
						numero: linha.numero,
						nome: linha.nome,
						origem: origem,
						cor: linha.cor,
						horario: dep.hora,
						idRota: dep.idRota,
						badge: dep.badge,
						badges: dep.badges || [],
						dia: categoria,
						minutos: parseInt(partes[0], 10) * 60 + parseInt(partes[1], 10)
					});
				});
			});
			lista.sort(function (a, b) {
				return a.minutos === b.minutos ? a.numero.localeCompare(b.numero) : a.minutos - b.minutos;
			});
			return lista;
		}

		function render() {
			var agora = new Date();
			var categoria = dayCategory();

			if (clock) {
				clock.textContent = (agora.getHours() < 10 ? '0' : '') + agora.getHours()
					+ ':' + (agora.getMinutes() < 10 ? '0' : '') + agora.getMinutes();
			}

			if (!state.linhas.length) {
				return;
			}

			var minutosAgora = agora.getHours() * 60 + agora.getMinutes();
			var partidas = coletarPartidas(state.linhas, categoria);
			var proximas = [];

			if (categoria !== 'domingos') {
				for (var i = 0; i < partidas.length && proximas.length < 4; i++) {
					var dep = partidas[i];
					if (dep.minutos >= minutosAgora - 1) {
						dep.countdown = formatCountdown(dep.minutos - minutosAgora);
						dep.urgente = (dep.minutos - minutosAgora) <= 10;
						proximas.push(dep);
					}
				}
			}

			if (proximas.length < 4) {
				var prefixo = (categoria === 'domingos')
					? (i18n.segunda || 'Segunda')
					: (i18n.amanha || 'Amanhã');

				for (var j = 0; j < partidas.length && proximas.length < 4; j++) {
					var d2 = partidas[j];
					d2.countdown = prefixo + ' ' + d2.horario;
					d2.urgente = false;
					proximas.push(d2);
				}
			}

			if (!proximas.length) {
				return;
			}

			var html = '';
			proximas.forEach(function (card) {
				html += '<div class="proximo-bus-card"'
					+ ' data-line-id="' + escapeHtml(card.lineId) + '"'
					+ ' data-rota="' + escapeHtml(card.idRota) + '"'
					+ ' data-dia="' + escapeHtml(card.dia) + '"'
					+ ' data-hora="' + escapeHtml(card.horario) + '"'
					+ ' style="--card-line-color:' + escapeHtml(card.cor) + ';"'
					+ ' role="button" tabindex="0">';
				html += '  <div class="bus-card-top">';
				html += '    <span class="bus-card-badge" style="background-color:' + escapeHtml(card.cor) + '">' + escapeHtml(card.numero) + '</span>';
				html += '    <span class="bus-card-countdown ' + (card.urgente ? 'is-urgent' : '') + '">' + escapeHtml(card.countdown) + '</span>';
				html += '  </div>';
				html += '  <div class="bus-card-time-row">';
				html += '    <strong class="bus-card-time">' + escapeHtml(card.horario) + '</strong>';
				(card.badges || []).forEach(function (badge) {
					html += '    <span class="bus-card-variant-tag">' + escapeHtml(badge) + '</span>';
				});
				html += '  </div>';
				html += '  <div class="bus-card-origem">';
				html += '    <span class="dashicons dashicons-location-alt"></span>';
				html += '    <span class="bus-card-origem-text"><strong>Partida:</strong> ' + escapeHtml(card.origem || card.nome) + '</span>';
				html += '  </div>';
				html += '</div>';
			});

			grid.innerHTML = html;
		}

		grid.addEventListener('click', function (e) {
			var card = e.target.closest('.proximo-bus-card');
			if (!card) {
				return;
			}

			var lineId = card.getAttribute('data-line-id');
			var rotaId = card.getAttribute('data-rota');
			var dia = card.getAttribute('data-dia');
			var hora = card.getAttribute('data-hora');

			var pill = document.querySelector('.interno-line-pill-btn[data-line-id="' + lineId + '"]');
			if (pill) {
				pill.click();
			}

			if (dia) {
				var aba = document.querySelector('.interno-tab-btn[data-line-id="' + lineId + '"][data-dia="' + dia + '"]');
				if (aba) {
					aba.click();
				}
			}

			if (rotaId) {
				applyRoute(lineId, rotaId, hora || null, true);
			}

			var mapa = document.getElementById('interno-ufmg-map');
			if (mapa) {
				mapa.scrollIntoView({ behavior: 'smooth', block: 'center' });
			}
		});

		grid.addEventListener('keydown', function (e) {
			var card = e.target.closest('.proximo-bus-card');
			if (!card || (e.key !== 'Enter' && e.key !== ' ')) {
				return;
			}
			e.preventDefault();
			card.click();
		});

		render();
		setInterval(render, 30000);
	}

	/**
	 * =========================================================================
	 * ESTADO INICIAL
	 * =========================================================================
	 */
	function syncInitialState() {
		var painel = document.querySelector('.interno-line-panel.active');
		if (!painel) {
			return;
		}

		var lineId = painel.getAttribute('data-line-id');
		var dia = painel.getAttribute('data-aba-inicial');
		var rota = painel.getAttribute('data-rota-inicial') || defaultRotaForDia(lineId, dia);

		document.querySelectorAll('.interno-line-panel').forEach(function (p) {
			bindTimeline(p);
		});

		if (rota) {
			applyRoute(lineId, rota, null, false);
		}
	}
})();
