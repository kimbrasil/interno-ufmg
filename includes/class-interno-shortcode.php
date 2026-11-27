<?php
/**
 * Manipulador do Shortcode [interno_ufmg_rotas]
 *
 * @package Interno_UFMG
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Interno_UFMG_Shortcode {

	/**
	 * Inicializa o registro do shortcode.
	 */
	public static function init() {
		add_shortcode( 'interno_ufmg_rotas', array( __CLASS__, 'render_shortcode' ) );
	}

	/**
	 * Label curto de uma variante de trajeto.
	 *
	 * @param string $nome Nome da variante.
	 * @return string
	 */
	public static function get_sublinha_short_label( $nome ) {
		return Interno_UFMG_Data::get_variant_badge( $nome );
	}

	/**
	 * Slug de uma variante de trajeto.
	 *
	 * @param string $nome Nome da variante.
	 * @return string
	 */
	public static function get_sublinha_slug( $nome ) {
		return Interno_UFMG_Data::get_variant_slug( $nome );
	}

	/**
	 * Descrição de uma variante de trajeto.
	 *
	 * @param string $nome Nome da variante.
	 * @return string
	 */
	public static function get_sublinha_description( $nome ) {
		return Interno_UFMG_Data::get_variant_description( $nome );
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
	 * Calcula as próximas partidas a partir da grade normalizada.
	 *
	 * @param array  $linhas_data Linhas normalizadas.
	 * @param string $categoria   Categoria do dia a consultar.
	 * @param int    $limite      Quantidade de partidas.
	 * @return array
	 */
	public static function get_proximas_partidas( $linhas_data, $categoria = null, $limite = 4 ) {
		$categoria = $categoria ? $categoria : Interno_UFMG_Data::get_current_day_category();

		$hora_atual = (int) wp_date( 'H' );
		$min_atual  = (int) wp_date( 'i' );
		$agora      = $hora_atual * 60 + $min_atual;

		$todas = array();
		foreach ( $linhas_data as $linha ) {
			$lista = isset( $linha['horarios'][ $categoria ] ) ? $linha['horarios'][ $categoria ] : array();
			foreach ( $lista as $dep ) {
				$partes = explode( ':', $dep['hora'] );
				if ( count( $partes ) < 2 ) {
					continue;
				}
				$minutos = (int) $partes[0] * 60 + (int) $partes[1];

				$rota_id = $dep['idRota'];
				$origem = $linha['nome'];
				if ( isset( $linha['rotas'][ $rota_id ]['itinerario'][0]['nome'] ) ) {
					$origem = $linha['rotas'][ $rota_id ]['itinerario'][0]['nome'];
				}
				$todas[] = array(
					'line_id'      => $linha['id'],
					'numero'       => $linha['numero'],
					'nome'         => $linha['nome'],
					'origem'       => $origem,
					'cor'          => $linha['cor'],
					'horario'      => $dep['hora'],
					'idRota'       => $dep['idRota'],
					'sublinha'     => $dep['sublinha'],
					'badge'        => $dep['badge'],
					'badges'       => isset( $dep['badges'] ) ? $dep['badges'] : array(),
					'combinada'    => ! empty( $dep['combinada'] ),
					'minutos'      => $minutos,
					'categoriaDia' => $categoria,
				);
			}
		}

		usort(
			$todas,
			function ( $a, $b ) {
				if ( $a['minutos'] === $b['minutos'] ) {
					return strcmp( $a['numero'], $b['numero'] );
				}
				return $a['minutos'] - $b['minutos'];
			}
		);

		$proximas = array();

		if ( 'domingos' !== $categoria ) {
			foreach ( $todas as $dep ) {
				if ( $dep['minutos'] < $agora - 1 ) {
					continue;
				}

				$diff = $dep['minutos'] - $agora;
				if ( $diff <= 1 ) {
					$dep['countdown_text'] = __( 'Partindo agora', 'interno-ufmg' );
					$dep['urgente']        = true;
				} elseif ( $diff < 60 ) {
					/* translators: 1: Minutes until departure */
					$dep['countdown_text'] = sprintf( __( 'Em %d min', 'interno-ufmg' ), $diff );
					$dep['urgente']        = ( $diff <= 10 );
				} else {
					/* translators: 1: Hours until departure, 2: Minutes until departure */
					$dep['countdown_text'] = sprintf( __( 'Em %1$dh %2$dmin', 'interno-ufmg' ), floor( $diff / 60 ), $diff % 60 );
					$dep['urgente']        = false;
				}

				$proximas[] = $dep;

				if ( count( $proximas ) >= $limite ) {
					break;
				}
			}
		}

		// Fora do horário de operação: antecipa as primeiras partidas do próximo dia útil.
		if ( count( $proximas ) < $limite ) {
			$prefixo = ( 'sabados' === $categoria )
				? __( 'Segunda', 'interno-ufmg' )
				: ( 'domingos' === $categoria ? __( 'Segunda', 'interno-ufmg' ) : __( 'Amanhã', 'interno-ufmg' ) );

			$restantes = $limite - count( $proximas );
			foreach ( array_slice( $todas, 0, $restantes ) as $dep ) {
				$dep['countdown_text'] = $prefixo . ' ' . $dep['horario'];
				$dep['urgente']        = false;
				$proximas[]            = $dep;
			}
		}

		return array_slice( $proximas, 0, $limite );
	}

	/**
	 * Renderiza o shortcode [interno_ufmg_rotas].
	 *
	 * @param array $atts Atributos do shortcode.
	 * @return string HTML renderizado.
	 */
	public static function render_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'    => '',
				'linha' => '',
			),
			$atts,
			'interno_ufmg_rotas'
		);

		self::enqueue_assets();

		$payload = Interno_UFMG_Data::get_payload();
		$linhas  = $payload['linhas'];

		// Filtros opcionais do shortcode.
		if ( ! empty( $atts['id'] ) ) {
			$alvo  = (string) absint( $atts['id'] );
			$linhas = array_values(
				array_filter(
					$linhas,
					function ( $linha ) use ( $alvo ) {
						return (string) $linha['id'] === $alvo;
					}
				)
			);
		} elseif ( ! empty( $atts['linha'] ) ) {
			$alvo   = sanitize_text_field( $atts['linha'] );
			$linhas = array_values(
				array_filter(
					$linhas,
					function ( $linha ) use ( $alvo ) {
						// Aceita tanto "Linha 03" quanto "03".
						$comparar = function ( $valor ) use ( $alvo ) {
							$valor = (string) $valor;
							if ( 0 === strcasecmp( $valor, $alvo ) ) {
								return true;
							}
							return preg_match( '/\d+/', $valor, $m )
								&& preg_match( '/\d+/', $alvo, $m2 )
								&& ltrim( $m[0], '0' ) === ltrim( $m2[0], '0' );
						};

						return $comparar( $linha['numero'] ) || $comparar( $linha['nome'] );
					}
				)
			);
		}

		$linhas_data        = $linhas;
		$dia_atual          = Interno_UFMG_Data::get_current_day_category();
		$proximas_partidas  = self::get_proximas_partidas( $linhas_data, $dia_atual );
		$active_line_id     = ! empty( $linhas_data ) ? $linhas_data[0]['id'] : 0;
		$pontos             = $payload['pontos'];

		ob_start();
		$template = INTERNO_UFMG_PLUGIN_DIR . 'public/partials/interno-ufmg-display.php';
		if ( file_exists( $template ) ) {
			include $template;
		}
		return ob_get_clean();
	}

	/**
	 * Garante que os assets do mapa e da interface estejam disponíveis.
	 */
	public static function enqueue_assets() {
		if ( ! wp_style_is( 'leaflet-css', 'registered' ) ) {
			wp_register_style( 'leaflet-css', plugins_url( 'public/vendor/leaflet/leaflet.css', INTERNO_UFMG_PLUGIN_FILE ), array(), '1.9.4' );
		}
		if ( ! wp_script_is( 'leaflet-js', 'registered' ) ) {
			wp_register_script( 'leaflet-js', plugins_url( 'public/vendor/leaflet/leaflet.js', INTERNO_UFMG_PLUGIN_FILE ), array(), '1.9.4', true );
		}
		if ( ! wp_script_is( 'leaflet-ant-path-js', 'registered' ) ) {
			wp_register_script( 'leaflet-ant-path-js', plugins_url( 'public/vendor/leaflet-ant-path/leaflet-ant-path.js', INTERNO_UFMG_PLUGIN_FILE ), array( 'leaflet-js' ), '1.3.0', true );
		}
		if ( ! wp_style_is( 'dashicons', 'registered' ) ) {
			wp_register_style( 'dashicons', includes_url( 'css/dashicons.min.css' ), array(), get_bloginfo( 'version' ) );
		}

		wp_enqueue_style( 'dashicons' );
		wp_enqueue_style( 'leaflet-css' );
		wp_enqueue_style( 'interno-ufmg-public-css' );
		wp_enqueue_script( 'leaflet-js' );
		wp_enqueue_script( 'leaflet-ant-path-js' );
		wp_enqueue_script( 'interno-ufmg-mapa-js' );
		wp_enqueue_script( 'interno-ufmg-public-ui-js' );
	}
}
