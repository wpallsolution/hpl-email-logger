<?php
/**
 * Admin controller handling dashboard, AJAX actions, and settings.
 *
 * @package HPLEmailLogger
 */

namespace SmartEmailLog;

if (! defined('ABSPATH')) {
	exit;
}

/**
 * Class Admin
 */
class Admin
{

	/**
	 * Log repository instance.
	 *
	 * @var Log_Repository
	 */
	protected $repository;

	/**
	 * Exporter instance.
	 *
	 * @var Exporter
	 */
	protected $exporter;

	/**
	 * Importer instance.
	 *
	 * @var Importer
	 */
	protected $importer;

	/**
	 * Test mail handler.
	 *
	 * @var Test_Mail
	 */
	protected $test_mail;

	/**
	 * Logs table instance.
	 *
	 * @var Logs_Table|null
	 */
	protected $logs_table = null;

	/**
	 * Admin page hook suffix.
	 *
	 * @var string
	 */
	protected $hook_suffix = '';

	/**
	 * Constructor.
	 *
	 * @param Log_Repository $repository Log repository.
	 * @param Exporter       $exporter   Exporter.
	 * @param Importer       $importer   Importer.
	 * @param Test_Mail      $test_mail  Test mail.
	 */
	public function __construct(
		Log_Repository $repository,
		Exporter $exporter,
		Importer $importer,
		Test_Mail $test_mail
	) {
		$this->repository = $repository;
		$this->exporter   = $exporter;
		$this->importer   = $importer;
		$this->test_mail  = $test_mail;
	}

	/**
	 * Initialize admin hooks.
	 */
	public function init(): void
	{
		add_action('admin_menu', array($this, 'register_admin_menu'));
		add_action('admin_enqueue_scripts', array($this, 'enqueue_assets'));
		add_action('admin_init', array($this, 'handle_save_settings'));
		add_action('admin_init', array($this, 'handle_bulk_actions'));

		// Primary smel_ AJAX endpoints.
		add_action('wp_ajax_smel_get_log_details', array($this, 'ajax_get_log_details'));
		add_action('wp_ajax_smel_preview_html', array($this, 'ajax_preview_html'));
		add_action('wp_ajax_smel_poll_new_logs', array($this, 'ajax_poll_new_logs'));
		add_action('wp_ajax_smel_send_test_email', array($this, 'ajax_send_test_email'));
		add_action('wp_ajax_smel_trash_log', array($this, 'ajax_trash_log'));
		add_action('wp_ajax_smel_restore_log', array($this, 'ajax_restore_log'));
		add_action('wp_ajax_smel_delete_log', array($this, 'ajax_delete_log'));
		add_action('wp_ajax_smel_empty_trash', array($this, 'ajax_empty_trash'));
		add_action('wp_ajax_smel_clear_all_logs', array($this, 'ajax_clear_all_logs'));
		add_action('wp_ajax_smel_import_csv', array($this, 'ajax_import_csv'));
		add_action('wp_ajax_smel_get_analytics_data', array($this, 'ajax_get_analytics_data'));
		add_action('wp_ajax_smel_run_manual_cleanup', array($this, 'ajax_run_manual_cleanup'));
	}

	/**
	 * Register plugin admin menu with real-time new emails bubble counter.
	 */
	public function register_admin_menu(): void
	{
		$new_count  = 0;
		$user_id    = get_current_user_id();
		$last_seen  = $user_id ? (int) get_user_meta($user_id, 'smel_last_seen_log_id', true) : 0;

		if ($last_seen > 0) {
			$new_count = $this->repository->count_new_logs($last_seen);
		} else {
			$stats     = $this->repository->get_dashboard_stats();
			$new_count = (int) ($stats['today_total'] ?? 0);
		}

		$menu_title = __('HPL Email Logger', 'hpl-email-logger');
		if ($new_count > 0) {
			$menu_title .= sprintf(
				' <span class="update-plugins count-%1$d"><span class="plugin-count">%2$s</span></span>',
				$new_count,
				number_format_i18n($new_count)
			);
		}

		$this->hook_suffix = add_menu_page(
			__('HPL Email Logger', 'hpl-email-logger'),
			$menu_title,
			Capabilities::CAP_VIEW_LOGS,
			'hpl-email-logger',
			array($this, 'render_admin_page'),
			'dashicons-email-alt2',
			26
		);
	}

