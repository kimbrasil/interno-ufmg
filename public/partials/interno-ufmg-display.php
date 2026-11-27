<?php
/**
 * Template de Visualização do Shortcode [interno_ufmg_rotas]
 *
 * Variáveis disponíveis:
 *
 * @var array  $linhas_data       Linhas normalizadas (rotas, rotas_por_dia, horarios).
 * @var array  $proximas_partidas Próximas partidas calculadas em PHP.
 * @var array  $payload           Payload completo (campus, pontos, linhas, meta).
 * @var string $dia_atual         Categoria do dia atual.
 * @var mixed  $active_line_id    Linha ativa inicialmente.
 *
 * @package Interno_UFMG
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( empty( $linhas_data ) ) :
	?>
	<div class="interno-empty-container">
		<div class="interno-alert-info">
			<strong><?php esc_html_e( 'Nenhuma linha cadastrada no momento.', 'interno-ufmg' ); ?></strong>
			<p><?php esc_html_e( 'As linhas do transporte interno da UFMG ainda estão sendo configuradas ou importadas no painel.', 'interno-ufmg' ); ?></p>
		</div>
	</div>
	<?php
	return;
endif;

/**
 * Escolhe a aba inicial de uma linha: o dia atual, se a linha operar nele.
 *
 * @param array  $linha    Linha normalizada.
 * @param string $dia_atual Categoria do dia atual.
 * @return string
 */
$interno_escolher_aba = function ( $linha, $dia_atual ) {
	if ( ! empty( $linha['horarios'][ $dia_atual ] ) ) {
		return $dia_atual;
	}
	foreach ( array( 'dias_uteis', 'sabados', 'ferias_recesso', 'domingos' ) as $categoria ) {
		if ( ! empty( $linha['horarios'][ $categoria ] ) ) {
			return $categoria;
		}
	}
	return 'dias_uteis';
};

$interno_dias_map = array(
	'dias_uteis'     => array(
		'label' => __( 'Dias Úteis', 'interno-ufmg' ),
		'desc'  => __( 'Período letivo regular', 'interno-ufmg' ),
	),
	'sabados'        => array(
		'label' => __( 'Sábados', 'interno-ufmg' ),
		'desc'  => __( 'Operação aos sábados letivos', 'interno-ufmg' ),
	),
	'ferias_recesso' => array(
		'label' => __( 'Férias e Recessos', 'interno-ufmg' ),
		'desc'  => __( 'Férias escolares e recessos administrativos', 'interno-ufmg' ),
	),
);
?>

