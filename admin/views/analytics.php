<?php
/**
 * View template for Analytics tab.
 *
 * @package HPLEmailLogger
 * @var \SmartEmailLog\Log_Repository $repository Log repository instance.
 */

namespace SmartEmailLog;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- Template view file loaded within controller method.

$smel_summary  = $repository->get_analytics_summary( array( 'date_range' => 'last_7_days' ) );
$smel_timeline = $repository->get_analytics_timeline( array( 'date_range' => 'last_7_days' ) );
$smel_top_ips  = $repository->get_top_ip_stats( array( 'date_range' => 'last_7_days' ), 8 );
$smel_errors   = $repository->get_top_error_reasons( array( 'date_range' => 'last_7_days' ), 5 );
?>
<div class="ael-analytics-container">
	<!-- Filter & Date Controls Card -->
	<div class="ael-card ael-analytics-filter-card">
		<div class="ael-analytics-filter-row">
			<div class="ael-filter-group">
				<label for="ael-analytics-range">
					<span class="dashicons dashicons-calendar-alt"></span>
					<?php esc_html_e( 'Date Range:', 'hpl-email-logger' ); ?>
				</label>
				<select id="ael-analytics-range" class="ael-select-control">
					<option value="today"><?php esc_html_e( 'Today', 'hpl-email-logger' ); ?></option>
					<option value="yesterday"><?php esc_html_e( 'Yesterday', 'hpl-email-logger' ); ?></option>
					<option value="last_7_days" selected="selected"><?php esc_html_e( 'Last 7 Days', 'hpl-email-logger' ); ?></option>
					<option value="last_30_days"><?php esc_html_e( 'Last 30 Days', 'hpl-email-logger' ); ?></option>
					<option value="this_month"><?php esc_html_e( 'This Month', 'hpl-email-logger' ); ?></option>
					<option value="last_month"><?php esc_html_e( 'Last Month', 'hpl-email-logger' ); ?></option>
					<option value="custom"><?php esc_html_e( 'Custom Range...', 'hpl-email-logger' ); ?></option>
				</select>
			</div>

			<div class="ael-filter-group ael-custom-dates-group" id="ael-analytics-custom-dates" style="display:none;">
				<label><?php esc_html_e( 'From:', 'hpl-email-logger' ); ?></label>
				<input type="date" id="ael-analytics-date-from" class="ael-input-date" />
				<label><?php esc_html_e( 'To:', 'hpl-email-logger' ); ?></label>
				<input type="date" id="ael-analytics-date-to" class="ael-input-date" />
			</div>

			<div class="ael-filter-group ael-filter-ip-group">
				<label for="ael-analytics-ip">
					<span class="dashicons dashicons-admin-site"></span>
					<?php esc_html_e( 'IP Filter:', 'hpl-email-logger' ); ?>
				</label>
				<input type="text" id="ael-analytics-ip" class="regular-text ael-ip-input" placeholder="<?php esc_attr_e( 'Filter by IP (e.g. 127.0.0.1)...', 'hpl-email-logger' ); ?>" />
			</div>

			<div class="ael-filter-actions-group">
				<button type="button" class="button button-primary ael-analytics-apply-btn" id="ael-analytics-apply-btn">
					<span class="dashicons dashicons-filter"></span>
					<?php esc_html_e( 'Apply Filter', 'hpl-email-logger' ); ?>
				</button>
				<button type="button" class="button ael-analytics-reset-btn" id="ael-analytics-reset-btn" title="<?php esc_attr_e( 'Reset to Last 7 Days', 'hpl-email-logger' ); ?>">
					<span class="dashicons dashicons-image-rotate"></span>
					<?php esc_html_e( 'Reset', 'hpl-email-logger' ); ?>
				</button>
			</div>

			<div class="ael-analytics-loading-spinner" id="ael-analytics-spinner" style="display:none;">
				<span class="spinner is-active" style="float:none; margin:0 6px 0 0;"></span>
				<span><?php esc_html_e( 'Loading analytics data...', 'hpl-email-logger' ); ?></span>
			</div>
		</div>
	</div>

	<!-- KPI Summary Metrics Grid (5 cards with counts & percentages) -->
	<div class="ael-kpi-grid">
		<!-- Total Emails -->
		<div class="ael-kpi-card ael-kpi-total">
			<div class="ael-kpi-header">
				<span class="dashicons dashicons-email-alt"></span>
				<h3><?php esc_html_e( 'Total Emails', 'hpl-email-logger' ); ?></h3>
			</div>
			<div class="ael-kpi-body">
				<div class="ael-kpi-number" id="ael-kpi-total"><?php echo esc_html( number_format_i18n( $smel_summary['total'] ) ); ?></div>
				<div class="ael-kpi-meta">
					<span class="ael-badge ael-badge-info"><?php esc_html_e( '100% Tracked', 'hpl-email-logger' ); ?></span>
				</div>
			</div>
		</div>

		<!-- Accepted / Delivered -->
		<div class="ael-kpi-card ael-kpi-accepted">
			<div class="ael-kpi-header">
				<span class="dashicons dashicons-yes-alt"></span>
				<h3><?php esc_html_e( 'Accepted / Sent', 'hpl-email-logger' ); ?></h3>
			</div>
			<div class="ael-kpi-body">
				<div class="ael-kpi-number" id="ael-kpi-accepted"><?php echo esc_html( number_format_i18n( $smel_summary['accepted_count'] ) ); ?></div>
				<div class="ael-kpi-meta">
					<span class="ael-badge ael-badge-success" id="ael-kpi-accepted-pct"><?php echo esc_html( $smel_summary['accepted_pct'] ); ?>%</span>
					<span class="ael-kpi-subtext"><?php esc_html_e( 'of total', 'hpl-email-logger' ); ?></span>
				</div>
			</div>
		</div>

		<!-- Failed -->
		<div class="ael-kpi-card ael-kpi-failed">
			<div class="ael-kpi-header">
				<span class="dashicons dashicons-dismiss"></span>
				<h3><?php esc_html_e( 'Failed Transmissions', 'hpl-email-logger' ); ?></h3>
			</div>
			<div class="ael-kpi-body">
				<div class="ael-kpi-number" id="ael-kpi-failed"><?php echo esc_html( number_format_i18n( $smel_summary['failed_count'] ) ); ?></div>
				<div class="ael-kpi-meta">
					<span class="ael-badge ael-badge-danger" id="ael-kpi-failed-pct"><?php echo esc_html( $smel_summary['failed_pct'] ); ?>%</span>
					<span class="ael-kpi-subtext"><?php esc_html_e( 'error rate', 'hpl-email-logger' ); ?></span>
				</div>
			</div>
		</div>

		<!-- Pending -->
		<div class="ael-kpi-card ael-kpi-pending">
			<div class="ael-kpi-header">
				<span class="dashicons dashicons-clock"></span>
				<h3><?php esc_html_e( 'Pending Processing', 'hpl-email-logger' ); ?></h3>
			</div>
			<div class="ael-kpi-body">
				<div class="ael-kpi-number" id="ael-kpi-pending"><?php echo esc_html( number_format_i18n( $smel_summary['pending_count'] ) ); ?></div>
				<div class="ael-kpi-meta">
					<span class="ael-badge ael-badge-warning" id="ael-kpi-pending-pct"><?php echo esc_html( $smel_summary['pending_pct'] ); ?>%</span>
					<span class="ael-kpi-subtext"><?php esc_html_e( 'in queue', 'hpl-email-logger' ); ?></span>
				</div>
			</div>
		</div>

		<!-- Unknown -->
		<div class="ael-kpi-card ael-kpi-unknown">
			<div class="ael-kpi-header">
				<span class="dashicons dashicons-warning"></span>
				<h3><?php esc_html_e( 'Unknown / Interrupted', 'hpl-email-logger' ); ?></h3>
			</div>
			<div class="ael-kpi-body">
				<div class="ael-kpi-number" id="ael-kpi-unknown"><?php echo esc_html( number_format_i18n( $smel_summary['unknown_count'] ) ); ?></div>
				<div class="ael-kpi-meta">
					<span class="ael-badge ael-badge-neutral" id="ael-kpi-unknown-pct"><?php echo esc_html( $smel_summary['unknown_pct'] ); ?>%</span>
					<span class="ael-kpi-subtext"><?php esc_html_e( 'unconfirmed', 'hpl-email-logger' ); ?></span>
				</div>
			</div>
		</div>
	</div>

	<!-- Interactive Visual Charts Section -->
	<div class="ael-charts-row">
		<!-- Time Series Bar Chart -->
		<div class="ael-card ael-chart-card ael-timeline-card">
			<div class="ael-card-header">
				<h2>
					<span class="dashicons dashicons-chart-area"></span>
					<?php esc_html_e( 'Email Activity Over Time', 'hpl-email-logger' ); ?>
				</h2>
				<p class="description">
					<?php esc_html_e( 'Daily volume of accepted deliveries vs failed email transmissions.', 'hpl-email-logger' ); ?>
				</p>
			</div>
			<div class="ael-card-body ael-chart-canvas-container">
				<canvas id="ael-timeline-chart" height="90"></canvas>
			</div>
		</div>

		<!-- Status Breakdown Donut Chart -->
		<div class="ael-card ael-chart-card ael-donut-card">
			<div class="ael-card-header">
				<h2>
					<span class="dashicons dashicons-chart-pie"></span>
					<?php esc_html_e( 'Delivery Status Share', 'hpl-email-logger' ); ?>
				</h2>
				<p class="description">
					<?php esc_html_e( 'Proportional breakdown of all email dispatch statuses.', 'hpl-email-logger' ); ?>
				</p>
			</div>
			<div class="ael-card-body ael-chart-canvas-container ael-donut-canvas-wrap">
				<canvas id="ael-donut-chart" height="180"></canvas>
			</div>
		</div>
	</div>

	<!-- Deep-Dive Diagnostic Tables Grid -->
	<div class="ael-diagnostic-grid">
		<!-- Top Triggering IPs (Bot & Spam Detection) -->
		<div class="ael-card ael-diag-card">
			<div class="ael-card-header">
				<h2>
					<span class="dashicons dashicons-shield"></span>
					<?php esc_html_e( 'Top Triggering IPs & Spam/Bot Detection', 'hpl-email-logger' ); ?>
				</h2>
				<p class="description">
					<?php esc_html_e( 'Monitor IP addresses sending emails. High failure rates highlight potential spam bots or hijacked forms.', 'hpl-email-logger' ); ?>
				</p>
			</div>
			<div class="ael-card-body">
				<div class="ael-table-responsive-mini">
					<table class="widefat striped ael-analytics-table" id="ael-ip-stats-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'IP Address', 'hpl-email-logger' ); ?></th>
								<th><?php esc_html_e( 'Total Sent', 'hpl-email-logger' ); ?></th>
								<th><?php esc_html_e( 'Failed', 'hpl-email-logger' ); ?></th>
								<th><?php esc_html_e( 'Failure Rate', 'hpl-email-logger' ); ?></th>
								<th><?php esc_html_e( 'Risk Level', 'hpl-email-logger' ); ?></th>
								<th><?php esc_html_e( 'Action', 'hpl-email-logger' ); ?></th>
							</tr>
						</thead>
						<tbody id="ael-ip-stats-tbody">
							<?php if ( empty( $smel_top_ips ) ) : ?>
								<tr>
									<td colspan="6" style="text-align:center; color:#646970; padding:18px;">
										<?php esc_html_e( 'No IP activity recorded in this time range.', 'hpl-email-logger' ); ?>
									</td>
								</tr>
							<?php else : ?>
								<?php foreach ( $smel_top_ips as $smel_ip_item ) : ?>
									<tr>
										<td>
											<code><?php echo esc_html( $smel_ip_item['ip_address'] ); ?></code>
										</td>
										<td><strong><?php echo esc_html( number_format_i18n( $smel_ip_item['total'] ) ); ?></strong></td>
										<td>
											<span style="color: <?php echo $smel_ip_item['failed_count'] > 0 ? '#d63638' : '#2c3338'; ?>; font-weight:600;">
												<?php echo esc_html( number_format_i18n( $smel_ip_item['failed_count'] ) ); ?>
											</span>
										</td>
										<td>
											<span class="ael-badge <?php echo $smel_ip_item['failure_rate'] > 40.0 ? 'ael-badge-danger' : 'ael-badge-neutral'; ?>">
												<?php echo esc_html( $smel_ip_item['failure_rate'] ); ?>%
											</span>
										</td>
										<td>
											<?php if ( $smel_ip_item['is_suspicious'] ) : ?>
												<span class="ael-risk-pill ael-risk-danger" title="<?php esc_attr_e( 'High failure rate detected. Possible spam bot or brute-force form submission.', 'hpl-email-logger' ); ?>">
													<span class="dashicons dashicons-warning"></span> <?php esc_html_e( 'Suspicious Bot', 'hpl-email-logger' ); ?>
												</span>
											<?php else : ?>
												<span class="ael-risk-pill ael-risk-safe">
													<span class="dashicons dashicons-yes"></span> <?php esc_html_e( 'Normal', 'hpl-email-logger' ); ?>
												</span>
											<?php endif; ?>
										</td>
										<td>
											<button type="button" class="button button-small ael-filter-by-ip-btn" data-ip="<?php echo esc_attr( $smel_ip_item['ip_address'] ); ?>">
												<span class="dashicons dashicons-filter"></span> <?php esc_html_e( 'Filter', 'hpl-email-logger' ); ?>
											</button>
										</td>
									</tr>
								<?php endforeach; ?>
							<?php endif; ?>
						</tbody>
					</table>
				</div>
			</div>
		</div>

		<!-- Top Failure Diagnostics -->
		<div class="ael-card ael-diag-card">
			<div class="ael-card-header">
				<h2>
					<span class="dashicons dashicons-warning"></span>
					<?php esc_html_e( 'Top Failure Diagnostics & Reasons', 'hpl-email-logger' ); ?>
				</h2>
				<p class="description">
					<?php esc_html_e( 'Most common transport errors preventing mail delivery.', 'hpl-email-logger' ); ?>
				</p>
			</div>
			<div class="ael-card-body">
				<div id="ael-error-stats-container">
					<?php if ( empty( $smel_errors ) ) : ?>
						<div class="ael-empty-state-notice">
							<span class="dashicons dashicons-yes-alt" style="color:#00a32a; font-size:32px; width:32px; height:32px; margin-bottom:8px;"></span>
							<p style="font-size:14px; color:#2c3338; margin:0; font-weight:500;">
								<?php esc_html_e( 'No delivery errors recorded in this time range!', 'hpl-email-logger' ); ?>
							</p>
							<p style="color:#646970; font-size:12px; margin-top:4px;">
								<?php esc_html_e( 'Your WordPress email pipeline is operating smoothly without failures.', 'hpl-email-logger' ); ?>
							</p>
						</div>
					<?php else : ?>
						<ul class="ael-error-list" id="ael-error-list-ul">
							<?php foreach ( $smel_errors as $smel_err ) : ?>
								<li class="ael-error-item">
									<div class="ael-error-item-header">
										<span class="ael-error-message-text" title="<?php echo esc_attr( $smel_err['error_message'] ); ?>">
											<?php echo esc_html( wp_trim_words( $smel_err['error_message'], 15, '...' ) ); ?>
										</span>
										<span class="ael-badge ael-badge-danger">
											<?php echo esc_html( number_format_i18n( $smel_err['count'] ) ); ?> <?php esc_html_e( 'events', 'hpl-email-logger' ); ?>
										</span>
									</div>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>
</div>

<?php
// Pass the initial chart data to the admin script (printed in the footer, after this view renders).
$smel_initial_data = array(
	'summary'  => $smel_summary,
	'timeline' => $smel_timeline,
	'top_ips'  => $smel_top_ips,
	'errors'   => $smel_errors,
);
wp_add_inline_script(
	'smel-admin-js',
	'var aelAnalyticsInitialData = ' . wp_json_encode( $smel_initial_data ) . '; var smelAnalyticsInitialData = aelAnalyticsInitialData;',
	'before'
);