	/**
	 * Enqueue admin stylesheet and scripts.
	 *
	 * @param string $hook Screen hook.
	 */
	public function enqueue_assets(string $hook): void
	{
		if ($hook !== $this->hook_suffix) {
			return;
		}

		// Enqueue WP Media scripts for CSV media library picker.
		wp_enqueue_media();

		wp_enqueue_style(
			'smel-admin-css',
			SMEL_URL . 'admin/css/admin.css',
			array(),
			SMEL_VERSION
		);

		// Chart.js local vendor library for Analytics.
		wp_enqueue_script(
			'smel-chartjs',
			SMEL_URL . 'admin/js/chart.min.js',
			array(),
			'4.6.2',
			true
		);

		wp_enqueue_script(
			'smel-admin-js',
			SMEL_URL . 'admin/js/admin.js',
			array('jquery', 'smel-chartjs'),
			SMEL_VERSION,
			true
		);

		$latest_id = $this->repository->get_latest_id();

		$live_enabled = get_option('smel_live_updates_enabled', '1');

		$data = array(
			'ajaxUrl'              => admin_url('admin-ajax.php'),
			'nonce' => wp_create_nonce('smel_admin_nonce'),
			'exportNonce' => wp_create_nonce('smel_export_logs'),
			'exportUrl' => admin_url('admin.php?page=hpl-email-logger&smel_action=export_csv'),
			'previewUrl' => admin_url('admin-ajax.php?action=smel_preview_html'),
			'liveUpdatesEnabled'   => '1' === (string) $live_enabled,
			'latestId'             => $latest_id,
			'canPerformOperations' => Capabilities::can_perform_operations(),
			'canManageSettings'    => Capabilities::can_manage_settings(),
			'i18n'                 => array(
				'loading'           => __('Loading email details...', 'hpl-email-logger'),
				'errorLoading'      => __('Failed to load email details. Please try again.', 'hpl-email-logger'),
				'noLogsSelected'    => __('Please select at least one log entry.', 'hpl-email-logger'),
				'confirmTrash'      => __('Are you sure you want to move the selected log(s) to Trash?', 'hpl-email-logger'),
				'confirmDelete'     => __('Are you sure you want to permanently delete the selected log(s)? This cannot be undone.', 'hpl-email-logger'),
				'confirmEmptyTrash' => __('Are you sure you want to permanently empty all logs from Trash?', 'hpl-email-logger'),
				'confirmClearAll'   => __('WARNING: Are you sure you want to delete ALL email logs? This action will permanently remove all logs and cannot be undone!', 'hpl-email-logger'),
				'sending'           => __('Sending test email...', 'hpl-email-logger'),
				/* translators: %d: number of new emails */
				'newLogsNotice'     => __('%d new email(s) logged. Click to refresh.', 'hpl-email-logger'),
				'copied'            => __('Copied to clipboard!', 'hpl-email-logger'),
				'importing'         => __('Importing logs, please wait...', 'hpl-email-logger'),
				'confirmRunCleanup' => __('Are you sure you want to run auto-delete now? Logs older than the chosen threshold will be permanently deleted.', 'hpl-email-logger'),
				'runningCleanup'    => __('Cleaning up old logs...', 'hpl-email-logger'),
			),
		);

		wp_localize_script('smel-admin-js', 'smelData', $data);
	}

	/**
	 * Handle standard table bulk actions (Move to trash, Restore, Delete permanently).
	 */
	public function handle_bulk_actions(): void
	{
		if (! isset($_GET['page']) || 'hpl-email-logger' !== $_GET['page']) {
			return;
		}

		$action = '';
		if (! empty($_REQUEST['action']) && '-1' !== $_REQUEST['action']) {
			$action = sanitize_key(wp_unslash($_REQUEST['action']));
		} elseif (! empty($_REQUEST['action2']) && '-1' !== $_REQUEST['action2']) {
			$action = sanitize_key(wp_unslash($_REQUEST['action2']));
		}

		if (empty($action) || 'export' === $action) {
			return;
		}

		if (! Capabilities::can_perform_operations()) {
			wp_die(esc_html__('You do not have permission to perform bulk operations on email logs.', 'hpl-email-logger'), 403);
		}

		check_admin_referer('bulk-email_logs');

		$log_ids = isset($_REQUEST['log_ids']) ? array_map('absint', (array) $_REQUEST['log_ids']) : array();
		if (empty($log_ids)) {
			return;
		}

		$message = '';
		switch ($action) {
			case 'trash':
				$count = $this->repository->move_to_trash($log_ids);
				$message = sprintf( /* translators: %d: count */_n('%d email log moved to Trash.', '%d email logs moved to Trash.', $count, 'hpl-email-logger'), $count);
				break;
			case 'restore':
				$count = $this->repository->restore_from_trash($log_ids);
				$message = sprintf( /* translators: %d: count */_n('%d email log restored from Trash.', '%d email logs restored from Trash.', $count, 'hpl-email-logger'), $count);
				break;
			case 'delete':
				$count = $this->repository->delete_permanently($log_ids);
				$message = sprintf( /* translators: %d: count */_n('%d email log permanently deleted.', '%d email logs permanently deleted.', $count, 'hpl-email-logger'), $count);
				break;
		}

		if (! empty($message)) {
			add_settings_error('smel_table_messages', 'smel_action_success', $message, 'updated');
		}
	}

