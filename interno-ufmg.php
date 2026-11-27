<?php
/**
 * Plugin Name:       Interno UFMG - Rotas e Horários
 * Description:       Gerenciamento e exibição de linhas, horários e itinerários dos ônibus internos da UFMG com mapas interativos e design de alto contraste.
 * Version:           2.1.1
 * Author:            Bruno Bicalho - UFMG
 * Author URI:        https://ufmg.br/pra/
 * License:           GPL-2.0+
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain:       interno-ufmg
 * Domain Path:       /languages
 * Requires at least: 5.8
 * Requires PHP:      7.4
 *
 * @package           Interno_UFMG
 */

// Impede acesso direto ao arquivo.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Definição de constantes essenciais do plugin.
define( 'INTERNO_UFMG_VERSION', '2.1.0' );
define( 'INTERNO_UFMG_PLUGIN_FILE', __FILE__ );
define( 'INTERNO_UFMG_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'INTERNO_UFMG_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'INTERNO_UFMG_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Carrega a classe principal do plugin.
 */
require_once INTERNO_UFMG_PLUGIN_DIR . 'includes/class-interno-ufmg.php';

/**
 * Carrega o novo estrutura de rotas administrativas.
 */
require_once INTERNO_UFMG_PLUGIN_DIR . 'admin/admin-routes.php';

/**
 * Função executada na ativação do plugin.
 */
function interno_ufmg_activate() {
	require_once INTERNO_UFMG_PLUGIN_DIR . 'includes/class-interno-cpt.php';
	Interno_UFMG_CPT::register_post_types();
	Interno_UFMG_CPT::register_taxonomies();
	interno_ufmg_pwa_rewrite();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'interno_ufmg_activate' );

/**
 * Função executada na desativação do plugin.
 */
function interno_ufmg_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'interno_ufmg_deactivate' );

/**
 * Função executada na atualização do plugin.
 * Garante que as rewrite rules sejam atualizadas.
 */
function interno_ufmg_update() {
	// Re-registrar CPTs e taxonomias (idempotente)
	require_once INTERNO_UFMG_PLUGIN_DIR . 'includes/class-interno-cpt.php';
	Interno_UFMG_CPT::register_post_types();
	Interno_UFMG_CPT::register_taxonomies();
	
	// Registrar regras PWA antes de flush
	interno_ufmg_pwa_rewrite();

	// Flush rewrite rules para registrar nova rota /interno
	flush_rewrite_rules();
	
	// Atualizar versão no banco
	update_option( 'interno_ufmg_version', INTERNO_UFMG_VERSION );
}

// Verificar versão no init e executar update se necessário
add_action( 'init', function() {
	$installed_version = get_option( 'interno_ufmg_version', '0' );
	if ( version_compare( $installed_version, INTERNO_UFMG_VERSION, '<' ) ) {
		interno_ufmg_update();
	}
}, 5 );

/**
 * Inicializa a execução do plugin.
 */
function interno_ufmg_run() {
	return Interno_UFMG::get_instance();
}
interno_ufmg_run();

/**
 * PWA: Regras de rewrite para /interno, Service Worker e Manifest
 */
function interno_ufmg_pwa_rewrite() {
	add_rewrite_rule( '^interno/?$', 'index.php?interno_pwa=1', 'top' );
	add_rewrite_rule( '^interno/sw\.js$', 'index.php?interno_pwa_sw=1', 'top' );
	add_rewrite_rule( '^interno/manifest\.(?:json|webmanifest)$', 'index.php?interno_pwa_manifest=1', 'top' );
}
add_action( 'init', 'interno_ufmg_pwa_rewrite', 1 );

/**
 * PWA: Adiciona query vars
 */
function interno_ufmg_pwa_query_vars( $vars ) {
	$vars[] = 'interno_pwa';
	$vars[] = 'interno_pwa_sw';
	$vars[] = 'interno_pwa_manifest';
	return $vars;
}
add_filter( 'query_vars', 'interno_ufmg_pwa_query_vars' );

/**
 * PWA: Gera o manifest.json dinamicamente com URLs absolutas corretas
 */
