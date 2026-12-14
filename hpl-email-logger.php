<?php
/**
 * Plugin Name:       HPL Email Logger
 * Description:       Log and monitor WordPress email activity with CC, BCC, Sender IP, Reply-To, attachments, import & export, search, filters, analytics, and email previews.
 * Version:           1.0.5
 * Requires at least: 5.9
 * Requires PHP:      8.0
 * Author:            hplugin
 * Author URI:        https://profiles.wordpress.org/hplugin/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       hpl-email-logger
 * Domain Path:       /languages
 *
 * @package HPLEmailLogger
 */

namespace SmartEmailLog;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Plugin constants.
if ( ! defined( 'SMEL_VERSION' ) ) {
	define( 'SMEL_VERSION', '1.0.5' );
}
if ( ! defined( 'SMEL_FILE' ) ) {
	define( 'SMEL_FILE', __FILE__ );
}
if ( ! defined( 'SMEL_PATH' ) ) {
	define( 'SMEL_PATH', plugin_dir_path( __FILE__ ) );
}
if ( ! defined( 'SMEL_URL' ) ) {
	define( 'SMEL_URL', plugin_dir_url( __FILE__ ) );
}
if ( ! defined( 'SMEL_BASENAME' ) ) {
	define( 'SMEL_BASENAME', plugin_basename( __FILE__ ) );
}

/**
 * Autoloader for HPL Email Logger classes.
 *
 * @param string $class Class name.
 */
spl_autoload_register( function ( $class ) {
	$prefix = 'SmartEmailLog\\';
	if ( 0 !== strpos( $class, $prefix ) ) {
		return;
	}

	$relative   = substr( $class, strlen( $prefix ) );
	$parts      = explode( '\\', $relative );
	$class_name = array_pop( $parts );

	// Convert ClassName to class-classname.php
	$file_name = 'class-' . strtolower( str_replace( '_', '-', preg_replace( '/([a-z])([A-Z])/', '$1-$2', $class_name ) ) ) . '.php';

	$sub_path = '';
	if ( ! empty( $parts ) ) {
		$sub_path = strtolower( implode( DIRECTORY_SEPARATOR, $parts ) ) . DIRECTORY_SEPARATOR;
	}

	$paths = array(
		SMEL_PATH . 'includes/' . $sub_path . $file_name,
		SMEL_PATH . 'admin/' . $sub_path . $file_name,
	);

	foreach ( $paths as $path ) {
		if ( file_exists( $path ) ) {
			require_once $path;
			return;
		}
	}
} );

// Check PHP version requirement.
if ( version_compare( PHP_VERSION, '8.0', '<' ) ) {
	add_action( 'admin_notices', function () {
		?>
		<div class="notice notice-error">
			<p><?php esc_html_e( 'HPL Email Logger requires PHP 8.0 or higher. Please upgrade your PHP version.', 'hpl-email-logger' ); ?></p>
		</div>
		<?php
	} );
	return;
}

/**
 * Register activation hook.
 */
register_activation_hook( SMEL_FILE, function ( $network_wide ) {
	Activator::activate( (bool) $network_wide );
} );

/**
 * Register deactivation hook.
 */
register_deactivation_hook( SMEL_FILE, function ( $network_wide ) {
	Activator::deactivate( (bool) $network_wide );
} );

/**
 * Initialize the plugin.
 */
add_action( 'plugins_loaded', function () {
	Plugin::get_instance()->init();
} );