	/**
	 * Handle settings form submission.
	 */
	public function handle_save_settings(): void
	{
		if (! isset($_POST['smel_save_settings'])) {
			return;
		}

		check_admin_referer('smel_save_settings_action', 'smel_settings_nonce');

		if (! Capabilities::can_manage_settings()) {
			wp_die(esc_html__('You do not have permission to manage HPL Email Logger settings.', 'hpl-email-logger'), 403);
		}

		// Sanitize and update settings.
		$logging_enabled = isset($_POST['smel_logging_enabled']) ? '1' : '0';
		update_option('smel_logging_enabled', $logging_enabled);

		$live_updates = isset($_POST['smel_live_updates_enabled']) ? '1' : '0';
		update_option('smel_live_updates_enabled', $live_updates);

		$log_body = isset($_POST['smel_log_email_body']) ? '1' : '0';
		update_option('smel_log_email_body', $log_body);

		$dashboard_widget = isset($_POST['smel_dashboard_widget_enabled']) ? '1' : '0';
		update_option('smel_dashboard_widget_enabled', $dashboard_widget);

		$delete_data = isset($_POST['smel_delete_data_on_uninstall']) ? '1' : '0';
		update_option('smel_delete_data_on_uninstall', $delete_data);

		$rows_raw      = isset($_POST['smel_rows_per_page']) ? absint(wp_unslash($_POST['smel_rows_per_page'])) : 20;
		$rows_per_page = max(5, min(500, $rows_raw));
		update_option('smel_rows_per_page', $rows_per_page);

		// Auto delete logs settings.
		$auto_delete_enabled = isset($_POST['smel_auto_delete_enabled']) ? '1' : '0';
		update_option('smel_auto_delete_enabled', $auto_delete_enabled);

		$auto_val_raw      = isset($_POST['smel_auto_delete_value']) ? absint(wp_unslash($_POST['smel_auto_delete_value'])) : 30;
		$auto_delete_value = max(1, $auto_val_raw);
		update_option('smel_auto_delete_value', $auto_delete_value);

		$allowed_units    = array('seconds', 'minutes', 'hours', 'days', 'months', 'years');
		$unit_raw         = isset($_POST['smel_auto_delete_unit']) ? sanitize_key(wp_unslash($_POST['smel_auto_delete_unit'])) : 'days';
		$auto_delete_unit = in_array($unit_raw, $allowed_units, true) ? $unit_raw : 'days';
		update_option('smel_auto_delete_unit', $auto_delete_unit);

		$include_trash = isset($_POST['smel_auto_delete_include_trash']) ? '1' : '0';
		update_option('smel_auto_delete_include_trash', $include_trash);

		// Role operations permission.
		$allow_operations = isset($_POST['smel_allow_role_operations']) ? '1' : '0';
		update_option(Capabilities::OPTION_ALLOW_ROLE_OPERATIONS, $allow_operations, false);

		// User roles synchronization.
		$allowed_roles = isset($_POST['smel_allowed_roles']) && is_array($_POST['smel_allowed_roles'])
			? array_map('sanitize_key', wp_unslash($_POST['smel_allowed_roles']))
			: array('administrator');

		// Ensure allowed roles array is persisted in options.
		update_option(Capabilities::OPTION_ALLOWED_ROLES, $allowed_roles, false);

		Capabilities::sync_role_capabilities($allowed_roles, '1' === $allow_operations);

		add_settings_error(
			'smel_settings_messages',
			'smel_settings_updated',
			__('Settings saved successfully.', 'hpl-email-logger'),
			'updated'
		);
	}

	/**
	 * Render main admin dashboard with tabs.
	 */
	public function render_admin_page(): void
	{
		if (! Capabilities::can_view_logs()) {
			wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'hpl-email-logger'), 403);
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only navigation tab display parameter.
		$current_tab = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : 'logs';
		$valid_tabs  = array('logs', 'analytics', 'test-email', 'settings', 'recommended');

		if (! in_array($current_tab, $valid_tabs, true)) {
			$current_tab = 'logs';
		}

		// Test email tab restriction: only users permitted to perform operations.
		if ('test-email' === $current_tab && ! Capabilities::can_perform_operations()) {
			$current_tab = 'logs';
		}

		// Settings tab restriction: only users permitted to manage settings.
		if ('settings' === $current_tab && ! Capabilities::can_manage_settings()) {
			$current_tab = 'logs';
		}

