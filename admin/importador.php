<?php
/**
 * Módulo de Importação de Dados do Interno Rotas UFMG
 *
 * Suporta importação separada de Paradas (paradas.json) e Linhas/Horários/Trajetos (linhas.json),
 * ou importação unificada através dos arquivos oficiais do repositório internorotas/ufmg.
 *
 * @package Interno_UFMG
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Interno_UFMG_Importador {

	/**
	 * Inicializa o menu e as rotinas do importador.
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'handle_import_submission' ) );
	}

	/**
	 * Renderiza a página do importador no painel.
	 */
	public static function render_admin_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Você não tem permissão para acessar esta página.', 'interno-ufmg' ) );
		}

		$status_notice = get_transient( 'interno_import_notice' );
		if ( $status_notice ) {
			delete_transient( 'interno_import_notice' );
		}

		// Conta paradas e linhas atuais cadastradas
		$total_pontos = wp_count_posts( 'interno_ponto' )->publish;
		$total_linhas = wp_count_posts( 'interno_linha' )->publish;
		?>
		<div class="wrap interno-importador-wrap">
			<h1>
				<span class="dashicons dashicons-upload" style="font-size: 28px; width: 28px; height: 28px; vertical-align: text-top; color: #003366;"></span>
				<?php esc_html_e( 'Importador de Rotas e Paradas da UFMG', 'interno-ufmg' ); ?>
			</h1>

			<p class="description" style="font-size: 14px; margin-top: 6px;">
				<?php esc_html_e( 'Importe os dados oficiais de paradas (paradas.json) e linhas com trajetos geográficos e grades horárias (linhas.json) baseados no projeto open-source Interno Rotas UFMG.', 'interno-ufmg' ); ?>
			</p>

			<?php if ( ! empty( $status_notice ) ) : ?>
				<div class="notice notice-<?php echo esc_attr( $status_notice['type'] ); ?> is-dismissible" style="margin: 20px 0;">
					<p><strong><?php echo esc_html( $status_notice['message'] ); ?></strong></p>
					<?php if ( ! empty( $status_notice['details'] ) ) : ?>
						<p><?php echo wp_kses_post( $status_notice['details'] ); ?></p>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<!-- Status Atual do Banco de Dados -->
			<div style="background: #fff; padding: 14px 18px; border: 1px solid #ccd0d4; border-radius: 6px; margin: 18px 0; max-width: 860px; display: flex; gap: 30px; align-items: center;">
				<div>
					<span style="font-size: 12px; color: #64748b; text-transform: uppercase; font-weight: 700;"><?php esc_html_e( 'Paradas Cadastradas', 'interno-ufmg' ); ?></span>
					<div style="font-size: 24px; font-weight: 800; color: #003366;"><?php echo esc_html( $total_pontos ); ?></div>
				</div>
				<div style="border-left: 1px solid #e2e8f0; padding-left: 30px;">
					<span style="font-size: 12px; color: #64748b; text-transform: uppercase; font-weight: 700;"><?php esc_html_e( 'Linhas Cadastradas', 'interno-ufmg' ); ?></span>
					<div style="font-size: 24px; font-weight: 800; color: #003366;"><?php echo esc_html( $total_linhas ); ?></div>
				</div>
				<div style="margin-left: auto;">
					<span class="dashicons dashicons-yes-alt" style="color: #10b981; font-size: 22px;"></span>
					<span style="font-size: 13px; color: #475569; font-weight: 700;"><?php esc_html_e( 'Arquivos locais prontos em /data/', 'interno-ufmg' ); ?></span>
				</div>
			</div>

			<div class="card" style="max-width: 860px; padding: 22px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.08);">
				<h2><?php esc_html_e( 'Configurar Importação', 'interno-ufmg' ); ?></h2>
				<hr style="margin: 15px 0 20px 0; border: none; border-top: 1px solid #e5e5e5;" />

				<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin.php?page=interno-ufmg-importar' ) ); ?>">
					<?php wp_nonce_field( 'interno_import_action', 'interno_import_nonce' ); ?>

					<!-- 1. O que importar -->
					<div style="margin-bottom: 24px;">
						<label style="font-size: 14px; font-weight: 700; color: #1e293b; display: block; margin-bottom: 8px;">
							<?php esc_html_e( '1. Selecione o que deseja importar:', 'interno-ufmg' ); ?>
						</label>

						<div style="display: flex; gap: 15px; flex-wrap: wrap;">
							<label style="background: #f8fafc; border: 1.5px solid #cbd5e1; padding: 12px 16px; border-radius: 6px; cursor: pointer; flex: 1; min-width: 220px;">
								<input type="radio" name="import_target" value="ambos" checked="checked" />
								<strong style="display: inline-block; margin-left: 6px; color: #0f172a;"><?php esc_html_e( 'Tudo (Paradas + Linhas e Trajetos)', 'interno-ufmg' ); ?></strong>
								<span style="display: block; margin-left: 24px; font-size: 12px; color: #64748b; margin-top: 4px;">
									<?php esc_html_e( 'Importa as 49 paradas e em seguida as 4 linhas com seus trajetos e horários.', 'interno-ufmg' ); ?>
								</span>
							</label>

							<label style="background: #f8fafc; border: 1.5px solid #cbd5e1; padding: 12px 16px; border-radius: 6px; cursor: pointer; flex: 1; min-width: 200px;">
								<input type="radio" name="import_target" value="paradas" />
								<strong style="display: inline-block; margin-left: 6px; color: #0f172a;"><?php esc_html_e( 'Apenas Paradas (paradas.csv)', 'interno-ufmg' ); ?></strong>
								<span style="display: block; margin-left: 24px; font-size: 12px; color: #64748b; margin-top: 4px;">
									<?php esc_html_e( 'Atualiza os 49 pontos de parada, nomes, descrições e coordenadas a partir de CSV.', 'interno-ufmg' ); ?>
								</span>
							</label>

							<label style="background: #f8fafc; border: 1.5px solid #cbd5e1; padding: 12px 16px; border-radius: 6px; cursor: pointer; flex: 1; min-width: 200px;">
								<input type="radio" name="import_target" value="linhas" />
								<strong style="display: inline-block; margin-left: 6px; color: #0f172a;"><?php esc_html_e( 'Apenas Linhas (linhas.csv)', 'interno-ufmg' ); ?></strong>
								<span style="display: block; margin-left: 24px; font-size: 12px; color: #64748b; margin-top: 4px;">
									<?php esc_html_e( 'Atualiza horários, itinerários, sublinhas e trajetos a partir de CSV.', 'interno-ufmg' ); ?>
								</span>
							</label>
						</div>

						<p style="margin-top: 12px; font-size: 12px; color: #64748b;">
							<?php esc_html_e( 'Arquivos de modelo (templates) disponíveis para download:', 'interno-ufmg' ); ?>
						</p>
						<div style="margin-top: 8px; display: flex; gap: 12px; flex-wrap: wrap;">
							<a href="<?php echo esc_url( INTERNO_UFMG_PLUGIN_URL . 'data/linhas.csv' ); ?>" download class="button small" style="background: #e2e8f0; border-color: #cbd5e1; color: #475569;">
								<?php esc_html_e( 'linhas.csv', 'interno-ufmg' ); ?>
							</a>
							<a href="<?php echo esc_url( INTERNO_UFMG_PLUGIN_URL . 'data/paradas.csv' ); ?>" download class="button small" style="background: #e2e8f0; border-color: #cbd5e1; color: #475569;">
								<?php esc_html_e( 'paradas.csv', 'interno-ufmg' ); ?>
							</a>
						</div>
					</div>

					<!-- 2. Fonte dos arquivos -->
					<div style="margin-bottom: 24px;">
						<label style="font-size: 14px; font-weight: 700; color: #1e293b; display: block; margin-bottom: 8px;">
							<?php esc_html_e( '2. Origem dos arquivos:', 'interno-ufmg' ); ?>
						</label>

						<fieldset style="border: 1px solid #e2e8f0; padding: 14px 18px; border-radius: 6px; background: #fafafa;">
							<label style="display: block; margin-bottom: 12px; font-weight: 500; cursor: pointer;">
								<input type="radio" name="import_source" value="preset" checked="checked" />
								<strong><?php esc_html_e( 'Usar arquivos embutidos no plugin (data/paradas.json e data/linhas.json)', 'interno-ufmg' ); ?></strong>
								<span class="description" style="display: block; margin-left: 24px; color: #64748b; font-size: 12px;">
									<?php esc_html_e( 'Arquivos oficiais mais recentes extraídos do repositório internorotas/ufmg com os trajetos completos pelas curvas das vias.', 'interno-ufmg' ); ?>
								</span>
							</label>

							<label style="display: block; margin-bottom: 10px; font-weight: 500; cursor: pointer;">
								<input type="radio" name="import_source" value="csv_upload" />
								<strong><?php esc_html_e( 'Fazer upload de arquivos CSV', 'interno-ufmg' ); ?></strong>
								<span class="description" style="display: block; margin-left: 24px; color: #64748b; font-size: 12px;">
									<?php esc_html_e( 'Envie seus próprios arquivos linhas.csv e/ou paradas.csv.', 'interno-ufmg' ); ?>
									<span class="description" style="display:block; margin-top:4px; color:#92400e; font-size:12px;">
										<?php esc_html_e( 'O CSV de linhas descreve o traçado e a ordem das paradas, mas não contém horários. Os horários já cadastrados são preservados; os novos devem ser informados no painel da linha. Para importar trajetos e horários juntos, use os arquivos JSON.', 'interno-ufmg' ); ?>
									</span>
								</span>
							</label>

							<div id="box-upload-files" style="margin-left: 24px; margin-top: 14px; padding: 14px; background: #fff; border: 1px dashed #cbd5e1; border-radius: 6px; display: none;">
								<div id="upload-paradas-row" style="margin-bottom: 12px;">
									<label style="font-weight: 600; display: block; margin-bottom: 4px; font-size: 12px; color: #334155;">
										<?php esc_html_e( 'Arquivo de Paradas (paradas.csv):', 'interno-ufmg' ); ?>
									</label>
									<input type="file" name="file_paradas" accept=".csv" class="button" />
								</div>
								<div id="upload-linhas-row">
									<label style="font-weight: 600; display: block; margin-bottom: 4px; font-size: 12px; color: #334155;">
										<?php esc_html_e( 'Arquivo de Linhas e Trajetos (linhas.csv):', 'interno-ufmg' ); ?>
									</label>
									<input type="file" name="file_linhas" accept=".csv" class="button" />
								</div>
							</div>
						</fieldset>
					</div>

					<!-- 3. Limpeza e sobrescrita -->
					<div style="margin-bottom: 24px; background: #fff8e5; padding: 12px 16px; border-left: 4px solid #f59e0b; border-radius: 4px;">
						<label style="font-weight: 700; cursor: pointer; color: #78350f;">
							<input type="checkbox" name="limpar_anteriores" value="1" checked="checked" />
							<?php esc_html_e( 'Limpar dados anteriores antes de importar', 'interno-ufmg' ); ?>
						</label>
						<p class="description" style="margin: 4px 0 0 24px; color: #92400e; font-size: 12px;">
							<?php esc_html_e( 'Recomendado para evitar duplicação ou conflitos entre linhas antigas e novas.', 'interno-ufmg' ); ?>
						</p>
					</div>

					<p class="submit" style="margin: 0; padding: 0;">
						<button type="submit" name="btn_run_import" class="button button-primary button-hero" style="background: #003366; border-color: #002244;">
							<span class="dashicons dashicons-update" style="vertical-align: middle; margin-right: 4px;"></span>
							<?php esc_html_e( 'Executar Importação', 'interno-ufmg' ); ?>
						</button>
					</p>
				</form>
			</div>
		</div>

		<script>
		document.addEventListener('DOMContentLoaded', function() {
			var radiosSource = document.querySelectorAll('input[name="import_source"]');
			var uploadBox = document.getElementById('box-upload-files');
			radiosSource.forEach(function(r) {
				r.addEventListener('change', function() {
					uploadBox.style.display = (this.value === 'upload') ? 'block' : 'none';
				});
			});

			var radiosTarget = document.querySelectorAll('input[name="import_target"]');
			var rowParadas = document.getElementById('upload-paradas-row');
			var rowLinhas = document.getElementById('upload-linhas-row');

			function toggleUploadRows() {
				var selected = document.querySelector('input[name="import_target"]:checked').value;
				if (rowParadas && rowLinhas) {
					rowParadas.style.display = (selected === 'linhas') ? 'none' : 'block';
					rowLinhas.style.display = (selected === 'paradas') ? 'none' : 'block';
				}
			}

			radiosTarget.forEach(function(r) {
				r.addEventListener('change', toggleUploadRows);
			});
			toggleUploadRows();
		});
		</script>
		<?php
	}

	/**
	 * Processa a submissão do formulário de importação.
	 */
	public static function handle_import_submission() {
		if ( ! isset( $_POST['btn_run_import'] ) ) {
			return;
		}

		if ( ! check_admin_referer( 'interno_import_action', 'interno_import_nonce' ) ) {
			wp_die( esc_html__( 'Falha na verificação de segurança.', 'interno-ufmg' ) );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Você não tem permissão para executar esta ação.', 'interno-ufmg' ) );
		}

		$target = isset( $_POST['import_target'] ) ? sanitize_key( $_POST['import_target'] ) : 'ambos';
		$source = isset( $_POST['import_source'] ) ? sanitize_key( $_POST['import_source'] ) : 'preset';
		$limpar = ! empty( $_POST['limpar_anteriores'] );

		$paradas_json = null;
		$linhas_json  = null;

		// 1. Obtém conteúdo de paradas (JSON ou CSV)
		$paradas_csv = false;
		$paradas_json = null;
		if ( 'ambos' === $target || 'paradas' === $target ) {
			if ( 'csv_upload' === $source ) {
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Temporary file path provided by PHP.
				$tmp_paradas = isset( $_FILES['file_paradas']['tmp_name'] ) ? $_FILES['file_paradas']['tmp_name'] : '';
				if ( ! empty( $tmp_paradas ) && is_uploaded_file( $tmp_paradas ) ) {
					$paradas_csv     = true;
					$paradas_content = file_get_contents( $tmp_paradas );
					// Converter CSV para JSON
					$paradas_json = self::csv_to_json_paradas( $paradas_content );
					if ( empty( $paradas_json ) || ! isset( $paradas_json['paradas'] ) ) {
						self::set_notice( 'error', __( 'O arquivo CSV de paradas não possui estrutura válida.', 'interno-ufmg' ) );
						return;
					}
				} else {
					self::set_notice( 'error', __( 'Por favor, selecione o arquivo paradas.csv para upload.', 'interno-ufmg' ) );
					return;
				}
			} elseif ( 'upload' === $source ) {
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Temporary file path provided by PHP.
				$tmp_paradas = isset( $_FILES['file_paradas']['tmp_name'] ) ? $_FILES['file_paradas']['tmp_name'] : '';
				if ( ! empty( $tmp_paradas ) && is_uploaded_file( $tmp_paradas ) ) {
					$paradas_json = file_get_contents( $tmp_paradas );
				} else {
					self::set_notice( 'error', __( 'Por favor, selecione o arquivo paradas.json para upload.', 'interno-ufmg' ) );
					return;
				}
			} else {
				$path_p = INTERNO_UFMG_PLUGIN_DIR . 'data/paradas.json';
				if ( file_exists( $path_p ) ) {
					$paradas_json = file_get_contents( $path_p );
				}
			}
		}

		// 2. Obtém conteúdo de linhas (JSON ou CSV)
		$linhas_csv = false;
		$linhas_json = null;
		if ( 'ambos' === $target || 'linhas' === $target ) {
			if ( 'csv_upload' === $source ) {
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Temporary file path provided by PHP.
				$tmp_linhas = isset( $_FILES['file_linhas']['tmp_name'] ) ? $_FILES['file_linhas']['tmp_name'] : '';
				if ( ! empty( $tmp_linhas ) && is_uploaded_file( $tmp_linhas ) ) {
					$linhas_csv     = true;
					$linhas_content = file_get_contents( $tmp_linhas );
					// Converter CSV para JSON
					$linhas_json = self::csv_to_json_linhas( $linhas_content );
					if ( empty( $linhas_json ) || ! isset( $linhas_json['categoriasDias'] ) ) {
						self::set_notice( 'error', __( 'O arquivo CSV de linhas não possui a estrutura esperada.', 'interno-ufmg' ) );
						return;
					}
				} else {
					self::set_notice( 'error', __( 'Por favor, selecione o arquivo linhas.csv para upload.', 'interno-ufmg' ) );
					return;
				}
			} elseif ( 'upload' === $source ) {
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Temporary file path provided by PHP.
				$tmp_linhas = isset( $_FILES['file_linhas']['tmp_name'] ) ? $_FILES['file_linhas']['tmp_name'] : '';
				if ( ! empty( $tmp_linhas ) && is_uploaded_file( $tmp_linhas ) ) {
					$linhas_json = file_get_contents( $tmp_linhas );
				} else {
					self::set_notice( 'error', __( 'Por favor, selecione o arquivo linhas.json para upload.', 'interno-ufmg' ) );
					return;
				}
			} else {
				$path_l = INTERNO_UFMG_PLUGIN_DIR . 'data/linhas.json';
				if ( file_exists( $path_l ) ) {
					$linhas_json = file_get_contents( $path_l );
				}
			}
		}

		// 3. Executa as rotinas de importação
		$count_p = 0;
		$count_l = 0;

		// Importa Paradas
		if ( $paradas_json ) {
			$data_p = json_decode( $paradas_json, true );
			if ( empty( $data_p ) || empty( $data_p['paradas'] ) ) {
				self::set_notice( 'error', __( 'O arquivo de paradas não possui uma estrutura JSON válida.', 'interno-ufmg' ) );
				return;
			}
			$count_p = self::import_paradas( $data_p['paradas'], $limpar );
		}

		// Importa Linhas
		if ( $linhas_json ) {
			$data_l = json_decode( $linhas_json, true );
			if ( empty( $data_l ) || empty( $data_l['categoriasDias'] ) ) {
				self::set_notice( 'error', __( 'O arquivo de linhas não possui a chave "categoriasDias" esperada.', 'interno-ufmg' ) );
				return;
			}
			$count_l = self::import_linhas( $data_l['categoriasDias'], $limpar );
		}

		// Feedback
		$details = sprintf(
			/* translators: 1: Processed stops count, 2: Processed lines count */
			__( 'Foram processadas %1$d paradas e %2$d linhas com seus respectivos itinerários e grades horárias.', 'interno-ufmg' ),
			$count_p,
			$count_l
		);

		self::set_notice( 'success', __( 'Importação concluída com sucesso!', 'interno-ufmg' ), $details );

		if ( ! wp_doing_ajax() ) {
			wp_safe_redirect( admin_url( 'admin.php?page=interno-ufmg-importar' ) );
			exit;
		}
	}

	/**
	 * Importa os pontos de parada a partir do array de paradas.
	 *
	 * @param array $paradas_raw Lista de paradas do paradas.json.
	 * @param bool  $limpar      Se deve deletar paradas antigas.
	 * @return int Total de paradas importadas.
	 */
	public static function import_paradas( $paradas_raw, $limpar = false ) {
		if ( $limpar ) {
			$old_pontos = get_posts( array(
				'post_type'      => 'interno_ponto',
				'posts_per_page' => -1,
				'post_status'    => 'any',
				'fields'         => 'ids',
			) );
			foreach ( $old_pontos as $pid ) {
				wp_delete_post( $pid, true );
			}
		}

		$existing_map = array();
		if ( ! $limpar ) {
			$existing_ids = get_posts( array(
				'post_type'      => 'interno_ponto',
				'posts_per_page' => -1,
				'post_status'    => 'any',
				'fields'         => 'ids',
			) );
			foreach ( $existing_ids as $pid ) {
				$ext_id = get_post_meta( $pid, '_interno_ponto_id_externo', true );
				if ( '' !== $ext_id && ! isset( $existing_map[ $ext_id ] ) ) {
					$existing_map[ $ext_id ] = $pid;
				}
			}
		}

		$count = 0;
		foreach ( $paradas_raw as $p ) {
			$id_parada = sanitize_text_field( $p['idParada'] ); // ex: P01
			$nome      = sanitize_text_field( $p['nome'] );
			$desc      = isset( $p['descricao'] ) ? sanitize_text_field( $p['descricao'] ) : '';
			$categoria = isset( $p['categoria'] ) ? sanitize_text_field( $p['categoria'] ) : '';
			$linhas_at = isset( $p['linhasAtendidas'] ) && is_array( $p['linhasAtendidas'] ) ? $p['linhasAtendidas'] : array();

			// Coordenadas: [lat, lng]
			$lat = isset( $p['coordenadas'][0] ) ? floatval( $p['coordenadas'][0] ) : 0.0;
			$lng = isset( $p['coordenadas'][1] ) ? floatval( $p['coordenadas'][1] ) : 0.0;

			// Verifica se já existe por idParada
			$post_id = isset( $existing_map[ $id_parada ] ) ? $existing_map[ $id_parada ] : 0;

			if ( ! $post_id ) {
				$post_id = wp_insert_post( array(
					'post_type'   => 'interno_ponto',
					'post_title'  => $nome,
					'post_status' => 'publish',
				) );
			} else {
				wp_update_post( array(
					'ID'         => $post_id,
					'post_title' => $nome,
				) );
			}

			if ( ! is_wp_error( $post_id ) ) {
				update_post_meta( $post_id, '_interno_ponto_id_externo', $id_parada );
				update_post_meta( $post_id, '_interno_ponto_lat', (string) $lat );
				update_post_meta( $post_id, '_interno_ponto_lng', (string) $lng );
				update_post_meta( $post_id, '_interno_ponto_referencia', $desc );
				update_post_meta( $post_id, '_interno_ponto_categoria', $categoria );
				update_post_meta( $post_id, '_interno_ponto_linhas_atendidas', $linhas_at );
				$count++;
			}
		}

		return $count;
	}

	/**
	 * Importa as linhas a partir da estrutura categoriasDias do linhas.json.
	 *
	 * @param array $categorias_dias Estrutura categoriasDias.
	 * @param bool  $limpar          Se deve deletar linhas antigas.
	 * @return int Total de linhas criadas/atualizadas.
	 */
	public static function import_linhas( $categorias_dias, $limpar = false ) {
		if ( $limpar ) {
			$old_linhas = get_posts( array(
				'post_type'      => 'interno_linha',
				'posts_per_page' => -1,
				'post_status'    => 'any',
				'fields'         => 'ids',
			) );
			foreach ( $old_linhas as $lid ) {
				wp_delete_post( $lid, true );
			}
		}

		// Cria mapa de lookup: idParada (ex: 'P01') => WordPress Post ID de interno_ponto
		$pontos_query = get_posts( array(
			'post_type'      => 'interno_ponto',
			'posts_per_page' => -1,
			'post_status'    => 'any',
		) );

		$pontos_map = array();
		foreach ( $pontos_query as $p ) {
			$ext = get_post_meta( $p->ID, '_interno_ponto_id_externo', true );
			if ( $ext ) {
				$pontos_map[ $ext ] = $p->ID;
			}
			$pontos_map[ $p->post_title ] = $p->ID;
		}

		// Mapeamento de categorias de dias
		$cat_map = array(
			'diasUteis'      => 'dias_uteis',
			'sabado'         => 'sabados',
			'feriasRecessos' => 'ferias_recesso',
		);

		// Agrupa todas as rotas por Nome da Linha (ex: Linha 01, Linha 02, Linha 03, Linha 04)
		$linhas_agrupadas = array();

		foreach ( $categorias_dias as $cat ) {
			$cat_raw = isset( $cat['categoriaDia'] ) ? $cat['categoriaDia'] : 'diasUteis';
			$c_key   = isset( $cat_map[ $cat_raw ] ) ? $cat_map[ $cat_raw ] : 'dias_uteis';

			if ( empty( $cat['linhas'] ) || ! is_array( $cat['linhas'] ) ) {
				continue;
			}

			foreach ( $cat['linhas'] as $rota ) {
				$nome_linha = sanitize_text_field( $rota['nome'] ); // 'Linha 01', 'Linha 02', etc.

				if ( ! isset( $linhas_agrupadas[ $nome_linha ] ) ) {
					$linhas_agrupadas[ $nome_linha ] = array(
						'numero'       => $nome_linha,
						'nome'         => $nome_linha,
						'cor'          => ! empty( $rota['corHex'] ) ? sanitize_hex_color( $rota['corHex'] ) : '#003366',
						'descricao'    => isset( $rota['descricao'] ) ? sanitize_text_field( $rota['descricao'] ) : '',
						'horarios'     => array(
							'dias_uteis'     => array(),
							'sabados'        => array(),
							'ferias_recesso' => array(),
							'domingos'       => array(),
						),
						'sublinhas'    => array(),
						'rotas'        => array(),
						'pontos_ids'   => array(),
						'trajeto_pts'  => array(),
					);
				}

				$sub_label = ! empty( $rota['sublinha'] ) ? sanitize_text_field( $rota['sublinha'] ) : __( 'Principal', 'interno-ufmg' );

				// Coleta horários unificados por categoria de dia mantendo a informação da sublinha
				if ( ! empty( $rota['horarios'] ) && is_array( $rota['horarios'] ) ) {
					foreach ( $rota['horarios'] as $h ) {
						$h_clean = sanitize_text_field( $h );
						$linhas_agrupadas[ $nome_linha ]['horarios'][ $c_key ][] = array(
							'hora'     => $h_clean,
							'sublinha' => $sub_label,
							'idRota'   => sanitize_text_field( $rota['idRota'] ),
						);
					}
				}

				// Converte lista de idParada em WP IDs
				$rota_pontos_wp = array();
				if ( ! empty( $rota['itinerarioParadasIds'] ) && is_array( $rota['itinerarioParadasIds'] ) ) {
					foreach ( $rota['itinerarioParadasIds'] as $pid_str ) {
						if ( isset( $pontos_map[ $pid_str ] ) ) {
							$rota_pontos_wp[] = $pontos_map[ $pid_str ];
						}
					}
				}

				$coords_rota = isset( $rota['coordenadasTrajeto'] ) && is_array( $rota['coordenadasTrajeto'] ) ? $rota['coordenadasTrajeto'] : array();
				$horarios_rota = isset( $rota['horarios'] ) && is_array( $rota['horarios'] ) ? array_values( $rota['horarios'] ) : array();
				$itinerario_ids = isset( $rota['itinerarioParadasIds'] ) && is_array( $rota['itinerarioParadasIds'] ) ? $rota['itinerarioParadasIds'] : array();
				$detalhado      = isset( $rota['trajetoDetalhado'] ) && is_array( $rota['trajetoDetalhado'] ) ? $rota['trajetoDetalhado'] : array();

				// Registra detalhes da sublinha/itinerário (formato legado).
				$linhas_agrupadas[ $nome_linha ]['sublinhas'][] = array(
					'idRota'             => sanitize_text_field( $rota['idRota'] ),
					'sublinha'           => $sub_label,
					'categoriaDia'       => $c_key,
					'horarios'           => $horarios_rota,
					'itinerarioParadas'  => $itinerario_ids,
					'itinerarioWpIds'    => $rota_pontos_wp,
					'coordenadasTrajeto' => $coords_rota,
					'trajetoDetalhado'   => $detalhado,
				);

				// Formato canônico de rota (uma por variante/período), usado por todo o plugin.
				$linhas_agrupadas[ $nome_linha ]['rotas'][] = array(
					'idRota'       => sanitize_text_field( $rota['idRota'] ),
					'nome'         => $sub_label,
					'categoriaDia' => $c_key,
					'horarios'     => $horarios_rota,
					'pontos'       => $rota_pontos_wp,
					'geojson'      => self::geojson_from_trajeto( $coords_rota ),
					'detalhado'    => $detalhado,
				);

				// Seleciona o trajeto e itinerário mais abrangente (que atende cumulativamente todas as paradas)
				$stops_count = count( $rota_pontos_wp );
				$curr_count  = count( $linhas_agrupadas[ $nome_linha ]['pontos_ids'] );
				if ( 0 === $curr_count || $stops_count > $curr_count ) {
					$linhas_agrupadas[ $nome_linha ]['pontos_ids']  = $rota_pontos_wp;
					$linhas_agrupadas[ $nome_linha ]['trajeto_pts'] = $coords_rota;
				}
			}
		}

		// Insere ou atualiza os posts de interno_linha
		$count = 0;
		foreach ( $linhas_agrupadas as $nome_linha => $dados ) {
			// Ordena as listas de horários cronologicamente
			foreach ( $dados['horarios'] as $k => $arr ) {
				usort( $dados['horarios'][ $k ], function( $a, $b ) {
					$h_a = is_array( $a ) ? $a['hora'] : $a;
					$h_b = is_array( $b ) ? $b['hora'] : $b;
					return strcmp( $h_a, $h_b );
				} );
			}

			// Converte coordenadasTrajeto [lat, lng] para GeoJSON LineString [lng, lat]
			$geojson_obj = null;
			if ( ! empty( $dados['trajeto_pts'] ) && is_array( $dados['trajeto_pts'] ) ) {
				$geojson_obj = self::geojson_from_trajeto( $dados['trajeto_pts'] );
			}

			// Busca existente por título
			$existing = get_posts( array(
				'post_type'   => 'interno_linha',
				'title'       => $nome_linha,
				'post_status' => 'any',
				'fields'      => 'ids',
			) );

			// Reaproveita horários já cadastrados quando a origem não os traz
			// (caso típico do CSV, que descreve apenas o traçado e as paradas).
			if ( ! $limpar && ! empty( $existing[0] ) ) {
				$dados = self::merge_horarios_existentes( $existing[0], $dados );
			}

			$post_id = ! empty( $existing ) ? $existing[0] : 0;

			if ( ! $post_id ) {
				$post_id = wp_insert_post( array(
					'post_type'   => 'interno_linha',
					'post_title'  => $nome_linha,
					'post_status' => 'publish',
				) );
			}

			if ( ! is_wp_error( $post_id ) ) {
				update_post_meta( $post_id, '_interno_numero_linha', $dados['numero'] );
				update_post_meta( $post_id, '_interno_cor_linha', $dados['cor'] );
				update_post_meta( $post_id, '_interno_tipo_trajeto', 'circular' );
				update_post_meta( $post_id, '_interno_horarios', $dados['horarios'] );
				update_post_meta( $post_id, '_interno_pontos_linha', $dados['pontos_ids'] );
				update_post_meta( $post_id, '_interno_sublinhas', $dados['sublinhas'] );
				update_post_meta( $post_id, '_interno_rotas', $dados['rotas'] );

				if ( $geojson_obj ) {
					update_post_meta( $post_id, '_interno_geojson_rota', wp_json_encode( $geojson_obj ) );
				}

				$count++;
			}
		}

		return $count;
	}

	/**
	 * Monta um GeoJSON LineString a partir de coordenadas [lat, lng].
	 *
	 * @param array $trajeto Lista de pares [lat, lng].
	 * @return string JSON do GeoJSON (string vazia se não houver pontos).
	 */
	public static function geojson_from_trajeto( $trajeto ) {
		if ( empty( $trajeto ) || ! is_array( $trajeto ) ) {
			return '';
		}

		$coords = array();
		foreach ( $trajeto as $pt ) {
			if ( is_array( $pt ) && count( $pt ) >= 2 ) {
				// [lat, lng] -> GeoJSON [lng, lat]
				$coords[] = array( (float) $pt[1], (float) $pt[0] );
			}
		}

		if ( count( $coords ) < 2 ) {
			return '';
		}

		return wp_json_encode(
			array(
				'type'     => 'Feature',
				'geometry' => array(
					'type'        => 'LineString',
					'coordinates' => $coords,
				),
			)
		);
	}

	/**
		 * Define notificação transitória para feedback no admin.
		 */
	/**
	 * Mantém horários já cadastrados quando a importação não os informa.
	 *
	 * @param int   $post_id ID da linha existente.
	 * @param array $dados   Dados agrupados da linha.
	 * @return array
	 */
	private static function merge_horarios_existentes( $post_id, $dados ) {
		$atuais = get_post_meta( $post_id, '_interno_rotas', true );
		if ( ! is_array( $atuais ) || empty( $atuais ) ) {
			return $dados;
		}

		$por_rota = array();
		foreach ( $atuais as $rota ) {
			if ( isset( $rota['idRota'] ) ) {
				$por_rota[ $rota['idRota'] ] = $rota;
			}
		}

		foreach ( $dados['rotas'] as &$rota ) {
			$id = isset( $rota['idRota'] ) ? $rota['idRota'] : '';
			if ( empty( $rota['horarios'] ) && isset( $por_rota[ $id ]['horarios'] ) ) {
				$rota['horarios'] = $por_rota[ $id ]['horarios'];
			}
		}
		unset( $rota );

		// Reconstrói a grade consolidada a partir das rotas mescladas.
		$horarios = array_fill_keys( Interno_UFMG_Data::CATEGORIAS, array() );
		foreach ( $dados['rotas'] as $rota ) {
			$categoria = Interno_UFMG_Data::normalize_categoria( isset( $rota['categoriaDia'] ) ? $rota['categoriaDia'] : 'dias_uteis' );
			foreach ( (array) $rota['horarios'] as $hora ) {
				$horarios[ $categoria ][] = array(
					'hora'     => $hora,
					'sublinha' => $rota['nome'],
					'idRota'   => $rota['idRota'],
				);
			}
		}

		$dados['horarios'] = $horarios;

		foreach ( $dados['sublinhas'] as &$sub ) {
			$id = isset( $sub['idRota'] ) ? $sub['idRota'] : '';
			if ( empty( $sub['horarios'] ) && isset( $por_rota[ $id ]['horarios'] ) ) {
				$sub['horarios'] = $por_rota[ $id ]['horarios'];
			}
		}
		unset( $sub );

		return $dados;
	}

	/**
	 * Define notificação transitória para feedback no admin.
	 *
	 * @param string $type    Tipo (success|error|warning).
	 * @param string $message Mensagem principal.
	 * @param string $details Detalhes opcionais.
	 */
	private static function set_notice( $type, $message, $details = '' ) {
		set_transient(
			'interno_import_notice',
			array(
				'type'    => $type,
				'message' => $message,
				'details' => $details,
			),
			45
		);
	}

	/**
	 * Converte o conteúdo de paradas.csv para a estrutura `paradas`.
	 *
	 * Colunas esperadas (cabeçalho, ordem livre):
	 *   idParada, nome, linhasAtendidas, latitude, longitude, categoria, descricao
	 *
	 * @param string $csv_content Conteúdo do arquivo CSV.
	 * @return array|false Estrutura pronta para import_paradas(), ou false.
	 */
	private static function csv_to_json_paradas( $csv_content ) {
		$rows = array_map( 'str_getcsv', array_filter( explode( "\n", (string) $csv_content ), 'strlen' ) );
		if ( count( $rows ) < 2 ) {
			return false;
		}

		$header = array_map(
			function ( $col ) {
				$col = trim( (string) $col );
				$col = preg_replace( '/^\xEF\xBB\xBF/', '', $col ); // BOM do Excel
				return strtolower( preg_replace( '/[^a-zA-Z]/', '', $col ) );
			},
			array_shift( $rows )
		);

		$col = function ( $row, $nome, $default = '' ) use ( $header ) {
			$pos = array_search( $nome, $header, true );
			return ( false !== $pos && isset( $row[ $pos ] ) ) ? trim( (string) $row[ $pos ] ) : $default;
		};

		$paradas = array();

		foreach ( $rows as $row ) {
			$id_parada = $col( $row, 'idparada' );
			if ( '' === $id_parada ) {
				continue;
			}

			$nome      = $col( $row, 'nome' );
			$categoria = $col( $row, 'categoria' );
			$descricao = $col( $row, 'descricao' );
			$lat_raw   = str_replace( ',', '.', $col( $row, 'latitude' ) );
			$lng_raw   = str_replace( ',', '.', $col( $row, 'longitude' ) );

			$coordenadas = array();
			if ( is_numeric( $lat_raw ) && is_numeric( $lng_raw ) ) {
				$lat = (float) $lat_raw;
				$lng = (float) $lng_raw;
				if ( 0.0 !== $lat || 0.0 !== $lng ) {
					$coordenadas = array( $lat, $lng );
				}
			}

			$linhas_atendidas = array();
			$linhas_raw       = $col( $row, 'linhasatendidas' );
			if ( '' !== $linhas_raw ) {
				foreach ( preg_split( '/[;,|]/', $linhas_raw ) as $linha_nome ) {
					$linha_nome = trim( $linha_nome );
					if ( '' !== $linha_nome ) {
						$linhas_atendidas[] = $linha_nome;
					}
				}
			}

			$paradas[ $id_parada ] = array(
				'idParada'        => $id_parada,
				'nome'            => $nome,
				'linhasAtendidas' => $linhas_atendidas,
				'coordenadas'     => $coordenadas,
				'categoria'       => $categoria,
				'descricao'       => $descricao,
			);
		}

		if ( empty( $paradas ) ) {
			return false;
		}

		return array( 'paradas' => array_values( $paradas ) );
	}

	/**
	 * Converte o conteúdo de linhas.csv para a estrutura `categoriasDias`.
	 *
	 * Colunas esperadas (cabeçalho, ordem livre):
	 *   idRota, categoriaDia, nomeLinha, sublinha, ordemParada, idParada,
	 *   tempoDoAnteriorMinutos[, hora]
	 *
	 * A coluna `hora` é opcional: quando ausente, o CSV descreve apenas o traçado
	 * e a ordem das paradas (os horários ficam para edição manual no painel).
	 *
	 * @param string $csv_content Conteúdo do arquivo CSV.
	 * @return array|false Estrutura pronta para import_linhas(), ou false.
	 */
	private static function csv_to_json_linhas( $csv_content ) {
		$rows = array_map( 'str_getcsv', array_filter( explode( "\n", (string) $csv_content ), 'strlen' ) );
		if ( count( $rows ) < 2 ) {
			return false;
		}

		$header = array_map(
			function ( $col ) {
				$col = trim( (string) $col );
				$col = preg_replace( '/^\xEF\xBB\xBF/', '', $col ); // BOM do Excel
				return strtolower( preg_replace( '/[^a-zA-Z]/', '', $col ) );
			},
			array_shift( $rows )
		);

		$col = function ( $row, $nome, $default = '' ) use ( $header ) {
			$pos = array_search( $nome, $header, true );
			return ( false !== $pos && isset( $row[ $pos ] ) ) ? trim( (string) $row[ $pos ] ) : $default;
		};

		// Rotas agrupadas: [idRota] => dados + paradas.
		$rotas = array();

		foreach ( $rows as $row ) {
			$id_rota = $col( $row, 'idrota' );
			if ( '' === $id_rota ) {
				continue;
			}

			$categoria = $col( $row, 'categoriadia', 'diasUteis' );
			$nome      = $col( $row, 'nomelinha', $id_rota );
			$sublinha  = $col( $row, 'sublinha' );
			$ordem     = (int) $col( $row, 'ordemparada', '0' );
			$id_parada = $col( $row, 'idparada' );
			$tempo     = (int) $col( $row, 'tempodoanteriorminutos', '0' );
			$hora      = $col( $row, 'hora' );

			if ( '' === $hora ) {
				$hora = $col( $row, 'horario' );
			}

			if ( ! isset( $rotas[ $id_rota ] ) ) {
				$rotas[ $id_rota ] = array(
					'idRota'               => $id_rota,
					'nome'                 => $nome,
					'sublinha'             => $sublinha,
					'categoriaDia'         => $categoria,
					'corHex'               => '#003366',
					'horarios'             => array(),
					'itinerarioParadasIds' => array(),
					'trajetoDetalhado'     => array(),
					'coordenadasTrajeto'   => array(),
				);
			}

			if ( '' !== $hora ) {
				$hora = trim( $hora );
				if ( preg_match( '/^\d{1,2}:\d{2}$/', $hora ) ) {
					$rotas[ $id_rota ]['horarios'][] = str_pad( $hora, 5, '0', STR_PAD_LEFT );
				}
			}

			if ( '' !== $id_parada ) {
				$rotas[ $id_rota ]['itinerarioParadasIds'][] = $id_parada;
				$rotas[ $id_rota ]['trajetoDetalhado'][]       = array(
					'idParada'                 => $id_parada,
					'tempoDoAnteriorMinutos'   => $tempo,
					'ordem'                    => $ordem,
				);
			}
		}

		if ( empty( $rotas ) ) {
			return false;
		}

		$por_categoria = array();
		foreach ( $rotas as $id_rota => &$rota ) {
			// Ordena as paradas pela coluna ordemParada, mantendo a ordem de leitura como desempate.
			$paradas = $rota['itinerarioParadasIds'];
			$detalhe = $rota['trajetoDetalhado'];

			$ordenados = array();
			foreach ( $detalhe as $i => $d ) {
				$ordenados[] = array(
					'ordem'    => (int) $d['ordem'],
					'sequencia'=> $i,
					'parada'   => $d['idParada'],
					'tempo'    => (int) $d['tempoDoAnteriorMinutos'],
				);
			}

			usort(
				$ordenados,
				function ( $a, $b ) {
					if ( $a['ordem'] === $b['ordem'] ) {
						return $a['sequencia'] - $b['sequencia'];
					}
					return ( $a['ordem'] < $b['ordem'] ) ? -1 : 1;
				}
			);

			$rota['itinerarioParadasIds'] = array();
			$rota['trajetoDetalhado']     = array();
			foreach ( $ordenados as $o ) {
				$rota['itinerarioParadasIds'][] = $o['parada'];
				$rota['trajetoDetalhado'][]     = array(
					'idParada'               => $o['parada'],
					'tempoDoAnteriorMinutos' => $o['tempo'],
				);
			}

			$rota['horarios'] = array_values( array_unique( $rota['horarios'] ) );
			sort( $rota['horarios'] );

			$chave = Interno_UFMG_Data::normalize_categoria( $rota['categoriaDia'] );
			$rota['categoriaDia'] = $chave;

			$por_categoria[ $chave ][] = $rota;
		}
		unset( $rota );

		$categorias = array();
		foreach ( Interno_UFMG_Data::CATEGORIAS as $categoria ) {
			if ( ! empty( $por_categoria[ $categoria ] ) ) {
				$categorias[] = array(
					'categoriaDia' => self::categoria_para_origem( $categoria ),
					'linhas'       => $por_categoria[ $categoria ],
				);
			}
		}

		return empty( $categorias ) ? false : array( 'categoriasDias' => $categorias );
	}

	/**
	 * Converte a categoria interna para o rótulo usado nos arquivos de origem.
	 *
	 * @param string $categoria Categoria interna.
	 * @return string
	 */
	private static function categoria_para_origem( $categoria ) {
		$map = array(
			'dias_uteis'     => 'diasUteis',
			'sabados'        => 'sabado',
			'ferias_recesso' => 'feriasRecessos',
			'domingos'       => 'domingos',
		);
		return isset( $map[ $categoria ] ) ? $map[ $categoria ] : 'diasUteis';
	}
}