<div class="interno-ufmg-wrapper" id="interno-ufmg-app">

	<!-- 0. PRÓXIMOS ÔNIBUS -->
	<section class="interno-proximas-partidas-section" aria-label="<?php esc_attr_e( 'Próximas partidas', 'interno-ufmg' ); ?>">
		<div class="proximas-partidas-header">
			<div class="proximas-partidas-title">
				<span class="proximas-pulse-dot" aria-hidden="true"></span>
				<h4><?php esc_html_e( 'Próximos 4 Ônibus', 'interno-ufmg' ); ?></h4>
			</div>
			<div class="proximas-partidas-meta">
				<span class="proximas-horario-atual">
					<span class="dashicons dashicons-clock"></span>
					<span id="interno-live-clock"><?php echo esc_html( wp_date( 'H:i' ) ); ?></span>
				</span>
			</div>
		</div>

		<div class="proximas-partidas-grid" id="interno-proximas-grid">
			<?php if ( ! empty( $proximas_partidas ) ) : ?>
				<?php foreach ( $proximas_partidas as $card ) : ?>
					<div class="proximo-bus-card"
						data-line-id="<?php echo esc_attr( $card['line_id'] ); ?>"
						data-rota="<?php echo esc_attr( $card['idRota'] ); ?>"
						data-dia="<?php echo esc_attr( $card['categoriaDia'] ); ?>"
						data-hora="<?php echo esc_attr( $card['horario'] ); ?>"
						style="--card-line-color: <?php echo esc_attr( $card['cor'] ); ?>;"
						role="button" tabindex="0"
						title="<?php
						/* translators: %s: Departure time */
						echo esc_attr( sprintf( __( 'Ver o trajeto das %s no mapa', 'interno-ufmg' ), $card['horario'] ) );
						?>">
						<div class="bus-card-top">
							<span class="bus-card-badge" style="background-color: <?php echo esc_attr( $card['cor'] ); ?>;">
								<?php echo esc_html( $card['numero'] ); ?>
							</span>
							<span class="bus-card-countdown <?php echo ( ! empty( $card['urgente'] ) ) ? 'is-urgent' : ''; ?>">
								<?php echo esc_html( $card['countdown_text'] ); ?>
							</span>
						</div>
						<div class="bus-card-time-row">
							<strong class="bus-card-time"><?php echo esc_html( $card['horario'] ); ?></strong>
							<?php foreach ( (array) ( $card['badges'] ?? array() ) as $card_badge ) : ?>
								<span class="bus-card-variant-tag"><?php echo esc_html( $card_badge ); ?></span>
							<?php endforeach; ?>
						</div>
						<div class="bus-card-origem">
							<span class="dashicons dashicons-location-alt"></span>
							<span class="bus-card-origem-text">
								<strong><?php esc_html_e( 'Partida:', 'interno-ufmg' ); ?></strong>
								<?php echo esc_html( $card['origem'] ?? $card['nome'] ); ?>
							</span>
						</div>
					</div>
				<?php endforeach; ?>
			<?php else : ?>
				<div class="proximo-bus-empty">
					<p><?php esc_html_e( 'Nenhuma partida programada no momento.', 'interno-ufmg' ); ?></p>
				</div>
			<?php endif; ?>
		</div>
	</section>

	<!-- 1. SELETOR DE LINHAS -->
	<header class="interno-header-selector">
		<nav class="interno-lines-nav" aria-label="<?php esc_attr_e( 'Selecione uma linha de ônibus', 'interno-ufmg' ); ?>">
			<?php foreach ( $linhas_data as $linha ) :
				$is_active = ( (string) $linha['id'] === (string) $active_line_id );
				?>
				<button type="button"
					class="interno-line-pill-btn <?php echo $is_active ? 'active' : ''; ?>"
					data-line-id="<?php echo esc_attr( $linha['id'] ); ?>"
					style="--line-color: <?php echo esc_attr( $linha['cor'] ); ?>;"
					aria-pressed="<?php echo $is_active ? 'true' : 'false'; ?>">
					<span class="line-badge-bullet" style="background-color: <?php echo esc_attr( $linha['cor'] ); ?>;"></span>
					<strong class="line-num"><?php echo esc_html( $linha['numero'] ); ?></strong>
				</button>
			<?php endforeach; ?>

			<button type="button" class="interno-line-pill-btn btn-show-all" data-line-id="all">
				<span class="dashicons dashicons-networking" style="vertical-align:middle; font-size:16px;"></span>
				<?php esc_html_e( 'Ver Todas no Mapa', 'interno-ufmg' ); ?>
			</button>
		</nav>
	</header>

	<!-- 2. MAPA -->
	<section class="interno-map-section" aria-label="<?php esc_attr_e( 'Mapa das rotas no Campus Pampulha', 'interno-ufmg' ); ?>">
		<div id="interno-ufmg-map" class="interno-ufmg-map-container" role="region" aria-label="<?php esc_attr_e( 'Mapa interativo', 'interno-ufmg' ); ?>"></div>
		<div class="interno-map-route-caption" id="interno-map-caption" aria-live="polite"></div>
	</section>

	<!-- 3. PAINÉIS DAS LINHAS -->
	<main class="interno-details-section">
		<?php foreach ( $linhas_data as $linha ) :
			$is_active   = ( (string) $linha['id'] === (string) $active_line_id );
			$aba_inicial = $interno_escolher_aba( $linha, $dia_atual );
			$rota_inicial = Interno_UFMG_Data::get_default_rota( $linha, $aba_inicial );
			$variantes   = Interno_UFMG_Data::get_variantes_por_dia( $linha );
			$itinerario_ini = $rota_inicial && isset( $linha['rotas'][ $rota_inicial ] ) ? $linha['rotas'][ $rota_inicial ]['itinerario'] : array();
			?>
			<article class="interno-line-panel <?php echo $is_active ? 'active' : ''; ?>"
				id="line-panel-<?php echo esc_attr( $linha['id'] ); ?>"
				data-line-id="<?php echo esc_attr( $linha['id'] ); ?>"
				data-aba-inicial="<?php echo esc_attr( $aba_inicial ); ?>"
				data-rota-inicial="<?php echo esc_attr( (string) $rota_inicial ); ?>"
				style="<?php echo $is_active ? '' : 'display:none;'; ?>">

				<div class="interno-line-grid-layout">

					<!-- Coluna 1: Grade de horários -->
					<div class="interno-column-schedules" data-line-id="<?php echo esc_attr( $linha['id'] ); ?>">
						<div class="schedules-box-header">
							<h4>
								<span class="dashicons dashicons-clock" style="vertical-align:middle; color:var(--interno-primary);"></span>
								<?php esc_html_e( 'Grade de Horários de Partida', 'interno-ufmg' ); ?>
							</h4>
						</div>

						<div class="interno-tabs-nav" role="tablist">
							<?php foreach ( $interno_dias_map as $dia_key => $dia_info ) :
								$total_dia = isset( $linha['horarios'][ $dia_key ] ) ? count( $linha['horarios'][ $dia_key ] ) : 0;

								if ( 0 === $total_dia ) {
									continue;
								}

								$is_active_tab = ( $dia_key === $aba_inicial );
								?>
								<button type="button"
									class="interno-tab-btn <?php echo $is_active_tab ? 'active' : ''; ?>"
									data-dia="<?php echo esc_attr( $dia_key ); ?>"
									data-line-id="<?php echo esc_attr( $linha['id'] ); ?>"
									role="tab"
									aria-selected="<?php echo $is_active_tab ? 'true' : 'false'; ?>">
									<?php echo esc_html( $dia_info['label'] ); ?>
									<?php if ( $total_dia ) : ?>
										<span class="tab-count"><?php echo esc_html( $total_dia ); ?></span>
									<?php endif; ?>
								</button>
							<?php endforeach; ?>
						</div>

						<div class="interno-tabs-content">
							<?php
							foreach ( $interno_dias_map as $dia_key => $dia_info ) :
								$partidas_dia  = isset( $linha['horarios'][ $dia_key ] ) ? $linha['horarios'][ $dia_key ] : array();
								$variantes_dia = isset( $variantes[ $dia_key ] ) ? $variantes[ $dia_key ] : array();
								$total_dia     = count( $partidas_dia );

								if ( 0 === $total_dia ) {
									continue;
								}

								$is_active_tab = ( $dia_key === $aba_inicial );

								$grupos = array();
								foreach ( $partidas_dia as $dep ) {
									$hora_curta = substr( $dep['hora'], 0, 2 );
									$grupos[ $hora_curta ][] = $dep;
								}

								$rota_padrao_dia = Interno_UFMG_Data::get_default_rota( $linha, $dia_key );
								?>
								<div class="interno-tab-pane <?php echo $is_active_tab ? 'active' : ''; ?>"
									id="tab-<?php echo esc_attr( $dia_key . '-' . $linha['id'] ); ?>"
									data-dia="<?php echo esc_attr( $dia_key ); ?>"
									data-line-id="<?php echo esc_attr( $linha['id'] ); ?>"
									role="tabpanel"
									style="<?php echo $is_active_tab ? '' : 'display:none;'; ?>">

									<?php if ( empty( $partidas_dia ) ) : ?>
										<div class="interno-no-schedule">
											<span class="dashicons dashicons-calendar-alt"></span>
											<?php if ( 'ferias_recesso' === $dia_key ) : ?>
												<p><strong><?php esc_html_e( 'Esta linha não circula durante o período de férias e recessos.', 'interno-ufmg' ); ?></strong></p>
											<?php elseif ( 'sabados' === $dia_key ) : ?>
												<p><strong><?php esc_html_e( 'Esta linha não circula aos sábados.', 'interno-ufmg' ); ?></strong></p>
											<?php else : ?>
												<p><?php esc_html_e( 'Não há partidas programadas para este período.', 'interno-ufmg' ); ?></p>
											<?php endif; ?>
										</div>
									<?php else : ?>
										<div class="interno-table-summary">
											<span><strong><?php echo esc_html( $dia_info['desc'] ); ?></strong></span>
											<span>
												<?php
												/* translators: %d: Number of departures */
												echo esc_html( sprintf( _n( '%d partida programada', '%d partidas programadas', $total_dia, 'interno-ufmg' ), $total_dia ) );
												?>
											</span>
										</div>

										<?php if ( count( $variantes_dia ) > 1 ) : ?>
											<div class="interno-sublinhas-filter-bar" role="group" aria-label="<?php esc_attr_e( 'Filtrar por trajeto', 'interno-ufmg' ); ?>">
												<span class="filter-bar-label"><?php esc_html_e( 'Trajetos:', 'interno-ufmg' ); ?></span>
												<button type="button" class="sublinha-filter-btn active" data-rota="all" data-dia="<?php echo esc_attr( $dia_key ); ?>" data-line-id="<?php echo esc_attr( $linha['id'] ); ?>"
													title="<?php
													/* translators: %d: Number of departures */
													echo esc_attr( sprintf( __( '%d partidas no período', 'interno-ufmg' ), $total_dia ) );
													?>">
													<?php esc_html_e( 'Todos', 'interno-ufmg' ); ?>
													<span class="sublinha-pill-count"><?php echo esc_html( $total_dia ); ?></span>
												</button>
												<?php foreach ( $variantes_dia as $s_info ) : ?>
													<button type="button"
														class="sublinha-filter-btn"
														data-rota="<?php echo esc_attr( $s_info['idRota'] ); ?>"
														data-slug="<?php echo esc_attr( $s_info['slug'] ); ?>"
														data-dia="<?php echo esc_attr( $dia_key ); ?>"
														data-line-id="<?php echo esc_attr( $linha['id'] ); ?>"
														title="<?php
														/* translators: 1: Number of departures, 2: Route description */
														echo esc_attr( sprintf( __( '%1$d partidas atendem este trajeto — %2$s', 'interno-ufmg' ), $s_info['total'], $s_info['descricao'] ) );
														?>">
														<?php echo esc_html( $s_info['nome'] ); ?>
														<span class="sublinha-pill-count"><?php echo esc_html( $s_info['total'] ); ?></span>
													</button>
												<?php endforeach; ?>
											</div>
										<?php endif; ?>

										<div class="interno-table-responsive">
											<table class="interno-table">
												<thead>
													<tr>
														<th scope="col" class="th-hour"><?php esc_html_e( 'Faixa', 'interno-ufmg' ); ?></th>
														<th scope="col" class="th-times"><?php esc_html_e( 'Horários de Saída', 'interno-ufmg' ); ?></th>
													</tr>
												</thead>
												<tbody>
													<?php ksort( $grupos ); ?>
													<?php foreach ( $grupos as $hora_str => $partidas ) : ?>
														<tr class="schedule-hour-row">
															<td class="td-hour">
																<span class="hour-badge"><?php echo esc_html( $hora_str ); ?>h</span>
															</td>
															<td class="td-times">
																<div class="departure-times-list">
																	<?php foreach ( $partidas as $dep ) :
																		$is_alt  = ( 'principal' !== $dep['slug'] );
																		$badges  = ! empty( $dep['badges'] ) ? $dep['badges'] : array();
																		$id_rotas = ! empty( $dep['idRotas'] ) ? (array) $dep['idRotas'] : array( $dep['idRota'] );
																		?>
																		<button type="button"
																			class="departure-chip <?php echo $is_alt ? 'is-sublinha sublinha-' . esc_attr( $dep['slug'] ) : ''; ?> <?php echo ( (string) $dep['idRota'] === (string) $rota_padrao_dia ) ? 'is-default' : ''; ?>"
																			data-rota="<?php echo esc_attr( $dep['idRota'] ); ?>"
																			data-rotas="<?php echo esc_attr( implode( ',', $id_rotas ) ); ?>"
																			data-slug="<?php echo esc_attr( $dep['slug'] ); ?>"
																			data-dia="<?php echo esc_attr( $dia_key ); ?>"
																			data-hora="<?php echo esc_attr( $dep['hora'] ); ?>"
																			data-line-id="<?php echo esc_attr( $linha['id'] ); ?>"
																			aria-pressed="false"
																			title="<?php
																			/* translators: %s: Combined route badges */
																			echo esc_attr(
																				! empty( $dep['combinada'] )
																					? sprintf( __( 'Este horário atende em conjunto: %s', 'interno-ufmg' ), implode( ' + ', $badges ) )
																					: __( 'Ver o trajeto deste horário no mapa', 'interno-ufmg' )
																			);
																			?>">
																			<strong class="chip-time"><?php echo esc_html( $dep['hora'] ); ?></strong>
																			<?php foreach ( $badges as $one_badge ) : ?>
																				<span class="chip-variant-badge"><?php echo esc_html( $one_badge ); ?></span>
																			<?php endforeach; ?>
																		</button>
																	<?php endforeach; ?>
																</div>
															</td>
														</tr>
													<?php endforeach; ?>
												</tbody>
											</table>
										</div>

										<?php
										$com_alternativas = array_values(
											array_filter(
												$variantes_dia,
												function ( $v ) {
													return 'principal' !== $v['slug'];
												}
											)
										);
										?>
										<?php if ( ! empty( $com_alternativas ) ) : ?>
											<div class="interno-sublinhas-legend">
												<div class="legend-header">
													<span class="dashicons dashicons-info" style="font-size: 14px; width: 14px; height: 14px; vertical-align: middle; color: #003366;"></span>
													<strong><?php esc_html_e( 'Trajetos alternativos desta linha:', 'interno-ufmg' ); ?></strong>
												</div>
												<div class="legend-items">
													<?php foreach ( $com_alternativas as $s_info ) : ?>
														<div class="legend-item">
															<span class="chip-variant-badge legend-badge sublinha-<?php echo esc_attr( $s_info['slug'] ); ?>"><?php echo esc_html( $s_info['badge'] ); ?></span>
															<span class="legend-text">
																<strong><?php echo esc_html( $s_info['nome'] ); ?>:</strong>
																<?php echo esc_html( $s_info['descricao'] ); ?>
															</span>
														</div>
													<?php endforeach; ?>
												</div>
											</div>
										<?php endif; ?>

									<?php endif; ?>
								</div>
							<?php endforeach; ?>
						</div>
					</div>

					<!-- Coluna 2: Itinerário -->
					<div class="interno-column-itinerary" data-line-id="<?php echo esc_attr( $linha['id'] ); ?>">
						<div class="itinerary-box-header">
							<h4>
								<span class="dashicons dashicons-location" style="vertical-align:middle; color:#003366;"></span>
								<?php esc_html_e( 'Itinerário e Paradas', 'interno-ufmg' ); ?>
							</h4>
							<span class="itinerary-count" data-role="itinerary-count">
								<?php
								/* translators: %d: Number of stops */
								echo esc_html( sprintf( _n( '%d parada', '%d paradas', count( $itinerario_ini ), 'interno-ufmg' ), count( $itinerario_ini ) ) );
								?>
							</span>
						</div>

						<p class="itinerary-context" data-role="itinerary-context">
							<?php
							if ( $rota_inicial && isset( $linha['rotas'][ $rota_inicial ] ) ) {
								$rota_ctx = $linha['rotas'][ $rota_inicial ];
								echo esc_html(
									sprintf(
										/* translators: 1: nome do trajeto, 2: período do dia */
										__( 'Trajeto %1$s — %2$s', 'interno-ufmg' ),
										$rota_ctx['nome'],
										$interno_dias_map[ $aba_inicial ]['label']
									)
								);
							}
							?>
						</p>

						<p class="itinerary-instruction">
							<?php esc_html_e( 'Clique em qualquer parada para focalizar sua localização no mapa:', 'interno-ufmg' ); ?>
						</p>

						<ol class="interno-timeline" data-role="itinerary-list" aria-label="<?php esc_attr_e( 'Sequência de paradas', 'interno-ufmg' ); ?>">
							<?php if ( empty( $itinerario_ini ) ) : ?>
								<li class="itinerary-empty"><?php esc_html_e( 'Nenhuma parada configurada para este trajeto.', 'interno-ufmg' ); ?></li>
							<?php endif; ?>
							<?php
							$step_num = 1;
							foreach ( $itinerario_ini as $ponto ) :
								?>
								<li class="interno-timeline-item" data-ponto-id="<?php echo esc_attr( $ponto['idParada'] ); ?>" tabindex="0" role="button" aria-label="<?php
								/* translators: %s: Stop name */
								echo esc_attr( sprintf( __( 'Focalizar parada %s no mapa', 'interno-ufmg' ), $ponto['nome'] ) );
								?>">
									<div class="timeline-bullet-col">
										<span class="timeline-bullet" style="background-color: <?php echo esc_attr( $linha['cor'] ); ?>;"><?php echo esc_html( $step_num++ ); ?></span>
										<span class="timeline-line"></span>
									</div>
									<div class="timeline-info-col">
										<strong class="timeline-ponto-title"><?php echo esc_html( $ponto['nome'] ); ?></strong>
										<?php if ( ! empty( $ponto['referencia'] ) ) : ?>
											<span class="timeline-ponto-ref"><?php echo esc_html( $ponto['referencia'] ); ?></span>
										<?php endif; ?>
									</div>
									<div class="timeline-action-col">
										<span class="dashicons dashicons-location-alt" title="<?php esc_attr_e( 'Ver no mapa', 'interno-ufmg' ); ?>"></span>
									</div>
								</li>
							<?php endforeach; ?>
						</ol>
					</div>

				</div>
			</article>
		<?php endforeach; ?>
	</main>

	<!-- Dados completos para o mapa e a interface -->
	<script type="application/json" id="interno-ufmg-payload">
		<?php echo wp_json_encode( array( 'linhas' => $linhas_data, 'pontos' => $payload['pontos'] ) ); ?>
	</script>

</div>
