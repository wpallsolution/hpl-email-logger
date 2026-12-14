<?php
/**
 * View template for Settings tab.
 *
 * @package HPLEmailLogger
 */

namespace SmartEmailLog;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- Template view file loaded within controller method.

if ( ! Capabilities::can_manage_settings() ) {
	wp_die( esc_html__( 'You do not have permission to access these settings.', 'hpl-email-logger' ), 403 );
}

$smel_logging_enabled    = '1' === (string) get_option( 'smel_logging_enabled', '1' );
$smel_live_updates       = '1' === (string) get_option( 'smel_live_updates_enabled', '1' );
$smel_log_body           = '1' === (string) get_option( 'smel_log_email_body', '1' );
$smel_dashboard_widget   = '1' === (string) get_option( 'smel_dashboard_widget_enabled', '1' );
$smel_delete_uninstall   = '1' === (string) get_option( 'smel_delete_data_on_uninstall', '0' );
$smel_rows_per_page      = (int) get_option( 'smel_rows_per_page', 20 );
$smel_allowed_roles      = Capabilities::get_allowed_roles();
$smel_allow_role_operations = Capabilities::are_role_operations_allowed();

// Auto delete logs settings.
$smel_auto_delete_enabled       = '1' === (string) get_option( 'smel_auto_delete_enabled', '0' );
$smel_auto_delete_value         = max( 1, (int) get_option( 'smel_auto_delete_value', 30 ) );
$smel_auto_delete_unit          = (string) get_option( 'smel_auto_delete_unit', 'days' );
$smel_auto_delete_include_trash = '1' === (string) get_option( 'smel_auto_delete_include_trash', '1' );

