<?php
/**
 * Registro de Custom Post Types e Taxonomias
 *
 * @package Interno_UFMG
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Interno_UFMG_CPT {

	/**
	 * Inicializa os hooks do CPT.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_post_types' ) );
		add_action( 'init', array( __CLASS__, 'register_taxonomies' ) );

		// Customização das colunas na listagem do Admin
		add_filter( 'manage_interno_linha_posts_columns', array( __CLASS__, 'set_linha_columns' ) );
		add_action( 'manage_interno_linha_posts_custom_column', array( __CLASS__, 'render_linha_columns' ), 10, 2 );

		add_filter( 'manage_interno_ponto_posts_columns', array( __CLASS__, 'set_ponto_columns' ) );
		add_action( 'manage_interno_ponto_posts_custom_column', array( __CLASS__, 'render_ponto_columns' ), 10, 2 );
	}

	/**
	 * Registra os Custom Post Types: Linhas e Pontos.
	 */
	public static function register_post_types() {
		// 1. CPT: Linhas de Ônibus
		$linha_labels = array(
			'name'                  => _x( 'Linhas Internas', 'Post type general name', 'interno-ufmg' ),
			'singular_name'         => _x( 'Linha', 'Post type singular name', 'interno-ufmg' ),
			'menu_name'             => _x( 'Linhas', 'Admin Menu text', 'interno-ufmg' ),
			'name_admin_bar'        => _x( 'Linha Interna', 'Add New on Toolbar', 'interno-ufmg' ),
			'add_new'               => __( 'Adicionar Nova Linha', 'interno-ufmg' ),
			'add_new_item'          => __( 'Adicionar Nova Linha', 'interno-ufmg' ),
			'new_item'              => __( 'Nova Linha', 'interno-ufmg' ),
			'edit_item'             => __( 'Editar Linha', 'interno-ufmg' ),
			'view_item'             => __( 'Ver Linha', 'interno-ufmg' ),
			'all_items'             => __( 'Todas as Linhas', 'interno-ufmg' ),
			'search_items'          => __( 'Buscar Linhas', 'interno-ufmg' ),
			'not_found'             => __( 'Nenhuma linha encontrada.', 'interno-ufmg' ),
			'not_found_in_trash'    => __( 'Nenhuma linha na lixeira.', 'interno-ufmg' ),
		);

		$linha_args = array(
			'labels'             => $linha_labels,
			'public'             => true,
			'publicly_queryable' => true,
			'show_ui'            => true,
			'show_in_menu'       => 'interno-ufmg',
			'query_var'          => true,
			'rewrite'            => array( 'slug' => 'linhas-ufmg' ),
			'capability_type'    => 'post',
			'has_archive'        => true,
			'hierarchical'       => false,
			'menu_position'      => 30,
			'menu_icon'          => 'dashicons-bus',
			'supports'           => array( 'title', 'editor' ),
			'show_in_rest'       => true,
		);

		register_post_type( 'interno_linha', $linha_args );

		// 2. CPT: Pontos e Paradas
		$ponto_labels = array(
			'name'                  => _x( 'Pontos de Parada', 'Post type general name', 'interno-ufmg' ),
			'singular_name'         => _x( 'Ponto de Parada', 'Post type singular name', 'interno-ufmg' ),
			'menu_name'             => _x( 'Pontos de Parada', 'Admin Menu text', 'interno-ufmg' ),
			'name_admin_bar'        => _x( 'Ponto de Parada', 'Add New on Toolbar', 'interno-ufmg' ),
			'add_new'               => __( 'Adicionar Novo Ponto', 'interno-ufmg' ),
			'add_new_item'          => __( 'Adicionar Novo Ponto', 'interno-ufmg' ),
			'new_item'              => __( 'Novo Ponto', 'interno-ufmg' ),
			'edit_item'             => __( 'Editar Ponto', 'interno-ufmg' ),
			'view_item'             => __( 'Ver Ponto', 'interno-ufmg' ),
			'all_items'             => __( 'Pontos de Parada', 'interno-ufmg' ),
			'search_items'          => __( 'Buscar Pontos', 'interno-ufmg' ),
			'not_found'             => __( 'Nenhum ponto encontrado.', 'interno-ufmg' ),
			'not_found_in_trash'    => __( 'Nenhum ponto na lixeira.', 'interno-ufmg' ),
		);

		$ponto_args = array(
			'labels'             => $ponto_labels,
			'public'             => false,
			'publicly_queryable' => false,
			'show_ui'            => true,
			'show_in_menu'       => 'interno-ufmg', // Agrupado no menu principal do plugin
			'query_var'          => false,
			'rewrite'            => false,
			'capability_type'    => 'post',
			'has_archive'        => false,
			'hierarchical'       => false,
			'supports'           => array( 'title', 'editor' ),
			'show_in_rest'       => true,
		);

		register_post_type( 'interno_ponto', $ponto_args );
	}

	/**
	 * Registra a taxonomia de Campus / Unidade da UFMG.
	 */
	public static function register_taxonomies() {
		$campus_labels = array(
			'name'              => _x( 'Campi / Unidades', 'taxonomy general name', 'interno-ufmg' ),
			'singular_name'     => _x( 'Campus / Unidade', 'taxonomy singular name', 'interno-ufmg' ),
			'search_items'      => __( 'Buscar Campi', 'interno-ufmg' ),
			'all_items'         => __( 'Todos os Campi', 'interno-ufmg' ),
			'parent_item'       => __( 'Campus Pai', 'interno-ufmg' ),
			'parent_item_colon' => __( 'Campus Pai:', 'interno-ufmg' ),
			'edit_item'         => __( 'Editar Campus', 'interno-ufmg' ),
			'update_item'       => __( 'Atualizar Campus', 'interno-ufmg' ),
			'add_new_item'      => __( 'Adicionar Novo Campus', 'interno-ufmg' ),
			'new_item_name'     => __( 'Nome do Novo Campus', 'interno-ufmg' ),
			'menu_name'         => __( 'Campi / Unidades', 'interno-ufmg' ),
		);

		$campus_args = array(
			'hierarchical'      => true,
			'labels'            => $campus_labels,
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => true,
			'rewrite'           => array( 'slug' => 'campus' ),
			'show_in_rest'      => true,
		);

		register_taxonomy( 'interno_campus', array( 'interno_linha', 'interno_ponto' ), $campus_args );
	}

	/**
	 * Define as colunas da listagem de Linhas no Admin.
	 */
	public static function set_linha_columns( $columns ) {
		$new_columns = array();
		$new_columns['cb']             = $columns['cb'];
		$new_columns['numero_linha']   = __( 'Número/Código', 'interno-ufmg' );
		$new_columns['title']          = __( 'Nome da Linha', 'interno-ufmg' );
		$new_columns['taxonomy-interno_campus'] = __( 'Campus', 'interno-ufmg' );
		$new_columns['cor_linha']      = __( 'Cor Identificadora', 'interno-ufmg' );
		$new_columns['shortcode']      = __( 'Shortcode', 'interno-ufmg' );
		$new_columns['date']           = $columns['date'];
		return $new_columns;
	}

	/**
	 * Renderiza os dados das colunas de Linhas no Admin.
	 */
	public static function render_linha_columns( $column, $post_id ) {
		switch ( $column ) {
			case 'numero_linha':
				$numero = get_post_meta( $post_id, '_interno_numero_linha', true );
				echo esc_html( $numero ? $numero : '—' );
				break;
			case 'cor_linha':
				$cor = get_post_meta( $post_id, '_interno_cor_linha', true );
				if ( $cor ) {
					printf(
						'<span style="display:inline-block;width:16px;height:16px;border-radius:3px;background-color:%s;vertical-align:middle;margin-right:6px;border:1px solid #ccc;"></span><code>%s</code>',
						esc_attr( $cor ),
						esc_html( $cor )
					);
				} else {
					echo '—';
				}
				break;
			case 'shortcode':
				echo '<code>[interno_ufmg_rotas id="' . esc_attr( $post_id ) . '"]</code>';
				break;
		}
	}

	/**
	 * Define as colunas da listagem de Pontos no Admin.
	 */
	public static function set_ponto_columns( $columns ) {
		$new_columns = array();
		$new_columns['cb']             = $columns['cb'];
		$new_columns['title']          = __( 'Nome do Ponto', 'interno-ufmg' );
		$new_columns['taxonomy-interno_campus'] = __( 'Campus', 'interno-ufmg' );
		$new_columns['coordenadas']    = __( 'Coordenadas (Lat, Lng)', 'interno-ufmg' );
		$new_columns['date']           = $columns['date'];
		return $new_columns;
	}

	/**
	 * Renderiza os dados das colunas de Pontos no Admin.
	 */
	public static function render_ponto_columns( $column, $post_id ) {
		switch ( $column ) {
			case 'coordenadas':
				$lat = get_post_meta( $post_id, '_interno_ponto_lat', true );
				$lng = get_post_meta( $post_id, '_interno_ponto_lng', true );
				if ( $lat && $lng ) {
					echo esc_html( "{$lat}, {$lng}" );
				} else {
					echo '<span style="color:#999;">' . esc_html__( 'Não informado', 'interno-ufmg' ) . '</span>';
				}
				break;
		}
	}
}