		// Mark latest logs as seen so the admin menu counter resets after user visits.
		$user_id   = get_current_user_id();
		$latest_id = $this->repository->get_latest_id();
		if ($user_id && $latest_id > 0) {
			update_user_meta($user_id, 'smel_last_seen_log_id', $latest_id);
		}

?>
		<div class="wrap smel-admin-wrap ael-admin-wrap">
			<?php /* Marker so WordPress prints other plugins' admin notices above our header instead of inside it. */ ?>
			<hr class="wp-header-end" />
			<div class="smel-header-bar ael-header-bar">
				<div class="smel-header-title ael-header-title">
					<h1 class="wp-heading-inline">
						<span class="dashicons dashicons-email-alt2"></span>
						<?php esc_html_e('HPL Email Logger', 'hpl-email-logger'); ?>
						<span class="smel-version-pill ael-version-pill">v<?php echo esc_html(SMEL_VERSION); ?></span>
					</h1>
					<p class="smel-header-subtitle ael-header-subtitle">
						<?php esc_html_e('Log and monitor WordPress email activity with CC, BCC, Sender IP, Reply-To, attachments, import & export, search, filters, analytics, and email previews.', 'hpl-email-logger'); ?>
					</p>
				</div>
			</div>

			<?php settings_errors('smel_settings_messages'); ?>
			<?php settings_errors('smel_table_messages'); ?>

			<nav class="nav-tab-wrapper smel-nav-tab-wrapper ael-nav-tab-wrapper">
				<a href="<?php echo esc_url(admin_url('admin.php?page=hpl-email-logger&tab=logs')); ?>" class="nav-tab <?php echo 'logs' === $current_tab ? 'nav-tab-active' : ''; ?>">
					<span class="dashicons dashicons-list-view"></span> <?php esc_html_e('Email Logs', 'hpl-email-logger'); ?>
				</a>
				<a href="<?php echo esc_url(admin_url('admin.php?page=hpl-email-logger&tab=analytics')); ?>" class="nav-tab <?php echo 'analytics' === $current_tab ? 'nav-tab-active' : ''; ?>">
					<span class="dashicons dashicons-chart-bar"></span> <?php esc_html_e('Analytics', 'hpl-email-logger'); ?>
				</a>
				<?php if (Capabilities::can_perform_operations()) : ?>
					<a href="<?php echo esc_url(admin_url('admin.php?page=hpl-email-logger&tab=test-email')); ?>" class="nav-tab <?php echo 'test-email' === $current_tab ? 'nav-tab-active' : ''; ?>">
						<span class="dashicons dashicons dashicons-email"></span> <?php esc_html_e('Test Email', 'hpl-email-logger'); ?>
					</a>
				<?php endif; ?>
				<?php if (Capabilities::can_manage_settings()) : ?>
					<a href="<?php echo esc_url(admin_url('admin.php?page=hpl-email-logger&tab=settings')); ?>" class="nav-tab <?php echo 'settings' === $current_tab ? 'nav-tab-active' : ''; ?>">
						<span class="dashicons dashicons-admin-settings"></span> <?php esc_html_e('Settings', 'hpl-email-logger'); ?>
					</a>
				<?php endif; ?>
				<a href="<?php echo esc_url(admin_url('admin.php?page=hpl-email-logger&tab=recommended')); ?>" class="nav-tab <?php echo 'recommended' === $current_tab ? 'nav-tab-active' : ''; ?>">
					<span class="dashicons dashicons-star-filled"></span> <?php esc_html_e('Recommended Plugins', 'hpl-email-logger'); ?>
				</a>
			</nav>

			<div class="smel-tab-content ael-tab-content">
				<?php
				switch ($current_tab) {
					case 'logs':
						$this->render_logs_tab();
						break;
					case 'analytics':
						$this->render_analytics_tab();
						break;
					case 'test-email':
						$this->render_test_email_tab();
						break;
					case 'settings':
						$this->render_settings_tab();
						break;
					case 'recommended':
						$this->render_recommended_tab();
						break;
				}
				?>
			</div>

