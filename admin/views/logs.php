<?php
/**
 * View template for Email Logs tab.
 *
 * @package HPLEmailLogger
 * @var \SmartEmailLog\Logs_Table $table Logs table instance.
 */

namespace SmartEmailLog;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- Template view file loaded within controller method.
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only table filter inputs populated from GET parameters.

$smel_live_opt = get_option( 'smel_live_updates_enabled' );
if ( false === $smel_live_opt ) {
	$smel_live_opt = get_option( 'smel_live_updates_enabled', '1' );
}
$live_polling_enabled = '1' === (string) $smel_live_opt;
?>
<div class="smel-logs-container ael-logs-container">
	<div class="smel-toolbar-bar ael-toolbar-bar">
		<div class="smel-toolbar-left ael-toolbar-left">
			<button type="button" class="button smel-manual-refresh-btn ael-manual-refresh-btn" id="smel-manual-refresh-btn">
				<span class="dashicons dashicons-update"></span>
				<?php esc_html_e( 'Refresh', 'hpl-email-logger' ); ?>
			</button>

			<?php if ( $live_polling_enabled ) : ?>
				<span class="smel-live-status-indicator ael-live-status-indicator" title="<?php esc_attr_e( 'Live update polling active (checks every 20 seconds while page is visible).', 'hpl-email-logger' ); ?>">
					<span class="smel-live-dot ael-live-dot"></span>
					<?php esc_html_e( 'Live Updates Active', 'hpl-email-logger' ); ?>
				</span>
			<?php endif; ?>
		</div>

		<div class="smel-toolbar-right ael-toolbar-right">
			<!-- Hidden form for bulk export -->
			<form id="smel-bulk-export-form" class="smel-bulk-export-form ael-bulk-export-form" method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=hpl-email-logger' ) ); ?>" style="display:none;">
				<?php wp_nonce_field( 'smel_export_logs', 'smel_export_nonce' ); ?>
				<?php wp_nonce_field( 'ael_export_logs', 'ael_export_nonce' ); ?>
				<input type="hidden" name="smel_action" value="export_csv" />
				<input type="hidden" name="ael_action" value="export_csv" />
				<input type="hidden" name="log_ids" id="smel-export-selected-ids" class="smel-export-selected-ids ael-export-selected-ids" value="" />
				<input type="hidden" name="status" value="<?php echo isset( $_REQUEST['status'] ) ? esc_attr( sanitize_key( wp_unslash( $_REQUEST['status'] ) ) ) : ''; ?>" />
				<input type="hidden" name="s" value="<?php echo isset( $_REQUEST['s'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) ) : ''; ?>" />
				<input type="hidden" name="date_range" value="<?php echo isset( $_REQUEST['date_range'] ) ? esc_attr( sanitize_key( wp_unslash( $_REQUEST['date_range'] ) ) ) : ''; ?>" />
				<input type="hidden" name="date_from" value="<?php echo isset( $_REQUEST['date_from'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_REQUEST['date_from'] ) ) ) : ''; ?>" />
				<input type="hidden" name="date_to" value="<?php echo isset( $_REQUEST['date_to'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_REQUEST['date_to'] ) ) ) : ''; ?>" />
			</form>
		</div>
	</div>

	<!-- Live update banner (hidden initially) -->
	<div class="smel-new-logs-banner ael-new-logs-banner" id="smel-new-logs-banner" style="display:none;">
		<span class="dashicons dashicons-bell"></span>
		<span class="smel-banner-message ael-banner-message"></span>
		<button type="button" class="button button-small smel-banner-refresh-btn ael-banner-refresh-btn"><?php esc_html_e( 'Refresh Table', 'hpl-email-logger' ); ?></button>
	</div>

	<form id="smel-logs-filter-form" class="ael-logs-filter-form" method="get">
		<input type="hidden" name="page" value="hpl-email-logger" />
		<?php if ( ! empty( $_REQUEST['status'] ) ) : ?>
			<input type="hidden" name="status" value="<?php echo esc_attr( sanitize_key( wp_unslash( $_REQUEST['status'] ) ) ); ?>" />
		<?php endif; ?>

		<div class="smel-table-search-row ael-table-search-row">
			<div class="smel-views-wrap ael-views-wrap">
				<?php $table->views(); ?>
			</div>
			<div class="smel-search-box-wrap ael-search-box-wrap">
				<?php $table->search_box( __( 'Search Recipient or Subject', 'hpl-email-logger' ), 'smel-search' ); ?>
			</div>
		</div>

		<?php $table->display(); ?>
	</form>

	<!-- Import CSV Modal -->
	<?php if ( Capabilities::can_perform_operations() ) : ?>
	<div class="smel-modal-overlay ael-modal-overlay" id="smel-import-modal" style="display:none;" role="dialog" aria-modal="true" aria-labelledby="smel-import-modal-title">
		<div class="smel-modal-container ael-modal-container ael-import-modal-container">
			<div class="smel-modal-header ael-modal-header">
				<div class="smel-modal-title-group ael-modal-title-group">
					<h2 id="smel-import-modal-title" class="smel-modal-title ael-modal-title">
						<span class="dashicons dashicons-upload" style="margin-right:6px;"></span>
						<?php esc_html_e( 'Import Email Logs from CSV', 'hpl-email-logger' ); ?>
					</h2>
				</div>
				<button type="button" class="smel-modal-close-btn ael-modal-close-btn" id="smel-import-modal-close" aria-label="<?php esc_attr_e( 'Close', 'hpl-email-logger' ); ?>">&times;</button>
			</div>

			<div class="smel-modal-body ael-modal-body">
				<div class="smel-import-tabs ael-import-tabs">
					<button type="button" class="button smel-import-tab-btn ael-import-tab-btn active" data-tab="upload">
						<span class="dashicons dashicons-desktop"></span> <?php esc_html_e( 'Upload from Computer', 'hpl-email-logger' ); ?>
					</button>
					<button type="button" class="button smel-import-tab-btn ael-import-tab-btn" data-tab="media">
						<span class="dashicons dashicons-admin-media"></span> <?php esc_html_e( 'Select from Media Library', 'hpl-email-logger' ); ?>
					</button>
				</div>

				<!-- Result Message -->
				<div class="smel-import-result ael-import-result" id="smel-import-result" style="display:none;"></div>

				<!-- Source A: File Upload -->
				<div class="smel-import-pane ael-import-pane active" id="smel-import-pane-upload">
					<div class="smel-upload-dropzone ael-upload-dropzone" id="smel-upload-dropzone">
						<span class="dashicons dashicons-media-spreadsheet" style="font-size:48px; width:48px; height:48px; color:#2271b1;"></span>
						<p><strong><?php esc_html_e( 'Choose a CSV file or drag and drop it here', 'hpl-email-logger' ); ?></strong></p>
						<input type="file" id="smel-csv-file-input" accept=".csv" />
						<div class="smel-selected-filename ael-selected-filename" id="smel-selected-filename"></div>
					</div>
				</div>

				<!-- Source B: Media Library Picker -->
				<div class="smel-import-pane ael-import-pane" id="smel-import-pane-media" style="display:none;">
					<div class="smel-media-picker-box ael-media-picker-box">
						<p><?php esc_html_e( 'Select an existing CSV file from your WordPress Media Library.', 'hpl-email-logger' ); ?></p>
						<button type="button" class="button button-secondary" id="smel-open-media-btn">
							<span class="dashicons dashicons-admin-media"></span> <?php esc_html_e( 'Open Media Library', 'hpl-email-logger' ); ?>
						</button>
						<input type="hidden" id="smel-selected-media-id" value="" />
						<div class="smel-selected-media-name ael-selected-media-name" id="smel-selected-media-name" style="margin-top:10px; font-weight:600;"></div>
					</div>
				</div>

				<!-- Duplicate Options -->
				<div class="smel-duplicate-options ael-duplicate-options">
					<h4><?php esc_html_e( 'Duplicate Handling:', 'hpl-email-logger' ); ?></h4>
					<label class="smel-radio-label ael-radio-label">
						<input type="radio" name="smel_skip_duplicates" value="1" checked />
						<strong><?php esc_html_e( 'Skip duplicate logs (Recommended)', 'hpl-email-logger' ); ?></strong>
						<span class="description"><?php esc_html_e( 'Skips logs matching existing sent timestamp, recipient, and subject.', 'hpl-email-logger' ); ?></span>
					</label>
					<label class="smel-radio-label ael-radio-label">
						<input type="radio" name="smel_skip_duplicates" value="0" />
						<strong><?php esc_html_e( 'Import all entries (including duplicates)', 'hpl-email-logger' ); ?></strong>
					</label>
				</div>
			</div>

			<div class="smel-modal-footer ael-modal-footer">
				<button type="button" class="button button-secondary" id="smel-import-cancel-btn"><?php esc_html_e( 'Cancel', 'hpl-email-logger' ); ?></button>
				<button type="button" class="button button-primary" id="smel-start-import-btn">
					<span class="dashicons dashicons-upload"></span> <?php esc_html_e( 'Import Logs Now', 'hpl-email-logger' ); ?>
				</button>
			</div>
		</div>
	</div>
	<?php endif; ?>
</div>
