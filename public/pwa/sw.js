const swConfig = (typeof PWA_CONFIG !== 'undefined') ? PWA_CONFIG : {};
const CACHE_VERSION = swConfig.version || '2.2.0';
const STATIC_CACHE = `interno-ufmg-static-v${CACHE_VERSION}`;
const DYNAMIC_CACHE = `interno-ufmg-dynamic-v${CACHE_VERSION}`;
const API_CACHE = `interno-ufmg-api-v${CACHE_VERSION}`;
const TILES_CACHE = `interno-ufmg-map-tiles-v${CACHE_VERSION}`;

const VALID_CACHES = [STATIC_CACHE, DYNAMIC_CACHE, API_CACHE, TILES_CACHE];
const MAX_TILES_ENTRIES = 350;

let config = {
	assets: swConfig.assets || [],
	scope: swConfig.scope || '/interno/',
	offlinePage: swConfig.offlinePage || '/interno/'
};

// Recebe configurações de URLs absolutas vindas do index.php
self.addEventListener('message', (event) => {
	if (!event.data) return;

	if (event.data.type === 'configure') {
		config = {
			assets: Array.isArray(event.data.assets) ? event.data.assets : config.assets,
			scope: event.data.scope || config.scope,
			offlinePage: event.data.offlinePage || config.offlinePage
		};

		event.waitUntil(
			caches.open(STATIC_CACHE).then((cache) => {
				return Promise.allSettled(
					config.assets.map((assetUrl) =>
						fetch(assetUrl, { cache: 'no-cache' })
							.then((res) => {
								if (res && res.ok) {
									return cache.put(assetUrl, res);
								}
							})
							.catch(() => {})
					)
				);
			})
		);
	}

	if (event.data.type === 'skipWaiting') {
		self.skipWaiting();
	}
});

// Instalação: pré-cacheia assets configurados e ativa imediatamente
self.addEventListener('install', (event) => {
	event.waitUntil(
		caches.open(STATIC_CACHE).then((cache) => {
			if (config.assets && config.assets.length) {
				return Promise.allSettled(
					config.assets.map((assetUrl) =>
						fetch(assetUrl, { cache: 'no-cache' })
							.then((res) => {
								if (res && res.ok) {
									return cache.put(assetUrl, res);
								}
							})
							.catch(() => {})
					)
				);
			}
		}).then(() => self.skipWaiting())
	);
});

// Ativação e limpeza de caches antigos
self.addEventListener('activate', (event) => {
	event.waitUntil(
		caches
			.keys()
			.then((cacheNames) => {
				return Promise.all(
					cacheNames.map((cacheName) => {
						if (!VALID_CACHES.includes(cacheName)) {
							return caches.delete(cacheName);
						}
					})
				);
			})
			.then(() => self.clients.claim())
	);
});

// Controle de tamanho máximo para o cache de tiles do mapa
async function trimCache(cacheName, maxItems) {
	const cache = await caches.open(cacheName);
	const keys = await cache.keys();
	if (keys.length > maxItems) {
		const excess = keys.length - maxItems;
		for (let i = 0; i < excess; i++) {
			await cache.delete(keys[i]);
		}
	}
}

// Estratégia: Cache First (assets estáticos e bibliotecas CDN)
async function cacheFirst(request, cacheName) {
	const cached = await caches.match(request);
	if (cached) return cached;

	try {
		const response = await fetch(request);
		if (response && (response.ok || response.type === 'opaque')) {
			const cache = await caches.open(cacheName);
			cache.put(request, response.clone());
		}
		return response;
	} catch (err) {
		return new Response('Recurso indisponível offline', { status: 503 });
	}
}

// Estratégia: Network First (HTML da aplicação e APIs)
async function networkFirst(request, cacheName, isHtml = false) {
	try {
		const response = await fetch(request);
		if (response && response.ok) {
			const cache = await caches.open(cacheName);
			cache.put(request, response.clone());
		}
		return response;
	} catch (err) {
		const cached = await caches.match(request);
		if (cached) return cached;

		if (isHtml) {
			const fallbackPage = await caches.match(config.offlinePage);
			if (fallbackPage) return fallbackPage;
		}

		return new Response(
			JSON.stringify({ offline: true, error: 'Sem conexão com a internet' }),
			{
				status: 503,
				headers: { 'Content-Type': 'application/json; charset=utf-8' }
			}
		);
	}
}

// Estratégia: Stale-While-Revalidate (tiles do OpenStreetMap e recursos secundários)
async function staleWhileRevalidate(request, cacheName, isTile = false) {
	const cache = await caches.open(cacheName);
	const cached = await cache.match(request);

	const networkPromise = fetch(request)
		.then((response) => {
			if (response && (response.ok || response.type === 'opaque')) {
				cache.put(request, response.clone()).then(() => {
					if (isTile) {
						trimCache(cacheName, MAX_TILES_ENTRIES);
					}
				});
			}
			return response;
		})
		.catch(() => null);

	if (cached) {
		return cached;
	}

	const networkResponse = await networkPromise;
	if (networkResponse) {
		return networkResponse;
	}

	return new Response('', { status: 504, statusText: 'Offline' });
}

// Interceptação de requisições
self.addEventListener('fetch', (event) => {
	const { request } = event;

	if (request.method !== 'GET') return;

	const url = new URL(request.url);

	// Ignora esquemas não suportados (chrome-extension, etc.)
	if (url.protocol !== 'http:' && url.protocol !== 'https:') return;

	// Não intercepta painel administrativo nem login do WordPress
	if (url.pathname.includes('/wp-admin') || url.pathname.includes('/wp-login.php')) {
		return;
	}

	const isMapTile = url.hostname.includes('tile.openstreetmap.org');
	const isLeafletCdn = url.hostname.includes('unpkg.com');
	const isStaticFile = /\.(css|js|png|jpg|jpeg|svg|webp|ico|woff2?|ttf)(\?.*)?$/i.test(url.pathname);
	const isConfiguredAsset = config.assets.some((asset) => request.url === asset);
	const isApiRequest = url.pathname.includes('/wp-json/');
	const isHtmlRequest =
		request.mode === 'navigate' ||
		(request.headers.get('accept') || '').includes('text/html');

	if (isMapTile) {
		event.respondWith(staleWhileRevalidate(request, TILES_CACHE, true));
		return;
	}

	if (isConfiguredAsset || isLeafletCdn || isStaticFile) {
		event.respondWith(cacheFirst(request, STATIC_CACHE));
		return;
	}

	if (isApiRequest) {
		event.respondWith(networkFirst(request, API_CACHE, false));
		return;
	}

	if (isHtmlRequest) {
		event.respondWith(networkFirst(request, DYNAMIC_CACHE, true));
		return;
	}

	event.respondWith(staleWhileRevalidate(request, DYNAMIC_CACHE, false));
});