<?php

/**
 * View template for Test Email tab.
 *
 * @package HPLEmailLogger
 */

namespace SmartEmailLog;

if (! defined('ABSPATH')) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- Template view file loaded within controller method.

$smel_current_user = wp_get_current_user();
$smel_default_to   = $smel_current_user->user_email ?: get_option('admin_email');
$smel_site_name    = get_bloginfo('name');
?>
<div class="ael-test-email-container">
	<div class="ael-card ael-test-card">
		<div class="ael-card-header">
			<h2>
				<span class="dashicons dashicons dashicons-email" style="vertical-align:middle; margin-top:-2px;"></span>
				<?php esc_html_e('Send a Diagnostic Test Email', 'hpl-email-logger'); ?>
			</h2>
			<p>
				<?php esc_html_e('Verify that your WordPress mail pipeline is active and logging events properly. The email will be sent through the native wp_mail() function.', 'hpl-email-logger'); ?>
			</p>
		</div>

		<div class="ael-card-body">
			<!-- Result Alert Banner -->
			<div class="ael-test-result-box" id="ael-test-result-box" style="display:none;"></div>

			<form id="ael-test-email-form" method="post">
				<?php wp_nonce_field('smel_admin_nonce', 'smel_test_nonce'); ?>

				<table class="form-table" role="presentation">
					<tbody>
						<tr>
							<th scope="row">
								<label for="smel_test_to"><?php esc_html_e('Send To Email Address', 'hpl-email-logger'); ?> <span class="required" style="color:#d63638;">*</span></label>
							</th>
							<td>
								<input type="email" name="smel_test_to" id="smel_test_to" class="regular-text" value="<?php echo esc_attr($smel_default_to); ?>" required />
								<p class="description">
									<?php esc_html_e('The recipient address where the test email will be sent.', 'hpl-email-logger'); ?>
								</p>
							</td>
						</tr>

						<tr>
							<th scope="row">
								<label for="smel_test_subject"><?php esc_html_e('Custom Subject (Optional)', 'hpl-email-logger'); ?></label>
							</th>
							<td>
								<?php
								/* translators: %s: site name */
								$smel_placeholder_subject = sprintf(__('HPL Email Logger — Diagnostic Test from %s', 'hpl-email-logger'), $smel_site_name);
								?>
								<input type="text" name="smel_test_subject" id="smel_test_subject" class="regular-text" placeholder="<?php echo esc_attr($smel_placeholder_subject); ?>" />
								<p class="description">
									<?php esc_html_e('Leave blank to use the default branded test email subject.', 'hpl-email-logger'); ?>
								</p>
							</td>
						</tr>
					</tbody>
				</table>

				<div class="ael-form-actions">
					<button type="submit" class="button button-primary ael-send-test-btn" id="ael-send-test-btn">
						<span class="dashicons dashicons-email-alt"></span>
						<span><?php esc_html_e('Send Test Email', 'hpl-email-logger'); ?></span>
					</button>
					<span class="spinner" id="ael-test-spinner" style="float:none; margin: 0 10px;"></span>
				</div>
			</form>
		</div>
	</div>

	<!-- Information Notice Box -->
	<div class="ael-info-card">
		<h3><span class="dashicons dashicons-info" style="vertical-align:middle; margin-top:-2px;"></span> <?php esc_html_e('Understanding WordPress Mail Delivery', 'hpl-email-logger'); ?></h3>
		<ul>
			<li>
				<strong><?php esc_html_e('Accepted vs Delivered:', 'hpl-email-logger'); ?></strong>
				<?php esc_html_e('When WordPress marks an email as "Accepted", it confirms that wp_mail() successfully handed the email off to your local web server or configured SMTP transport without throwing an error. It does not guarantee that spam filters, receiving mail servers, or the recipient inbox have delivered or accepted the message.', 'hpl-email-logger'); ?>
			</li>
			<li>
				<strong><?php esc_html_e('SMTP Configuration:', 'hpl-email-logger'); ?></strong>
				<?php esc_html_e('HPL Email Logger is designed to monitor and record email activity without modifying your mail routes. If your server is having trouble delivering emails to Gmail, Yahoo, or Outlook, consider configuring an authenticated SMTP plugin alongside HPL Email Logger.', 'hpl-email-logger'); ?>
			</li>
		</ul>
	</div>
</div>