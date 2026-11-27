<?php
/**
 * Meta boxes de Pontos e Linhas.
 *
 * A linha é editada em dois blocos: identificação (número e cor) e "Rotas e
 * Trajetos", onde cada variante de trajeto tem período, horários, itinerário e
 * traçado próprios.
 *
 * @package Interno_UFMG
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Interno_UFMG_Metaboxes {

	/**
	 * Inicializa os hooks de meta boxes e scripts administrativos.
	 */
	public static function init() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'register_meta_boxes' ) );
		add_action( 'save_post', array( __CLASS__, 'save_meta_boxes' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );
	}

	/**
	 * Enfileira scripts e estilos nas telas de edição dos CPTs.
	 *
	 * @param string $hook_suffix Sufixo da página atual do admin.
	 */
	public static function enqueue_admin_assets( $hook_suffix ) {
		if ( ! in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}

		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->post_type, array( 'interno_ponto', 'interno_linha' ), true ) ) {
			return;
		}

		wp_enqueue_style( 'leaflet-css', INTERNO_UFMG_PLUGIN_URL . 'public/vendor/leaflet/leaflet.css', array(), '1.9.4' );
		wp_enqueue_script( 'leaflet-js', INTERNO_UFMG_PLUGIN_URL . 'public/vendor/leaflet/leaflet.js', array(), '1.9.4', true );

		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );

		wp_enqueue_style(
			'interno-ufmg-admin-css',
			INTERNO_UFMG_PLUGIN_URL . 'admin/css/admin.css',
			array( 'wp-color-picker', 'leaflet-css' ),
			INTERNO_UFMG_VERSION
		);

		wp_enqueue_script(
			'interno-ufmg-admin-js',
			INTERNO_UFMG_PLUGIN_URL . 'admin/js/admin.js',
			array( 'jquery', 'wp-color-picker', 'leaflet-js' ),
			INTERNO_UFMG_VERSION,
			true
		);

		wp_localize_script(
			'interno-ufmg-admin-js',
			'internoAdminData',
			array(
				'postType'      => $screen->post_type,
				'defaultCenter' => array(
					'lat'  => -19.8690,
					'lng'  => -43.9664,
					'zoom' => 15,
				),
				'allPontos'     => self::get_pontos_for_picker(),
				'categorias'    => Interno_UFMG_Data::LABELS_CATEGORIA,
				'i18n'          => array(
					'clickToSet'     => __( 'Clique no mapa para posicionar o ponto', 'interno-ufmg' ),
					'remove'         => __( 'Remover', 'interno-ufmg' ),
					'invalidTime'    => __( 'Informe um horário válido (HH:MM).', 'interno-ufmg' ),
					'timeExists'     => __( 'Este horário já foi adicionado neste trajeto.', 'interno-ufmg' ),
					'geoJsonValid'   => __( 'GeoJSON válido.', 'interno-ufmg' ),
					'geoJsonInvalid' => __( 'GeoJSON inválido. Verifique a sintaxe.', 'interno-ufmg' ),
					'needsName'      => __( 'Dê um nome ao trajeto.', 'interno-ufmg' ),
					'confirmRemove'  => __( 'Remover este trajeto da linha?', 'interno-ufmg' ),
				),
			)
		);
	}

	/**
	 * Paradas disponíveis para o seletor de itinerário.
	 *
	 * @return array
	 */
	public static function get_pontos_for_picker() {
		$pontos = get_posts(
			array(
				'post_type'      => 'interno_ponto',
				'posts_per_page' => -1,
				'post_status'    => 'any',
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);

		$out = array();
		foreach ( $pontos as $ponto ) {
			$out[] = array(
				'id'    => $ponto->ID,
				'title' => $ponto->post_title,
				'code'  => (string) get_post_meta( $ponto->ID, '_interno_ponto_id_externo', true ),
				'lat'   => (float) get_post_meta( $ponto->ID, '_interno_ponto_lat', true ),
				'lng'   => (float) get_post_meta( $ponto->ID, '_interno_ponto_lng', true ),
			);
		}

		return $out;
	}

	/**
	 * Registra os meta boxes.
	 */
	public static function register_meta_boxes() {
		add_meta_box(
			'interno_ponto_coords_mb',
			__( 'Localização e Coordenadas do Ponto', 'interno-ufmg' ),
			array( __CLASS__, 'render_ponto_coords_mb' ),
			'interno_ponto',
			'normal',
			'high'
		);

		add_meta_box(
			'interno_linha_info_mb',
			__( 'Identificação da Linha', 'interno-ufmg' ),
			array( __CLASS__, 'render_linha_info_mb' ),
			'interno_linha',
			'normal',
			'high'
		);

		add_meta_box(
			'interno_linha_rotas_mb',
			__( 'Rotas e Trajetos (horários, itinerário e mapa)', 'interno-ufmg' ),
			array( __CLASS__, 'render_linha_rotas_mb' ),
			'interno_linha',
			'normal',
			'high'
		);
	}

	/**
	 * Meta box de coordenadas do ponto.
	 *
	 * @param WP_Post $post Post atual.
	 */
	public static function render_ponto_coords_mb( $post ) {
		wp_nonce_field( 'interno_ponto_save_meta', 'interno_ponto_nonce' );

		$lat        = get_post_meta( $post->ID, '_interno_ponto_lat', true );
		$lng        = get_post_meta( $post->ID, '_interno_ponto_lng', true );
		$referencia = get_post_meta( $post->ID, '_interno_ponto_referencia', true );
		$id_externo = get_post_meta( $post->ID, '_interno_ponto_id_externo', true );
		?>
		<div class="interno-metabox-wrapper">
			<p class="description">
				<?php esc_html_e( 'Clique no mapa interativo abaixo ou arraste o marcador para preencher a Latitude e Longitude automaticamente.', 'interno-ufmg' ); ?>
			</p>

			<div class="interno-coords-grid">
				<div class="interno-field-group">
					<label for="interno_ponto_id_externo"><strong><?php esc_html_e( 'Código da Parada (Ex: P01):', 'interno-ufmg' ); ?></strong></label>
					<input type="text" id="interno_ponto_id_externo" name="interno_ponto_id_externo" value="<?php echo esc_attr( $id_externo ); ?>" placeholder="P01" class="small-text" style="width: 100px;" />
				</div>

				<div class="interno-field-group">
					<label for="interno_ponto_lat"><strong><?php esc_html_e( 'Latitude:', 'interno-ufmg' ); ?></strong></label>
					<input type="text" id="interno_ponto_lat" name="interno_ponto_lat" value="<?php echo esc_attr( $lat ); ?>" placeholder="-19.869045" class="regular-text" />
				</div>

				<div class="interno-field-group">
					<label for="interno_ponto_lng"><strong><?php esc_html_e( 'Longitude:', 'interno-ufmg' ); ?></strong></label>
					<input type="text" id="interno_ponto_lng" name="interno_ponto_lng" value="<?php echo esc_attr( $lng ); ?>" placeholder="-43.966412" class="regular-text" />
				</div>

				<div class="interno-field-group interno-field-full">
					<label for="interno_ponto_referencia"><strong><?php esc_html_e( 'Ponto de Referência:', 'interno-ufmg' ); ?></strong></label>
					<input type="text" id="interno_ponto_referencia" name="interno_ponto_referencia" value="<?php echo esc_attr( $referencia ); ?>" placeholder="Ex: Em frente à Reitoria" class="large-text" />
				</div>
			</div>

			<div class="interno-map-admin-container">
				<div class="interno-map-toolbar">
					<span class="dashicons dashicons-location"></span>
					<em><?php esc_html_e( 'Mapa do Campus UFMG — clique para posicionar o ponto', 'interno-ufmg' ); ?></em>
					<button type="button" class="button button-small" id="interno-reset-coords">
						<?php esc_html_e( 'Centralizar no Campus Pampulha', 'interno-ufmg' ); ?>
					</button>
				</div>
				<div id="interno-ponto-map" style="height: 380px; width: 100%; border-radius: 4px; border: 1px solid #ccd0d4;"></div>
			</div>
		</div>
		<?php
	}

	/**
	 * Meta box de identificação da linha.
	 *
	 * @param WP_Post $post Post atual.
	 */
	public static function render_linha_info_mb( $post ) {
		wp_nonce_field( 'interno_linha_save_meta', 'interno_linha_nonce' );

		$cor    = get_post_meta( $post->ID, '_interno_cor_linha', true );
		$numero = get_post_meta( $post->ID, '_interno_numero_linha', true );
		$tipo   = get_post_meta( $post->ID, '_interno_tipo_trajeto', true );

		if ( empty( $cor ) ) {
			$cor = '#003366';
		}
		if ( empty( $tipo ) ) {
			$tipo = 'circular';
		}
		?>
		<div class="interno-metabox-wrapper">
			<div class="interno-form-row">
				<div class="interno-form-col">
					<label for="interno_numero_linha"><strong><?php esc_html_e( 'Número / Código:', 'interno-ufmg' ); ?></strong></label><br />
					<input type="text" id="interno_numero_linha" name="interno_numero_linha" value="<?php echo esc_attr( $numero ); ?>" placeholder="01" class="regular-text" />
					<p class="description"><?php esc_html_e( 'Exibido nos botões e cartões de horário. Ex: 01, 03, A.', 'interno-ufmg' ); ?></p>
				</div>

				<div class="interno-form-col">
					<label for="interno_cor_linha"><strong><?php esc_html_e( 'Cor da Linha:', 'interno-ufmg' ); ?></strong></label><br />
					<input type="text" id="interno_cor_linha" name="interno_cor_linha" value="<?php echo esc_attr( $cor ); ?>" class="interno-color-field" data-default-color="#003366" />
					<p class="description"><?php esc_html_e( 'Usada no traçado do mapa e nos identificadores visuais.', 'interno-ufmg' ); ?></p>
				</div>

				<div class="interno-form-col">
					<label for="interno_tipo_trajeto"><strong><?php esc_html_e( 'Tipo de Trajeto:', 'interno-ufmg' ); ?></strong></label><br />
					<select id="interno_tipo_trajeto" name="interno_tipo_trajeto">
						<option value="circular" <?php selected( $tipo, 'circular' ); ?>><?php esc_html_e( 'Circular', 'interno-ufmg' ); ?></option>
						<option value="ida_volta" <?php selected( $tipo, 'ida_volta' ); ?>><?php esc_html_e( 'Ida e Volta', 'interno-ufmg' ); ?></option>
					</select>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Meta box de rotas/trajetos da linha.
	 *
	 * @param WP_Post $post Post atual.
	 */
	public static function render_linha_rotas_mb( $post ) {
		$rotas = self::get_rotas_para_edicao( $post->ID );
		$pontos = self::get_pontos_for_picker();
		?>
		<div class="interno-metabox-wrapper interno-rotas-manager" id="interno-rotas-manager">
			<p class="description">
				<?php esc_html_e( 'Cada trajeto tem período de operação, horários, ordem de paradas e traçado próprios. Cadastre um trajeto por variante (ex.: Principal, Retorno na Área Militar, Atendimento ao BH-Tec) e um por período quando o horário mudar.', 'interno-ufmg' ); ?>
			</p>

			<div id="interno-rotas-list">
				<?php
				foreach ( $rotas as $index => $rota ) {
					self::render_rota_card( $index, $rota, $pontos );
				}
				?>
			</div>

			<p>
				<button type="button" class="button button-primary" id="btn-add-rota" style="background:#003366; border-color:#002244;">
					<span class="dashicons dashicons-plus-alt2" style="vertical-align:middle;"></span>
					<?php esc_html_e( 'Adicionar trajeto', 'interno-ufmg' ); ?>
				</button>
			</p>

			<template id="interno-rota-template">
				<?php self::render_rota_card( '__INDEX__', self::get_rota_vazia(), $pontos ); ?>
			</template>
		</div>
		<?php
	}

	/**
	 * Estrutura vazia de uma rota (para o template do JS).
	 *
	 * @return array
	 */
	private static function get_rota_vazia() {
		return array(
			'idRota'       => '',
			'nome'         => '',
			'categoriaDia' => 'dias_uteis',
			'horarios'     => array(),
			'pontos'       => array(),
			'geojson'      => '',
		);
	}

	/**
	 * Rotas de uma linha no formato de edição.
	 *
	 * @param int $post_id ID da linha.
	 * @return array
	 */
	private static function get_rotas_para_edicao( $post_id ) {
		$rotas = get_post_meta( $post_id, '_interno_rotas', true );

		if ( is_array( $rotas ) && ! empty( $rotas ) ) {
			$out = array();
			foreach ( $rotas as $rota ) {
				$out[] = array(
					'idRota'       => isset( $rota['idRota'] ) ? (string) $rota['idRota'] : '',
					'nome'         => isset( $rota['nome'] ) ? (string) $rota['nome'] : 'Principal',
					'categoriaDia' => Interno_UFMG_Data::normalize_categoria( isset( $rota['categoriaDia'] ) ? $rota['categoriaDia'] : 'dias_uteis' ),
					'horarios'     => self::normalize_horarios( isset( $rota['horarios'] ) ? $rota['horarios'] : array() ),
					'pontos'       => isset( $rota['pontos'] ) && is_array( $rota['pontos'] ) ? array_map( 'absint', $rota['pontos'] ) : array(),
					'geojson'      => isset( $rota['geojson'] ) && is_array( $rota['geojson'] ) ? wp_json_encode( $rota['geojson'] ) : (string) ( $rota['geojson'] ?? '' ),
				);
			}
			return $out;
		}

		// Conversão a partir dos campos legados (linhas cadastradas/importadas antes).
		$sublinhas = get_post_meta( $post_id, '_interno_sublinhas', true );
		if ( is_array( $sublinhas ) && ! empty( $sublinhas ) ) {
			$out = array();
			foreach ( $sublinhas as $sub ) {
				$coords = isset( $sub['coordenadasTrajeto'] ) ? $sub['coordenadasTrajeto'] : array();
				$out[]  = array(
					'idRota'       => isset( $sub['idRota'] ) ? (string) $sub['idRota'] : '',
					'nome'         => ! empty( $sub['sublinha'] ) ? (string) $sub['sublinha'] : 'Principal',
					'categoriaDia' => Interno_UFMG_Data::normalize_categoria( isset( $sub['categoriaDia'] ) ? $sub['categoriaDia'] : 'dias_uteis' ),
					'horarios'     => self::normalize_horarios( isset( $sub['horarios'] ) ? $sub['horarios'] : array() ),
					'pontos'       => isset( $sub['itinerarioWpIds'] ) && is_array( $sub['itinerarioWpIds'] ) ? array_map( 'absint', $sub['itinerarioWpIds'] ) : array(),
					'geojson'      => self::geojson_string_from_coords( $coords ),
				);
			}
			return $out;
		}

		$horarios = get_post_meta( $post_id, '_interno_horarios', true );
		if ( ! is_array( $horarios ) || empty( $horarios ) ) {
			return array( self::get_rota_vazia() );
		}

		$pontos_ids = get_post_meta( $post_id, '_interno_pontos_linha', true );
		$geojson    = (string) get_post_meta( $post_id, '_interno_geojson_rota', true );

		$out = array();
		foreach ( Interno_UFMG_Data::CATEGORIAS as $categoria ) {
			$lista = isset( $horarios[ $categoria ] ) ? self::normalize_horarios( $horarios[ $categoria ] ) : array();
			if ( empty( $lista ) ) {
				continue;
			}
			$out[] = array(
				'idRota'       => 'principal-' . $categoria,
				'nome'         => 'Principal',
				'categoriaDia' => $categoria,
				'horarios'     => $lista,
				'pontos'       => is_array( $pontos_ids ) ? array_map( 'absint', $pontos_ids ) : array(),
				'geojson'      => $geojson,
			);
		}

		return empty( $out ) ? array( self::get_rota_vazia() ) : $out;
	}

	/**
	 * Normaliza uma lista de horários para array de strings HH:MM.
	 *
	 * @param array $horarios Lista bruta.
	 * @return array
	 */
	private static function normalize_horarios( $horarios ) {
		$out = array();
		foreach ( (array) $horarios as $h ) {
			$h = is_array( $h ) ? ( isset( $h['hora'] ) ? $h['hora'] : '' ) : $h;
			$h = trim( (string) $h );
			if ( preg_match( '/^\d{1,2}:\d{2}$/', $h ) ) {
				$out[] = str_pad( $h, 5, '0', STR_PAD_LEFT );
			}
		}
		$out = array_values( array_unique( $out ) );
		sort( $out );
		return $out;
	}

	/**
	 * Converte uma lista de coordenadas [lat, lng] em string GeoJSON.
	 *
	 * @param array $coords Coordenadas.
	 * @return string
	 */
	private static function geojson_string_from_coords( $coords ) {
		$geojson = array();
		foreach ( (array) $coords as $pt ) {
			if ( is_array( $pt ) && count( $pt ) >= 2 ) {
				$geojson[] = array( (float) $pt[1], (float) $pt[0] );
			}
		}
		if ( count( $geojson ) < 2 ) {
			return '';
		}
		return wp_json_encode(
			array(
				'type'        => 'LineString',
				'coordinates' => $geojson,
			)
		);
	}

	/**
	 * Renderiza um cartão de trajeto.
	 *
	 * @param int|string $index  Índice do cartão.
	 * @param array      $rota   Dados da rota.
	 * @param array      $pontos Paradas disponíveis.
	 */
	private static function render_rota_card( $index, $rota, $pontos ) {
		$prefix = 'interno_rotas[' . $index . ']';
		?>
		<div class="interno-rota-card" data-index="<?php echo esc_attr( $index ); ?>">
			<div class="interno-rota-card-header">
				<strong>
					<?php esc_html_e( 'Trajeto', 'interno-ufmg' ); ?>
					<span class="interno-rota-seq"></span>
				</strong>
				<button type="button" class="button-link interno-rota-remove" title="<?php esc_attr_e( 'Remover trajeto', 'interno-ufmg' ); ?>">
					<span class="dashicons dashicons-trash"></span>
				</button>
			</div>

			<div class="interno-form-row">
				<div class="interno-form-col">
					<label><strong><?php esc_html_e( 'Nome do trajeto:', 'interno-ufmg' ); ?></strong></label>
					<input type="text" class="regular-text interno-rota-nome" name="<?php echo esc_attr( $prefix . '[nome]' ); ?>" value="<?php echo esc_attr( $rota['nome'] ); ?>" placeholder="Principal" />
				</div>

				<div class="interno-form-col">
					<label><strong><?php esc_html_e( 'Período de operação:', 'interno-ufmg' ); ?></strong></label>
					<select name="<?php echo esc_attr( $prefix . '[categoriaDia]' ); ?>">
						<?php foreach ( Interno_UFMG_Data::LABELS_CATEGORIA as $chave => $label ) : ?>
							<option value="<?php echo esc_attr( $chave ); ?>" <?php selected( $rota['categoriaDia'], $chave ); ?>>
								<?php echo esc_html( $label ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="interno-form-col">
					<label><strong><?php esc_html_e( 'Código (opcional):', 'interno-ufmg' ); ?></strong></label>
					<input type="text" class="small-text" name="<?php echo esc_attr( $prefix . '[idRota]' ); ?>" value="<?php echo esc_attr( $rota['idRota'] ); ?>" placeholder="DU31" />
				</div>
			</div>

			<!-- Horários -->
			<div class="interno-rota-block">
				<h4><?php esc_html_e( '1. Horários de partida', 'interno-ufmg' ); ?></h4>
				<div class="interno-rota-add-time">
					<input type="time" class="interno-rota-time-input" />
					<button type="button" class="button interno-rota-btn-add-time"><?php esc_html_e( 'Adicionar', 'interno-ufmg' ); ?></button>
					<details class="interno-rota-bulk">
						<summary class="button button-secondary"><?php esc_html_e( 'Em lote', 'interno-ufmg' ); ?></summary>
						<textarea class="interno-rota-bulk-input" rows="2" class="large-text" placeholder="06:10, 06:50, 07:30"></textarea>
						<button type="button" class="button interno-rota-btn-add-bulk"><?php esc_html_e( 'Inserir todos', 'interno-ufmg' ); ?></button>
					</details>
				</div>
				<div class="interno-times-grid interno-rota-times">
					<?php foreach ( $rota['horarios'] as $hora ) : ?>
						<div class="interno-time-chip" data-time="<?php echo esc_attr( $hora ); ?>">
							<span class="dashicons dashicons-clock"></span>
							<strong><?php echo esc_html( $hora ); ?></strong>
							<button type="button" class="interno-remove-time" title="<?php esc_attr_e( 'Remover horário', 'interno-ufmg' ); ?>">&times;</button>
							<input type="hidden" name="<?php echo esc_attr( $prefix . '[horarios][]' ); ?>" value="<?php echo esc_attr( $hora ); ?>" />
						</div>
					<?php endforeach; ?>
				</div>
			</div>

			<!-- Itinerário -->
			<div class="interno-rota-block">
				<h4><?php esc_html_e( '2. Itinerário (ordem das paradas)', 'interno-ufmg' ); ?></h4>
				<div class="interno-rota-add-ponto">
					<select class="interno-rota-ponto-picker">
						<option value=""><?php esc_html_e( '-- Escolha um ponto de parada --', 'interno-ufmg' ); ?></option>
						<?php foreach ( $pontos as $ponto ) : ?>
							<option value="<?php echo esc_attr( $ponto['id'] ); ?>" data-title="<?php echo esc_attr( $ponto['title'] ); ?>">
								<?php echo esc_html( $ponto['code'] ? $ponto['code'] . ' — ' . $ponto['title'] : $ponto['title'] ); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<button type="button" class="button interno-rota-btn-add-ponto"><?php esc_html_e( 'Adicionar parada', 'interno-ufmg' ); ?></button>
					<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=interno_ponto' ) ); ?>" target="_blank" class="interno-rota-new-ponto">
						+ <?php esc_html_e( 'Novo ponto', 'interno-ufmg' ); ?>
					</a>
				</div>
				<ul class="interno-order-list interno-rota-pontos">
					<?php
					$seq = 1;
					foreach ( $rota['pontos'] as $ponto_id ) :
						$ponto_post = get_post( $ponto_id );
						if ( ! $ponto_post ) {
							continue;
						}
						$codigo = (string) get_post_meta( $ponto_id, '_interno_ponto_id_externo', true );
						?>
						<li class="interno-itinerario-item" data-id="<?php echo esc_attr( $ponto_id ); ?>">
							<span class="interno-seq-num"><?php echo esc_html( $seq++ ); ?></span>
							<span class="interno-ponto-title">
								<?php echo esc_html( ( $codigo ? $codigo . ' — ' : '' ) . $ponto_post->post_title ); ?>
							</span>
							<div class="interno-item-actions">
								<button type="button" class="button button-small btn-move-up" title="<?php esc_attr_e( 'Mover para cima', 'interno-ufmg' ); ?>">&#9650;</button>
								<button type="button" class="button button-small btn-move-down" title="<?php esc_attr_e( 'Mover para baixo', 'interno-ufmg' ); ?>">&#9660;</button>
								<button type="button" class="button button-small btn-remove-ponto" title="<?php esc_attr_e( 'Remover', 'interno-ufmg' ); ?>">&times;</button>
							</div>
							<input type="hidden" name="<?php echo esc_attr( $prefix . '[pontos][]' ); ?>" value="<?php echo esc_attr( $ponto_id ); ?>" />
						</li>
					<?php endforeach; ?>
				</ul>
			</div>

			<!-- GeoJSON -->
			<div class="interno-rota-block">
				<h4><?php esc_html_e( '3. Traçado no mapa (GeoJSON)', 'interno-ufmg' ); ?></h4>
				<p class="description">
					<?php esc_html_e( 'Opcional. Sem GeoJSON, o mapa liga as paradas do itinerário em linha reta.', 'interno-ufmg' ); ?>
				</p>
				<div class="interno-geojson-editor-box">
					<textarea class="large-text code interno-rota-geojson" name="<?php echo esc_attr( $prefix . '[geojson]' ); ?>" rows="6" placeholder='{"type":"LineString","coordinates":[[-43.9664,-19.869],[-43.9680,-19.8675]]}'><?php echo esc_textarea( $rota['geojson'] ); ?></textarea>
					<div class="interno-geojson-tools">
						<button type="button" class="button interno-rota-btn-preview">
							<span class="dashicons dashicons-visibility" style="vertical-align:middle;"></span>
							<?php esc_html_e( 'Validar e pré-visualizar', 'interno-ufmg' ); ?>
						</button>
						<span class="interno-status-msg"></span>
					</div>
				</div>
				<div class="interno-map-admin-container" style="margin-top:12px;">
					<div class="interno-rota-preview-map" style="height:260px; width:100%; border-radius:4px; border:1px solid #ccd0d4;"></div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Salva os meta boxes.
	 *
	 * @param int     $post_id ID do post.
	 * @param WP_Post $post    Post.
	 */
	public static function save_meta_boxes( $post_id, $post ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( 'interno_ponto' === $post->post_type ) {
			self::save_ponto( $post_id );
		}

		if ( 'interno_linha' === $post->post_type ) {
			self::save_linha( $post_id );
		}
	}

	/**
	 * Salva os dados do ponto.
	 *
	 * @param int $post_id ID do post.
	 */
	private static function save_ponto( $post_id ) {
		if ( ! isset( $_POST['interno_ponto_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['interno_ponto_nonce'] ) ), 'interno_ponto_save_meta' ) ) {
			return;
		}

		$campos = array(
			'interno_ponto_id_externo' => '_interno_ponto_id_externo',
			'interno_ponto_lat'        => '_interno_ponto_lat',
			'interno_ponto_lng'        => '_interno_ponto_lng',
			'interno_ponto_referencia' => '_interno_ponto_referencia',
		);

		foreach ( $campos as $campo => $meta_key ) {
			if ( isset( $_POST[ $campo ] ) ) {
				update_post_meta( $post_id, $meta_key, sanitize_text_field( wp_unslash( $_POST[ $campo ] ) ) );
			}
		}
	}

	/**
	 * Salva os dados da linha (identificação + rotas).
	 *
	 * @param int $post_id ID do post.
	 */
	private static function save_linha( $post_id ) {
		if ( ! isset( $_POST['interno_linha_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['interno_linha_nonce'] ) ), 'interno_linha_save_meta' ) ) {
			return;
		}

		if ( isset( $_POST['interno_numero_linha'] ) ) {
			update_post_meta( $post_id, '_interno_numero_linha', sanitize_text_field( wp_unslash( $_POST['interno_numero_linha'] ) ) );
		}

		if ( isset( $_POST['interno_cor_linha'] ) ) {
			$cor = sanitize_hex_color( wp_unslash( $_POST['interno_cor_linha'] ) );
			update_post_meta( $post_id, '_interno_cor_linha', $cor ? $cor : '#003366' );
		}

		if ( isset( $_POST['interno_tipo_trajeto'] ) ) {
			$tipo = sanitize_key( wp_unslash( $_POST['interno_tipo_trajeto'] ) );
			update_post_meta( $post_id, '_interno_tipo_trajeto', in_array( $tipo, array( 'circular', 'ida_volta' ), true ) ? $tipo : 'circular' );
		}

		$rotas = self::sanitize_rotas( isset( $_POST['interno_rotas'] ) ? wp_unslash( $_POST['interno_rotas'] ) : array() ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		update_post_meta( $post_id, '_interno_rotas', $rotas );

		self::sync_legacy_meta( $post_id, $rotas );
	}

	/**
	 * Sanitiza a lista de rotas recebida do formulário.
	 *
	 * @param array $raw Rotas brutas.
	 * @return array
	 */
	private static function sanitize_rotas( $raw ) {
		if ( ! is_array( $raw ) ) {
			return array();
		}

		$rotas = array();

		foreach ( $raw as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}

			$nome = isset( $item['nome'] ) ? sanitize_text_field( $item['nome'] ) : '';
			$nome = '' !== $nome ? $nome : 'Principal';

			$categoria = Interno_UFMG_Data::normalize_categoria( isset( $item['categoriaDia'] ) ? $item['categoriaDia'] : 'dias_uteis' );

			$horarios = self::normalize_horarios( isset( $item['horarios'] ) ? $item['horarios'] : array() );
			if ( empty( $horarios ) ) {
				continue;
			}

			$pontos = array();
			if ( isset( $item['pontos'] ) && is_array( $item['pontos'] ) ) {
				foreach ( $item['pontos'] as $pid ) {
					$pid = absint( $pid );
					if ( $pid ) {
						$pontos[] = $pid;
					}
				}
			}

			$geojson_raw = isset( $item['geojson'] ) ? trim( (string) $item['geojson'] ) : '';
			$geojson     = '';
			if ( '' !== $geojson_raw ) {
				$decoded = json_decode( $geojson_raw, true );
				if ( null !== $decoded && is_array( $decoded ) ) {
					$geojson = wp_json_encode( $decoded );
				}
			}

			$id_rota = isset( $item['idRota'] ) ? sanitize_text_field( $item['idRota'] ) : '';
			if ( '' === $id_rota ) {
				$id_rota = Interno_UFMG_Data::get_variant_slug( $nome ) . '-' . $categoria;
			}

			$rotas[] = array(
				'idRota'       => $id_rota,
				'nome'         => $nome,
				'categoriaDia' => $categoria,
				'horarios'     => $horarios,
				'pontos'       => $pontos,
				'geojson'      => $geojson,
			);
		}

		return $rotas;
	}

	/**
	 * Mantém os metadados legados em sincronia com o formato canônico.
	 *
	 * @param int   $post_id ID da linha.
	 * @param array $rotas   Rotas salvas.
	 */
	private static function sync_legacy_meta( $post_id, $rotas ) {
		$horarios = array_fill_keys( Interno_UFMG_Data::CATEGORIAS, array() );

		foreach ( $rotas as $rota ) {
			foreach ( $rota['horarios'] as $hora ) {
				$horarios[ $rota['categoriaDia'] ][] = array(
					'hora'     => $hora,
					'sublinha' => $rota['nome'],
					'idRota'   => $rota['idRota'],
				);
			}
		}

		update_post_meta( $post_id, '_interno_horarios', $horarios );

		// Legado singular: usa a primeira rota com traçado.
		foreach ( $rotas as $rota ) {
			if ( ! empty( $rota['geojson'] ) ) {
				update_post_meta( $post_id, '_interno_geojson_rota', $rota['geojson'] );
				update_post_meta( $post_id, '_interno_pontos_linha', $rota['pontos'] );
				break;
			}
		}
	}
}
