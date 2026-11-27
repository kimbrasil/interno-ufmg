<?php
/**
 * Estrutura administrativa do plugin Interno UFMG.
 *
 * Centraliza o menu principal e as páginas de visão geral. A edição de pontos e
 * linhas é feita pelos Custom Post Types (com meta boxes próprios) e a importação
 * pela classe Interno_UFMG_Importador.
 *
 * @package Interno_UFMG
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registra o menu principal e seus submenus.
 */
function interno_ufmg_admin_menu() {
	add_menu_page(
		__( 'Interno UFMG', 'interno-ufmg' ),
		__( 'Interno UFMG', 'interno-ufmg' ),
		'manage_options',
		'interno-ufmg',
		'interno_ufmg_render_overview_page',
		'dashicons-bus',
		30
	);

	add_submenu_page(
		'interno-ufmg',
		__( 'Visão Geral', 'interno-ufmg' ),
		__( 'Visão Geral', 'interno-ufmg' ),
		'manage_options',
		'interno-ufmg',
		'interno_ufmg_render_overview_page'
	);

	add_submenu_page(
		'interno-ufmg',
		__( 'Horários e Trajetos', 'interno-ufmg' ),
		__( 'Horários e Trajetos', 'interno-ufmg' ),
		'manage_options',
		'interno-ufmg-horarios',
		'interno_ufmg_render_horarios_page'
	);

	add_submenu_page(
		'interno-ufmg',
		__( 'Importar Dados', 'interno-ufmg' ),
		__( 'Importar Dados', 'interno-ufmg' ),
		'manage_options',
		'interno-ufmg-importar',
		array( 'Interno_UFMG_Importador', 'render_admin_page' )
	);

	add_submenu_page(
		'interno-ufmg',
		__( 'Calendário', 'interno-ufmg' ),
		__( 'Calendário', 'interno-ufmg' ),
		'manage_options',
		'interno-ufmg-calendario',
		'interno_ufmg_render_calendario_page'
	);
}
add_action( 'admin_menu', 'interno_ufmg_admin_menu' );

/**
 * Visão geral: totais, atalhos e status dos dados.
 */
