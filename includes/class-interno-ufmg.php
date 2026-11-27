<?php
/**
 * Classe principal do plugin Interno UFMG
 *
 * @package Interno_UFMG
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Interno_UFMG {

	/**
	 * Instância única da classe (Singleton).
	 *
	 * @var Interno_UFMG|null
	 */
	private static $instance = null;

	/**
	 * Recupera a instância da classe.
	 *
	 * @return Interno_UFMG
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Construtor privado para padrão Singleton.
	 */
	private function __construct() {
		$this->load_dependencies();
		$this->init_hooks();
	}

	/**
	 * Carrega os arquivos de dependência.
	 */
	private function load_dependencies() {
		require_once INTERNO_UFMG_PLUGIN_DIR . 'includes/class-interno-data.php';
		require_once INTERNO_UFMG_PLUGIN_DIR . 'includes/class-interno-cpt.php';
		require_once INTERNO_UFMG_PLUGIN_DIR . 'includes/class-interno-metaboxes.php';
		require_once INTERNO_UFMG_PLUGIN_DIR . 'includes/class-interno-api.php';
		require_once INTERNO_UFMG_PLUGIN_DIR . 'includes/class-interno-shortcode.php';
		require_once INTERNO_UFMG_PLUGIN_DIR . 'admin/importador.php';
	}

	/**
	 * Inicializa os hooks do WordPress.
	 */
	private function init_hooks() {
		add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_frontend_assets' ) );

		// Inicializa o registro de Custom Post Types
		Interno_UFMG_CPT::init();

		// Inicializa os Meta Boxes do Admin
		Interno_UFMG_Metaboxes::init();

		// Inicializa o Provedor de Dados REST API / AJAX
		Interno_UFMG_API::init();

		// Inicializa o Shortcode do Frontend
		Interno_UFMG_Shortcode::init();

		// Inicializa o Importador de Dados
		Interno_UFMG_Importador::init();
	}

	/**
	 * Registra os assets do Frontend (Leaflet, Ant Path, Mapa e UI do Plugin).
	 *
	 * O enfileiramento acontece no shortcode, para não carregar o mapa em páginas
	 * que não o utilizam.
	 */
	public function register_frontend_assets() {
		// Ícones Dashicons do WordPress no Frontend
		if ( ! wp_style_is( 'dashicons', 'registered' ) ) {
			wp_register_style( 'dashicons', includes_url( 'css/dashicons.min.css' ), array(), null );
		}

		// Leaflet Core
		wp_register_style(
			'leaflet-css',
			INTERNO_UFMG_PLUGIN_URL . 'public/vendor/leaflet/leaflet.css',
			array(),
			'1.9.4'
		);
		wp_register_script(
			'leaflet-js',
			INTERNO_UFMG_PLUGIN_URL . 'public/vendor/leaflet/leaflet.js',
			array(),
			'1.9.4',
			true
		);

		// Leaflet Ant Path (Animação das rotas)
		wp_register_script(
			'leaflet-ant-path-js',
			INTERNO_UFMG_PLUGIN_URL . 'public/vendor/leaflet-ant-path/leaflet-ant-path.js',
			array( 'leaflet-js' ),
			'1.3.0',
			true
		);

		// Estilos públicos do plugin (Design e Acessibilidade)
		wp_register_style(
			'interno-ufmg-public-css',
			INTERNO_UFMG_PLUGIN_URL . 'public/css/public.css',
			array( 'leaflet-css', 'dashicons' ),
			INTERNO_UFMG_VERSION
		);

		// Script Vanilla JS do mapa interativo
		wp_register_script(
			'interno-ufmg-mapa-js',
			INTERNO_UFMG_PLUGIN_URL . 'public/js/mapa-interno.js',
			array( 'leaflet-js', 'leaflet-ant-path-js' ),
			INTERNO_UFMG_VERSION,
			true
		);

		// Script Vanilla JS para UI (Tabs, Seletor de Linhas, Timeline)
		wp_register_script(
			'interno-ufmg-public-ui-js',
			INTERNO_UFMG_PLUGIN_URL . 'public/js/public-ui.js',
			array( 'interno-ufmg-mapa-js' ),
			INTERNO_UFMG_VERSION,
			true
		);

		// Passa configurações e endpoints para o script Vanilla JS
		wp_localize_script(
			'interno-ufmg-mapa-js',
			'internoUfmgConfig',
			array(
				'restUrl'   => esc_url_raw( rest_url( 'interno-ufmg/v1/rotas' ) ),
				'ajaxUrl'   => esc_url_raw( admin_url( 'admin-ajax.php' ) ),
				'pluginUrl' => esc_url_raw( INTERNO_UFMG_PLUGIN_URL ),
				'dayCat'    => Interno_UFMG_Data::get_current_day_category(),
				'i18n'      => array(
					'partindoAgora' => __( 'Partindo agora', 'interno-ufmg' ),
					/* translators: 1: Minutes until departure */
					'emMinutos'     => __( 'Em %d min', 'interno-ufmg' ),
					/* translators: 1: Hours until departure, 2: Minutes until departure */
					'emHorasMinutos'=> __( 'Em %1$dh %2$dmin', 'interno-ufmg' ),
					'amanha'        => __( 'Amanhã', 'interno-ufmg' ),
					'segunda'       => __( 'Segunda', 'interno-ufmg' ),
				),
				'center'    => array(
					'lat'  => -19.8690,
					'lng'  => -43.9664,
					'zoom' => 15,
				),
				'bounds'    => array(
					'southWest' => array( -19.890, -43.990 ),
					'northEast' => array( -19.845, -43.940 ),
				),
			)
		);

	}

	/**
	 * Carrega arquivos de tradução.
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'interno-ufmg',
			false,
			dirname( INTERNO_UFMG_PLUGIN_BASENAME ) . '/languages'
		);
	}
}
