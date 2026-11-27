<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$interno_payload      = Interno_UFMG_Data::get_payload();
// Garantir que meta.diaAtual exista para o JS
if ( ! isset( $interno_payload['meta'] ) ) {
	$interno_payload['meta'] = array();
}
$interno_payload['meta']['diaAtual'] = Interno_UFMG_Data::get_current_day_category();

$interno_manifest_url = esc_url( home_url( '/interno/manifest.json' ) );
$interno_sw_url       = esc_url( home_url( '/interno/sw.js' ) );
$interno_css_url      = esc_url( plugins_url( 'public/pwa/pwa.css', INTERNO_UFMG_PLUGIN_FILE ) );
$interno_js_url       = esc_url( plugins_url( 'public/pwa/pwa.js', INTERNO_UFMG_PLUGIN_FILE ) );
$interno_icon_base    = esc_url( plugins_url( 'public/pwa/icons/', INTERNO_UFMG_PLUGIN_FILE ) );
$interno_icon_192     = $interno_icon_base . 'icon-192.png';
$interno_icon_512     = $interno_icon_base . 'icon-512.png';

$interno_leaflet_css  = esc_url( plugins_url( 'public/vendor/leaflet/leaflet.css', INTERNO_UFMG_PLUGIN_FILE ) );
$interno_leaflet_js   = esc_url( plugins_url( 'public/vendor/leaflet/leaflet.js', INTERNO_UFMG_PLUGIN_FILE ) );
$interno_ant_path_js  = esc_url( plugins_url( 'public/vendor/leaflet-ant-path/leaflet-ant-path.js', INTERNO_UFMG_PLUGIN_FILE ) );

$interno_sw_static_assets = wp_json_encode( array(
	home_url( '/interno/' ),
	$interno_css_url,
	$interno_js_url,
	$interno_manifest_url,
	$interno_icon_192,
	$interno_icon_512,
	$interno_leaflet_css,
	$interno_leaflet_js,
	$interno_ant_path_js,
) );
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="theme-color" content="#003366" media="(prefers-color-scheme: light)">
<meta name="theme-color" content="#0f172a" media="(prefers-color-scheme: dark)">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="Interno UFMG">
<meta name="application-name" content="Interno UFMG">
<meta name="mobile-web-app-capable" content="yes">
<meta name="msapplication-TileColor" content="#003366">
<meta name="msapplication-TileImage" content="<?php echo esc_url( $interno_icon_192 ); ?>">
<meta name="msapplication-config" content="<?php echo esc_url( plugins_url( 'public/pwa/browserconfig.xml', INTERNO_UFMG_PLUGIN_FILE ) ); ?>">
<link rel="manifest" href="<?php echo esc_url( $interno_manifest_url ); ?>">
<?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet ?>
<link rel="stylesheet" href="<?php echo esc_url( $interno_css_url ); ?>">
<?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet ?>
<link rel="stylesheet" href="<?php echo esc_url( $interno_leaflet_css ); ?>">
<link rel="apple-touch-icon" href="<?php echo esc_url( $interno_icon_192 ); ?>">
<link rel="icon" type="image/svg+xml" href="<?php echo esc_url( $interno_icon_base . 'icon.svg' ); ?>">
<link rel="icon" type="image/png" sizes="192x192" href="<?php echo esc_url( $interno_icon_192 ); ?>">
<link rel="icon" type="image/png" sizes="512x512" href="<?php echo esc_url( $interno_icon_512 ); ?>">
<link rel="mask-icon" href="<?php echo esc_url( plugins_url( 'public/pwa/icons/icon.svg', INTERNO_UFMG_PLUGIN_FILE ) ); ?>" color="#003366">
<title>Interno UFMG - Transporte Interno</title>
<meta name="description" content="Mapa interativo, linhas, horários, itinerários e próximos ônibus do transporte interno da UFMG Campus Pampulha.">
<!-- Configuração PWA injetada pelo plugin -->
<script>
window.internoPwaConfig = {
	restUrl: "<?php echo esc_url_raw( rest_url( 'interno-ufmg/v1/rotas' ) ); ?>",
	pluginUrl: "<?php echo esc_url_raw( plugins_url( '', INTERNO_UFMG_PLUGIN_FILE ) ); ?>",
	dayCat: "<?php echo esc_js( Interno_UFMG_Data::get_current_day_category() ); ?>",
	scope: "<?php echo esc_js( wp_make_link_relative( home_url( '/interno/' ) ) ); ?>",
	version: "<?php echo esc_js( INTERNO_UFMG_VERSION ); ?>",
	i18n: {
		partindoAgora: "<?php echo esc_js( __( 'Partindo agora', 'interno-ufmg' ) ); ?>",
		emMinutos: "<?php
			/* translators: 1: Minutes until departure */
			echo esc_js( __( 'Em %d min', 'interno-ufmg' ) );
		?>",
		emHorasMinutos: "<?php
			/* translators: 1: Hours until departure, 2: Minutes until departure */
			echo esc_js( __( 'Em %1$dh %2$dmin', 'interno-ufmg' ) );
		?>",
		amanha: "<?php echo esc_js( __( 'Amanhã', 'interno-ufmg' ) ); ?>",
		segunda: "<?php echo esc_js( __( 'Segunda', 'interno-ufmg' ) ); ?>",
	},
	center: { lat: -19.8690, lng: -43.9664, zoom: 15 },
	bounds: {
		southWest: [ -19.890, -43.990 ],
		northEast: [ -19.845, -43.940 ]
	}
};
</script>
</head>
<body class="interno-pwa">