function interno_ufmg_render_overview_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Você não tem permissão para acessar esta página.', 'interno-ufmg' ) );
	}

	$payload      = Interno_UFMG_Data::get_payload();
	$total_linhas = count( $payload['linhas'] );
	$total_pontos = count( $payload['pontos'] );
	$fonte        = ( 'banco' === $payload['meta']['fonte'] )
		? __( 'Banco de dados (dados importados ou cadastrados)', 'interno-ufmg' )
		: __( 'Arquivos embutidos em /data (fallback)', 'interno-ufmg' );

	$total_rotas = 0;
	foreach ( $payload['linhas'] as $linha ) {
		$total_rotas += count( $linha['rotas'] );
	}
	?>
	<div class="wrap">
		<h1>
			<span class="dashicons dashicons-bus" style="font-size: 28px; width: 28px; height: 28px; vertical-align: text-top; color: #003366;"></span>
			<?php esc_html_e( 'Interno UFMG — Visão Geral', 'interno-ufmg' ); ?>
		</h1>

		<div style="display:flex; gap:18px; flex-wrap:wrap; margin:22px 0;">
			<?php
			$cartoes = array(
				array(
					'rotulo' => __( 'Linhas', 'interno-ufmg' ),
					'valor'  => $total_linhas,
				),
				array(
					'rotulo' => __( 'Trajetos cadastrados', 'interno-ufmg' ),
					'valor'  => $total_rotas,
				),
				array(
					'rotulo' => __( 'Pontos de parada', 'interno-ufmg' ),
					'valor'  => $total_pontos,
				),
			);
			foreach ( $cartoes as $cartao ) :
				?>
				<div style="flex:1; min-width:180px; background:#fff; border:1px solid #ccd0d4; border-left:4px solid #003366; border-radius:6px; padding:16px 20px;">
					<span style="display:block; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.4px; color:#64748b;">
						<?php echo esc_html( $cartao['rotulo'] ); ?>
					</span>
					<span style="display:block; font-size:30px; font-weight:800; color:#003366; line-height:1.2;">
						<?php echo esc_html( $cartao['valor'] ); ?>
					</span>
				</div>
			<?php endforeach; ?>
		</div>

		<div class="card" style="max-width:860px; padding:20px;">
			<h2><?php esc_html_e( 'Origem dos dados em uso', 'interno-ufmg' ); ?></h2>
			<p style="font-size:14px; margin:6px 0 14px 0;"><?php echo esc_html( $fonte ); ?></p>

			<p class="description">
				<?php esc_html_e( 'Cada linha pode ter vários trajetos (variantes), com horários, itinerário e traçado próprios, por período de operação: dias úteis, sábados e férias/recessos.', 'interno-ufmg' ); ?>
			</p>

			<p style="margin-top:18px; display:flex; gap:10px; flex-wrap:wrap;">
				<a class="button button-primary" style="background:#003366; border-color:#002244;" href="<?php echo esc_url( admin_url( 'edit.php?post_type=interno_linha' ) ); ?>">
					<?php esc_html_e( 'Gerenciar Linhas', 'interno-ufmg' ); ?>
				</a>
				<a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=interno_ponto' ) ); ?>">
					<?php esc_html_e( 'Gerenciar Pontos', 'interno-ufmg' ); ?>
				</a>
				<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=interno-ufmg-importar' ) ); ?>">
					<?php esc_html_e( 'Importar Dados', 'interno-ufmg' ); ?>
				</a>
			</p>

			<hr style="margin:18px 0;" />

			<h3><?php esc_html_e( 'Shortcode', 'interno-ufmg' ); ?></h3>
			<p>
				<?php esc_html_e( 'Insira o shortcode em qualquer página ou post para exibir o mapa e os horários:', 'interno-ufmg' ); ?>
				<code>[interno_ufmg_rotas]</code>
			</p>
			<p class="description">
				<?php esc_html_e( 'Também é possível exibir apenas uma linha:', 'interno-ufmg' ); ?>
				<code>[interno_ufmg_rotas linha="03"]</code>
				<?php esc_html_e( 'ou pelo ID do post:', 'interno-ufmg' ); ?>
				<code>[interno_ufmg_rotas id="123"]</code>
			</p>
		</div>
	</div>
	<?php
}

/**
 * Página de horários e trajetos: visão consolidada de todas as linhas.
 */