function interno_ufmg_render_manifest() {
	$scope_url = trailingslashit( home_url( '/interno/' ) );
	$icon_base = trailingslashit( plugins_url( 'public/pwa/icons/', INTERNO_UFMG_PLUGIN_FILE ) );

	$manifest = array(
		'id'                          => $scope_url,
		'name'                        => 'Interno UFMG - Transporte Interno',
		'short_name'                  => 'Interno UFMG',
		'description'                 => 'Consulte linhas, horários, itinerários e próximos ônibus do transporte interno da UFMG Campus Pampulha. Funciona offline.',
		'start_url'                   => $scope_url,
		'scope'                       => $scope_url,
		'display'                     => 'standalone',
		'orientation'                 => 'any',
		'background_color'            => '#0f172a',
		'theme_color'                 => '#003366',
		'lang'                        => 'pt-BR',
		'dir'                         => 'ltr',
		'prefer_related_applications' => false,
		'categories'                  => array( 'travel', 'navigation', 'utilities' ),
		'icons'                       => array(
			array( 'src' => $icon_base . 'icon-72.png', 'sizes' => '72x72', 'type' => 'image/png', 'purpose' => 'any' ),
			array( 'src' => $icon_base . 'icon-96.png', 'sizes' => '96x96', 'type' => 'image/png', 'purpose' => 'any' ),
			array( 'src' => $icon_base . 'icon-128.png', 'sizes' => '128x128', 'type' => 'image/png', 'purpose' => 'any' ),
			array( 'src' => $icon_base . 'icon-144.png', 'sizes' => '144x144', 'type' => 'image/png', 'purpose' => 'any' ),
			array( 'src' => $icon_base . 'icon-152.png', 'sizes' => '152x152', 'type' => 'image/png', 'purpose' => 'any' ),
			array( 'src' => $icon_base . 'icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any' ),
			array( 'src' => $icon_base . 'icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'maskable' ),
			array( 'src' => $icon_base . 'icon-384.png', 'sizes' => '384x384', 'type' => 'image/png', 'purpose' => 'any' ),
			array( 'src' => $icon_base . 'icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any' ),
			array( 'src' => $icon_base . 'icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable' ),
		),
		'shortcuts'                   => array(
			array(
				'name'        => 'Próximos Ônibus',
				'short_name'  => 'Próximos',
				'description' => 'Ver próximos ônibus partindo agora',
				'url'         => add_query_arg( 'view', 'proximos', $scope_url ),
				'icons'       => array( array( 'src' => $icon_base . 'icon-192.png', 'sizes' => '192x192' ) ),
			),
			array(
				'name'        => 'Linhas',
				'short_name'  => 'Linhas',
				'description' => 'Listar todas as linhas disponíveis',
				'url'         => add_query_arg( 'view', 'linhas', $scope_url ),
				'icons'       => array( array( 'src' => $icon_base . 'icon-192.png', 'sizes' => '192x192' ) ),
			),
			array(
				'name'        => 'Mapa',
				'short_name'  => 'Mapa',
				'description' => 'Ver mapa com rotas e paradas',
				'url'         => add_query_arg( 'view', 'mapa', $scope_url ),
				'icons'       => array( array( 'src' => $icon_base . 'icon-192.png', 'sizes' => '192x192' ) ),
			),
		),
		'screenshots'                 => array(
			array(
				'src'         => $icon_base . 'screenshot-wide.png',
				'sizes'       => '1280x720',
				'type'        => 'image/png',
				'form_factor' => 'wide',
				'label'       => 'Lista de linhas do transporte interno',
			),
			array(
				'src'         => $icon_base . 'screenshot-narrow.png',
				'sizes'       => '750x1334',
				'type'        => 'image/png',
				'form_factor' => 'narrow',
				'label'       => 'Visualização mobile do itinerário',
			),
		),
	);

	header( 'Content-Type: application/manifest+json; charset=utf-8' );
	header( 'Access-Control-Allow-Origin: *' );
	header( 'Cache-Control: public, max-age=3600' );
	echo wp_json_encode( $manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	exit;
}

/**
 * PWA: Gera o Service Worker dinamicamente com as constantes e URLs injetadas
 */
function interno_ufmg_render_sw() {
	$sw_file = INTERNO_UFMG_PLUGIN_DIR . 'public/pwa/sw.js';
	if ( ! file_exists( $sw_file ) ) {
		status_header( 404 );
		exit;
	}

	$icon_base   = trailingslashit( plugins_url( 'public/pwa/icons/', INTERNO_UFMG_PLUGIN_FILE ) );
	$scope_path  = wp_make_link_relative( home_url( '/interno/' ) );
	$scope_url   = trailingslashit( home_url( '/interno/' ) );

	$static_assets = array(
		$scope_url,
		home_url( '/interno/manifest.json' ),
		plugins_url( 'public/pwa/pwa.css', INTERNO_UFMG_PLUGIN_FILE ),
		plugins_url( 'public/pwa/pwa.js', INTERNO_UFMG_PLUGIN_FILE ),
		$icon_base . 'icon-192.png',
		$icon_base . 'icon-512.png',
		plugins_url( 'public/vendor/leaflet/leaflet.css', INTERNO_UFMG_PLUGIN_FILE ),
		plugins_url( 'public/vendor/leaflet/leaflet.js', INTERNO_UFMG_PLUGIN_FILE ),
		plugins_url( 'public/vendor/leaflet-ant-path/leaflet-ant-path.js', INTERNO_UFMG_PLUGIN_FILE ),
	);

	$config = array(
		'version'     => INTERNO_UFMG_VERSION,
		'scope'       => $scope_path,
		'offlinePage' => $scope_url,
		'assets'      => $static_assets,
	);

	header( 'Content-Type: application/javascript; charset=utf-8' );
	header( 'Service-Worker-Allowed: /' );
	header( 'Cache-Control: no-cache, no-store, must-revalidate' );

	echo "const PWA_CONFIG = " . wp_json_encode( $config, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . ";\n";
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
	readfile( $sw_file );
	exit;
}

/**
 * PWA: Template redirect para página PWA, Service Worker e Manifest
 * Garante isolamento total do tema WordPress.
 */
function interno_ufmg_pwa_template_redirect() {
	$is_manifest = (bool) get_query_var( 'interno_pwa_manifest' );
	$is_sw       = (bool) get_query_var( 'interno_pwa_sw' );
	$is_pwa      = (bool) get_query_var( 'interno_pwa' );

	// Fallback caso as rewrite rules ainda não tenham sido flushed
	if ( ! $is_manifest && ! $is_sw && ! $is_pwa && ! empty( $_SERVER['REQUEST_URI'] ) ) {
		$request_uri  = sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) );
		$request_path = trim( (string) wp_parse_url( $request_uri, PHP_URL_PATH ), '/' );
		$site_path    = trim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' );
		$rel_path     = $site_path ? trim( (string) preg_replace( '#^' . preg_quote( $site_path, '#' ) . '#', '', $request_path ), '/' ) : $request_path;

		if ( 'interno' === $rel_path ) {
			$is_pwa = true;
		} elseif ( 'interno/sw.js' === $rel_path ) {
			$is_sw = true;
		} elseif ( preg_match( '#^interno/manifest\.(?:json|webmanifest)$#', $rel_path ) ) {
			$is_manifest = true;
		}
	}

	if ( $is_manifest ) {
		status_header( 200 );
		interno_ufmg_render_manifest();
	}

	if ( $is_sw ) {
		status_header( 200 );
		interno_ufmg_render_sw();
	}

	if ( $is_pwa ) {
		status_header( 200 );
		if ( isset( $GLOBALS['wp_query'] ) && is_object( $GLOBALS['wp_query'] ) ) {
			$GLOBALS['wp_query']->is_404 = false;
		}

		// Remove quaisquer actions do tema que possam vazar assets
		remove_all_actions( 'wp_head' );
		remove_all_actions( 'wp_footer' );
		remove_all_actions( 'wp_print_styles' );
		remove_all_actions( 'wp_print_scripts' );
		remove_all_actions( 'wp_enqueue_scripts' );
		remove_all_actions( 'wp_enqueue_styles' );

		// Desenfileira estilos/scripts globais do tema
		global $wp_styles, $wp_scripts;
		if ( $wp_styles ) {
			$wp_styles->queue = array();
		}
		if ( $wp_scripts ) {
			$wp_scripts->queue = array();
		}

		$template = INTERNO_UFMG_PLUGIN_DIR . 'public/pwa/index.php';
		if ( file_exists( $template ) ) {
			include $template;
			exit;
		}
	}
}
add_action( 'template_redirect', 'interno_ufmg_pwa_template_redirect', 1 );

/**
 * PWA: Header Service-Worker-Allowed para permitir scope amplo caso sw.js seja servido diretamente.
 */
function interno_ufmg_sw_headers() {
	if ( isset( $_SERVER['REQUEST_URI'] ) ) {
		$request_uri = sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) );
		if ( strpos( $request_uri, 'sw.js' ) !== false ) {
			header( 'Service-Worker-Allowed: /' );
		}
	}
}
add_action( 'send_headers', 'interno_ufmg_sw_headers' );