<div class="pwa-layout">

	<aside id="pwa-sidebar" class="pwa-sidebar">
		<div class="pwa-brand">
			<h1>Interno UFMG</h1>
			<span class="pwa-brand-sub">Campus Pampulha</span>
		</div>

		<nav class="pwa-menu" aria-label="Navegação principal">
			<button class="pwa-menu-item active" data-view="mapa">🗺️ Mapa Interativo</button>
			<button class="pwa-menu-item" data-view="proximos">⏱️ Próximos ônibus</button>
			<button class="pwa-menu-item" data-view="linhas">🚌 Linhas e Horários</button>
			<button class="pwa-menu-item" data-view="itinerario">📋 Itinerário Detalhado</button>
		</nav>

		<div class="pwa-sidebar-footer">
			<div class="pwa-operacao-badge" id="pwa-sidebar-operacao"></div>
			<p class="pwa-sidebar-tip">Serviço gratuito para a comunidade universitária.</p>
		</div>
	</aside>

	<main class="pwa-main">

		<header class="pwa-header">
			<button id="pwa-hamburger" class="pwa-hamburger" type="button" aria-label="Abrir menu" aria-expanded="false" aria-controls="pwa-sidebar">☰</button>
			<div class="pwa-header-titles">
				<h2 id="pwa-header-title">Mapa Interativo</h2>
				<span id="pwa-header-subtitle" class="pwa-header-subtitle">Campus Pampulha</span>
			</div>
			<div class="pwa-header-actions" id="pwa-header-actions"></div>
		</header>

		<section class="pwa-content">

			<!-- VIEW PRINCIPAL: MAPA INTERATIVO -->
			<section id="view-mapa" class="pwa-view pwa-view-mapa">
				<!-- Barra superior flutuante de seleção de linha e filtro -->
				<div class="pwa-map-toolbar" role="region" aria-label="Controles de rota no mapa">
					<div class="pwa-map-pills" id="pwa-map-line-pills" role="tablist" aria-label="Selecionar linha"></div>
					<div class="pwa-map-subpills" id="pwa-map-variant-pills" hidden></div>
				</div>

				<!-- Canvas Leaflet -->
				<div id="pwa-mapa" role="application" aria-label="Mapa do Campus Pampulha com rotas e paradas"></div>

				<!-- Botões flutuantes de ação rápida -->
				<div class="pwa-map-fabs">
					<button type="button" id="pwa-btn-planner" class="pwa-fab" title="Planejar trajeto (Origem → Destino)" aria-label="Planejar trajeto entre paradas">
						🗺️
					</button>
					<button type="button" id="pwa-btn-locate" class="pwa-fab" title="Minha localização e parada mais próxima" aria-label="Encontrar parada mais próxima">
						📍
					</button>
					<button type="button" id="pwa-btn-all-stops" class="pwa-fab active" title="Mostrar/ocultar todas as paradas do campus" aria-label="Alternar visualização de todas as paradas" aria-pressed="true">
						🚏
					</button>
					<button type="button" id="pwa-btn-reset-bounds" class="pwa-fab" title="Centralizar no Campus Pampulha" aria-label="Centralizar mapa">
						🎯
					</button>
				</div>

				<!-- Painel inferior dinâmico (Resumo da rota / Detalhe da parada / Proximidade) -->
				<div id="pwa-map-sheet" class="pwa-map-sheet" aria-live="polite"></div>
			</section>

			<!-- VIEW: PRÓXIMOS ÔNIBUS -->
			<section id="view-proximos" class="pwa-view" hidden>
				<div id="pwa-proximos"></div>
			</section>

			<!-- VIEW: LINHAS -->
			<section id="view-linhas" class="pwa-view" hidden>
				<div id="pwa-linhas"></div>
			</section>

			<!-- VIEW: ITINERÁRIO -->
			<section id="view-itinerario" class="pwa-view" hidden>
				<div id="pwa-itinerario"></div>
			</section>

		</section>

	</main>

</div>

<div id="pwa-overlay" class="pwa-overlay" aria-hidden="true"></div>