// Get all registered roles for role assignment checkboxes.
$smel_all_roles  = wp_roles();
$smel_roles_list = $smel_all_roles ? $smel_all_roles->roles : array();
?>
<div class="smel-settings-container ael-settings-container">
	<form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=hpl-email-logger&tab=settings' ) ); ?>">
		<?php wp_nonce_field( 'smel_save_settings_action', 'smel_settings_nonce' ); ?>
		<input type="hidden" name="smel_save_settings" value="1" />

		<!-- Section 1: General Settings -->
		<div class="smel-settings-section ael-settings-section">
			<div class="smel-section-header ael-section-header">
				<h3><span class="dashicons dashicons-admin-generic"></span> <?php esc_html_e( 'General Settings', 'hpl-email-logger' ); ?></h3>
				<p class="description"><?php esc_html_e( 'Configure primary logging behavior, pagination, and real-time updates.', 'hpl-email-logger' ); ?></p>
			</div>
			<div class="smel-section-body ael-section-body">
				<table class="form-table" role="presentation">
					<tbody>
						<tr>
							<th scope="row"><?php esc_html_e( 'Email Logging', 'hpl-email-logger' ); ?></th>
							<td>
								<label for="smel_logging_enabled">
									<input type="checkbox" name="smel_logging_enabled" id="smel_logging_enabled" value="1" <?php checked( $smel_logging_enabled, true ); ?> />
									<strong><?php esc_html_e( 'Enable email logging', 'hpl-email-logger' ); ?></strong>
								</label>
								<p class="description">
									<?php esc_html_e( 'When enabled, all outgoing emails dispatched via wp_mail() will be recorded.', 'hpl-email-logger' ); ?>
								</p>
							</td>
						</tr>

						<tr>
							<th scope="row"><?php esc_html_e( 'Log Email Body', 'hpl-email-logger' ); ?></th>
							<td>
								<label for="smel_log_email_body">
									<input type="checkbox" name="smel_log_email_body" id="smel_log_email_body" value="1" <?php checked( $smel_log_body, true ); ?> />
									<strong><?php esc_html_e( 'Store email message body', 'hpl-email-logger' ); ?></strong>
								</label>
								<p class="description">
									<?php esc_html_e( 'Stores the full HTML and text message content. If unchecked, subject and metadata are logged without saving the body text.', 'hpl-email-logger' ); ?>
								</p>
							</td>
						</tr>

						<tr>
							<th scope="row"><?php esc_html_e( 'Live Updates (Polling)', 'hpl-email-logger' ); ?></th>
							<td>
								<label for="smel_live_updates_enabled">
									<input type="checkbox" name="smel_live_updates_enabled" id="smel_live_updates_enabled" value="1" <?php checked( $smel_live_updates, true ); ?> />
									<strong><?php esc_html_e( 'Enable background live polling in Email Logs tab', 'hpl-email-logger' ); ?></strong>
								</label>
								<p class="description">
									<?php esc_html_e( 'Periodically checks for newly logged emails while you view the Email Logs screen. Automatically pauses when your browser tab is inactive.', 'hpl-email-logger' ); ?>
								</p>
							</td>
						</tr>

						<tr>
							<th scope="row">
								<label for="smel_rows_per_page"><?php esc_html_e( 'Logs Per Page', 'hpl-email-logger' ); ?></label>
							</th>
							<td>
								<input type="number" name="smel_rows_per_page" id="smel_rows_per_page" value="<?php echo esc_attr( $smel_rows_per_page ); ?>" min="5" max="500" step="5" class="small-text" />
								<span class="description"><?php esc_html_e( 'Number of rows shown per page in the Email Logs table (default: 20).', 'hpl-email-logger' ); ?></span>
							</td>
						</tr>
					</tbody>
				</table>
			</div>
		</div>

		<!-- Section 2: Auto Delete Logs -->
		<div class="smel-settings-section ael-settings-section">
			<div class="smel-section-header ael-section-header">
				<h3><span class="dashicons dashicons-clock"></span> <?php esc_html_e( 'Auto Delete Logs (Data Retention)', 'hpl-email-logger' ); ?></h3>
				<p class="description"><?php esc_html_e( 'Automatically purge historical email logs older than your configured retention window to optimize database size.', 'hpl-email-logger' ); ?></p>
			</div>
			<div class="smel-section-body ael-section-body">
				<table class="form-table" role="presentation">
					<tbody>
						<tr>
							<th scope="row"><?php esc_html_e( 'Auto Delete Status', 'hpl-email-logger' ); ?></th>
							<td>
								<label for="smel_auto_delete_enabled">
									<input type="checkbox" name="smel_auto_delete_enabled" id="smel_auto_delete_enabled" value="1" <?php checked( $smel_auto_delete_enabled, true ); ?> />
									<strong><?php esc_html_e( 'Enable automatic deletion of old email logs', 'hpl-email-logger' ); ?></strong>
								</label>
								<p class="description">
									<?php esc_html_e( 'Runs hourly via WordPress Cron to automatically remove logs older than the threshold specified below.', 'hpl-email-logger' ); ?>
								</p>
							</td>
						</tr>

						<tr>
							<th scope="row">
								<label for="smel_auto_delete_value"><?php esc_html_e( 'Retention Interval', 'hpl-email-logger' ); ?></label>
							</th>
							<td>
								<div style="display: flex; align-items: center; gap: 8px;">
									<input type="number" name="smel_auto_delete_value" id="smel_auto_delete_value" value="<?php echo esc_attr( $smel_auto_delete_value ); ?>" min="1" max="9999" class="small-text" />
									<select name="smel_auto_delete_unit" id="smel_auto_delete_unit">
										<option value="seconds" <?php selected( $smel_auto_delete_unit, 'seconds' ); ?>><?php esc_html_e( 'Second(s)', 'hpl-email-logger' ); ?></option>
										<option value="minutes" <?php selected( $smel_auto_delete_unit, 'minutes' ); ?>><?php esc_html_e( 'Minute(s)', 'hpl-email-logger' ); ?></option>
										<option value="hours" <?php selected( $smel_auto_delete_unit, 'hours' ); ?>><?php esc_html_e( 'Hour(s)', 'hpl-email-logger' ); ?></option>
										<option value="days" <?php selected( $smel_auto_delete_unit, 'days' ); ?>><?php esc_html_e( 'Day(s)', 'hpl-email-logger' ); ?></option>
										<option value="months" <?php selected( $smel_auto_delete_unit, 'months' ); ?>><?php esc_html_e( 'Month(s)', 'hpl-email-logger' ); ?></option>
										<option value="years" <?php selected( $smel_auto_delete_unit, 'years' ); ?>><?php esc_html_e( 'Year(s)', 'hpl-email-logger' ); ?></option>
									</select>
								</div>
								<p class="description">
									<?php esc_html_e( 'Specify the threshold beyond which historical logs will be automatically purged.', 'hpl-email-logger' ); ?>
								</p>
							</td>
						</tr>

						<tr>
							<th scope="row"><?php esc_html_e( 'Include Trash', 'hpl-email-logger' ); ?></th>
							<td>
								<label for="smel_auto_delete_include_trash">
									<input type="checkbox" name="smel_auto_delete_include_trash" id="smel_auto_delete_include_trash" value="1" <?php checked( $smel_auto_delete_include_trash, true ); ?> />
									<strong><?php esc_html_e( 'Also delete trashed logs older than this interval', 'hpl-email-logger' ); ?></strong>
								</label>
								<p class="description">
									<?php esc_html_e( 'When checked, trashed logs older than the threshold are also permanently removed.', 'hpl-email-logger' ); ?>
								</p>
							</td>
						</tr>

						<tr>
							<th scope="row"><?php esc_html_e( 'Manual Cleanup', 'hpl-email-logger' ); ?></th>
							<td>
								<button type="button" class="button button-secondary" id="smel-manual-cleanup-btn">
									<span class="dashicons dashicons-trash" style="vertical-align: middle;"></span>
									<?php esc_html_e( 'Run Auto-Delete Cleanup Now', 'hpl-email-logger' ); ?>
								</button>
								<span class="spinner" id="smel-cleanup-spinner" style="float:none;"></span>
								<div id="smel-cleanup-notice" class="ael-cleanup-notice" style="display:none; margin-top:8px;"></div>
								<p class="description">
									<?php esc_html_e( 'Instantly trigger the deletion routine using the currently saved retention interval.', 'hpl-email-logger' ); ?>
								</p>
							</td>
						</tr>
					</tbody>
				</table>
			</div>
		</div>

		<!-- Section 3: User Roles & Permissions -->
		<div class="smel-settings-section ael-settings-section">
			<div class="smel-section-header ael-section-header">
				<h3><span class="dashicons dashicons-admin-users"></span> <?php esc_html_e( 'User Roles & Access Control', 'hpl-email-logger' ); ?></h3>
				<p class="description"><?php esc_html_e( 'Control which roles can access and view email logs. Non-admin roles default to read-only unless operations are explicitly enabled.', 'hpl-email-logger' ); ?></p>
			</div>
			<div class="smel-section-body ael-section-body">
				<table class="form-table" role="presentation">
					<tbody>
						<tr>
							<th scope="row"><?php esc_html_e( 'Allowed Roles (Read-Only)', 'hpl-email-logger' ); ?></th>
							<td>
								<fieldset>
									<legend class="screen-reader-text"><?php esc_html_e( 'Allowed Roles', 'hpl-email-logger' ); ?></legend>
									<?php foreach ( $smel_roles_list as $role_key => $role_info ) : ?>
										<?php $is_admin = 'administrator' === $role_key; ?>
										<label style="display: block; margin-bottom: 6px;">
											<input type="checkbox" name="smel_allowed_roles[]" value="<?php echo esc_attr( $role_key ); ?>"
												<?php checked( in_array( $role_key, $smel_allowed_roles, true ) || $is_admin ); ?>
												<?php disabled( $is_admin ); ?> />
											<strong><?php echo esc_html( translate_user_role( $role_info['name'] ) ); ?></strong>
											<?php if ( $is_admin ) : ?>
												<span class="description" style="color: #646970;"><?php esc_html_e( '(Administrator always has full access)', 'hpl-email-logger' ); ?></span>
											<?php endif; ?>
										</label>
									<?php endforeach; ?>
								</fieldset>
								<p class="description">
									<?php esc_html_e( 'Checked roles can view the Email Logs list and read email details in read-only mode.', 'hpl-email-logger' ); ?>
								</p>
							</td>
						</tr>

						<tr>
							<th scope="row"><?php esc_html_e( 'Role Operations Permission', 'hpl-email-logger' ); ?></th>
							<td>
								<label for="smel_allow_role_operations">
									<input type="checkbox" name="smel_allow_role_operations" id="smel_allow_role_operations" value="1" <?php checked( $smel_allow_role_operations, true ); ?> />
									<strong><?php esc_html_e( 'Allow checked roles to perform write operations (Move to trash, Restore, Delete, Clear logs, Import CSV, Test Email)', 'hpl-email-logger' ); ?></strong>
								</label>
								<p class="description">
									<?php esc_html_e( 'When unchecked, non-administrator users have strictly read-only access. They cannot trash, delete, import, or send test emails.', 'hpl-email-logger' ); ?>
								</p>
							</td>
						</tr>
					</tbody>
				</table>
			</div>
		</div>

		<!-- Section 4: Privacy & Data -->
		<div class="smel-settings-section ael-settings-section">
			<div class="smel-section-header ael-section-header">
				<h3><span class="dashicons dashicons-shield"></span> <?php esc_html_e( 'Privacy & Data Compliance', 'hpl-email-logger' ); ?></h3>
				<p class="description"><?php esc_html_e( 'Configure data retention and WordPress Core Privacy Tools integration.', 'hpl-email-logger' ); ?></p>
			</div>
			<div class="smel-section-body ael-section-body">
				<table class="form-table" role="presentation">
					<tbody>
						<tr>
							<th scope="row"><?php esc_html_e( 'Uninstall Cleanup', 'hpl-email-logger' ); ?></th>
							<td>
								<label for="smel_delete_data_on_uninstall">
									<input type="checkbox" name="smel_delete_data_on_uninstall" id="smel_delete_data_on_uninstall" value="1" <?php checked( $smel_delete_uninstall, true ); ?> />
									<strong style="color: #b32d2e;"><?php esc_html_e( 'Completely delete all logs and settings when uninstalling this plugin', 'hpl-email-logger' ); ?></strong>
								</label>
								<p class="description">
									<?php esc_html_e( 'By default, log history is preserved when the plugin is deleted. Enable this option if you want all custom database tables and options dropped upon uninstallation.', 'hpl-email-logger' ); ?>
								</p>
							</td>
						</tr>
					</tbody>
				</table>
			</div>
		</div>

		<!-- Section 5: Performance & Dashboard Widget -->
		<div class="smel-settings-section ael-settings-section">
			<div class="smel-section-header ael-section-header">
				<h3><span class="dashicons dashicons-performance"></span> <?php esc_html_e( 'Dashboard & Performance', 'hpl-email-logger' ); ?></h3>
				<p class="description"><?php esc_html_e( 'Control dashboard integration without degrading site performance.', 'hpl-email-logger' ); ?></p>
			</div>
			<div class="smel-section-body ael-section-body">
				<table class="form-table" role="presentation">
					<tbody>
						<tr>
							<th scope="row"><?php esc_html_e( 'Dashboard Activity Widget', 'hpl-email-logger' ); ?></th>
							<td>
								<label for="smel_dashboard_widget_enabled">
									<input type="checkbox" name="smel_dashboard_widget_enabled" id="smel_dashboard_widget_enabled" value="1" <?php checked( $smel_dashboard_widget, true ); ?> />
									<strong><?php esc_html_e( 'Display email activity summary on the main WordPress Dashboard', 'hpl-email-logger' ); ?></strong>
								</label>
								<p class="description">
									<?php esc_html_e( 'Shows daily counts (sent today, accepted, failed) and the 5 most recent email events.', 'hpl-email-logger' ); ?>
								</p>
							</td>
						</tr>
					</tbody>
				</table>
			</div>
		</div>

		<p class="submit" style="margin-top: 25px;">
			<?php submit_button( __( 'Save Changes', 'hpl-email-logger' ), 'primary button-hero', 'submit', false ); ?>
		</p>
	</form>
</div>
