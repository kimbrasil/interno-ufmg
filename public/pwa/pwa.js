document.addEventListener('DOMContentLoaded', () => {
	const DEFAULT_VIEW = 'mapa';
	const sidebar = document.getElementById('pwa-sidebar');
	const hamburger = document.getElementById('pwa-hamburger');
	const overlay = document.getElementById('pwa-overlay');
	const menuItems = document.querySelectorAll('.pwa-menu-item');
	const views = document.querySelectorAll('.pwa-view');
	const payloadEl = document.getElementById('interno-pwa-payload');

	let payload = {};
	try {
		payload = JSON.parse(payloadEl?.textContent || '{}');
	} catch (e) {
		console.error('[PWA] Payload inválido:', e);
	}

	let allStops = [];

	// ============================================================
	// SYNC REST API EM BACKGROUND (Melhoria #4)
	// ============================================================
	let syncInProgress = false;
	let lastSyncTime = parseInt(localStorage.getItem('internoLastSync')) || 0;
	const SYNC_INTERVAL = 5 * 60 * 1000; // 5 minutos

	async function syncPayloadFromAPI() {
		if (syncInProgress) return;
		if (!window.internoPwaConfig?.restUrl) {
			console.warn('[PWA] restUrl não configurado');
			return;
		}

		syncInProgress = true;
		try {
			const response = await fetch(window.internoPwaConfig.restUrl, {
				headers: { 'Accept': 'application/json' },
				cache: 'no-store'
			});
			
			if (!response.ok) throw new Error(`HTTP ${response.status}`);
			
			const data = await response.json();
			const newPayload = data.success !== undefined ? data.data : data;
			
			if (newPayload && newPayload.linhas) {
				// Verificar se há mudanças significativas
				const hasChanges = JSON.stringify(payload) !== JSON.stringify(newPayload);
				
				if (hasChanges) {
					payload = newPayload;
					// Atualizar payload no DOM para outros scripts
					payloadEl.textContent = JSON.stringify(payload);
					// Reconstruir catálogo de paradas
					allStops = buildAllStopsCatalog();
					// Salvar no localStorage para uso offline
					localStorage.setItem('internoPayloadCache', JSON.stringify(payload));
					localStorage.setItem('internoLastSync', Date.now().toString());
					lastSyncTime = Date.now();
					
					console.log('[PWA] Payload sincronizado com sucesso');
					
					// Re-renderizar views atuais se necessário
					if (state.currentView === 'linhas') renderLinhasView(getCurrentDiaCategoria());
					else if (state.currentView === 'proximos') renderProximosView();
					else if (state.currentView === 'mapa' && state.activeLineId) {
						const l = getLine(state.activeLineId);
						const r = getRota(state.activeLineId, state.activeRotaId);
						if (l && r) renderRouteSummarySheet(l, r, state.activeDia || getCurrentDiaCategoria());
					}
				}
			}
		} catch (e) {
			console.warn('[PWA] Falha no sync:', e.message);
		} finally {
			syncInProgress = false;
		}
	}

	// Carregar cache offline se disponível
	function loadOfflineCache() {
		const cached = localStorage.getItem('internoPayloadCache');
		if (cached && !payload.linhas?.length) {
			try {
				payload = JSON.parse(cached);
				allStops = buildAllStopsCatalog();
				console.log('[PWA] Cache offline carregado');
			} catch (e) {
				console.warn('[PWA] Cache offline inválido');
			}
		}
	}

	// Iniciar sync periódico
	function startPeriodicSync() {
		// Sync inicial após 2s
		setTimeout(syncPayloadFromAPI, 2000);
		
		// Sync periódico
		setInterval(() => {
			if (navigator.onLine && Date.now() - lastSyncTime > SYNC_INTERVAL) {
				syncPayloadFromAPI();
			}
		}, 60000); // Verificar a cada minuto
		
		// Sync ao voltar online
		window.addEventListener('online', () => {
			if (Date.now() - lastSyncTime > SYNC_INTERVAL) {
				syncPayloadFromAPI();
			}
		});
	}

	loadOfflineCache();
	startPeriodicSync();

	const state = {
		currentView: DEFAULT_VIEW,
		activeLineId: null,
		activeRotaId: null,
		activeDia: null,
		showAllStops: true,
		selectedStopKey: null,
		userLocation: null
	};

	// ============================================================
	// FAVORITOS PERSISTENTES (localStorage) - Melhoria #3
	// ============================================================
	let favoritesStops = JSON.parse(localStorage.getItem('internoFavoritesStops')) || [];
	let favoritesLines = JSON.parse(localStorage.getItem('internoFavoritesLines')) || [];

	function loadFavorites() {
		favoritesStops = JSON.parse(localStorage.getItem('internoFavoritesStops')) || [];
		favoritesLines = JSON.parse(localStorage.getItem('internoFavoritesLines')) || [];
	}

	function saveFavorites() {
		localStorage.setItem('internoFavoritesStops', JSON.stringify(favoritesStops));
		localStorage.setItem('internoFavoritesLines', JSON.stringify(favoritesLines));
	}

	function toggleFavoriteStop(stopId) {
		const idx = favoritesStops.indexOf(stopId);
		if (idx === -1) {
			favoritesStops.push(stopId);
		} else {
			favoritesStops.splice(idx, 1);
		}
		saveFavorites();
	}

	function toggleFavoriteLine(lineId) {
		const idx = favoritesLines.indexOf(lineId);
		if (idx === -1) {
			favoritesLines.push(lineId);
		} else {
			favoritesLines.splice(idx, 1);
		}
		saveFavorites();
	}

	function isFavoriteStop(stopId) { return favoritesStops.includes(stopId); }
	function isFavoriteLine(lineId) { return favoritesLines.includes(lineId); }

	loadFavorites();

	// ============================================================
	// UTILITÁRIOS GERAIS E DE DADOS
	// ============================================================
	function escapeHtml(str) {
		return String(str === null || str === undefined ? '' : str)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;');
	}

	function getDiaLabel(categoria) {
		const labels = {
			dias_uteis: 'Dias Úteis',
			sabados: 'Sábados',
			ferias_recesso: 'Férias e Recessos',
			domingos: 'Domingos e Feriados'
		};
		return labels[categoria] || categoria;
	}

	function getCurrentDiaCategoria() {
		if (payload.meta?.diaAtual) return payload.meta.diaAtual;
		if (window.internoPwaConfig?.dayCat) return window.internoPwaConfig.dayCat;
		const diaSemana = new Date().getDay();
		if (diaSemana === 0) return 'domingos';
		if (diaSemana === 6) return 'sabados';
		return 'dias_uteis';
	}

	function getLine(lineId) {
		if (!payload.linhas || lineId === null || lineId === undefined) return null;
		const alvo = String(lineId);
		return payload.linhas.find(l => String(l.id) === alvo) || null;
	}

	function getRota(lineId, rotaId) {
		const linha = getLine(lineId);
		if (!linha || !linha.rotas) return null;
		return linha.rotas[rotaId] || null;
	}

	function getDefaultRotaForDia(lineId, dia) {
		const linha = getLine(lineId);
		if (!linha) return null;
		const ids = (linha.rotas_por_dia || {})[dia] || [];
		for (let i = 0; i < ids.length; i++) {
			const rota = linha.rotas[ids[i]];
			if (rota && rota.slug === 'principal') return ids[i];
		}
		return ids.length ? ids[0] : null;
	}

	function getVariantesPorDia(lineId, dia) {
		const linha = getLine(lineId);
		if (!linha || !linha.rotas_por_dia || !linha.rotas_por_dia[dia]) return [];
		const variantes = [];
		linha.rotas_por_dia[dia].forEach(idRota => {
			const rota = linha.rotas[idRota];
			if (rota && !rota.combinada) {
				variantes.push({
					idRota,
					nome: rota.nome,
					badge: rota.badge || 'Principal',
					slug: rota.slug,
					horarios: (rota.horarios || []).length
				});
			}
		});
		return variantes;
	}

	// Catálogo unificado de paradas (do payload ou extraído das rotas)
	function buildAllStopsCatalog() {
		const map = new Map();

		const rawPontos = Array.isArray(payload.paradas)
			? payload.paradas
			: Array.isArray(payload.pontos)
				? payload.pontos
				: Object.values(payload.pontos || {});

		if (rawPontos.length) {
			rawPontos.forEach(p => {
				const lat = parseFloat(p.lat ?? p.coordenadas?.[0]);
				const lng = parseFloat(p.lng ?? p.coordenadas?.[1]);
				if (!isNaN(lat) && !isNaN(lng)) {
					const key = `${lat.toFixed(5)},${lng.toFixed(5)}`;
					map.set(key, {
						key,
						id: p.id || p.idParada || key,
						nome: p.nome,
						descricao: p.descricao || '',
						lat,
						lng,
						linhas: new Map()
					});
				}
			});
		}

		(payload.linhas || []).forEach(linha => {
			Object.entries(linha.rotas || {}).forEach(([rotaId, rota]) => {
				if (rota.combinada) return;
				(rota.itinerario || []).forEach((parada, idx) => {
					const lat = parseFloat(parada.lat);
					const lng = parseFloat(parada.lng);
					if (isNaN(lat) || isNaN(lng)) return;
					const key = `${lat.toFixed(5)},${lng.toFixed(5)}`;
					if (!map.has(key)) {
						map.set(key, {
							key,
							id: parada.id || key,
							nome: parada.nome,
							descricao: parada.referencia || '',
							lat,
							lng,
							linhas: new Map()
						});
					}
					const entry = map.get(key);
					if (!entry.linhas.has(linha.id)) {
						entry.linhas.set(linha.id, {
							lineId: linha.id,
							numero: linha.numero,
							nome: linha.nome,
							cor: linha.cor || '#003366',
							rotaId,
							tempoOffset: parada.tempo || 0,
							ordem: idx + 1
						});
					}
				});
			});
		});

		return Array.from(map.values());
	}

	allStops = buildAllStopsCatalog();

	// Cálculo de tempo até partida (baseado no relógio real)
	function minutesUntil(horaStr, now = new Date()) {
		const [h, m] = horaStr.split(':').map(Number);
		const target = new Date(now);
		target.setHours(h, m, 0, 0);
		if (target <= now) {
			target.setDate(target.getDate() + 1);
		}
		return Math.floor((target - now) / 60000);
	}

	function formatTimeUntil(minutos) {
		if (minutos <= 0) return 'Partindo agora';
		if (minutos < 60) return `Em ${minutos} min`;
		const horas = Math.floor(minutos / 60);
		const mins = minutos % 60;
		return mins === 0 ? `Em ${horas}h` : `Em ${horas}h ${mins}min`;
	}

	function getNextDepartureForRota(rota, now = new Date()) {
		if (!rota || !Array.isArray(rota.horarios) || rota.horarios.length === 0) return null;
		let best = null;
		rota.horarios.forEach(hora => {
			const mins = minutesUntil(hora, now);
			if (best === null || mins < best.minutos) {
				best = { hora, minutos: mins, texto: formatTimeUntil(mins) };
			}
		});
		return best;
	}

	// Distância Haversine em metros
	function getDistanceMeters(lat1, lng1, lat2, lng2) {
		const R = 6371000;
		const toRad = deg => (deg * Math.PI) / 180;
		const dLat = toRad(lat2 - lat1);
		const dLng = toRad(lng2 - lng1);
		const a =
			Math.sin(dLat / 2) * Math.sin(dLat / 2) +
			Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLng / 2) * Math.sin(dLng / 2);
		return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
	}

	// ============================================================
	// NAVEGAÇÃO E CABEÇALHO UNIFICADOS
	// ============================================================
	function toggleSidebar(open) {
		const isOpen = open !== undefined ? open : !sidebar.classList.contains('open');
		sidebar.classList.toggle('open', isOpen);
		overlay.classList.toggle('visible', isOpen);
		hamburger.setAttribute('aria-expanded', String(isOpen));
		hamburger.setAttribute('aria-label', isOpen ? 'Fechar menu' : 'Abrir menu');
		overlay.setAttribute('aria-hidden', String(!isOpen));
		if (window.innerWidth < 900) {
			document.body.style.overflow = isOpen ? 'hidden' : '';
		}
	}

	if (hamburger) hamburger.addEventListener('click', () => toggleSidebar());
	if (overlay) overlay.addEventListener('click', () => toggleSidebar(false));

	document.addEventListener('keydown', (e) => {
		if (e.key === 'Escape' && sidebar.classList.contains('open')) {
			toggleSidebar(false);
			hamburger.focus();
		}
	});

	function updateHeaderContext() {
		const titleEl = document.getElementById('pwa-header-title');
		const subEl = document.getElementById('pwa-header-subtitle');
		const actionsEl = document.getElementById('pwa-header-actions');
		if (!titleEl || !subEl || !actionsEl) return;

		actionsEl.innerHTML = '';
		const diaAtual = state.activeDia || getCurrentDiaCategoria();
		const linha = getLine(state.activeLineId);
		const rota = linha ? getRota(state.activeLineId, state.activeRotaId) : null;

		if (state.currentView === 'mapa') {
			if (linha && rota) {
				titleEl.textContent = `${linha.numero} • ${linha.nome}`;
				subEl.textContent = `${rota.badge || 'Trajeto Principal'} (${getDiaLabel(diaAtual)})`;

				const btnItin = document.createElement('button');
				btnItin.type = 'button';
				btnItin.className = 'pwa-header-itinerario-btn';
				btnItin.innerHTML = '📋 Paradas';
				btnItin.title = 'Ver lista de paradas desta rota';
				btnItin.addEventListener('click', () => {
					renderItinerarioView(linha.id, rota.idRota || state.activeRotaId, diaAtual);
					switchView('itinerario', true);
				});
				actionsEl.appendChild(btnItin);
			} else {
				titleEl.textContent = 'Mapa Interativo';
				subEl.textContent = `Campus Pampulha • ${getDiaLabel(diaAtual)}`;
			}
		} else if (state.currentView === 'proximos') {
			titleEl.textContent = 'Próximos Ônibus';
			subEl.textContent = `Partidas em tempo real • ${getDiaLabel(diaAtual)}`;
		} else if (state.currentView === 'linhas') {
			titleEl.textContent = 'Linhas e Horários';
			subEl.textContent = 'Selecione uma linha para traçar no mapa';
		} else if (state.currentView === 'itinerario') {
			titleEl.textContent = 'Itinerário Detalhado';
			subEl.textContent = linha ? `${linha.numero} - ${linha.nome}` : 'Sequência de paradas';
		}
	}

	function switchView(view, pushHistory = true) {
		if (!document.getElementById(`view-${view}`)) {
			view = DEFAULT_VIEW;
		}
		state.currentView = view;

		menuItems.forEach(item => {
			item.classList.toggle('active', item.dataset.view === view);
		});

		views.forEach(section => {
			section.hidden = section.id !== `view-${view}`;
			if (!section.hidden) section.scrollTop = 0;
		});

		updateHeaderContext();

		if (view === 'mapa') {
			initMapa().then(() => {
				if (mapa) mapa.invalidateSize();
			});
		} else if (view === 'proximos') {
			renderProximosView();
		} else if (view === 'itinerario') {
			ensureItinerarioPopulated();
		}

		if (pushHistory) {
			const url = new URL(window.location.href);
			if (view === DEFAULT_VIEW) {
				url.searchParams.delete('view');
			} else {
				url.searchParams.set('view', view);
			}
			window.history.pushState({ view }, '', url.toString());
		}

		if (window.innerWidth < 900) {
			toggleSidebar(false);
		}
	}

	menuItems.forEach(item => {
		item.addEventListener('click', () => switchView(item.dataset.view, true));
		item.addEventListener('keydown', (e) => {
			if (e.key === 'Enter' || e.key === ' ') {
				e.preventDefault();
				item.click();
			}
		});
	});

	window.addEventListener('popstate', (e) => {
		if (sidebar && sidebar.classList.contains('open')) {
			toggleSidebar(false);
			return;
		}
		const viewFromState = e.state?.view || new URLSearchParams(window.location.search).get('view') || DEFAULT_VIEW;
		switchView(viewFromState, false);
	});

	// ============================================================
	// MAPA INTERATIVO (TELA PRINCIPAL)
	// ============================================================
	let mapa = null;
	let mapaRoutesLayer = null;
	let mapaRouteStopsLayer = null;
	let mapaAllStopsLayer = null;
	let mapaUserLayer = null;
	let mapaAntPath = null;
	let mapaInitialized = false;
	let mapaInitPromise = null;

	const CAMPUS_CENTER = [-19.8690, -43.9664];
	const CAMPUS_BOUNDS = [
		[-19.892, -43.992],
		[-19.845, -43.940]
	];

	function isLeafletReady() {
		return typeof L !== 'undefined' && typeof L.map === 'function';
	}

	function initMapa() {
		if (mapaInitialized) return Promise.resolve();
		if (mapaInitPromise) return mapaInitPromise;

		mapaInitPromise = new Promise((resolve, reject) => {
			const container = document.getElementById('pwa-mapa');
			if (!container) return reject(new Error('Container #pwa-mapa não encontrado'));

			const boot = () => {
				mapa = L.map(container, {
					center: CAMPUS_CENTER,
					zoom: 15,
					minZoom: 13,
					maxZoom: 19,
					maxBounds: L.latLngBounds(CAMPUS_BOUNDS[0], CAMPUS_BOUNDS[1]),
					maxBoundsViscosity: 0.75,
					zoomControl: false,
					scrollWheelZoom: true,
					tap: true
				});

				L.control.zoom({ position: 'bottomright' }).addTo(mapa);

				// Suporte a tiles locais offline com fallback para OSM (Melhoria #5)
				const localTileUrl = window.internoPwaConfig?.pluginUrl + 'public/pwa/tiles/{z}/{x}/{y}.png';
				const osmTileUrl = 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
				
				// Tentar tiles locais primeiro, fallback para OSM
				const tileLayer = L.tileLayer(localTileUrl, {
					maxZoom: 19,
					attribution: '&copy; Interno UFMG | Tiles locais',
					errorTileUrl: osmTileUrl // Fallback automático
				}).addTo(mapa);
				
				// Se tiles locais falharem, usar OSM
				tileLayer.on('tileerror', function(e) {
					if (!this._fallbackApplied) {
						this._fallbackApplied = true;
						console.warn('[PWA] Tiles locais indisponíveis, usando OSM');
						this.setUrl(osmTileUrl);
						this.options.attribution = '&copy; OpenStreetMap | Interno UFMG (fallback)';
					}
				});

				mapaAllStopsLayer = L.layerGroup().addTo(mapa);
				mapaRoutesLayer = L.layerGroup().addTo(mapa);
				mapaRouteStopsLayer = L.layerGroup().addTo(mapa);
				mapaUserLayer = L.layerGroup().addTo(mapa);

				renderAllCampusStopsLayer();
				renderMapToolbar();
				renderMapOverviewSheet();

				setTimeout(() => {
					mapa.invalidateSize();
					mapaInitialized = true;
					resolve();
				}, 100);
			};

			if (isLeafletReady()) {
				boot();
			} else {
				let attempts = 0;
				const timer = setInterval(() => {
					attempts++;
					if (isLeafletReady()) {
						clearInterval(timer);
						boot();
					} else if (attempts > 50) {
						clearInterval(timer);
						reject(new Error('Leaflet timeout'));
					}
				}, 100);
			}
		});

		return mapaInitPromise;
	}

	// Renderiza todas as paradas do campus como pontos clicáveis
	function renderAllCampusStopsLayer() {
		if (!mapaAllStopsLayer) return;
		mapaAllStopsLayer.clearLayers();
		if (!state.showAllStops) return;

		allStops.forEach(stop => {
			const marker = L.circleMarker([stop.lat, stop.lng], {
				radius: 5,
				fillColor: '#475569',
				color: '#ffffff',
				weight: 1.5,
				opacity: 0.9,
				fillOpacity: 0.85
			}).addTo(mapaAllStopsLayer);

			marker.bindTooltip(stop.nome, { direction: 'top', offset: [0, -6] });
			marker.on('click', () => {
				state.selectedStopKey = stop.key;
				mapa.setView([stop.lat, stop.lng], Math.max(mapa.getZoom(), 17), { animate: true });
				renderStopDetailSheet(stop);
			});
		});
	}

	// Barra de seleção rápida de linhas no topo do mapa
	function renderMapToolbar() {
		const pillsContainer = document.getElementById('pwa-map-line-pills');
		const subContainer = document.getElementById('pwa-map-variant-pills');
		if (!pillsContainer) return;

		const diaAtual = state.activeDia || getCurrentDiaCategoria();
		const linhasAtivas = (payload.linhas || []).filter(l => l.categorias?.includes(diaAtual));
		const hasFavLines = favoritesLines.length > 0;
		const hasFavStops = favoritesStops.length > 0;

		let html = `
			<button type="button" class="pwa-map-pill ${!state.activeLineId ? 'active' : ''}" data-action="clear-route">
				Campus
			</button>
		`;

		// Filtro de favoritos (aparece se houver favoritos)
		if (hasFavLines || hasFavStops) {
			html += `
				<button type="button" class="pwa-map-pill pwa-map-pill-fav" data-action="filter-favorites" title="Filtrar favoritos">
					⭐ Favoritos
				</button>
			`;
		}

		linhasAtivas.forEach(linha => {
			const isActive = String(state.activeLineId) === String(linha.id);
			const isFav = isFavoriteLine(linha.id);
			const cor = linha.cor || '#003366';
			html += `
				<button type="button" 
					class="pwa-map-pill ${isActive ? 'active' : ''} ${isFav ? 'fav' : ''}" 
					data-line-id="${escapeHtml(linha.id)}"
					style="--pill-cor: ${escapeHtml(cor)}"
				>
					<span class="pwa-map-pill-dot" style="background:${escapeHtml(cor)}"></span>
					${escapeHtml(linha.numero)}
					${isFav ? '<span class="pwa-pill-star">★</span>' : ''}
				</button>
			`;
		});

		pillsContainer.innerHTML = html;

		pillsContainer.querySelectorAll('.pwa-map-pill').forEach(btn => {
			btn.addEventListener('click', () => {
				if (btn.dataset.action === 'clear-route') {
					clearActiveRouteOnMap();
				} else if (btn.dataset.action === 'filter-favorites') {
					// Toggle filtro de favoritos
					const isActive = btn.classList.toggle('active');
					pillsContainer.querySelectorAll('.pwa-map-pill[data-line-id]').forEach(pill => {
						const lineId = pill.dataset.lineId;
						const isFav = isFavoriteLine(lineId);
						pill.style.display = isActive && !isFav ? 'none' : '';
					});
				} else {
					const lineId = btn.dataset.lineId;
					const rotaId = getDefaultRotaForDia(lineId, diaAtual);
					if (rotaId) selectRota(lineId, rotaId, diaAtual, false);
				}
			});
		});

		// Sub-pills para variantes da linha selecionada
		if (subContainer) {
			if (state.activeLineId) {
				const variantes = getVariantesPorDia(state.activeLineId, diaAtual);
				if (variantes.length > 1) {
					subContainer.hidden = false;
					subContainer.innerHTML = variantes.map(v => `
						<button type="button" 
							class="pwa-map-subpill ${String(v.idRota) === String(state.activeRotaId) ? 'active' : ''}"
							data-rota-id="${escapeHtml(v.idRota)}"
						>
							${escapeHtml(v.badge)}
						</button>
					`).join('');

					subContainer.querySelectorAll('.pwa-map-subpill').forEach(sbtn => {
						sbtn.addEventListener('click', () => {
							selectRota(state.activeLineId, sbtn.dataset.rotaId, diaAtual, false);
						});
					});
				} else {
					subContainer.hidden = true;
					subContainer.innerHTML = '';
				}
			} else {
				subContainer.hidden = true;
				subContainer.innerHTML = '';
			}
		}
	}

	function clearActiveRouteOnMap() {
		state.activeLineId = null;
		state.activeRotaId = null;
		state.selectedStopKey = null;

		if (mapaRoutesLayer) mapaRoutesLayer.clearLayers();
		if (mapaRouteStopsLayer) mapaRouteStopsLayer.clearLayers();
		mapaAntPath = null;

		renderMapToolbar();
		updateHeaderContext();
		renderMapOverviewSheet();

		if (mapa) {
			mapa.flyTo(CAMPUS_CENTER, 15, { duration: 0.6 });
		}
	}

	// Desenhar rota e suas paradas numeradas no mapa
	function drawRotaOnMap(linha, rota) {
		if (!mapa || !rota) return;

		mapaRoutesLayer.clearLayers();
		mapaRouteStopsLayer.clearLayers();
		mapaAntPath = null;

		const cor = linha?.cor || '#003366';

		if (rota.coordenadas && rota.coordenadas.length > 1) {
			const latlngs = rota.coordenadas.map(c => [c[0], c[1]]);

			L.polyline(latlngs, {
				color: '#ffffff',
				weight: 7,
				opacity: 0.9,
				lineCap: 'round',
				lineJoin: 'round'
			}).addTo(mapaRoutesLayer);

			L.polyline(latlngs, {
				color: cor,
				weight: 4.5,
				opacity: 0.95,
				lineCap: 'round',
				lineJoin: 'round'
			}).addTo(mapaRoutesLayer);

			if (typeof L.Polyline.AntPath !== 'undefined') {
				mapaAntPath = new L.Polyline.AntPath(latlngs, {
					color: cor,
					weight: 4,
					opacity: 0.85,
					delay: 900,
					dashArray: [10, 22],
					pulseColor: '#ffffff'
				}).addTo(mapaRoutesLayer);
			}

			const routeBounds = L.latLngBounds(latlngs);
			mapa.fitBounds(routeBounds, { padding: [50, 110], maxZoom: 17 });
		}

		if (rota.itinerario && rota.itinerario.length > 0) {
			rota.itinerario.forEach((parada, index) => {
				if (!parada.lat || !parada.lng) return;
				const isFirst = index === 0;
				const isLast = index === rota.itinerario.length - 1;
				const markerColor = isFirst ? '#10b981' : isLast ? '#ef4444' : cor;

				const marker = L.circleMarker([parada.lat, parada.lng], {
					radius: isFirst || isLast ? 9 : 6.5,
					fillColor: markerColor,
					color: '#ffffff',
					weight: 2,
					opacity: 1,
					fillOpacity: 1
				}).addTo(mapaRouteStopsLayer);

				const tempoStr = parada.tempo !== undefined ? ` • +${parada.tempo} min` : '';
				marker.bindPopup(`
					<div class="pwa-popup-box">
						<span class="pwa-popup-step" style="background:${cor}">Parada ${index + 1}/${rota.itinerario.length}</span>
						<strong>${escapeHtml(parada.nome)}</strong>
						<small>${isFirst ? 'Ponto Inicial' : isLast ? 'Ponto Final' : 'Parada Regular'}${tempoStr}</small>
					</div>
				`, { className: 'pwa-popup' });

				marker.on('click', () => {
					marker.openPopup();
					window.dispatchEvent(new CustomEvent('pwa:stop-selected', {
						detail: { index, lat: parada.lat, lng: parada.lng }
					}));
				});
			});
		}
	}

	// Bottom Sheet: Visão geral do campus (quando nenhuma linha está filtrada)
	function renderMapOverviewSheet() {
		const sheet = document.getElementById('pwa-map-sheet');
		if (!sheet) return;

		const diaAtual = getCurrentDiaCategoria();
		const partidas = collectProximasPartidas(diaAtual);
		const proxima = partidas[0];

		sheet.innerHTML = `
			<div class="pwa-sheet-content">
				<div class="pwa-sheet-row">
					<div>
						<span class="pwa-sheet-kicker">${getDiaLabel(diaAtual)} • ${allStops.length} paradas mapeadas</span>
						<h3 class="pwa-sheet-title">
							${proxima
								? `Próximo: <span style="color:${escapeHtml(proxima.linhaCor)}">${escapeHtml(proxima.linhaNumero)}</span> às ${escapeHtml(proxima.hora)} (${escapeHtml(proxima.tempoFormatado)})`
								: 'Selecione uma linha acima ou toque em uma parada'}
						</h3>
					</div>
					<button type="button" class="pwa-sheet-cta" id="pwa-sheet-ver-proximos">
						Ver todos
					</button>
				</div>
			</div>
		`;

		document.getElementById('pwa-sheet-ver-proximos')?.addEventListener('click', () => {
			switchView('proximos', true);
		});
	}

	// Bottom Sheet: Resumo da rota ativa no mapa
	function renderRouteSummarySheet(linha, rota, dia) {
		const sheet = document.getElementById('pwa-map-sheet');
		if (!sheet) return;

		const cor = linha.cor || '#003366';
		const proxima = getNextDepartureForRota(rota);
		const totalParadas = (rota.itinerario || []).length;
		const ultimaParada = totalParadas ? rota.itinerario[totalParadas - 1] : null;
		const duracao = ultimaParada?.tempo ? `~${ultimaParada.tempo} min` : '';
		const isFavLine = isFavoriteLine(linha.id);

		sheet.innerHTML = `
			<div class="pwa-sheet-content" style="--linha-cor: ${escapeHtml(cor)}">
				<div class="pwa-sheet-row">
					<div class="pwa-sheet-line-badge" style="background:${escapeHtml(cor)}">${escapeHtml(linha.numero)}</div>
					<div class="pwa-sheet-info">
						<div class="pwa-sheet-title-wrap">
							<h3 class="pwa-sheet-title">${escapeHtml(linha.nome)}</h3>
							<span class="pwa-sheet-pill">${escapeHtml(rota.badge || 'Principal')}</span>
						</div>
						<p class="pwa-sheet-meta">
							${proxima ? `<strong>Próxima saída: ${escapeHtml(proxima.hora)} (${escapeHtml(proxima.texto)})</strong>` : 'Sem saídas hoje'}
							${totalParadas ? ` • ${totalParadas} paradas` : ''}
							${duracao ? ` • ${duracao}` : ''}
						</p>
					</div>
					<div class="pwa-sheet-actions">
						<button type="button" class="pwa-sheet-fav ${isFavLine ? 'active' : ''}" 
							id="pwa-sheet-fav-line" data-line-id="${escapeHtml(linha.id)}" 
							aria-label="${isFavLine ? 'Remover dos favoritos' : 'Adicionar aos favoritos'}"
							aria-pressed="${isFavLine}">
							${isFavLine ? '★' : '☆'}
						</button>
						<button type="button" class="pwa-sheet-cta" id="pwa-sheet-open-itin">
							Itinerário
						</button>
					</div>
				</div>
			</div>
		`;

		document.getElementById('pwa-sheet-open-itin')?.addEventListener('click', () => {
			renderItinerarioView(linha.id, rota.idRota || state.activeRotaId, dia);
			switchView('itinerario', true);
		});

		document.getElementById('pwa-sheet-fav-line')?.addEventListener('click', (e) => {
			e.stopPropagation();
			toggleFavoriteLine(linha.id);
			renderRouteSummarySheet(linha, rota, dia);
		});
	}

	// Bottom Sheet: Detalhe de uma parada clicada no mapa
	function renderStopDetailSheet(stop) {
		const sheet = document.getElementById('pwa-map-sheet');
		if (!sheet || !stop) return;

		const diaAtual = getCurrentDiaCategoria();
		const linhasAtendidas = Array.from(stop.linhas.values());
		const isFavStop = isFavoriteStop(stop.key);

		const badgesHtml = linhasAtendidas.map(l => {
			const linhaObj = getLine(l.lineId);
			const operaHoje = linhaObj?.categorias?.includes(diaAtual);
			
			// Calcular próximos horários de passagem nesta parada
			const proximosHorarios = getNextArrivalsAtStop(l, diaAtual);
			const horariosHtml = proximosHorarios.length > 0 
				? `<div class="pwa-stop-next-arrivals">${proximosHorarios.slice(0, 3).map(h => {
					const cls = h.includes('Partindo') ? 'pwa-arrival-time departing' : (h.includes('min') && parseInt(h) <= 5 ? 'pwa-arrival-time urgent' : 'pwa-arrival-time');
					return `<span class="${cls}">${escapeHtml(h)}</span>`;
				}).join('')}${proximosHorarios.length > 3 ? `<span class="pwa-arrival-more">+${proximosHorarios.length - 3} mais</span>` : ''}</div>`
				: '<div class="pwa-stop-next-arrivals"><span class="pwa-arrival-none">Sem horários hoje</span></div>';

			return `
				<button type="button" class="pwa-stop-line-chip ${operaHoje ? '' : 'inactive'}"
					data-line-id="${escapeHtml(l.lineId)}"
					data-rota-id="${escapeHtml(l.rotaId)}"
					style="--chip-cor: ${escapeHtml(l.cor)}"
				>
					<span class="pwa-stop-line-num" style="background:${escapeHtml(l.cor)}">${escapeHtml(l.numero)}</span>
					<span>${escapeHtml(l.nome)}</span>
					${l.tempoOffset > 0 ? `<small>+${l.tempoOffset}m</small>` : ''}
					${horariosHtml}
				</button>
			`;
		}).join('');

		sheet.innerHTML = `
			<div class="pwa-sheet-content">
				<div class="pwa-sheet-row">
					<div>
						<span class="pwa-sheet-kicker">Parada do Campus • ${linhasAtendidas.length} linha(s)</span>
						<h3 class="pwa-sheet-title">${escapeHtml(stop.nome)}</h3>
					</div>
					<div class="pwa-sheet-actions">
						<button type="button" class="pwa-sheet-fav ${isFavStop ? 'active' : ''}" 
							id="pwa-sheet-fav-stop" data-stop-key="${escapeHtml(stop.key)}" 
							aria-label="${isFavStop ? 'Remover dos favoritos' : 'Adicionar aos favoritos'}"
							aria-pressed="${isFavStop}">
							${isFavStop ? '★' : '☆'}
						</button>
						<button type="button" class="pwa-sheet-close" id="pwa-sheet-close-stop" aria-label="Fechar detalhes da parada">✕</button>
					</div>
				</div>
				<div class="pwa-stop-lines-wrap">
					${badgesHtml || '<span class="pwa-sheet-meta">Nenhuma linha associada.</span>'}
				</div>
			</div>
		`;

		document.getElementById('pwa-sheet-close-stop')?.addEventListener('click', () => {
			state.selectedStopKey = null;
			if (state.activeLineId && state.activeRotaId) {
				const l = getLine(state.activeLineId);
				const r = getRota(state.activeLineId, state.activeRotaId);
				if (l && r) return renderRouteSummarySheet(l, r, state.activeDia || diaAtual);
			}
			renderMapOverviewSheet();
		});

		document.getElementById('pwa-sheet-fav-stop')?.addEventListener('click', (e) => {
			e.stopPropagation();
			toggleFavoriteStop(stop.key);
			renderStopDetailSheet(stop);
		});

		sheet.querySelectorAll('.pwa-stop-line-chip').forEach(btn => {
			btn.addEventListener('click', () => {
				const lineId = btn.dataset.lineId;
				const defaultRota = getDefaultRotaForDia(lineId, diaAtual) || btn.dataset.rotaId;
				selectRota(lineId, defaultRota, diaAtual, false);
			});
		});
	}

	// Calcula próximos horários de passagem em uma parada específica
	function getNextArrivalsAtStop(lineInfo, dia) {
		const linha = getLine(lineInfo.lineId);
		if (!linha) return [];
		
		const rotasDia = linha.rotas_por_dia?.[dia] || [];
		if (rotasDia.length === 0) return [];
		
		const agora = new Date();
		const chegadas = [];
		
		rotasDia.forEach(rotaId => {
			const rota = linha.rotas[rotaId];
			if (!rota || !rota.horarios || rota.horarios.length === 0) return;
			
			const tempoOffset = lineInfo.tempoOffset || 0;
			
			rota.horarios.forEach(horaStr => {
				const [h, m] = horaStr.split(':').map(Number);
				const saida = new Date(agora);
				saida.setHours(h, m, 0, 0);
				
				// Se já passou hoje, considerar amanhã
				if (saida <= agora) {
					saida.setDate(saida.getDate() + 1);
				}
				
				// Adicionar offset da parada
				const chegada = new Date(saida.getTime() + tempoOffset * 60000);
				
				// Só mostrar próximas 24h
				const diffMin = Math.floor((chegada - agora) / 60000);
				if (diffMin <= 1440) {
					chegadas.push({
						hora: chegada,
						diffMin,
						texto: formatTimeUntil(diffMin),
						horaOriginal: horaStr,
						rotaBadge: rota.badge || 'Principal'
					});
				}
			});
		});
		
		// Ordenar por tempo de chegada
		chegadas.sort((a, b) => a.diffMin - b.diffMin);
		
		// Retornar apenas os textos formatados (próximos 5)
		return chegadas.slice(0, 5).map(c => c.texto);
	}

	// ============================================================
	// PLANEJADOR ORIGEM → DESTINO (Melhoria #2)
	// ============================================================
	function findLinesBetweenStops(origemKey, destinoKey, dia) {
		const origem = allStops.find(s => s.key === origemKey);
		const destino = allStops.find(s => s.key === destinoKey);
		if (!origem || !destino) return [];

		const linhasComuns = [];
		
		// Encontrar linhas que atendem ambas as paradas
		origem.linhas.forEach((infoOrigem, lineId) => {
			if (!destino.linhas.has(lineId)) return;
			
			const infoDestino = destino.linhas.get(lineId);
			
			// Verificar se a ordem está correta (origem antes do destino)
			if (infoOrigem.ordem >= infoDestino.ordem) return;
			
			const linha = getLine(lineId);
			if (!linha || !linha.categorias?.includes(dia)) return;
			
			// Verificar se a rota do dia atende ambas as paradas na ordem
			const rotasDia = linha.rotas_por_dia?.[dia] || [];
			let rotaValida = null;
			
			for (const rotaId of rotasDia) {
				const rota = linha.rotas[rotaId];
				if (!rota || rota.combinada) continue;
				
				const idxOrigem = rota.itinerario?.findIndex(p => 
					Math.abs(parseFloat(p.lat) - origem.lat) < 0.0001 && 
					Math.abs(parseFloat(p.lng) - origem.lng) < 0.0001
				);
				const idxDestino = rota.itinerario?.findIndex(p => 
					Math.abs(parseFloat(p.lat) - destino.lat) < 0.0001 && 
					Math.abs(parseFloat(p.lng) - destino.lng) < 0.0001
				);
				
				if (idxOrigem !== undefined && idxDestino !== undefined && idxOrigem < idxDestino) {
					rotaValida = rota;
					break;
				}
			}
			
			if (!rotaValida) return;
			
			// Calcular próximo horário de saída na origem
			const tempoOffsetOrigem = infoOrigem.tempoOffset || 0;
			const proxima = getNextDepartureForRotaWithOffset(rotaValida, tempoOffsetOrigem);
			
			linhasComuns.push({
				lineId: linha.id,
				numero: linha.numero,
				nome: linha.nome,
				cor: linha.cor || '#003366',
				rotaId: rotaValida.idRota,
				rotaBadge: rotaValida.badge || 'Principal',
				origemNome: origem.nome,
				destinoNome: destino.nome,
				tempoOffsetOrigem,
				tempoOffsetDestino: infoDestino.tempoOffset || 0,
				tempoViagem: (infoDestino.tempoOffset || 0) - (infoOrigem.tempoOffset || 0),
				proximaPartida: proxima
			});
		});
		
		// Ordenar por próxima partida
		linhasComuns.sort((a, b) => {
			const aMin = a.proximaPartida?.minutos ?? 9999;
			const bMin = b.proximaPartida?.minutos ?? 9999;
			return aMin - bMin;
		});
		
		return linhasComuns;
	}

	// Versão de getNextDepartureForRota que aceita offset
	function getNextDepartureForRotaWithOffset(rota, offsetMin = 0) {
		if (!rota || !Array.isArray(rota.horarios) || rota.horarios.length === 0) return null;
		const agora = new Date();
		let best = null;
		rota.horarios.forEach(hora => {
			const [h, m] = hora.split(':').map(Number);
			const saida = new Date(agora);
			saida.setHours(h, m, 0, 0);
			if (saida <= agora) saida.setDate(saida.getDate() + 1);
			const chegada = new Date(saida.getTime() + offsetMin * 60000);
			const mins = Math.floor((chegada - agora) / 60000);
			if (mins <= 1440 && (best === null || mins < best.minutos)) {
				best = { hora, minutos: mins, texto: formatTimeUntil(mins) };
			}
		});
		return best;
	}

	// Renderiza modal do planejador
	function renderRoutePlannerModal() {
		const diaAtual = getCurrentDiaCategoria();
		
		// Criar opções de paradas ordenadas por nome
		const stopsOptions = allStops
			.filter(s => s.linhas.size > 0)
			.sort((a, b) => a.nome.localeCompare(b.nome))
			.map(s => `<option value="${escapeHtml(s.key)}">${escapeHtml(s.nome)}</option>`)
			.join('');

		const modal = document.createElement('div');
		modal.className = 'pwa-modal-overlay pwa-planner-modal';
		modal.innerHTML = `
			<div class="pwa-card pwa-planner-card">
				<div class="pwa-planner-header">
					<h3>🗺️ Planejar Trajeto</h3>
					<button type="button" class="pwa-planner-close" aria-label="Fechar">✕</button>
				</div>
				<div class="pwa-planner-body">
					<div class="pwa-planner-field">
						<label for="pwa-planner-origem">📍 Origem</label>
						<select id="pwa-planner-origem" required>
							<option value="">Selecione a parada de origem</option>
							${stopsOptions}
						</select>
					</div>
					<div class="pwa-planner-field">
						<label for="pwa-planner-destino">🎯 Destino</label>
						<select id="pwa-planner-destino" required disabled>
							<option value="">Primeiro selecione a origem</option>
						</select>
					</div>
					<div class="pwa-planner-field">
						<label>📅 Dia de operação</label>
						<select id="pwa-planner-dia">
							${['dias_uteis', 'sabados', 'ferias_recesso', 'domingos'].map(cat => 
								`<option value="${cat}" ${cat === diaAtual ? 'selected' : ''}>${escapeHtml(getDiaLabel(cat))}</option>`
							).join('')}
						</select>
					</div>
					<button type="button" id="pwa-planner-search" class="pwa-btn pwa-btn-primary" disabled>
						Buscar linhas
					</button>
				</div>
				<div class="pwa-planner-results" id="pwa-planner-results" hidden>
					<h4>Linhas que conectam o trajeto</h4>
					<div class="pwa-planner-list" id="pwa-planner-list"></div>
				</div>
			</div>
		`;
		document.body.appendChild(modal);

		const origemSelect = modal.querySelector('#pwa-planner-origem');
		const destinoSelect = modal.querySelector('#pwa-planner-destino');
		const diaSelect = modal.querySelector('#pwa-planner-dia');
		const searchBtn = modal.querySelector('#pwa-planner-search');
		const resultsDiv = modal.querySelector('#pwa-planner-results');
		const listDiv = modal.querySelector('#pwa-planner-list');
		const closeBtn = modal.querySelector('.pwa-planner-close');

		// Atualizar destinos quando origem muda
		origemSelect.addEventListener('change', () => {
			const origemKey = origemSelect.value;
			destinoSelect.innerHTML = '<option value="">Selecione o destino</option>';
			destinoSelect.disabled = !origemKey;
			searchBtn.disabled = true;
			resultsDiv.hidden = true;
			
			if (!origemKey) return;
			
			const origem = allStops.find(s => s.key === origemKey);
			if (!origem) return;
			
			// Filtrar destinos que estão após a origem em alguma linha comum
			const destinosValidos = new Set();
			origem.linhas.forEach((infoOrigem, lineId) => {
				// Encontrar paradas que compartilham a mesma linha e estão após a origem
				allStops.forEach(s => {
					if (s.key === origemKey) return;
					if (!s.linhas.has(lineId)) return;
					const infoDestino = s.linhas.get(lineId);
					if (infoOrigem.ordem < infoDestino.ordem) {
						destinosValidos.add(s.key);
					}
				});
			});
			
			// Mostrar apenas destinos válidos
			destinosValidos.forEach(key => {
				const s = allStops.find(stop => stop.key === key);
				if (s) {
					const opt = document.createElement('option');
					opt.value = s.key;
					opt.textContent = s.nome;
					destinoSelect.appendChild(opt);
				}
			});
		});

		destinoSelect.addEventListener('change', () => {
			searchBtn.disabled = !destinoSelect.value;
		});

		diaSelect.addEventListener('change', () => {
			if (origemSelect.value && destinoSelect.value) searchBtn.disabled = false;
		});

		searchBtn.addEventListener('click', () => {
			const origemKey = origemSelect.value;
			const destinoKey = destinoSelect.value;
			const dia = diaSelect.value;
			
			const resultados = findLinesBetweenStops(origemKey, destinoKey, dia);
			
			if (resultados.length === 0) {
				listDiv.innerHTML = '<p class="pwa-planner-empty">Nenhuma linha conecta essas paradas na ordem correta para o dia selecionado.</p>';
			} else {
				listDiv.innerHTML = resultados.map(r => `
					<div class="pwa-planner-item" style="--linha-cor: ${escapeHtml(r.cor)}">
						<div class="pwa-planner-item-header">
							<span class="pwa-planner-line-num" style="background:${escapeHtml(r.cor)}">${escapeHtml(r.numero)}</span>
							<span class="pwa-planner-line-name">${escapeHtml(r.nome)}</span>
							<span class="pwa-planner-badge">${escapeHtml(r.rotaBadge)}</span>
						</div>
						<div class="pwa-planner-item-meta">
							<span>⏱️ Viagem: ~${r.tempoViagem} min</span>
							<span>${r.proximaPartida ? `🚌 Próxima: ${escapeHtml(r.proximaPartida.hora)} (${escapeHtml(r.proximaPartida.texto)})` : 'Sem saídas hoje'}</span>
						</div>
						<button type="button" class="pwa-btn pwa-btn-sm pwa-btn-map" 
							data-line-id="${escapeHtml(r.lineId)}" data-rota-id="${escapeHtml(r.rotaId)}"
							data-action="select-route">
							Ver no mapa
						</button>
					</div>
				`).join('');
				
				listDiv.querySelectorAll('[data-action="select-route"]').forEach(btn => {
					btn.addEventListener('click', () => {
						selectRota(btn.dataset.lineId, btn.dataset.rotaId, dia, true);
						closeModal();
					});
				});
			}
			resultsDiv.hidden = false;
		});

		function closeModal() {
			modal.remove();
		}

		closeBtn.addEventListener('click', closeModal);
		modal.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });
		document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeModal(); });
	}

	// Botões flutuantes do mapa (Geolocalização, Todas as Paradas, Centralizar)
	document.getElementById('pwa-btn-locate')?.addEventListener('click', () => {
		if (!('geolocation' in navigator)) {
			alert('Geolocalização não suportada neste navegador.');
			return;
		}
		const btn = document.getElementById('pwa-btn-locate');
		btn.classList.add('loading');

		navigator.geolocation.getCurrentPosition(
			(pos) => {
				btn.classList.remove('loading');
				const { latitude, longitude } = pos.coords;
				state.userLocation = { lat: latitude, lng: longitude };

				if (mapa && mapaUserLayer) {
					mapaUserLayer.clearLayers();
					L.circleMarker([latitude, longitude], {
						radius: 8,
						fillColor: '#2563eb',
						color: '#ffffff',
						weight: 3,
						fillOpacity: 1
					})
						.addTo(mapaUserLayer)
						.bindPopup('<strong>Você está aqui</strong>')
						.openPopup();
				}

				// Encontrar parada mais próxima
				let nearest = null;
				let minDist = Infinity;
				allStops.forEach(s => {
					const d = getDistanceMeters(latitude, longitude, s.lat, s.lng);
					if (d < minDist) {
						minDist = d;
						nearest = s;
					}
				});

				if (nearest && mapa) {
					const bounds = L.latLngBounds([
						[latitude, longitude],
						[nearest.lat, nearest.lng]
					]);
					mapa.fitBounds(bounds, { padding: [70, 120], maxZoom: 17 });
					const distStr = minDist < 1000 ? `${Math.round(minDist)} m` : `${(minDist / 1000).toFixed(1)} km`;
					const walkMins = Math.max(1, Math.round(minDist / 80));
					renderStopDetailSheet({
						...nearest,
						nome: `${nearest.nome} (${distStr} • ~${walkMins} min a pé)`
					});
				}
			},
			() => {
				btn.classList.remove('loading');
				alert('Não foi possível obter sua localização. Verifique as permissões de GPS.');
			},
			{ enableHighAccuracy: true, timeout: 8000 }
		);
	});

	document.getElementById('pwa-btn-all-stops')?.addEventListener('click', (e) => {
		state.showAllStops = !state.showAllStops;
		const btn = e.currentTarget;
		btn.classList.toggle('active', state.showAllStops);
		btn.setAttribute('aria-pressed', String(state.showAllStops));
		renderAllCampusStopsLayer();
	});

	document.getElementById('pwa-btn-reset-bounds')?.addEventListener('click', () => {
		if (mapa) mapa.flyTo(CAMPUS_CENTER, 15, { duration: 0.6 });
	});

	document.getElementById('pwa-btn-planner')?.addEventListener('click', () => {
		renderRoutePlannerModal();
	});

	// ============================================================
	// SELEÇÃO UNIFICADA DE LINHA E ROTA
	// ============================================================
	function selectLine(lineId, dia) {
		const rotaId = getDefaultRotaForDia(lineId, dia);
		if (rotaId) {
			selectRota(lineId, rotaId, dia, true);
		}
	}

	function selectRota(lineId, rotaId, dia, shouldSwitchToMap = true) {
		const linha = getLine(lineId);
		const rota = getRota(lineId, rotaId);
		if (!linha || !rota) return;

		state.activeLineId = lineId;
		state.activeRotaId = rotaId;
		state.activeDia = dia;

		if (shouldSwitchToMap && state.currentView !== 'mapa') {
			switchView('mapa', true);
		} else {
			updateHeaderContext();
		}

		renderMapToolbar();
		renderRouteSummarySheet(linha, rota, dia);

		initMapa().then(() => {
			setTimeout(() => drawRotaOnMap(linha, rota), 80);
		});
	}

	window.highlightStopOnMap = function (index, lat, lng) {
		if (!mapa || !mapaRouteStopsLayer) return;
		mapaRouteStopsLayer.eachLayer(layer => {
			if (
				layer.getLatLng &&
				Math.abs(layer.getLatLng().lat - lat) < 0.0001 &&
				Math.abs(layer.getLatLng().lng - lng) < 0.0001
			) {
				layer.openPopup();
				mapa.setView([lat, lng], 18, { animate: true });
			}
		});
	};

	// ============================================================
	// VIEW DE LINHAS E HORÁRIOS
	// ============================================================
	function renderLinhasView(categoriaSelecionada) {
		const container = document.getElementById('pwa-linhas');
		if (!container || !payload.linhas) return;

		const diaAtivo = categoriaSelecionada || getCurrentDiaCategoria();
		const categorias = ['dias_uteis', 'sabados', 'ferias_recesso', 'domingos'];

		let html = `
			<div class="pwa-linhas-header">
				<div class="pwa-categoria-selector" role="group" aria-label="Categoria de operação">
					${categorias.map(cat => {
						const hasLines = payload.linhas.some(l => l.categorias?.includes(cat));
						return `<button type="button"
							class="pwa-categoria-btn ${cat === diaAtivo ? 'active' : ''}"
							data-categoria="${cat}"
							${!hasLines ? 'disabled aria-disabled="true"' : ''}
							aria-pressed="${cat === diaAtivo}"
						>${escapeHtml(getDiaLabel(cat))}</button>`;
					}).join('')}
				</div>
			</div>
			<div class="pwa-linhas-list" id="pwa-linhas-list">
		`;

		const linhasFiltradas = payload.linhas.filter(l => l.categorias?.includes(diaAtivo));

		if (linhasFiltradas.length === 0) {
			html += `<div class="pwa-card"><p class="pwa-placeholder">Nenhuma linha opera nesta categoria.</p></div>`;
		} else {
			linhasFiltradas.forEach(linha => {
				const cor = linha.cor || '#003366';
				const variantes = getVariantesPorDia(linha.id, diaAtivo);
				const defaultRotaId = getDefaultRotaForDia(linha.id, diaAtivo);
				const rotaPrincipal = defaultRotaId ? getRota(linha.id, defaultRotaId) : null;
				const proxima = diaAtivo === getCurrentDiaCategoria() ? getNextDepartureForRota(rotaPrincipal) : null;

				html += `
					<article class="pwa-linha-card ${isFavoriteLine(linha.id) ? 'fav' : ''}" style="--linha-cor: ${escapeHtml(cor)}">
						<div class="pwa-linha-header">
							<span class="pwa-linha-numero" style="background:${escapeHtml(cor)}">${escapeHtml(linha.numero)}</span>
							<div class="pwa-linha-info">
								<h3 class="pwa-linha-nome">${escapeHtml(linha.nome)}</h3>
								<span class="pwa-linha-variantes">
									${proxima ? `Próxima: ${escapeHtml(proxima.hora)} (${escapeHtml(proxima.texto)})` : `${(rotaPrincipal?.horarios || []).length} horários programados`}
								</span>
							</div>
							<div class="pwa-linha-card-actions">
								<button type="button" class="pwa-btn-sm pwa-btn-map" data-action="map" data-line-id="${escapeHtml(linha.id)}" data-rota-id="${escapeHtml(defaultRotaId)}" title="Ver trajeto no mapa">
									🗺️ Mapa
								</button>
								<button type="button" class="pwa-btn-sm pwa-btn-hours" data-action="hours" data-line-id="${escapeHtml(linha.id)}" title="Ver grade completa de horários">
									🕒 Horários
								</button>
								<button type="button" class="pwa-btn-sm pwa-btn-fav ${isFavoriteLine(linha.id) ? 'active' : ''}" 
									data-action="fav-line" data-line-id="${escapeHtml(linha.id)}" 
									title="${isFavoriteLine(linha.id) ? 'Remover dos favoritos' : 'Adicionar aos favoritos'}"
									aria-pressed="${isFavoriteLine(linha.id)}">
									${isFavoriteLine(linha.id) ? '★' : '☆'}
								</button>
							</div>
						</div>
						${variantes.length > 1 ? `
							<div class="pwa-linha-variantes-list">
								${variantes.map(v => `
									<button type="button" class="pwa-variante-btn"
										data-line-id="${escapeHtml(linha.id)}"
										data-rota-id="${escapeHtml(v.idRota)}"
									>
										<span class="pwa-variante-badge">↳ ${escapeHtml(v.badge)}</span>
										<span class="pwa-variante-horarios">${v.horarios} saídas • Ver no mapa →</span>
									</button>
								`).join('')}
							</div>
						` : ''}
					</article>
				`;
			});
		}

		html += '</div>';
		container.innerHTML = html;

		container.querySelectorAll('.pwa-categoria-btn').forEach(btn => {
			btn.addEventListener('click', () => {
				if (!btn.disabled) renderLinhasView(btn.dataset.categoria);
			});
		});

		container.querySelectorAll('[data-action="map"]').forEach(btn => {
			btn.addEventListener('click', () => {
				selectRota(btn.dataset.lineId, btn.dataset.rotaId, diaAtivo, true);
			});
		});

		container.querySelectorAll('[data-action="hours"]').forEach(btn => {
			btn.addEventListener('click', () => {
				showAllHorarios(btn.dataset.lineId, diaAtivo);
			});
		});

		container.querySelectorAll('.pwa-variante-btn').forEach(btn => {
			btn.addEventListener('click', () => {
				selectRota(btn.dataset.lineId, btn.dataset.rotaId, diaAtivo, true);
			});
		});

		container.querySelectorAll('[data-action="fav-line"]').forEach(btn => {
			btn.addEventListener('click', (e) => {
				e.stopPropagation();
				const lineId = btn.dataset.lineId;
				toggleFavoriteLine(lineId);
				renderLinhasView(diaAtivo);
			});
		});
	}

	// ============================================================
	// PRÓXIMOS ÔNIBUS (COM RELÓGIO PRECISO)
	// ============================================================
	let proximosUpdateTimer = null;

	function collectProximasPartidas(diaCategoria) {
		const partidas = [];
		const now = new Date();
		if (!payload.linhas) return partidas;

		payload.linhas.forEach(linha => {
			if (!linha.categorias?.includes(diaCategoria)) return;
			const rotasDia = linha.rotas_por_dia?.[diaCategoria] || [];

			rotasDia.forEach(rotaId => {
				const rota = linha.rotas[rotaId];
				if (!rota || rota.combinada || !Array.isArray(rota.horarios)) return;

				rota.horarios.forEach(hora => {
					const minutos = minutesUntil(hora, now);
					if (minutos <= 1440) {
						partidas.push({
							linhaId: linha.id,
							linhaNumero: linha.numero,
							linhaNome: linha.nome,
							linhaCor: linha.cor || '#003366',
							rotaId,
							rotaNome: rota.nome,
							rotaBadge: rota.badge || 'Principal',
							hora,
							minutos,
							tempoFormatado: formatTimeUntil(minutos)
						});
					}
				});
			});
		});

		partidas.sort((a, b) => a.minutos - b.minutos);
		return partidas;
	}

	function groupPartidasByLinha(partidas) {
		const grupos = {};
		partidas.forEach(p => {
			if (!grupos[p.linhaId]) {
				grupos[p.linhaId] = {
					linhaId: p.linhaId,
					linhaNumero: p.linhaNumero,
					linhaNome: p.linhaNome,
					linhaCor: p.linhaCor,
					partidas: []
				};
			}
			grupos[p.linhaId].partidas.push(p);
		});
		return Object.values(grupos).sort((a, b) => (a.partidas[0]?.minutos ?? 9999) - (b.partidas[0]?.minutos ?? 9999));
	}

	function renderProximosView() {
		const container = document.getElementById('pwa-proximos');
		if (!container) return;

		const diaCategoria = getCurrentDiaCategoria();
		const partidas = collectProximasPartidas(diaCategoria);
		const grupos = groupPartidasByLinha(partidas);

		if (grupos.length === 0) {
			container.innerHTML = `
				<div class="pwa-card">
					<h3>Próximos Ônibus</h3>
					<div class="pwa-proximos-empty">
						<p>Nenhuma partida programada para ${escapeHtml(getDiaLabel(diaCategoria))}.</p>
					</div>
				</div>
			`;
			return;
		}

		const agoraStr = new Date().toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });

		let html = `
			<div class="pwa-proximos-header">
				<div class="pwa-proximos-dia">
					<span class="pwa-proximos-dia-label">${escapeHtml(getDiaLabel(diaCategoria))}</span>
					<span class="pwa-proximos-atualizado" id="pwa-proximos-atualizado">Atualizado às ${agoraStr}</span>
				</div>
			</div>
			<div class="pwa-proximos-list" id="pwa-proximos-list">
		`;

		grupos.forEach(grupo => {
			const proximas = grupo.partidas.slice(0, 3);
			html += `
				<article class="pwa-proximos-linha" style="--linha-cor: ${escapeHtml(grupo.linhaCor)}">
					<div class="pwa-proximos-linha-header">
						<span class="pwa-proximos-linha-numero" style="background:${escapeHtml(grupo.linhaCor)}">${escapeHtml(grupo.linhaNumero)}</span>
						<h4 class="pwa-proximos-linha-nome">${escapeHtml(grupo.linhaNome)}</h4>
						<button type="button" class="pwa-btn-sm pwa-btn-map"
							data-map-line="${escapeHtml(grupo.linhaId)}"
							data-map-rota="${escapeHtml(proximas[0]?.rotaId || '')}"
						>🗺️ Trajeto</button>
					</div>
					<div class="pwa-proximos-partidas">
			`;

			proximas.forEach((partida, index) => {
				const urgente = partida.minutos <= 5;
				html += `
					<div class="pwa-proximos-partida ${urgente ? 'urgente' : ''} ${index === 0 ? 'proxima' : ''}">
						<span class="pwa-proximos-hora">${escapeHtml(partida.hora)}</span>
						<span class="pwa-proximos-tempo ${urgente ? 'urgente piscando' : ''}" data-hora="${escapeHtml(partida.hora)}">
							${escapeHtml(partida.tempoFormatado)}
						</span>
						<span class="pwa-proximos-badge">${escapeHtml(partida.rotaBadge)}</span>
					</div>
				`;
			});

			if (grupo.partidas.length > 3) {
				html += `
					<button type="button" class="pwa-proximos-ver-mais"
						data-line-id="${escapeHtml(grupo.linhaId)}"
						data-dia="${escapeHtml(diaCategoria)}"
					>
						Ver grade completa (${grupo.partidas.length} horários)
					</button>
				`;
			}

			html += `</div></article>`;
		});

		html += `</div>`;
		container.innerHTML = html;

		container.querySelectorAll('[data-map-line]').forEach(btn => {
			btn.addEventListener('click', () => {
				selectRota(btn.dataset.mapLine, btn.dataset.mapRota, diaCategoria, true);
			});
		});

		container.querySelectorAll('.pwa-proximos-ver-mais').forEach(btn => {
			btn.addEventListener('click', () => showAllHorarios(btn.dataset.lineId, btn.dataset.dia));
		});
	}

	function startProximosClock() {
		if (proximosUpdateTimer) clearInterval(proximosUpdateTimer);
		proximosUpdateTimer = setInterval(() => {
			if (state.currentView === 'proximos') {
				renderProximosView();
			} else if (state.currentView === 'mapa' && state.activeLineId && state.activeRotaId) {
				const l = getLine(state.activeLineId);
				const r = getRota(state.activeLineId, state.activeRotaId);
				if (l && r) renderRouteSummarySheet(l, r, state.activeDia || getCurrentDiaCategoria());
			}
		}, 30000);
	}

	// ============================================================
	// ALERTAS DE APROXIMAÇÃO / LEMBRETE DE EMBARQUE (Melhoria #6)
	// ============================================================
	let notificationPermission = 'default';
	let scheduledNotifications = new Map(); // partidaId -> timeoutId

	async function requestNotificationPermission() {
		if (!('Notification' in window)) {
			console.warn('[PWA] Notification API nao suportada');
			return false;
		}
		
		if (Notification.permission === 'granted') {
			notificationPermission = 'granted';
			return true;
		}
		
		if (Notification.permission === 'denied') {
			notificationPermission = 'denied';
			return false;
		}
		
		const permission = await Notification.requestPermission();
		notificationPermission = permission;
		return permission === 'granted';
	}

	function scheduleDepartureNotification(partida) {
		if (notificationPermission !== 'granted') return;
		
		const partidaId = partida.linhaId + '-' + partida.rotaId + '-' + partida.hora;
		
		// Cancelar notificacao anterior se existir
		if (scheduledNotifications.has(partidaId)) {
			clearTimeout(scheduledNotifications.get(partidaId));
		}
		
		const minutos = partida.minutos;
		if (minutos <= 0 || minutos > 30) return; // So notificar ate 30 min antes
		
		// Notificar 5 minutos antes
		const notifyAt = (minutos - 5) * 60 * 1000;
		if (notifyAt <= 0) return; // Ja passou do tempo de notificar
		
		const timeoutId = setTimeout(() => {
			showDepartureNotification(partida);
			scheduledNotifications.delete(partidaId);
		}, notifyAt);
		
		scheduledNotifications.set(partidaId, timeoutId);
	}

	function showDepartureNotification(partida) {
		if (notificationPermission !== 'granted') return;
		
		const notification = new Notification('Onibus se aproximando', {
			body: 'Linha ' + partida.linhaNumero + ' (' + partida.rotaBadge + ') parte em ~5 min as ' + partida.hora,
			icon: window.internoPwaConfig?.pluginUrl + 'public/pwa/icons/icon-192.png',
			badge: window.internoPwaConfig?.pluginUrl + 'public/pwa/icons/icon-72.png',
			tag: 'departure-' + partida.linhaId + '-' + partida.rotaId + '-' + partida.hora,
			requireInteraction: true,
			actions: [
				{ action: 'open', title: 'Ver no mapa' },
				{ action: 'dismiss', title: 'Dispensar' }
			],
			data: { linhaId: partida.linhaId, rotaId: partida.rotaId, hora: partida.hora }
		});
		
		notification.onclick = (e) => {
			e.preventDefault();
			window.focus();
			if (e.action === 'open' || !e.action) {
				selectRota(partida.linhaId, partida.rotaId, getCurrentDiaCategoria(), true);
			}
			notification.close();
		};
		
		// Auto-close apos 30 segundos
		setTimeout(() => notification.close(), 30000);
	}

	function scheduleAllNotifications() {
		if (notificationPermission !== 'granted') return;
		
		// Limpar notificacoes antigas
		scheduledNotifications.forEach(id => clearTimeout(id));
		scheduledNotifications.clear();
		
		const diaCategoria = getCurrentDiaCategoria();
		const partidas = collectProximasPartidas(diaCategoria);
		
		partidas.forEach(partida => {
			scheduleDepartureNotification(partida);
		});
	}

	// Botao 'Avisar 5 min antes' nas partidas
	function addNotifyButtons() {
		const container = document.getElementById('pwa-proximos-list');
		if (!container) return;
		
		container.querySelectorAll('.pwa-proximos-partida').forEach(el => {
			if (el.querySelector('.pwa-notify-btn')) return; // Ja tem botao
			
			const hora = el.querySelector('.pwa-proximos-hora')?.textContent;
			const linhaEl = el.closest('.pwa-proximos-linha');
			const linhaNumero = linhaEl?.querySelector('.pwa-proximos-linha-numero')?.textContent;
			const rotaBadge = el.querySelector('.pwa-proximos-badge')?.textContent;
			
			if (!hora || !linhaNumero || !rotaBadge) return;
			
			const btn = document.createElement('button');
			btn.type = 'button';
			btn.className = 'pwa-notify-btn';
			btn.innerHTML = '🔔';
			btn.title = 'Avisar 5 min antes';
			btn.setAttribute('aria-label', 'Avisar 5 min antes da partida das ' + hora);
			
			btn.addEventListener('click', async (e) => {
				e.stopPropagation();
				
				if (notificationPermission !== 'granted') {
					const granted = await requestNotificationPermission();
					if (!granted) {
						alert('Permissao de notificacao necessaria para receber avisos.');
						return;
					}
				}
				
				// Encontrar a partida completa
				const diaCategoria = getCurrentDiaCategoria();
				const partidas = collectProximasPartidas(diaCategoria);
				const partida = partidas.find(p => 
					p.linhaNumero === linhaNumero && 
					p.rotaBadge === rotaBadge && 
					p.hora === hora
				);
				
				if (partida) {
					scheduleDepartureNotification(partida);
					btn.classList.add('active');
					btn.innerHTML = '🔔✓';
					btn.title = 'Aviso agendado';
				}
			});
			
			el.appendChild(btn);
		});
	}

	// Inicializar notificacoes ao carregar view de proximos
	const originalRenderProximosView = renderProximosView;
	renderProximosView = function() {
		originalRenderProximosView();
		setTimeout(addNotifyButtons, 100);
		scheduleAllNotifications();
	};

	// Solicitar permissao ao clicar no primeiro botao de notificacao
	document.addEventListener('click', async (e) => {
		if (e.target.closest('.pwa-notify-btn') && notificationPermission === 'default') {
			await requestNotificationPermission();
		}
	}, true);

	function showAllHorarios(lineId, dia) {
		const linha = getLine(lineId);
		if (!linha) return;

		const rotasDia = linha.rotas_por_dia?.[dia] || [];
		const now = new Date();
		const proximaGlobal = getNextDepartureForRota(getRota(lineId, getDefaultRotaForDia(lineId, dia)), now);

		let html = `
			<div class="pwa-card pwa-horarios-modal">
				<h3>${escapeHtml(linha.numero)} - ${escapeHtml(linha.nome)}</h3>
				<p class="pwa-horarios-dia">${escapeHtml(getDiaLabel(dia))}</p>
				<div class="pwa-horarios-list">
		`;

		rotasDia.forEach(rotaId => {
			const rota = linha.rotas[rotaId];
			if (!rota || rota.combinada || !rota.horarios?.length) return;

			html += `
				<div class="pwa-horarios-rota">
					<h4>${escapeHtml(rota.badge || 'Principal')}</h4>
					<div class="pwa-horarios-chips">
						${rota.horarios.map(h => {
							const isNext = proximaGlobal && proximaGlobal.hora === h && dia === getCurrentDiaCategoria();
							return `<span class="pwa-horario-chip ${isNext ? 'next-highlight' : ''}">${escapeHtml(h)}</span>`;
						}).join('')}
					</div>
				</div>
			`;
		});

		html += `
				</div>
				<button type="button" class="pwa-btn pwa-btn-primary pwa-modal-fechar-btn">Fechar</button>
			</div>
		`;

		const modal = document.createElement('div');
		modal.className = 'pwa-modal-overlay';
		modal.innerHTML = html;

		const closeModal = () => {
			modal.remove();
			document.removeEventListener('keydown', handleEsc);
		};
		modal.querySelector('.pwa-modal-fechar-btn')?.addEventListener('click', closeModal);
		modal.addEventListener('click', e => { if (e.target === modal) closeModal(); });
		const handleEsc = e => { if (e.key === 'Escape') closeModal(); };
		document.addEventListener('keydown', handleEsc);

		document.body.appendChild(modal);
	}

	// ============================================================
	// ITINERÁRIO DETALHADO (COM SELETOR DE LINHA E FILTRO DE PARADAS)
	// ============================================================
	function ensureItinerarioPopulated() {
		const container = document.getElementById('pwa-itinerario');
		if (!container) return;

		const diaAtual = state.activeDia || getCurrentDiaCategoria();
		if (state.activeLineId && state.activeRotaId) {
			renderItinerarioView(state.activeLineId, state.activeRotaId, diaAtual);
			return;
		}

		const primeiraLinha = (payload.linhas || []).find(l => l.categorias?.includes(diaAtual)) || payload.linhas?.[0];
		if (primeiraLinha) {
			const defaultRota = getDefaultRotaForDia(primeiraLinha.id, diaAtual) || Object.keys(primeiraLinha.rotas || {})[0];
			if (defaultRota) {
				renderItinerarioView(primeiraLinha.id, defaultRota, diaAtual);
			}
		}
	}

	function renderItinerarioView(lineId, rotaId, dia) {
		const container = document.getElementById('pwa-itinerario');
		if (!container) return;

		const rota = getRota(lineId, rotaId);
		const linha = getLine(lineId);
		if (!rota || !linha) return;

		const itinerario = rota.itinerario || [];
		const cor = linha.cor || '#003366';
		const linhasDoDia = (payload.linhas || []).filter(l => l.categorias?.includes(dia));

		let html = `
			<div class="pwa-itinerario-header" style="--linha-cor: ${escapeHtml(cor)}">
				<div class="pwa-itinerario-controls">
					<select id="pwa-itin-line-select" class="pwa-select" aria-label="Selecionar linha">
						${linhasDoDia.map(l => `
							<option value="${escapeHtml(l.id)}" ${String(l.id) === String(lineId) ? 'selected' : ''}>
								${escapeHtml(l.numero)} - ${escapeHtml(l.nome)}
							</option>
						`).join('')}
					</select>
					<input type="search" id="pwa-itin-search" class="pwa-search-input" placeholder="Filtrar parada (ex: Reitoria, ICEX, RU)..." aria-label="Filtrar paradas">
				</div>
				<div class="pwa-itinerario-meta">
					<span class="pwa-itinerario-dia">${escapeHtml(getDiaLabel(dia))}</span>
					<span class="pwa-itinerario-badge">${escapeHtml(rota.badge || 'Principal')}</span>
					<span>${itinerario.length} paradas</span>
					<button type="button" class="pwa-btn-sm pwa-btn-map" id="pwa-itin-view-map">🗺️ Ver no Mapa</button>
				</div>
			</div>
			<div class="pwa-itinerario-list" id="pwa-itinerario-list" role="list">
		`;

		itinerario.forEach((parada, index) => {
			const isFirst = index === 0;
			const isLast = index === itinerario.length - 1;
			const tempo = parada.tempo !== undefined ? parada.tempo : null;
			const tempoHtml = tempo === 0
				? '<span class="pwa-parada-tempo inicio">Partida (0 min)</span>'
				: tempo !== null
				? `<span class="pwa-parada-tempo">+${tempo} min</span>`
				: '';

			html += `
				<article class="pwa-parada ${isFirst ? 'inicio' : ''} ${isLast ? 'fim' : ''}"
					data-index="${index}"
					data-nome="${escapeHtml(parada.nome.toLowerCase())}"
					data-lat="${parada.lat || ''}"
					data-lng="${parada.lng || ''}"
					role="listitem"
				>
					<div class="pwa-parada-marcador">
						<span class="pwa-parada-numero">${index + 1}</span>
						<div class="pwa-parada-linha-vertical"></div>
					</div>
					<div class="pwa-parada-conteudo">
						<div class="pwa-parada-nome">${escapeHtml(parada.nome)}</div>
						<div class="pwa-parada-tempos">${tempoHtml}</div>
					</div>
					<button type="button" class="pwa-parada-mapa-btn"
						data-index="${index}"
						data-lat="${parada.lat || ''}"
						data-lng="${parada.lng || ''}"
						title="Localizar parada no mapa"
						aria-label="Localizar parada no mapa"
					>📍</button>
				</article>
			`;
		});

		html += `</div>`;
		container.innerHTML = html;

		document.getElementById('pwa-itin-line-select')?.addEventListener('change', (e) => {
			const newLineId = e.target.value;
			const newRotaId = getDefaultRotaForDia(newLineId, dia);
			if (newRotaId) {
				state.activeLineId = newLineId;
				state.activeRotaId = newRotaId;
				renderItinerarioView(newLineId, newRotaId, dia);
				updateHeaderContext();
			}
		});

		document.getElementById('pwa-itin-search')?.addEventListener('input', (e) => {
			const term = e.target.value.trim().toLowerCase();
			container.querySelectorAll('.pwa-parada').forEach(el => {
				el.hidden = term !== '' && !el.dataset.nome.includes(term);
			});
		});

		document.getElementById('pwa-itin-view-map')?.addEventListener('click', () => {
			selectRota(lineId, rotaId, dia, true);
		});

		container.querySelectorAll('.pwa-parada-mapa-btn').forEach(btn => {
			btn.addEventListener('click', () => {
				const idx = parseInt(btn.dataset.index, 10);
				const lat = parseFloat(btn.dataset.lat);
				const lng = parseFloat(btn.dataset.lng);
				selectRota(lineId, rotaId, dia, true);
				setTimeout(() => {
					if (!isNaN(lat) && !isNaN(lng)) {
						window.highlightStopOnMap(idx, lat, lng);
					}
				}, 350);
			});
		});
	}

	// ============================================================
	// INICIALIZAÇÃO DA APLICAÇÃO
	// ============================================================
	const diaInicial = getCurrentDiaCategoria();
	const sidebarOpEl = document.getElementById('pwa-sidebar-operacao');
	if (sidebarOpEl) {
		sidebarOpEl.textContent = `Operação: ${getDiaLabel(diaInicial)}`;
	}

	renderLinhasView(diaInicial);
	renderProximosView();
	startProximosClock();

	const initialView = new URLSearchParams(window.location.search).get('view') || DEFAULT_VIEW;
	switchView(initialView, false);
	window.history.replaceState({ view: state.currentView }, '', window.location.href);

	window.addEventListener('beforeunload', () => {
		if (proximosUpdateTimer) clearInterval(proximosUpdateTimer);
	});
});