<script id="interno-pwa-payload" type="application/json"><?php echo wp_json_encode( $interno_payload ); ?></script>
<?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript ?>
<script src="<?php echo esc_url( $interno_leaflet_js ); ?>"></script>
<?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript ?>
<script src="<?php echo esc_url( $interno_ant_path_js ); ?>"></script>
<?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript ?>
<script src="<?php echo esc_url( $interno_js_url ); ?>"></script>

<script>
if ('serviceWorker' in navigator) {
  window.addEventListener('load', () => {
    navigator.serviceWorker.register('<?php echo esc_url( $interno_sw_url ); ?>', {
      scope: '<?php echo esc_url( home_url( '/interno/' ) ); ?>'
    })
      .then(reg => {
        const sendConfig = (sw) => {
          sw.postMessage({
            type: 'configure',
            assets: <?php
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Encoded with wp_json_encode().
            echo $interno_sw_static_assets;
            ?>,
            scope: '<?php echo esc_js( wp_make_link_relative( home_url( '/interno/' ) ) ); ?>',
            offlinePage: '<?php echo esc_js( home_url( '/interno/' ) ); ?>'
          });
        };
        if (reg.active) sendConfig(reg.active);
        reg.addEventListener('updatefound', () => {
          const newWorker = reg.installing;
          if (newWorker) {
            newWorker.addEventListener('statechange', () => {
              if (newWorker.state === 'activated') sendConfig(newWorker);
              if (newWorker.state === 'installed' && navigator.serviceWorker.controller) {
                showUpdateAvailable();
              }
            });
          }
        });
      })
      .catch(err => console.error('SW registration failed:', err));
  });
}

let deferredPrompt = null;
const installBtn = document.createElement('button');
installBtn.id = 'pwa-install-btn';
installBtn.type = 'button';
installBtn.className = 'pwa-install-btn';
installBtn.innerHTML = '📱 Instalar App';
installBtn.setAttribute('aria-label', 'Instalar Interno UFMG como aplicativo');
installBtn.style.display = 'none';
installBtn.addEventListener('click', async () => {
  if (deferredPrompt) {
    deferredPrompt.prompt();
    await deferredPrompt.userChoice;
    deferredPrompt = null;
    installBtn.style.display = 'none';
  }
});
document.body.appendChild(installBtn);

window.addEventListener('beforeinstallprompt', (e) => {
  e.preventDefault();
  deferredPrompt = e;
  if (!window.matchMedia('(display-mode: standalone)').matches) {
    setTimeout(() => { installBtn.style.display = 'flex'; }, 3000);
  }
});

window.addEventListener('appinstalled', () => {
  deferredPrompt = null;
  installBtn.style.display = 'none';
});

if (window.matchMedia('(display-mode: standalone)').matches) {
  document.body.classList.add('pwa-standalone');
}

function updateOnlineStatus() {
  const indicator = document.getElementById('pwa-online-indicator');
  if (indicator) {
    indicator.textContent = navigator.onLine ? 'Online' : 'Offline';
    indicator.className = 'pwa-online-indicator ' + (navigator.onLine ? 'online' : 'offline');
  }
  document.body.classList.toggle('pwa-offline', !navigator.onLine);
}

const onlineIndicator = document.createElement('div');
onlineIndicator.id = 'pwa-online-indicator';
onlineIndicator.className = 'pwa-online-indicator ' + (navigator.onLine ? 'online' : 'offline');
onlineIndicator.textContent = navigator.onLine ? 'Online' : 'Offline';
onlineIndicator.setAttribute('aria-live', 'polite');
document.body.appendChild(onlineIndicator);

window.addEventListener('online', updateOnlineStatus);
window.addEventListener('offline', updateOnlineStatus);
updateOnlineStatus();

function showUpdateAvailable() {
  const toast = document.createElement('div');
  toast.className = 'pwa-update-toast';
  toast.innerHTML = `
    <span>Nova versão disponível</span>
    <button type="button" onclick="window.location.reload()">Atualizar</button>
    <button type="button" onclick="this.parentElement.remove()">Depois</button>
  `;
  document.body.appendChild(toast);
  setTimeout(() => toast.remove(), 30000);
}

function hideSplash() {
  const splash = document.getElementById('pwa-splash');
  if (splash && !splash.classList.contains('hidden')) {
    setTimeout(() => {
      splash.classList.add('hidden');
      setTimeout(() => splash.remove(), 500);
    }, 350);
  }
}
if (document.readyState === 'complete') {
  hideSplash();
} else {
  window.addEventListener('load', hideSplash);
}
setTimeout(hideSplash, 2500);
</script>

<div id="pwa-splash" class="pwa-splash" aria-hidden="true">
  <div class="pwa-splash-content">
    <img src="<?php echo esc_url( $interno_icon_192 ); ?>" alt="" width="96" height="96">
    <h1>Interno UFMG</h1>
    <p>Carregando mapa do campus...</p>
    <div class="pwa-splash-spinner"></div>
  </div>
</div>

</body>
</html>