function interno_ufmg_render_horarios_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Você não tem permissão para acessar esta página.', 'interno-ufmg' ) );
	}

	$payload = Interno_UFMG_Data::get_payload();
	$linhas  = $payload['linhas'];
	?>
	<div class="wrap">
		<h1>
			<span class="dashicons dashicons-clock" style="font-size: 28px; width: 28px; height: 28px; vertical-align: text-top; color: #003366;"></span>
			<?php esc_html_e( 'Horários e Trajetos', 'interno-ufmg' ); ?>
		</h1>

		<p class="description" style="margin:10px 0 20px 0;">
			<?php esc_html_e( 'Cada trajeto tem seus próprios horários e itinerário. Para editar, abra a linha correspondente.', 'interno-ufmg' ); ?>
		</p>

		<?php if ( empty( $linhas ) ) : ?>
			<div class="notice notice-warning"><p><?php esc_html_e( 'Nenhuma linha cadastrada. Importe os dados ou cadastre uma linha.', 'interno-ufmg' ); ?></p></div>
		<?php else : ?>
			<?php foreach ( $linhas as $linha ) : ?>
				<div class="card" style="max-width:1000px; padding:18px 20px; margin-bottom:16px;">
					<div style="display:flex; align-items:center; gap:10px; margin-bottom:10px;">
						<span style="display:inline-block; width:12px; height:12px; border-radius:3px; background:<?php echo esc_attr( $linha['cor'] ); ?>;"></span>
						<h2 style="margin:0; font-size:17px;">
							<?php echo esc_html( $linha['nome'] ); ?>
							<?php if ( 0 !== strcasecmp( (string) $linha['numero'], (string) $linha['nome'] ) ) : ?>
								<code style="font-size:11px; margin-left:6px;"><?php echo esc_html( $linha['numero'] ); ?></code>
							<?php endif; ?>
						</h2>
						<?php if ( is_numeric( $linha['id'] ) ) : ?>
							<a class="button button-small" style="margin-left:auto;" href="<?php echo esc_url( get_edit_post_link( (int) $linha['id'] ) ); ?>">
								<?php esc_html_e( 'Editar linha', 'interno-ufmg' ); ?>
							</a>
						<?php else : ?>
							<span style="margin-left:auto; font-size:11px; color:#b45309;">
								<?php esc_html_e( 'Dados vindos dos arquivos embutidos', 'interno-ufmg' ); ?>
							</span>
						<?php endif; ?>
					</div>

					<table class="widefat striped">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Trajeto', 'interno-ufmg' ); ?></th>
								<th><?php esc_html_e( 'Período', 'interno-ufmg' ); ?></th>
								<th><?php esc_html_e( 'Partidas', 'interno-ufmg' ); ?></th>
								<th><?php esc_html_e( 'Paradas', 'interno-ufmg' ); ?></th>
								<th><?php esc_html_e( 'Traçado no mapa', 'interno-ufmg' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $linha['rotas'] as $rota ) : ?>
								<tr>
									<td><strong><?php echo esc_html( $rota['nome'] ); ?></strong></td>
									<td><?php echo esc_html( Interno_UFMG_Data::LABELS_CATEGORIA[ $rota['categoriaDia'] ] ); ?></td>
									<td><?php echo esc_html( count( $rota['horarios'] ) ); ?></td>
									<td><?php echo esc_html( count( $rota['itinerario'] ) ); ?></td>
									<td>
										<?php if ( count( $rota['coordenadas'] ) >= 2 ) : ?>
											<span style="color:#166534; font-weight:600;">&#10003; <?php echo esc_html( count( $rota['coordenadas'] ) . ' pontos' ); ?></span>
										<?php else : ?>
											<span style="color:#b45309; font-weight:600;"><?php esc_html_e( 'Sem traçado', 'interno-ufmg' ); ?></span>
										<?php endif; ?>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endforeach; ?>
		<?php endif; ?>
	</div>
	<?php
}

function interno_ufmg_render_calendario_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Você não tem permissão para acessar esta página.', 'interno-ufmg' ) );
	}

	if (
		isset( $_POST['interno_ufmg_calendario_nonce'] ) &&
		wp_verify_nonce(
			sanitize_text_field( wp_unslash( $_POST['interno_ufmg_calendario_nonce'] ) ),
			'interno_ufmg_salvar_calendario'
		)
	) {
		update_option(
			'interno_ufmg_calendario',
			array(
				'datas'      => isset( $_POST['datas'] ) ? trim( sanitize_textarea_field( wp_unslash( $_POST['datas'] ) ) ) : '',
				'intervalos' => isset( $_POST['intervalos'] ) ? trim( sanitize_textarea_field( wp_unslash( $_POST['intervalos'] ) ) ) : '',
			)
		);
	}

	$config = get_option( 'interno_ufmg_calendario', array() );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Calendário de Férias e Recessos', 'interno-ufmg' ); ?></h1>

		<form method="post">
			<?php wp_nonce_field( 'interno_ufmg_salvar_calendario', 'interno_ufmg_calendario_nonce' ); ?>

			<p>
				<label for="datas"><strong><?php esc_html_e( 'Datas individuais', 'interno-ufmg' ); ?></strong></label>
			</p>
			<textarea id="datas" name="datas" rows="8" cols="80"><?php echo esc_textarea( $config['datas'] ?? '' ); ?></textarea>
			<p class="description">YYYY-MM-DD, uma data por linha.</p>

			<p style="margin-top:20px;">
				<label for="intervalos"><strong><?php esc_html_e( 'Intervalos', 'interno-ufmg' ); ?></strong></label>
			</p>
			<textarea id="intervalos" name="intervalos" rows="8" cols="80"><?php echo esc_textarea( $config['intervalos'] ?? '' ); ?></textarea>
			<p class="description">YYYY-MM-DD;YYYY-MM-DD, um intervalo por linha.</p>

			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
