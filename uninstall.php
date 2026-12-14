<?php
/**
 * HPL Email Logger Uninstall Routine.
 *
 * Triggered when the user deletes the plugin via the WordPress admin.
 * Respects user privacy preference: only deletes tables and options if configured.
 *
 * @package HPLEmailLogger
 */

namespace SmartEmailLog;

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

require_once plugin_dir_path( __FILE__ ) . 'includes/class-database.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-capabilities.php';

/**
 * Perform single-site uninstall cleanup.
 */
function smel_uninstall_single_site(): void {
	$delete_data = get_option( 'smel_delete_data_on_uninstall', '0' );

	if ( '1' === (string) $delete_data ) {
		// Drop custom database tables.
		Database::drop_tables();

		// Remove all plugin options.
		$options = array(
			'smel_logging_enabled',
			'smel_live_updates_enabled',
			'smel_rows_per_page',
			'smel_log_email_body',
			'smel_dashboard_widget_enabled',
			'smel_delete_data_on_uninstall',
			'smel_allowed_roles',
			'smel_allow_role_operations',
			'smel_auto_delete_enabled',
			'smel_auto_delete_value',
			'smel_auto_delete_unit',
			'smel_auto_delete_include_trash',
			'smel_db_version',
		);

		foreach ( $options as $opt ) {
			delete_option( $opt );
		}

		// Unschedule background cleanup cron event.
		$timestamp = wp_next_scheduled( 'smel_auto_cleanup_logs' );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, 'smel_auto_cleanup_logs' );
		}

		// Clean capabilities across all roles.
		Capabilities::remove_all_capabilities();
	}
}

/**
 * Run full uninstall routine across single or multisite.
 */
function smel_uninstall(): void {
	if ( function_exists( 'is_multisite' ) && is_multisite() ) {
		if ( function_exists( 'get_sites' ) && class_exists( '\WP_Site_Query' ) ) {
			$blog_ids = get_sites( array( 'fields' => 'ids' ) );
		} else {
			global $wpdb;
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$blog_ids = $wpdb->get_col( "SELECT blog_id FROM {$wpdb->blogs}" );
			// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		}
		if ( ! empty( $blog_ids ) ) {
			foreach ( $blog_ids as $blog_id ) {
				switch_to_blog( (int) $blog_id );
				smel_uninstall_single_site();
				restore_current_blog();
			}
		}
	} else {
		smel_uninstall_single_site();
	}
}

smel_uninstall();