			<?php
			// Include modal dialog for viewing full email details (accessible from logs, test email, analytics).
			include SMEL_PATH . 'admin/views/log-details.php';
			?>
		</div>
<?php
	}

	/**
	 * Render Logs tab view.
	 */
	protected function render_logs_tab(): void
	{
		$this->logs_table = new Logs_Table($this->repository);
		$this->logs_table->prepare_items();

		$table = $this->logs_table;
		include SMEL_PATH . 'admin/views/logs.php';
	}

	/**
	 * Render Analytics tab view.
	 */
	protected function render_analytics_tab(): void
	{
		$repository = $this->repository;
		include SMEL_PATH . 'admin/views/analytics.php';
	}

	/**
	 * Render Test Email tab view.
	 */
	protected function render_test_email_tab(): void
	{
		include SMEL_PATH . 'admin/views/test-email.php';
	}

	/**
	 * Render Settings tab view.
	 */
	protected function render_settings_tab(): void
	{
		include SMEL_PATH . 'admin/views/settings.php';
	}

	/**
	 * Render Recommended Plugins tab view.
	 */
	protected function render_recommended_tab(): void
	{
		include SMEL_PATH . 'admin/views/recommended.php';
	}

	/**
	 * AJAX endpoint to fetch full log details for modal viewer.
	 */
	public function ajax_get_log_details(): void
	{
		check_ajax_referer('smel_admin_nonce', 'nonce');

		if (! Capabilities::can_view_logs()) {
			wp_send_json_error(array('message' => __('Permission denied.', 'hpl-email-logger')), 403);
		}

		$log_id = isset($_POST['id']) ? absint($_POST['id']) : 0;
		$log    = $this->repository->get_by_id($log_id);

		if (! $log) {
			wp_send_json_error(array('message' => __('Email log not found.', 'hpl-email-logger')), 404);
		}

		$attachments = ! empty($log['attachments']) ? json_decode($log['attachments'], true) : array();
		if (! is_array($attachments)) {
			$attachments = array();
		}

		// Attach download tokens for each attachment.
		foreach ($attachments as $idx => &$att) {
			// Offer a download only for a file the logger recorded itself, and keep the server path out of the response.
			$has_file = ! empty( $att['path'] );
			unset( $att['path'] );
			if ( ! $has_file ) {
				continue;
			}
			$att['download_url'] = admin_url(
				sprintf(
					'admin.php?page=hpl-email-logger&smel_action=download_attachment&id=%d&att_idx=%d&token=%s',
					$log['id'],
					$idx,
					wp_create_nonce('smel_download_' . $log['id'] . '_' . $idx)
				)
			);
		}
		unset($att);

		$headers = ! empty($log['headers']) ? json_decode($log['headers'], true) : array();

		// Contextual troubleshooting tip.
		$troubleshooting_tip = '';
		if ('failed' === $log['status']) {
			$err = strtolower($log['error_message'] ?? '');
			if (false !== strpos($err, 'authenticate') || false !== strpos($err, 'password') || false !== strpos($err, 'auth')) {
				$troubleshooting_tip = __('SMTP Authentication Failure: Check your SMTP username and app password.', 'hpl-email-logger');
			} elseif (false !== strpos($err, 'connect') || false !== strpos($err, 'timeout') || false !== strpos($err, 'port')) {
				$troubleshooting_tip = __('Connection Timeout: The mail server could not be reached. Verify your SMTP host and port.', 'hpl-email-logger');
			} elseif (false !== strpos($err, 'certificate') || false !== strpos($err, 'ssl') || false !== strpos($err, 'tls')) {
				$troubleshooting_tip = __('SSL/TLS Handshake Error: Verify your encryption protocol (TLS/SSL) matches the port.', 'hpl-email-logger');
			} else {
				$troubleshooting_tip = __('General Transport Error: WordPress wp_mail() was unable to hand this email to the mail server.', 'hpl-email-logger');
			}
		}

		$response = array(
			'id'                  => $log['id'],
			'created_at'          => get_date_from_gmt($log['created_at'], 'F j, Y g:i a'),
			'created_at_local'    => get_date_from_gmt($log['created_at'], 'F j, Y g:i a'),
			'created_at_utc'      => $log['created_at'],
			'status'              => $log['status'],
			'status_label'        => strtoupper($log['status']),
			'to'                  => $log['to_email'],
			'to_email'            => $log['to_email'],
			'from'                => $log['from_email'],
			'from_email'          => $log['from_email'],
			'subject'             => $log['subject'],
			'content_type'        => $log['content_type'],
			'cc'                  => $log['cc'] ?? '',
			'bcc'                 => $log['bcc'] ?? '',
			'reply_to'            => $log['reply_to'] ?? '',
			'ip_address'          => $log['ip_address'],
			'error_message'       => $log['error_message'],
			'troubleshooting_tip' => $troubleshooting_tip,
			'attachments'         => $attachments,
			'headers'             => $headers,
			'body_raw'            => $log['body'],
			'body_is_html'        => (false !== stripos($log['content_type'], 'text/html')) || (false !== strpos($log['body'], '<html')) || (false !== strpos($log['body'], '</')),
			'preview_token'       => wp_create_nonce('smel_preview_' . $log['id']),
		);

		wp_send_json_success($response);
	}

	/**
	 * AJAX endpoint to serve sandboxed HTML preview inside iframe.
	 */
	public function ajax_preview_html(): void
	{
		$log_id = isset($_GET['id']) ? absint($_GET['id']) : 0;
		$token  = isset($_GET['token']) ? sanitize_text_field(wp_unslash($_GET['token'])) : '';

		$valid_nonce = wp_verify_nonce($token, 'smel_preview_' . $log_id);
		if (! $valid_nonce) {
			wp_die(esc_html__('Security check failed. Invalid preview token.', 'hpl-email-logger'), 403);
		}

		if (! Capabilities::can_view_logs()) {
			wp_die(esc_html__('Permission denied.', 'hpl-email-logger'), 403);
		}

		$log = $this->repository->get_by_id($log_id);
		if (! $log) {
			wp_die(esc_html__('Email log not found.', 'hpl-email-logger'), 404);
		}

		// Security Headers: Block scripts, frame nesting outside admin, sniffing.
		header('Content-Type: text/html; charset=UTF-8');
		header('X-Content-Type-Options: nosniff');
		header('X-DNS-Prefetch-Control: off');
		header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src data:; font-src data:; base-uri 'none'; form-action 'none';");
		header('X-Frame-Options: SAMEORIGIN');

		// If email is plain text, display wrapped in clean pre tag.
		if (false === stripos($log['content_type'], 'text/html') && false === strpos($log['body'], '<html')) {
			echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;padding:20px;color:#2c3338;line-height:1.6;font-size:14px;white-space:pre-wrap;word-break:break-word;}</style></head><body>' . esc_html($log['body']) . '</body></html>';
			exit;
		}

		// Email is HTML: Strip dangerous tags as defense-in-depth before sandboxed rendering.
		$safe_body = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $log['body']);
		$safe_body = preg_replace('/<iframe\b[^>]*>(.*?)<\/iframe>/is', '', (string) $safe_body);
		$safe_body = preg_replace('/<object\b[^>]*>(.*?)<\/object>/is', '', (string) $safe_body);
		$safe_body = preg_replace('/<embed\b[^>]*>(.*?)<\/embed>/is', '', (string) $safe_body);

		// <meta>, <link> and <base> can make the browser contact another server (refresh, DNS prefetch).
		$safe_body = preg_replace('/<(?:meta|link|base)\b[^>]*>/i', '', (string) $safe_body);

		// Links open in a new tab, never inside the preview frame. noopener keeps the opened page from reaching this one.
		$safe_body = preg_replace_callback(
			'/<(a|area)\b([^>]*)>/i',
			static function ($m) {
				$attrs = preg_replace('/\s(?:target|rel)\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $m[2]);
				return '<' . $m[1] . preg_replace('/\s+\/$/', '', rtrim($attrs)) . ' target="_blank" rel="noopener noreferrer">';
			},
			(string) $safe_body
		);

		// Output body. The iframe sandbox + CSP default-src 'none' guarantees that scripts cannot run.
		echo $safe_body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	/**
	 * AJAX endpoint for live polling new emails.
	 */
	public function ajax_poll_new_logs(): void
	{
		check_ajax_referer('smel_admin_nonce', 'nonce');

		if (! Capabilities::can_view_logs()) {
			wp_send_json_error(array('message' => __('Permission denied.', 'hpl-email-logger')), 403);
		}

		$since_id  = isset($_POST['since_id']) ? absint($_POST['since_id']) : 0;
		$latest_id = $this->repository->get_latest_id();

		$has_new   = ($latest_id > $since_id && $since_id > 0);
		$new_count = 0;

		if ($has_new) {
			$new_count = $this->repository->count_new_logs($since_id);
		}

		wp_send_json_success(
			array(
				'has_new'   => $has_new,
				'count'     => $new_count,
				'latest_id' => $latest_id,
			)
		);
	}

	/**
	 * AJAX endpoint to send test email.
	 */
	public function ajax_send_test_email(): void
	{
		check_ajax_referer('smel_admin_nonce', 'nonce');

		if (! Capabilities::can_perform_operations()) {
			wp_send_json_error(array('message' => __('Permission denied. You do not have permission to send test emails.', 'hpl-email-logger')), 403);
		}

		$to      = isset($_POST['to']) ? sanitize_email(wp_unslash($_POST['to'])) : '';
		$subject = isset($_POST['subject']) ? sanitize_text_field(wp_unslash($_POST['subject'])) : '';

		$result = $this->test_mail->send($to, $subject);

		if ($result['success']) {
			wp_send_json_success($result);
		} else {
			wp_send_json_error($result);
		}
	}

	/**
	 * AJAX endpoint: Move single or multiple logs to Trash.
	 */
	public function ajax_trash_log(): void
	{
		check_ajax_referer('smel_admin_nonce', 'nonce');

		if (! Capabilities::can_perform_operations()) {
			wp_send_json_error(array('message' => __('Permission denied. You do not have permission to move email logs to trash.', 'hpl-email-logger')), 403);
		}

		$ids = isset($_POST['ids']) ? array_map('absint', (array) $_POST['ids']) : array();
		if (empty($ids)) {
			wp_send_json_error(array('message' => __('No logs specified.', 'hpl-email-logger')), 400);
		}

		$count = $this->repository->move_to_trash($ids);
		/* translators: %d: number of logs */
		wp_send_json_success(array('count' => $count, 'message' => sprintf(__('%d log(s) moved to Trash.', 'hpl-email-logger'), $count)));
	}

	/**
	 * AJAX endpoint: Restore log(s) from Trash.
	 */
	public function ajax_restore_log(): void
	{
		check_ajax_referer('smel_admin_nonce', 'nonce');

		if (! Capabilities::can_perform_operations()) {
			wp_send_json_error(array('message' => __('Permission denied. You do not have permission to restore email logs.', 'hpl-email-logger')), 403);
		}

		$ids = isset($_POST['ids']) ? array_map('absint', (array) $_POST['ids']) : array();
		if (empty($ids)) {
			wp_send_json_error(array('message' => __('No logs specified.', 'hpl-email-logger')), 400);
		}

		$count = $this->repository->restore_from_trash($ids);
		/* translators: %d: number of logs */
		wp_send_json_success(array('count' => $count, 'message' => sprintf(__('%d log(s) restored.', 'hpl-email-logger'), $count)));
	}

	/**
	 * AJAX endpoint: Delete log(s) permanently.
	 */
	public function ajax_delete_log(): void
	{
		check_ajax_referer('smel_admin_nonce', 'nonce');

		if (! Capabilities::can_perform_operations()) {
			wp_send_json_error(array('message' => __('Permission denied. You do not have permission to permanently delete email logs.', 'hpl-email-logger')), 403);
		}

		$ids = isset($_POST['ids']) ? array_map('absint', (array) $_POST['ids']) : array();
		if (empty($ids)) {
			wp_send_json_error(array('message' => __('No logs specified.', 'hpl-email-logger')), 400);
		}

		$count = $this->repository->delete_permanently($ids);
		/* translators: %d: number of logs */
		wp_send_json_success(array('count' => $count, 'message' => sprintf(__('%d log(s) permanently deleted.', 'hpl-email-logger'), $count)));
	}

	/**
	 * AJAX endpoint: Empty all logs in Trash.
	 */
	public function ajax_empty_trash(): void
	{
		check_ajax_referer('smel_admin_nonce', 'nonce');

		if (! Capabilities::can_perform_operations()) {
			wp_send_json_error(array('message' => __('Permission denied. You do not have permission to empty trash.', 'hpl-email-logger')), 403);
		}

		$count = $this->repository->empty_trash();
		wp_send_json_success(array('count' => $count, 'message' => __('Trash has been emptied successfully.', 'hpl-email-logger')));
	}

	/**
	 * AJAX endpoint: Clear all logs permanently.
	 */
	public function ajax_clear_all_logs(): void
	{
		check_ajax_referer('smel_admin_nonce', 'nonce');

		if (! Capabilities::can_perform_operations()) {
			wp_send_json_error(array('message' => __('Permission denied. You do not have permission to clear email logs.', 'hpl-email-logger')), 403);
		}

		$count = $this->repository->clear_all_logs();
		wp_send_json_success(array('message' => __('All email logs have been cleared successfully.', 'hpl-email-logger')));
	}

	/**
	 * AJAX endpoint: Import CSV from uploaded file or WP Media.
	 */
	public function ajax_import_csv(): void
	{
		check_ajax_referer('smel_admin_nonce', 'nonce');

		if (! Capabilities::can_perform_operations()) {
			wp_send_json_error(array('message' => __('Permission denied. You do not have permission to import email logs.', 'hpl-email-logger')), 403);
		}

		$skip_duplicates = isset($_POST['skip_duplicates']) && '1' === (string) sanitize_text_field(wp_unslash($_POST['skip_duplicates']));
		$temp_file       = '';

		// 1. Direct file upload from computer.
		if (isset($_FILES['csv_file']) && ! empty($_FILES['csv_file']['tmp_name'])) {
			$file_error = isset($_FILES['csv_file']['error']) ? (int) $_FILES['csv_file']['error'] : UPLOAD_ERR_CANT_WRITE;
			if (UPLOAD_ERR_OK !== $file_error) {
				/* translators: %d: error code */
				wp_send_json_error(array('message' => sprintf(__('File upload failed with error code: %d', 'hpl-email-logger'), $file_error)), 400);
			}

			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- $_FILES['tmp_name'] is an internal PHP server temp path; wp_unslash removes directory backslashes on Windows platforms causing file_exists to fail.
			$raw_tmp = isset($_FILES['csv_file']['tmp_name']) ? (string) $_FILES['csv_file']['tmp_name'] : '';
			if (! is_uploaded_file($raw_tmp) && ! file_exists($raw_tmp)) {
				wp_send_json_error(array('message' => __('Uploaded file verification failed.', 'hpl-email-logger')), 400);
			}

			// Validate file extension.
			$orig_name = isset($_FILES['csv_file']['name']) ? sanitize_file_name(wp_unslash($_FILES['csv_file']['name'])) : '';
			$ext       = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
			if ('csv' !== $ext && 'txt' !== $ext) {
				wp_send_json_error(array('message' => __('Invalid file format. Please upload a .csv file.', 'hpl-email-logger')), 400);
			}

			$temp_file = $raw_tmp;
		} elseif (! empty($_POST['media_id'])) {
			// 2. Import from WordPress Media Library.
			$media_id = absint($_POST['media_id']);
			$attached = get_attached_file($media_id);
			if (! $attached || ! file_exists($attached)) {
				wp_send_json_error(array('message' => __('Selected media file could not be found on server.', 'hpl-email-logger')), 404);
			}
			$temp_file = $attached;
		}

		if (empty($temp_file) || ! file_exists($temp_file)) {
			wp_send_json_error(array('message' => __('Please select a valid CSV file to import.', 'hpl-email-logger')), 400);
		}

		$result = $this->importer->import_csv_file($temp_file, $skip_duplicates);

		if ($result['success']) {
			wp_send_json_success($result);
		} else {
			wp_send_json_error($result, 400);
		}
	}

	/**
	 * AJAX endpoint: Fetch aggregated analytics data for dashboard and charts.
	 */
	public function ajax_get_analytics_data(): void
	{
		check_ajax_referer('smel_admin_nonce', 'nonce');

		if (! Capabilities::can_view_logs()) {
			wp_send_json_error(array('message' => __('Permission denied.', 'hpl-email-logger')), 403);
		}

		$date_range = isset($_POST['date_range']) ? sanitize_key(wp_unslash($_POST['date_range'])) : 'last_7_days';
		$date_from  = isset($_POST['date_from']) ? sanitize_text_field(wp_unslash($_POST['date_from'])) : '';
		$date_to    = isset($_POST['date_to']) ? sanitize_text_field(wp_unslash($_POST['date_to'])) : '';
		$ip_address = isset($_POST['ip_address']) ? sanitize_text_field(wp_unslash($_POST['ip_address'])) : '';

		$filters = array(
			'date_range' => $date_range,
			'date_from'  => $date_from,
			'date_to'    => $date_to,
			'ip_address' => $ip_address,
		);

		$summary  = $this->repository->get_analytics_summary($filters);
		$timeline = $this->repository->get_analytics_timeline($filters);
		$top_ips  = $this->repository->get_top_ip_stats($filters, 8);
		$errors   = $this->repository->get_top_error_reasons($filters, 5);

		wp_send_json_success(
			array(
				'summary'  => $summary,
				'timeline' => $timeline,
				'top_ips'  => $top_ips,
				'errors'   => $errors,
			)
		);
	}

	/**
	 * AJAX endpoint: Manually trigger auto-delete log cleanup.
	 */
	public function ajax_run_manual_cleanup(): void
	{
		check_ajax_referer('smel_admin_nonce', 'nonce');

		if (! Capabilities::can_manage_settings()) {
			wp_send_json_error(array('message' => __('Permission denied. Settings management permission required.', 'hpl-email-logger')), 403);
		}

		$value_raw = isset( $_POST['value'] ) ? absint( wp_unslash( $_POST['value'] ) ) : absint( get_option( 'smel_auto_delete_value', 30 ) );
		$value     = max( 1, $value_raw );

		$allowed_units = array( 'seconds', 'minutes', 'hours', 'days', 'months', 'years' );
		$unit_raw      = isset( $_POST['unit'] ) ? sanitize_key( wp_unslash( $_POST['unit'] ) ) : (string) get_option( 'smel_auto_delete_unit', 'days' );
		$unit          = in_array( $unit_raw, $allowed_units, true ) ? $unit_raw : 'days';

		$include_trash_val = isset($_POST['include_trash']) ? sanitize_text_field(wp_unslash($_POST['include_trash'])) : get_option('smel_auto_delete_include_trash', '1');
		$include_trash = '1' === (string) $include_trash_val;

		$count = $this->repository->auto_delete_old_logs($value, $unit, $include_trash);

		/* translators: 1: number of deleted logs, 2: time value, 3: time unit */
		$format = __('Cleanup complete: %1$d log(s) older than %2$d %3$s were permanently deleted.', 'hpl-email-logger');
		$message = sprintf(
			$format,
			$count,
			$value,
			$unit
		);

		wp_send_json_success(array('count' => $count, 'message' => $message));
	}
}
