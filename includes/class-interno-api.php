<?php
/**
 * Endpoints REST e fallback AJAX para linhas, rotas e paradas.
 *
 * Toda a leitura de dados é delegada a Interno_UFMG_Data, que resolve tanto os
 * dados cadastrados no banco quanto os arquivos JSON embutidos em /data.
 *
 * @package Interno_UFMG
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Interno_UFMG_API {

	/**
	 * Registra as rotas REST e endpoints AJAX.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_rest_routes' ) );

		add_action( 'wp_ajax_interno_get_rotas', array( __CLASS__, 'ajax_get_rotas' ) );
		add_action( 'wp_ajax_nopriv_interno_get_rotas', array( __CLASS__, 'ajax_get_rotas' ) );
	}

	/**
	 * Categoria de operação do dia atual.
	 *
	 * @return string
	 */
	public static function get_current_day_category() {
		return Interno_UFMG_Data::get_current_day_category();
	}

	/**
	 * Registra a rota REST /wp-json/interno-ufmg/v1/rotas.
	 */
	public static function register_rest_routes() {
		register_rest_route(
			'interno-ufmg/v1',
			'/rotas',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_rotas_rest' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Resposta para a requisição AJAX.
	 */
	public static function ajax_get_rotas() {
		wp_send_json_success( self::build_rotas_payload() );
	}

	/**
	 * Callback REST.
	 *
	 * @param WP_REST_Request|null $request Requisição.
	 * @return WP_REST_Response
	 */
	public static function get_rotas_rest( $request = null ) {
		return rest_ensure_response( self::build_rotas_payload() );
	}

	/**
	 * Payload completo de linhas e paradas.
	 *
	 * @return array
	 */
	public static function build_rotas_payload() {
		return Interno_UFMG_Data::get_payload();
	}

	/**
	 * Compatibilidade: label curto de uma variante.
	 *
	 * @param string $nome Nome da variante.
	 * @return string
	 */
	public static function get_sublinha_short_label( $nome ) {
		return Interno_UFMG_Data::get_variant_badge( $nome );
	}

	/**
	 * Compatibilidade: slug de uma variante.
	 *
	 * @param string $nome Nome da variante.
	 * @return string
	 */
	public static function get_sublinha_slug( $nome ) {
		return Interno_UFMG_Data::get_variant_slug( $nome );
	}

	/**
	 * Compatibilidade: descrição de uma variante.
	 *
	 * @param string $nome Nome da variante.
	 * @return string
	 */
	public static function get_sublinha_description( $nome ) {
		return Interno_UFMG_Data::get_variant_description( $nome );
	}
}
