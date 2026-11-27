<?php
/**
 * Camada única de dados do plugin.
 *
 * Centraliza a leitura de paradas e linhas, seja a partir dos Custom Post Types
 * (dados importados ou cadastrados manualmente) ou dos arquivos JSON embutidos em /data.
 *
 * O modelo canônico de uma "rota" (variante de trajeto) é:
 *
 *     array(
 *         'idRota'        => 'DU31',
 *         'nome'          => 'Retorno na Área Militar',
 *         'slug'          => 'area-militar',
 *         'badge'         => 'Área Militar',
 *         'descricao'     => '...',
 *         'categoriaDia'  => 'dias_uteis',
 *         'horarios'      => array( '06:10', '07:40' ),
 *         'itinerario'    => array( array( 'idParada' => 'P01', 'nome' => ..., 'lat' => ..., 'lng' => ..., 'tempo' => 0 ), ... ),
 *         'coordenadas'   => array( array( -19.86, -43.96 ), ... ),
 *     )
 *
 * @package Interno_UFMG
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Interno_UFMG_Data {

	const CATEGORIAS = array( 'dias_uteis', 'sabados', 'ferias_recesso', 'domingos' );

	const LABELS_CATEGORIA = array(
		'dias_uteis'     => 'Dias Úteis',
		'sabados'        => 'Sábados',
		'ferias_recesso' => 'Férias e Recessos',
		'domingos'       => 'Domingos e Feriados',
	);

	/**
	 * Converte a categoria usada nos arquivos de origem (diasUteis, sabado, ...) para a chave interna.
	 *
	 * @param string $raw Categoria bruta.
	 * @return string
	 */
	public static function normalize_categoria( $raw ) {
		$raw = (string) $raw;
		$map = array(
			'diasUteis'      => 'dias_uteis',
			'dias_uteis'     => 'dias_uteis',
			'sabado'         => 'sabados',
			'sabados'        => 'sabados',
			'feriasRecessos' => 'ferias_recesso',
			'ferias_recesso' => 'ferias_recesso',
			'ferias'         => 'ferias_recesso',
			'domingos'       => 'domingos',
			'domingo'        => 'domingos',
		);
		return isset( $map[ $raw ] ) ? $map[ $raw ] : 'dias_uteis';
	}

	/**
	 * Categoria de operação do dia atual, no fuso do site.
	 *
	 * @return string
	 */
	public static function get_current_day_category() {
		$config = get_option( 'interno_ufmg_calendario', array() );
		$hoje   = wp_date( 'Y-m-d' );

		if ( ! empty( $config['datas'] ) ) {
			$datas = preg_split( '/\r\n|\r|\n/', (string) $config['datas'] );
			foreach ( $datas as $data ) {
				$data = trim( $data );
				if ( $data === $hoje ) {
					return 'ferias_recesso';
				}
			}
		}

		if ( ! empty( $config['intervalos'] ) ) {
			$intervalos = preg_split( '/\r\n|\r|\n/', (string) $config['intervalos'] );
			foreach ( $intervalos as $linha ) {
				if ( ! preg_match( '/^\s*(\d{4}-\d{2}-\d{2})\s*;\s*(\d{4}-\d{2}-\d{2})\s*$/', trim( $linha ), $m ) ) {
					continue;
				}
				if ( $hoje >= $m[1] && $hoje <= $m[2] ) {
					return 'ferias_recesso';
				}
			}
		}

		$w = (int) wp_date( 'w' );
		if ( 0 === $w ) {
			return 'domingos';
		}
		if ( 6 === $w ) {
			return 'sabados';
		}
		return 'dias_uteis';
	}

	/**
	 * Label curto (badge) de uma variante de trajeto.
	 *
	 * @param string $nome Nome da variante.
	 * @return string
	 */
	public static function get_variant_badge( $nome ) {
		$s = (string) $nome;
		if ( '' === $s || 0 === strcasecmp( $s, 'Principal' ) ) {
			return 'Principal';
		}
		if ( false !== stripos( $s, 'BH-Tec' ) && false !== stripos( $s, 'McDonald' ) ) {
			return 'BH-Tec + McD';
		}
		if ( false !== stripos( $s, 'Militar' ) ) {
			return 'Área Militar';
		}
		if ( false !== stripos( $s, 'BH-Tec' ) ) {
			return 'BH-Tec';
		}
		if ( false !== stripos( $s, 'McDonald' ) ) {
			return "McDonald's";
		}
		if ( false !== stripos( $s, 'Férias' ) || false !== stripos( $s, 'Recesso' ) ) {
			return 'Férias';
		}
		if ( false !== stripos( $s, 'Sábado' ) || false !== stripos( $s, 'Sabado' ) ) {
			return 'Sábado';
		}
		return $s;
	}

	/**
	 * Slug estável para uma variante de trajeto.
	 *
	 * @param string $nome Nome da variante.
	 * @return string
	 */
	public static function get_variant_slug( $nome ) {
		$s = (string) $nome;
		if ( '' === $s || 0 === strcasecmp( $s, 'Principal' ) ) {
			return 'principal';
		}
		if ( false !== stripos( $s, 'BH-Tec' ) && false !== stripos( $s, 'McDonald' ) ) {
			return 'bhtec-mcdonalds';
		}
		if ( false !== stripos( $s, 'Militar' ) ) {
			return 'area-militar';
		}
		if ( false !== stripos( $s, 'BH-Tec' ) ) {
			return 'bh-tec';
		}
		if ( false !== stripos( $s, 'McDonald' ) ) {
			return 'mcdonalds';
		}
		if ( false !== stripos( $s, 'Férias' ) || false !== stripos( $s, 'Recesso' ) ) {
			return 'ferias';
		}
		if ( false !== stripos( $s, 'Sábado' ) || false !== stripos( $s, 'Sabado' ) ) {
			return 'sabado';
		}
		return sanitize_key( remove_accents( $s ) );
	}

	/**
	 * Descrição explicativa de uma variante de trajeto.
	 *
	 * @param string $nome Nome da variante.
	 * @return string
	 */
	public static function get_variant_description( $nome ) {
		$s = (string) $nome;
		if ( false !== stripos( $s, 'BH-Tec' ) && false !== stripos( $s, 'McDonald' ) ) {
			return __( 'Atendimento conjunto ao Parque Tecnológico BH-Tec e ao Ponto McDonald\'s (Av. Antônio Carlos).', 'interno-ufmg' );
		}
		if ( false !== stripos( $s, 'Militar' ) ) {
			return __( 'Realiza o retorno na rotatória da Área Militar e segue o itinerário alternativo.', 'interno-ufmg' );
		}
		if ( false !== stripos( $s, 'BH-Tec' ) ) {
			return __( 'Estende o trajeto até o Parque Tecnológico BH-Tec.', 'interno-ufmg' );
		}
		if ( false !== stripos( $s, 'McDonald' ) ) {
			return __( 'Atendimento estendido ao Ponto McDonald\'s na Av. Presidente Antônio Carlos.', 'interno-ufmg' );
		}
		if ( false !== stripos( $s, 'Férias' ) || false !== stripos( $s, 'Recesso' ) ) {
			return __( 'Grade especial de operação durante férias escolares e recessos administrativos da UFMG.', 'interno-ufmg' );
		}
		if ( false !== stripos( $s, 'Sábado' ) || false !== stripos( $s, 'Sabado' ) ) {
			return __( 'Grade especial de operação exclusiva para os sábados letivos.', 'interno-ufmg' );
		}
		return __( 'Itinerário circular padrão com circulação completa pelo campus Pampulha.', 'interno-ufmg' );
	}

	/**
	 * Payload completo consumido pela API REST/AJAX e pelo shortcode.
	 *
	 * @return array
	 */
	public static function get_payload() {
		$lookup = self::get_pontos();
		$linhas = self::get_linhas( $lookup );

		return array(
			'campus' => array(
				'nome' => __( 'Campus Pampulha UFMG', 'interno-ufmg' ),
				'lat'  => -19.8690,
				'lng'  => -43.9664,
				'zoom' => 15,
			),
			'pontos' => self::get_pontos_publicos( $lookup ),
			'linhas' => $linhas,
			'meta'   => array(
				'fonte'  => self::has_db_lines() ? 'banco' : 'arquivos',
				'gerado' => wp_date( 'c' ),
			),
		);
	}

	/**
	 * Lista de paradas sem duplicatas, indexada pelo código externo (P01...).
	 *
	 * @param array|null $lookup Lookup interno (WP ID + código).
	 * @return array
	 */
	public static function get_pontos_publicos( $lookup = null ) {
		if ( null === $lookup ) {
			$lookup = self::get_pontos();
		}

		$out = array();
		foreach ( $lookup as $item ) {
			$chave = '' !== $item['idParada'] ? $item['idParada'] : (string) $item['id'];
			$out[ $chave ] = $item;
		}
		ksort( $out );

		return $out;
	}

	/**
	 * Verifica se existem linhas publicadas no banco.
	 *
	 * @return bool
	 */
	public static function has_db_lines() {
		$ids = get_posts(
			array(
				'post_type'      => 'interno_linha',
				'posts_per_page' => 1,
				'post_status'    => 'publish',
				'fields'         => 'ids',
			)
		);
		return ! empty( $ids );
	}

	/**
	 * Paradas indexadas tanto pelo ID do WordPress quanto pelo código externo (P01...).
	 *
	 * @return array
	 */
	public static function get_pontos() {
		$pontos = array();

		$posts = get_posts(
			array(
				'post_type'      => 'interno_ponto',
				'posts_per_page' => -1,
				'post_status'    => 'publish',
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);

		foreach ( $posts as $post ) {
			$lat = get_post_meta( $post->ID, '_interno_ponto_lat', true );
			$lng = get_post_meta( $post->ID, '_interno_ponto_lng', true );
			$cod = (string) get_post_meta( $post->ID, '_interno_ponto_id_externo', true );

			$item = array(
				'id'         => $post->ID,
				'idParada'   => $cod,
				'nome'       => $post->post_title,
				'lat'        => ( '' !== $lat && null !== $lat ) ? (float) $lat : null,
				'lng'        => ( '' !== $lng && null !== $lng ) ? (float) $lng : null,
				'referencia' => (string) get_post_meta( $post->ID, '_interno_ponto_referencia', true ),
				'categoria'  => (string) get_post_meta( $post->ID, '_interno_ponto_categoria', true ),
			);

			$pontos[ (string) $post->ID ] = $item;
			if ( '' !== $cod ) {
				$pontos[ $cod ] = $item;
			}
		}

		if ( empty( $posts ) ) {
			$pontos = self::get_bundled_pontos();
		}

		return $pontos;
	}

	/**
	 * Paradas do arquivo paradas.json embutido.
	 *
	 * @return array
	 */
	public static function get_bundled_pontos() {
		$file = INTERNO_UFMG_PLUGIN_DIR . 'data/paradas.json';
		if ( ! file_exists( $file ) ) {
			return array();
		}

		$raw = json_decode( (string) file_get_contents( $file ), true );
		if ( empty( $raw['paradas'] ) || ! is_array( $raw['paradas'] ) ) {
			return array();
		}

		$pontos = array();
		foreach ( $raw['paradas'] as $idx => $p ) {
			$cod = isset( $p['idParada'] ) && '' !== $p['idParada']
				? $p['idParada']
				: 'P' . str_pad( (string) ( $idx + 1 ), 2, '0', STR_PAD_LEFT );

			$item = array(
				'id'         => $cod,
				'idParada'   => $cod,
				'nome'       => isset( $p['nome'] ) ? $p['nome'] : '',
				'lat'        => isset( $p['coordenadas'][0] ) ? (float) $p['coordenadas'][0] : null,
				'lng'        => isset( $p['coordenadas'][1] ) ? (float) $p['coordenadas'][1] : null,
				'referencia' => isset( $p['descricao'] ) ? $p['descricao'] : '',
				'categoria'  => isset( $p['categoria'] ) ? $p['categoria'] : '',
			);

			$pontos[ $cod ] = $item;
		}

		return $pontos;
	}

	/**
	 * Linhas normalizadas, com todas as rotas/variantes já resolvidas.
	 *
	 * @param array|null $pontos Lookup de paradas (opcional).
	 * @return array
	 */
	public static function get_linhas( $pontos = null ) {
		if ( null === $pontos ) {
			$pontos = self::get_pontos();
		}

		$linhas = self::get_linhas_from_db( $pontos );

		if ( empty( $linhas ) ) {
			$linhas = self::get_linhas_from_bundled( $pontos );
		}

		return $linhas;
	}

	/**
	 * Linhas a partir dos Custom Post Types.
	 *
	 * @param array $pontos Lookup de paradas.
	 * @return array
	 */
	private static function get_linhas_from_db( $pontos ) {
		$posts = get_posts(
			array(
				'post_type'      => 'interno_linha',
				'posts_per_page' => -1,
				'post_status'    => 'publish',
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);

		$linhas = array();
		foreach ( $posts as $post ) {
			$rotas = self::get_rotas_from_post( $post, $pontos );
			if ( empty( $rotas ) ) {
				continue;
			}
			$linhas[] = self::build_linha( $post->ID, $post->post_title, $rotas, array(
				'numero'       => (string) get_post_meta( $post->ID, '_interno_numero_linha', true ),
				'cor'          => (string) get_post_meta( $post->ID, '_interno_cor_linha', true ),
				'tipo_trajeto' => (string) get_post_meta( $post->ID, '_interno_tipo_trajeto', true ),
			) );
		}

		return $linhas;
	}

	/**
	 * Monta a lista de rotas de um post de linha, aceitando tanto o formato novo
	 * (_interno_rotas) quanto os metadados herdados (_interno_horarios + _interno_sublinhas).
	 *
	 * @param WP_Post $post   Post da linha.
	 * @param array   $pontos Lookup de paradas.
	 * @return array
	 */
	private static function get_rotas_from_post( $post, $pontos ) {
		$rotas = array();

		// 1. Formato canônico (_interno_rotas).
		$raw_rotas = get_post_meta( $post->ID, '_interno_rotas', true );
		if ( is_array( $raw_rotas ) && ! empty( $raw_rotas ) ) {
			foreach ( $raw_rotas as $idx => $raw ) {
				$rota = self::build_rota_from_meta( $raw, $idx, $post->ID, $pontos );
				if ( $rota ) {
					$rotas[ $rota['idRota'] ] = $rota;
				}
			}
			if ( ! empty( $rotas ) ) {
				return $rotas;
			}
		}

		// 2. Formato herdado importado (_interno_sublinhas com coordenadasTrajeto).
		$sublinhas = get_post_meta( $post->ID, '_interno_sublinhas', true );
		$horarios  = get_post_meta( $post->ID, '_interno_horarios', true );
		$horarios  = is_array( $horarios ) ? $horarios : array();

		if ( is_array( $sublinhas ) && ! empty( $sublinhas ) ) {
			$legacy = self::build_rotas_from_sublinhas( $sublinhas, $pontos );
			if ( ! empty( $legacy ) ) {
				return $legacy;
			}
		}

		// 3. Formato manual simples: um único itinerário/geometria por período.
		return self::build_rotas_from_legacy( $post->ID, $horarios, $pontos );
	}

	/**
	 * Constrói uma rota a partir de um item de _interno_rotas.
	 *
	 * @param array $raw     Item bruto.
	 * @param int   $idx     Índice.
	 * @param int   $post_id ID da linha.
	 * @param array $pontos  Lookup de paradas.
	 * @return array|null
	 */
	private static function build_rota_from_meta( $raw, $idx, $post_id, $pontos ) {
		if ( ! is_array( $raw ) ) {
			return null;
		}

		$categoria = self::normalize_categoria( isset( $raw['categoriaDia'] ) ? $raw['categoriaDia'] : 'dias_uteis' );
		$nome      = isset( $raw['nome'] ) && '' !== $raw['nome'] ? $raw['nome'] : 'Principal';
		$id_rota   = isset( $raw['idRota'] ) && '' !== $raw['idRota'] ? sanitize_text_field( $raw['idRota'] ) : '';

		$horarios = array();
		if ( ! empty( $raw['horarios'] ) && is_array( $raw['horarios'] ) ) {
			foreach ( $raw['horarios'] as $h ) {
				$h = is_array( $h ) ? ( isset( $h['hora'] ) ? $h['hora'] : '' ) : $h;
				$h = trim( (string) $h );
				if ( preg_match( '/^\d{1,2}:\d{2}$/', $h ) ) {
					$horarios[] = str_pad( $h, 5, '0', STR_PAD_LEFT );
				}
			}
		}

		$coordenadas = self::parse_coordenadas( isset( $raw['coordenadas'] ) ? $raw['coordenadas'] : array() );
		if ( empty( $coordenadas ) && ! empty( $raw['geojson'] ) ) {
			$coordenadas = self::coords_from_geojson( $raw['geojson'] );
		}

		$pontos_rota = self::resolve_pontos(
			isset( $raw['pontos'] ) ? $raw['pontos'] : array(),
			$coordenadas,
			$pontos,
			isset( $raw['detalhado'] ) ? $raw['detalhado'] : array()
		);

		return self::finalize_rota( $id_rota, $nome, $categoria, $horarios, $pontos_rota, $coordenadas );
	}

	/**
	 * Constrói rotas a partir do metadado herdado _interno_sublinhas (gerado por importações antigas).
	 *
	 * @param array $sublinhas Lista de sublinhas.
	 * @param array $pontos    Lookup de paradas.
	 * @return array
	 */
	private static function build_rotas_from_sublinhas( $sublinhas, $pontos ) {
		$rotas = array();

		foreach ( $sublinhas as $sub ) {
			if ( ! is_array( $sub ) ) {
				continue;
			}

			$categoria = self::normalize_categoria( isset( $sub['categoriaDia'] ) ? $sub['categoriaDia'] : 'dias_uteis' );
			$nome      = isset( $sub['sublinha'] ) && '' !== $sub['sublinha'] ? $sub['sublinha'] : 'Principal';
			$id_rota   = isset( $sub['idRota'] ) ? sanitize_text_field( $sub['idRota'] ) : '';

			$horarios = array();
			if ( ! empty( $sub['horarios'] ) && is_array( $sub['horarios'] ) ) {
				foreach ( $sub['horarios'] as $h ) {
					$h = is_array( $h ) ? ( isset( $h['hora'] ) ? $h['hora'] : '' ) : $h;
					$h = trim( (string) $h );
					if ( preg_match( '/^\d{1,2}:\d{2}$/', $h ) ) {
						$horarios[] = str_pad( $h, 5, '0', STR_PAD_LEFT );
					}
				}
			}

			if ( empty( $horarios ) ) {
				continue;
			}

			$coordenadas = self::parse_coordenadas( isset( $sub['coordenadasTrajeto'] ) ? $sub['coordenadasTrajeto'] : array() );

			$pontos_brutos = array();
			if ( ! empty( $sub['itinerarioWpIds'] ) && is_array( $sub['itinerarioWpIds'] ) ) {
				$pontos_brutos = $sub['itinerarioWpIds'];
			} elseif ( ! empty( $sub['itinerarioParadas'] ) && is_array( $sub['itinerarioParadas'] ) ) {
				$pontos_brutos = $sub['itinerarioParadas'];
			}

			$pontos_rota = self::resolve_pontos( $pontos_brutos, $coordenadas, $pontos, isset( $sub['trajetoDetalhado'] ) ? $sub['trajetoDetalhado'] : array() );

			$rota = self::finalize_rota( $id_rota, $nome, $categoria, $horarios, $pontos_rota, $coordenadas );
			if ( $rota ) {
				$rotas[ $rota['idRota'] ] = $rota;
			}
		}

		return $rotas;
	}

	/**
	 * Constrói rotas a partir dos campos manuais clássicos (horários + itinerário + geojson).
	 *
	 * @param int   $post_id  ID da linha.
	 * @param array $horarios Estrutura _interno_horarios.
	 * @param array $pontos   Lookup de paradas.
	 * @return array
	 */
	private static function build_rotas_from_legacy( $post_id, $horarios, $pontos ) {
		$pontos_ids  = get_post_meta( $post_id, '_interno_pontos_linha', true );
		$pontos_ids  = is_array( $pontos_ids ) ? $pontos_ids : array();
		$coordenadas = self::coords_from_geojson( get_post_meta( $post_id, '_interno_geojson_rota', true ) );
		$itinerario  = self::resolve_pontos( $pontos_ids, $coordenadas, $pontos );

		$rotas = array();

		foreach ( self::CATEGORIAS as $categoria ) {
			$lista = isset( $horarios[ $categoria ] ) && is_array( $horarios[ $categoria ] ) ? $horarios[ $categoria ] : array();

			$tempos = array();
			$nomes  = array();
			foreach ( $lista as $h ) {
				if ( is_array( $h ) ) {
					$hora = isset( $h['hora'] ) ? trim( (string) $h['hora'] ) : '';
					if ( ! empty( $h['sublinha'] ) && 0 !== strcasecmp( $h['sublinha'], 'Principal' ) ) {
						$nomes[ $h['sublinha'] ] = true;
					}
				} else {
					$hora = trim( (string) $h );
				}
				if ( preg_match( '/^\d{1,2}:\d{2}$/', $hora ) ) {
					$tempos[] = str_pad( $hora, 5, '0', STR_PAD_LEFT );
				}
			}

			if ( empty( $tempos ) ) {
				continue;
			}

			// Se todos os horários do período pertencem a uma única variante nomeada,
			// ela é a rota daquele período.
			$nome = ( 1 === count( $nomes ) ) ? key( $nomes ) : 'Principal';

			$rota = self::finalize_rota(
				'principal-' . $categoria,
				$nome,
				$categoria,
				$tempos,
				$itinerario,
				$coordenadas
			);

			if ( $rota ) {
				$rotas[ $rota['idRota'] ] = $rota;
			}
		}

		return $rotas;
	}

	/**
	 * Linhas a partir dos arquivos JSON embutidos.
	 *
	 * @param array $pontos Lookup de paradas.
	 * @return array
	 */
	public static function get_linhas_from_bundled( $pontos ) {
		$file = INTERNO_UFMG_PLUGIN_DIR . 'data/linhas.json';
		if ( ! file_exists( $file ) ) {
			return array();
		}

		$raw = json_decode( (string) file_get_contents( $file ), true );
		if ( empty( $raw['categoriasDias'] ) || ! is_array( $raw['categoriasDias'] ) ) {
			return array();
		}

		$agrupadas = array();
		$cores     = array();

		foreach ( $raw['categoriasDias'] as $cat ) {
			$categoria = self::normalize_categoria( isset( $cat['categoriaDia'] ) ? $cat['categoriaDia'] : 'dias_uteis' );

			if ( empty( $cat['linhas'] ) || ! is_array( $cat['linhas'] ) ) {
				continue;
			}

			foreach ( $cat['linhas'] as $rota_raw ) {
				$nome_linha = isset( $rota_raw['nome'] ) ? $rota_raw['nome'] : '';
				if ( '' === $nome_linha ) {
					continue;
				}

				if ( ! isset( $agrupadas[ $nome_linha ] ) ) {
					$agrupadas[ $nome_linha ] = array();
					$cores[ $nome_linha ]     = ! empty( $rota_raw['corHex'] ) ? $rota_raw['corHex'] : '#003366';
				}

				$nome_variante = ! empty( $rota_raw['sublinha'] ) ? $rota_raw['sublinha'] : 'Principal';
				$coordenadas   = self::parse_coordenadas( isset( $rota_raw['coordenadasTrajeto'] ) ? $rota_raw['coordenadasTrajeto'] : array() );

				$ids = isset( $rota_raw['itinerarioParadasIds'] ) && is_array( $rota_raw['itinerarioParadasIds'] )
					? $rota_raw['itinerarioParadasIds']
					: array();

				$itinerario = self::resolve_pontos( $ids, $coordenadas, $pontos, isset( $rota_raw['trajetoDetalhado'] ) ? $rota_raw['trajetoDetalhado'] : array() );

				$horarios = array();
				if ( ! empty( $rota_raw['horarios'] ) && is_array( $rota_raw['horarios'] ) ) {
					foreach ( $rota_raw['horarios'] as $h ) {
						$h = trim( (string) $h );
						if ( preg_match( '/^\d{1,2}:\d{2}$/', $h ) ) {
							$horarios[] = str_pad( $h, 5, '0', STR_PAD_LEFT );
						}
					}
				}

				$rota = self::finalize_rota(
					isset( $rota_raw['idRota'] ) ? $rota_raw['idRota'] : '',
					$nome_variante,
					$categoria,
					$horarios,
					$itinerario,
					$coordenadas
				);

				if ( $rota ) {
					$agrupadas[ $nome_linha ][ $rota['idRota'] ] = $rota;
				}
			}
		}

		$linhas = array();
		$sim_id = 1;
		foreach ( $agrupadas as $nome_linha => $rotas ) {
			if ( empty( $rotas ) ) {
				continue;
			}
			$linhas[] = self::build_linha(
				'bundled-' . $sim_id++,
				$nome_linha,
				$rotas,
				array(
					'numero'       => $nome_linha,
					'cor'          => $cores[ $nome_linha ],
					'tipo_trajeto' => 'circular',
				)
			);
		}

		return $linhas;
	}

	/**
	 * Normaliza uma lista de coordenadas para pares [lat, lng] numéricos.
	 *
	 * @param array $raw Lista bruta.
	 * @return array
	 */
	public static function parse_coordenadas( $raw ) {
		if ( ! is_array( $raw ) ) {
			return array();
		}

		$out = array();
		foreach ( $raw as $pt ) {
			if ( ! is_array( $pt ) || count( $pt ) < 2 ) {
				continue;
			}
			$lat = (float) $pt[0];
			$lng = (float) $pt[1];
			if ( 0.0 === $lat && 0.0 === $lng ) {
				continue;
			}
			$out[] = array( $lat, $lng );
		}

		return $out;
	}

	/**
	 * Extrai coordenadas [lat, lng] de um GeoJSON (string ou array).
	 *
	 * @param mixed $geojson GeoJSON.
	 * @return array
	 */
	public static function coords_from_geojson( $geojson ) {
		if ( is_string( $geojson ) ) {
			$geojson = trim( $geojson );
			if ( '' === $geojson ) {
				return array();
			}
			$decoded = json_decode( $geojson, true );
			if ( null === $decoded ) {
				return array();
			}
			$geojson = $decoded;
		}

		if ( ! is_array( $geojson ) ) {
			return array();
		}

		$geometry = isset( $geojson['geometry'] ) ? $geojson['geometry'] : $geojson;

		if ( isset( $geometry['features'] ) && is_array( $geometry['features'] ) ) {
			$coords = array();
			foreach ( $geometry['features'] as $feature ) {
				$part = self::coords_from_geojson( $feature );
				$coords = array_merge( $coords, $part );
			}
			return $coords;
		}

		$type = isset( $geometry['type'] ) ? $geometry['type'] : '';
		$coords = isset( $geometry['coordinates'] ) ? $geometry['coordinates'] : array();

		if ( ! is_array( $coords ) ) {
			return array();
		}

		$out = array();
		if ( 'LineString' === $type ) {
			foreach ( $coords as $c ) {
				if ( is_array( $c ) && count( $c ) >= 2 ) {
					// GeoJSON é [lng, lat].
					$out[] = array( (float) $c[1], (float) $c[0] );
				}
			}
		} elseif ( 'MultiLineString' === $type || 'Polygon' === $type ) {
			foreach ( $coords as $part ) {
				foreach ( (array) $part as $c ) {
					if ( is_array( $c ) && count( $c ) >= 2 ) {
						$out[] = array( (float) $c[1], (float) $c[0] );
					}
				}
			}
		}

		return $out;
	}

	/**
	 * Resolve as paradas de uma rota, preferindo os IDs informados e, na falta deles,
	 * as paradas mais próximas da geometria.
	 *
	 * @param array $ids         Lista de IDs (WP ou código externo).
	 * @param array $coordenadas Geometria da rota.
	 * @param array $pontos      Lookup de paradas.
	 * @param array $detalhado   Lista de trajetoDetalhado com tempos.
	 * @return array
	 */
	public static function resolve_pontos( $ids, $coordenadas, $pontos, $detalhado = array() ) {
		$tempos = array();
		foreach ( (array) $detalhado as $d ) {
			if ( is_array( $d ) && isset( $d['idParada'] ) ) {
				$tempos[ $d['idParada'] ] = isset( $d['tempoDoAnteriorMinutos'] ) ? (int) $d['tempoDoAnteriorMinutos'] : 0;
			}
		}

		$itinerario = array();
		$acumulado  = 0;

		foreach ( (array) $ids as $id ) {
			$key = (string) $id;
			if ( ! isset( $pontos[ $key ] ) ) {
				continue;
			}

			$p = $pontos[ $key ];
			if ( null === $p['lat'] || null === $p['lng'] ) {
				continue;
			}

			$id_parada = '' !== $p['idParada'] ? $p['idParada'] : $key;
			$acumulado += isset( $tempos[ $id_parada ] ) ? (int) $tempos[ $id_parada ] : 0;

			$itinerario[] = array(
				'id'       => $p['id'],
				'idParada' => $id_parada,
				'nome'     => $p['nome'],
				'lat'      => $p['lat'],
				'lng'      => $p['lng'],
				'referencia' => $p['referencia'],
				'tempo'    => $acumulado,
			);
		}

		return $itinerario;
	}

	/**
	 * Finaliza a estrutura de uma rota (badge, slug, ordenação).
	 *
	 * @param string $id_rota     Código da rota.
	 * @param string $nome        Nome da variante.
	 * @param string $categoria   Categoria de dia.
	 * @param array  $horarios    Lista de horários.
	 * @param array  $itinerario  Paradas resolvidas.
	 * @param array  $coordenadas Geometria.
	 * @return array|null
	 */
	private static function finalize_rota( $id_rota, $nome, $categoria, $horarios, $itinerario, $coordenadas ) {
		$nome = (string) $nome;
		if ( '' === $nome ) {
			$nome = 'Principal';
		}

		$horarios = array_values( array_unique( array_filter( array_map( 'trim', (array) $horarios ) ) ) );
		sort( $horarios );

		if ( empty( $horarios ) && empty( $itinerario ) ) {
			return null;
		}

		$id_rota = (string) $id_rota;
		if ( '' === $id_rota ) {
			$id_rota = 'rota-' . self::get_variant_slug( $nome ) . '-' . $categoria;
		}

		$slug  = self::get_variant_slug( $nome );
		$badge = self::get_variant_badge( $nome );

		return array(
			'idRota'       => $id_rota,
			'nome'         => $nome,
			'slug'         => $slug,
			'badge'        => $badge,
			'badges'       => ( 'Principal' === $badge ) ? array() : array( $badge ),
			'descricao'    => self::get_variant_description( $nome ),
			'categoriaDia' => $categoria,
			'horarios'     => $horarios,
			'itinerario'   => array_values( $itinerario ),
			'coordenadas'  => array_values( $coordenadas ),
			'combinada'    => false,
			'variantes'    => array(
				array(
					'idRota' => $id_rota,
					'nome'   => $nome,
					'badge'  => $badge,
					'slug'   => $slug,
				),
			),
		);
	}

	/**
	 * Consolida as rotas em uma linha, resolvendo os horários concomitantes.
	 *
	 * Quando a mesma linha parte no mesmo horário por mais de um trajeto, o ônibus
	 * atende os trajetos de forma complementar (ex.: Linha 04 às 11:00 cobre
	 * McDonald's e Área Militar). Nesses casos as rotas são combinadas em uma única
	 * partida, cujo itinerário é a união ordenada das paradas.
	 *
	 * @param int|string $id     Identificador da linha.
	 * @param string     $nome   Nome da linha.
	 * @param array      $rotas  Rotas indexadas por idRota.
	 * @param array      $extra  Metadados extras (numero, cor, tipo_trajeto).
	 * @return array
	 */
	public static function build_linha( $id, $nome, $rotas, $extra = array() ) {
		$rotas_por_dia = array_fill_keys( self::CATEGORIAS, array() );

		// Ordena rotas: principal primeiro, demais por nome.
		uasort(
			$rotas,
			function ( $a, $b ) {
				$a_principal = ( 'principal' === $a['slug'] ) ? 0 : 1;
				$b_principal = ( 'principal' === $b['slug'] ) ? 0 : 1;
				if ( $a_principal !== $b_principal ) {
					return $a_principal - $b_principal;
				}
				return strcmp( $a['nome'], $b['nome'] );
			}
		);

		foreach ( $rotas as $id_rota => $rota ) {
			$categoria = $rota['categoriaDia'];
			if ( ! isset( $rotas_por_dia[ $categoria ] ) ) {
				$rotas_por_dia[ $categoria ] = array();
			}

			if ( empty( $rota['horarios'] ) ) {
				// Trajeto cadastrado sem horários (ex.: importado de CSV): aparece na
				// listagem administrativa, mas não polui a navegação por período.
				continue;
			}

			$rotas_por_dia[ $categoria ][] = $id_rota;
		}

		$departures = array_fill_keys( self::CATEGORIAS, array() );

		foreach ( self::CATEGORIAS as $categoria ) {
			$ids = $rotas_por_dia[ $categoria ];
			if ( empty( $ids ) ) {
				continue;
			}

			// Agrupa as partidas por horário exato.
			$por_hora = array();
			foreach ( $ids as $id_rota ) {
				foreach ( $rotas[ $id_rota ]['horarios'] as $hora ) {
					$por_hora[ $hora ][] = $id_rota;
				}
			}
			ksort( $por_hora );

			foreach ( $por_hora as $hora => $ids_hora ) {
				if ( 1 === count( $ids_hora ) ) {
					$chave = $ids_hora[0];
				} else {
					$chave = implode( '+', $ids_hora );
					if ( ! isset( $rotas[ $chave ] ) ) {
						$rotas[ $chave ] = self::combinar_rotas( $ids_hora, $rotas, $categoria );
					}
				}

				$rota = $rotas[ $chave ];

				$departures[ $categoria ][] = array(
					'hora'           => $hora,
					'idRota'         => $chave,
					'idRotas'        => $ids_hora,
					'sublinha'       => $rota['nome'],
					'badge'          => $rota['badge'],
					'badges'         => $rota['badges'],
					'slug'           => $rota['slug'],
					'combinada'      => ! empty( $rota['combinada'] ),
					'variantes'      => $rota['variantes'],
				);
			}
		}

		$numero = ! empty( $extra['numero'] ) ? $extra['numero'] : $nome;

		return array(
			'id'            => $id,
			'nome'          => $nome,
			'numero'        => $numero,
			'cor'           => ! empty( $extra['cor'] ) ? $extra['cor'] : '#003366',
			'tipo_trajeto'  => ! empty( $extra['tipo_trajeto'] ) ? $extra['tipo_trajeto'] : 'circular',
			'rotas'         => $rotas,
			'rotas_por_dia' => $rotas_por_dia,
			'horarios'      => $departures,
			'categorias'    => self::get_linha_categorias( $rotas_por_dia ),
		);
	}

	/**
	 * Combina trajetos que partem no mesmo horário em uma única rota complementar.
	 *
	 * @param array  $ids       IDs das rotas que compartilham o horário.
	 * @param array  $rotas     Todas as rotas da linha.
	 * @param string $categoria Categoria de dia.
	 * @return array
	 */
	private static function combinar_rotas( $ids, $rotas, $categoria ) {
		// O trajeto mais completo define a geometria e a ordem base.
		$principal = $ids[0];
		foreach ( $ids as $id_rota ) {
			$atual    = count( $rotas[ $id_rota ]['itinerario'] );
			$melhor   = count( $rotas[ $principal ]['itinerario'] );
			if ( $atual > $melhor || ( $atual === $melhor && count( $rotas[ $id_rota ]['coordenadas'] ) > count( $rotas[ $principal ]['coordenadas'] ) ) ) {
				$principal = $id_rota;
			}
		}

		$itinerario = $rotas[ $principal ]['itinerario'];
		foreach ( $ids as $id_rota ) {
			if ( $id_rota === $principal ) {
				continue;
			}
			$itinerario = self::merge_itinerarios( $itinerario, $rotas[ $id_rota ]['itinerario'] );
		}

		$badges = array();
		$variantes = array();
		foreach ( $ids as $id_rota ) {
			$rota = $rotas[ $id_rota ];
			$variantes[] = array(
				'idRota' => $id_rota,
				'nome'   => $rota['nome'],
				'badge'  => $rota['badge'],
				'slug'   => $rota['slug'],
			);
			if ( 'Principal' !== $rota['badge'] && ! in_array( $rota['badge'], $badges, true ) ) {
				$badges[] = $rota['badge'];
			}
		}

		// Remove badges redundantes: "BH-Tec + McD" já cobre "McDonald's".
		if ( in_array( 'BH-Tec + McD', $badges, true ) ) {
			$badges = array_values(
				array_filter(
					$badges,
					function ( $b ) {
						return "McDonald's" !== $b;
					}
				)
			);
		}

		// O rótulo do serviço combinado usa os badges das variantes:
		// "McDonald's + Área Militar", "BH-Tec + McD", etc.
		$rotulo = ! empty( $badges ) ? implode( ' + ', $badges ) : 'Principal';
		if ( empty( $badges ) ) {
			$badges = array( 'Principal' );
		}

		return array(
			'idRota'       => implode( '+', $ids ),
			'nome'         => $rotulo,
			'slug'         => 'combinada',
			'badge'        => $rotulo,
			'badges'       => $badges,
			'descricao'    => __( 'Partida que atende mais de um trajeto desta linha no mesmo horário.', 'interno-ufmg' ),
			'categoriaDia' => $categoria,
			'horarios'     => $rotas[ $principal ]['horarios'],
			'itinerario'   => $itinerario,
			'coordenadas'  => $rotas[ $principal ]['coordenadas'],
			'combinada'    => true,
			'componentes'  => $ids,
			'principal'    => $principal,
			'variantes'    => $variantes,
		);
	}

	/**
	 * União ordenada de dois itinerários, preservando a sequência de cada um.
	 *
	 * Paradas que só existem no itinerário secundário são inseridas logo após a
	 * parada anterior comum, e os tempos são reacumulados de forma monotônica.
	 *
	 * @param array $base  Itinerário base.
	 * @param array $extra Itinerário a incorporar.
	 * @return array
	 */
	private static function merge_itinerarios( $base, $extra ) {
		$mapa = array();
		foreach ( $base as $indice => $parada ) {
			$mapa[ $parada['idParada'] ] = $indice;
		}

		$posicao = -1;
		foreach ( $extra as $parada ) {
			if ( isset( $mapa[ $parada['idParada'] ] ) ) {
				$posicao = $mapa[ $parada['idParada'] ];
				continue;
			}

			$inserir = ( $posicao >= 0 ) ? $posicao + 1 : count( $base );
			array_splice( $base, $inserir, 0, array( $parada ) );
			$posicao = $inserir;

			// Reindexa o mapa após a inserção.
			$mapa = array();
			foreach ( $base as $indice => $p ) {
				$mapa[ $p['idParada'] ] = $indice;
			}
		}

		// Reacumula os tempos: monotônico e com pelo menos 1 minuto por trecho.
		$acumulado = 0;
		$origem    = 0;
		foreach ( $base as $indice => $parada ) {
			if ( 0 === $indice ) {
				$origem    = (int) $parada['tempo'];
				$acumulado = 0;
			} else {
				$delta = (int) $parada['tempo'] - $origem;
				if ( $delta < 1 ) {
					$delta = 1;
				}
				$acumulado += $delta;
				$origem     = (int) $parada['tempo'];
			}
			$base[ $indice ]['tempo'] = $acumulado;
		}

		return $base;
	}

	/**
	 * Categorias de dia em que a linha opera.
	 *
	 * @param array $rotas_por_dia Rotas por categoria.
	 * @return array
	 */
	public static function get_linha_categorias( $rotas_por_dia ) {
		$out = array();
		foreach ( self::CATEGORIAS as $categoria ) {
			if ( ! empty( $rotas_por_dia[ $categoria ] ) ) {
				$out[] = $categoria;
			}
		}
		return $out;
	}

	/**
	 * Rota padrão de uma linha em uma categoria de dia (a "Principal", ou a primeira).
	 *
	 * @param array  $linha     Linha normalizada.
	 * @param string $categoria Categoria de dia.
	 * @return string|null idRota.
	 */
	public static function get_default_rota( $linha, $categoria ) {
		if ( empty( $linha['rotas_por_dia'][ $categoria ] ) ) {
			return null;
		}

		foreach ( $linha['rotas_por_dia'][ $categoria ] as $id_rota ) {
			if ( isset( $linha['rotas'][ $id_rota ] ) && 'principal' === $linha['rotas'][ $id_rota ]['slug'] ) {
				return $id_rota;
			}
		}

		return $linha['rotas_por_dia'][ $categoria ][0];
	}

	/**
	 * Mapa de nomes de variantes por categoria (usado pelo template).
	 *
	 * @param array $linha Linha normalizada.
	 * @return array
	 */
	public static function get_variantes_por_dia( $linha ) {
		$out = array_fill_keys( self::CATEGORIAS, array() );

		foreach ( $linha['rotas'] as $id_rota => $rota ) {
			if ( ! empty( $rota['combinada'] ) ) {
				continue;
			}

			$categoria = $rota['categoriaDia'];
			$out[ $categoria ][] = array(
				'idRota'    => $id_rota,
				'nome'      => $rota['nome'],
				'sublinha'  => $rota['nome'],
				'badge'     => $rota['badge'],
				'slug'      => $rota['slug'],
				'descricao' => $rota['descricao'],
				'total'     => count( $rota['horarios'] ),
			);
		}

		return $out;
	}
}
