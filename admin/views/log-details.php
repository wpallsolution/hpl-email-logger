<?php
/**
 * View template for Log Details modal dialog.
 *
 * @package HPLEmailLogger
 */

namespace SmartEmailLog;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="smel-modal-overlay ael-modal-overlay" id="ael-modal-overlay" style="display:none;" role="dialog" aria-modal="true" aria-labelledby="ael-modal-title">
	<div class="smel-modal-container ael-modal-container">
		<div class="smel-modal-header ael-modal-header">
			<div class="smel-modal-title-group ael-modal-title-group">
				<h2 id="ael-modal-title" class="smel-modal-title ael-modal-title">
					<span class="smel-modal-subject-text ael-modal-subject-text"><?php esc_html_e( 'Email Details', 'hpl-email-logger' ); ?></span>
				</h2>
				<span class="smel-modal-status-badge ael-modal-status-badge" id="ael-modal-status-badge"></span>
			</div>
			<button type="button" class="smel-modal-close-btn ael-modal-close-btn" id="ael-modal-close-btn" aria-label="<?php esc_attr_e( 'Close', 'hpl-email-logger' ); ?>">
				&times;
			</button>
		</div>

		<div class="smel-modal-nav-tabs ael-modal-nav-tabs">
			<button type="button" class="smel-modal-tab-btn ael-modal-tab-btn active" data-tab="overview">
				<span class="dashicons dashicons-info"></span> <?php esc_html_e( 'Overview & Diagnostics', 'hpl-email-logger' ); ?>
			</button>
			<button type="button" class="smel-modal-tab-btn ael-modal-tab-btn" data-tab="preview">
				<span class="dashicons dashicons-desktop"></span> <?php esc_html_e( 'HTML Preview', 'hpl-email-logger' ); ?>
			</button>
			<button type="button" class="smel-modal-tab-btn ael-modal-tab-btn" data-tab="source">
				<span class="dashicons dashicons-editor-code"></span> <?php esc_html_e( 'Raw Body', 'hpl-email-logger' ); ?>
			</button>
			<button type="button" class="smel-modal-tab-btn ael-modal-tab-btn" data-tab="headers">
				<span class="dashicons dashicons-admin-links"></span> <?php esc_html_e( 'Full Headers', 'hpl-email-logger' ); ?>
			</button>
		</div>

		<div class="smel-modal-body ael-modal-body">
			<!-- Loading Spinner -->
			<div class="smel-modal-loading ael-modal-loading" id="ael-modal-loading">
				<span class="spinner is-active"></span>
				<p><?php esc_html_e( 'Loading email details...', 'hpl-email-logger' ); ?></p>
			</div>

			<!-- Tab 1: Overview & Diagnostics -->
			<div class="smel-modal-tab-pane ael-modal-tab-pane active" id="ael-pane-overview">
				<!-- Diagnostic Detailed Error Callout (SMTP style) -->
				<div class="smel-error-banner ael-error-banner" id="ael-modal-error-banner" style="display:none;">
					<div class="smel-error-header ael-error-header">
						<span class="dashicons dashicons-warning" style="font-size:20px;"></span>
						<strong><?php esc_html_e( 'Transport Delivery Failure Detected', 'hpl-email-logger' ); ?></strong>
					</div>
					<div class="smel-error-body-text ael-error-body-text" id="ael-modal-error-text" style="margin-top:6px; font-family:monospace; background:rgba(255,255,255,0.7); padding:8px 10px; border-radius:3px;"></div>
					<div class="smel-error-tip ael-error-tip" id="ael-modal-error-tip" style="margin-top:8px; font-size:12px; color:#611a1b;"></div>
				</div>

				<table class="smel-meta-table ael-meta-table">
					<tbody>
						<tr>
							<th><?php esc_html_e( 'Log ID:', 'hpl-email-logger' ); ?></th>
							<td><strong id="ael-modal-id"></strong></td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Sent Time (Local):', 'hpl-email-logger' ); ?></th>
							<td><span id="ael-modal-time-local"></span> <span class="smel-time-utc ael-time-utc" id="ael-modal-time-utc"></span></td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Recipient (To):', 'hpl-email-logger' ); ?></th>
							<td><strong id="ael-modal-to"></strong></td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Sender (From):', 'hpl-email-logger' ); ?></th>
							<td><span id="ael-modal-from"></span></td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Subject:', 'hpl-email-logger' ); ?></th>
							<td><span id="ael-modal-subject"></span></td>
						</tr>
						<tr id="ael-row-cc" style="display:none;">
							<th><?php esc_html_e( 'CC:', 'hpl-email-logger' ); ?></th>
							<td><span id="ael-modal-cc"></span></td>
						</tr>
						<tr id="ael-row-bcc" style="display:none;">
							<th><?php esc_html_e( 'BCC:', 'hpl-email-logger' ); ?></th>
							<td><span id="ael-modal-bcc"></span></td>
						</tr>
						<tr id="ael-row-reply-to" style="display:none;">
							<th><?php esc_html_e( 'Reply-To:', 'hpl-email-logger' ); ?></th>
							<td><span id="ael-modal-reply-to"></span></td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Content Type:', 'hpl-email-logger' ); ?></th>
							<td><code id="ael-modal-content-type"></code></td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Triggering IP:', 'hpl-email-logger' ); ?></th>
							<td><code id="ael-modal-ip"></code></td>
						</tr>
						<tr id="ael-row-attachments" style="display:none;">
							<th><?php esc_html_e( 'Attachments:', 'hpl-email-logger' ); ?></th>
							<td>
								<ul class="smel-attachments-list ael-attachments-list" id="ael-modal-attachments-list"></ul>
							</td>
						</tr>
					</tbody>
				</table>
			</div>

			<!-- Tab 2: Sandboxed HTML Preview -->
			<div class="smel-modal-tab-pane ael-modal-tab-pane" id="ael-pane-preview">
				<div class="smel-preview-wrapper ael-preview-wrapper">
					<div class="smel-preview-bar ael-preview-bar">
						<div class="smel-preview-bar-left ael-preview-bar-left">
							<span class="dashicons dashicons-shield"></span>
							<small><?php esc_html_e( 'Rendered in a strongly sandboxed, script-disabled environment. Remote images are not loaded.', 'hpl-email-logger' ); ?></small>
						</div>
						<div class="smel-preview-bar-right ael-preview-bar-right">
							<button type="button" class="button button-small smel-preview-mode-btn ael-preview-mode-btn active" data-mode="desktop">
								<span class="dashicons dashicons-desktop"></span> <?php esc_html_e( 'Desktop', 'hpl-email-logger' ); ?>
							</button>
							<button type="button" class="button button-small smel-preview-mode-btn ael-preview-mode-btn" data-mode="mobile">
								<span class="dashicons dashicons-smartphone"></span> <?php esc_html_e( 'Mobile', 'hpl-email-logger' ); ?>
							</button>
						</div>
					</div>
					<div class="smel-iframe-holder ael-iframe-holder desktop-mode" id="ael-iframe-holder">
						<iframe id="ael-details-iframe" class="smel-details-iframe ael-details-iframe" sandbox="allow-same-origin allow-popups allow-popups-to-escape-sandbox" src="about:blank" title="<?php esc_attr_e( 'Email Preview', 'hpl-email-logger' ); ?>"></iframe>
					</div>
				</div>
			</div>

			<!-- Tab 3: Plain Text / Raw Body -->
			<div class="smel-modal-tab-pane ael-modal-tab-pane" id="ael-pane-source">
				<div class="smel-source-toolbar ael-source-toolbar">
					<button type="button" class="button button-small" id="ael-copy-body-btn">
						<span class="dashicons dashicons-clipboard"></span> <span class="ael-copy-btn-text"><?php esc_html_e( 'Copy Raw Body', 'hpl-email-logger' ); ?></span>
					</button>
				</div>
				<pre class="smel-code-box ael-code-box"><code id="ael-modal-raw-body"></code></pre>
			</div>

			<!-- Tab 4: Full Headers -->
			<div class="smel-modal-tab-pane ael-modal-tab-pane" id="ael-pane-headers">
				<div class="smel-source-toolbar ael-source-toolbar">
					<button type="button" class="button button-small" id="ael-copy-headers-btn">
						<span class="dashicons dashicons-clipboard"></span> <span class="ael-copy-headers-text"><?php esc_html_e( 'Copy Full Headers', 'hpl-email-logger' ); ?></span>
					</button>
				</div>
				<div id="ael-no-headers-msg" style="display:none; color: #646970; font-style: italic; padding: 10px 0;">
					<?php esc_html_e( 'No custom headers were recorded for this message.', 'hpl-email-logger' ); ?>
				</div>
				<pre class="smel-code-box ael-code-box"><code id="ael-modal-raw-headers"></code></pre>
			</div>
		</div>

		<div class="smel-modal-footer ael-modal-footer">
			<button type="button" class="button button-secondary" id="ael-modal-footer-close-btn">
				<?php esc_html_e( 'Close', 'hpl-email-logger' ); ?>
			</button>
		</div>
	</div>
</div>
