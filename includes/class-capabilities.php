<?php
/**
 * User roles and capabilities manager.
 *
 * @package HPLEmailLogger
 */

namespace SmartEmailLog;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Capabilities
 */
class Capabilities {

	/**
	 * Capability to view email logs and details (read-only).
	 */
	const CAP_VIEW_LOGS = 'smel_view_logs';

	/**
	 * Capability to manage plugin settings.
	 */
	const CAP_MANAGE_SETTINGS = 'smel_manage_settings';

	/**
	 * Capability to perform write/operational actions (trash, delete, import, test email).
	 */
	const CAP_PERFORM_OPERATIONS = 'smel_perform_operations';

	/**
	 * Option storing allowed roles for viewing logs.
	 */
	const OPTION_ALLOWED_ROLES = 'smel_allowed_roles';

	/**
	 * Option storing whether checked roles can perform operations.
	 */
	const OPTION_ALLOW_ROLE_OPERATIONS = 'smel_allow_role_operations';

	/**
	 * Determine if current user is an Administrator.
	 *
	 * @return bool
	 */
	public static function is_administrator(): bool {
		if ( ! is_user_logged_in() ) {
			return false;
		}

		if ( is_multisite() && is_super_admin() ) {
			return true;
		}

		$user = wp_get_current_user();
		if ( $user && ! empty( $user->roles ) && in_array( 'administrator', (array) $user->roles, true ) ) {
			return true;
		}

		// A custom administrator role must hold both site-level capabilities. manage_options alone is not enough.
		return current_user_can( 'manage_options' ) && current_user_can( 'activate_plugins' );
	}

	/**
	 * Check if operation permissions are granted to non-admin checked roles.
	 *
	 * @return bool
	 */
	public static function are_role_operations_allowed(): bool {
		$val = get_option( self::OPTION_ALLOW_ROLE_OPERATIONS, '0' );
		return '1' === (string) $val;
	}

	/**
	 * Check if the current user can view email logs.
	 *
	 * @return bool
	 */
	public static function can_view_logs(): bool {
		if ( self::is_administrator() ) {
			return true;
		}
		return current_user_can( self::CAP_VIEW_LOGS );
	}

	/**
	 * Check if the current user can perform operations (trash, delete, clear logs, import, test email).
	 *
	 * @return bool
	 */
	public static function can_perform_operations(): bool {
		if ( self::is_administrator() ) {
			return true;
		}

		if ( ! self::are_role_operations_allowed() ) {
			return false;
		}

		return current_user_can( self::CAP_PERFORM_OPERATIONS );
	}

	/**
	 * Check if the current user can manage plugin settings.
	 * Settings management is strictly restricted to site administrators.
	 *
	 * @return bool
	 */
	public static function can_manage_settings(): bool {
		return self::is_administrator();
	}

	/**
	 * Get the list of roles currently permitted to view logs.
	 *
	 * @return array
	 */
	public static function get_allowed_roles(): array {
		$roles = get_option( self::OPTION_ALLOWED_ROLES, array( 'administrator' ) );
		if ( ! is_array( $roles ) ) {
			$roles = array( 'administrator' );
		}
		if ( ! in_array( 'administrator', $roles, true ) ) {
			$roles[] = 'administrator';
		}
		return array_values( array_unique( $roles ) );
	}

	/**
	 * Sync capabilities across WordPress roles based on allowed roles list and operation flag.
	 *
	 * @param array|null $allowed_roles   Optional roles array.
	 * @param bool|null  $allow_operations Optional flag for operations.
	 */
	public static function sync_role_capabilities( ?array $allowed_roles = null, ?bool $allow_operations = null ): void {
		if ( empty( $allowed_roles ) ) {
			$allowed_roles = self::get_allowed_roles();
		}

		if ( null === $allow_operations ) {
			$allow_operations = self::are_role_operations_allowed();
		}

		$all_roles = wp_roles();
		if ( ! $all_roles || empty( $all_roles->roles ) ) {
			return;
		}

		foreach ( $all_roles->roles as $role_key => $role_data ) {
			$role_obj = get_role( $role_key );
			if ( ! $role_obj ) {
				continue;
			}

			// Administrators always have all capabilities.
			if ( 'administrator' === $role_key ) {
				if ( ! $role_obj->has_cap( self::CAP_VIEW_LOGS ) ) {
					$role_obj->add_cap( self::CAP_VIEW_LOGS );
				}
				if ( ! $role_obj->has_cap( self::CAP_MANAGE_SETTINGS ) ) {
					$role_obj->add_cap( self::CAP_MANAGE_SETTINGS );
				}
				if ( ! $role_obj->has_cap( self::CAP_PERFORM_OPERATIONS ) ) {
					$role_obj->add_cap( self::CAP_PERFORM_OPERATIONS );
				}
				continue;
			}

			// For non-admin roles:
			if ( in_array( $role_key, $allowed_roles, true ) ) {
				// Checked role: always gets read-only view capability.
				if ( ! $role_obj->has_cap( self::CAP_VIEW_LOGS ) ) {
					$role_obj->add_cap( self::CAP_VIEW_LOGS );
				}

				// If admin checked "allow role operations", grant operations capability (settings strictly administrator).
				if ( $allow_operations ) {
					if ( ! $role_obj->has_cap( self::CAP_PERFORM_OPERATIONS ) ) {
						$role_obj->add_cap( self::CAP_PERFORM_OPERATIONS );
					}
				} else {
					// Read-only strictly: remove operational capabilities.
					if ( $role_obj->has_cap( self::CAP_PERFORM_OPERATIONS ) ) {
						$role_obj->remove_cap( self::CAP_PERFORM_OPERATIONS );
					}
				}

				// Settings management is strictly reserved for administrators.
				if ( $role_obj->has_cap( self::CAP_MANAGE_SETTINGS ) ) {
					$role_obj->remove_cap( self::CAP_MANAGE_SETTINGS );
				}
			} else {
				// Unchecked role: strip all capabilities.
				if ( $role_obj->has_cap( self::CAP_VIEW_LOGS ) ) {
					$role_obj->remove_cap( self::CAP_VIEW_LOGS );
				}
				if ( $role_obj->has_cap( self::CAP_PERFORM_OPERATIONS ) ) {
					$role_obj->remove_cap( self::CAP_PERFORM_OPERATIONS );
				}
				if ( $role_obj->has_cap( self::CAP_MANAGE_SETTINGS ) ) {
					$role_obj->remove_cap( self::CAP_MANAGE_SETTINGS );
				}
			}
		}

		update_option( self::OPTION_ALLOWED_ROLES, array_values( array_unique( $allowed_roles ) ), false );
		update_option( self::OPTION_ALLOW_ROLE_OPERATIONS, $allow_operations ? '1' : '0', false );
	}

	/**
	 * Remove custom capabilities from all roles (on uninstall).
	 */
	public static function remove_all_capabilities(): void {
		$all_roles = wp_roles();
		if ( ! $all_roles || empty( $all_roles->roles ) ) {
			return;
		}

		foreach ( array_keys( $all_roles->roles ) as $role_key ) {
			$role_obj = get_role( $role_key );
			if ( $role_obj ) {
				$role_obj->remove_cap( self::CAP_VIEW_LOGS );
				$role_obj->remove_cap( self::CAP_MANAGE_SETTINGS );
				$role_obj->remove_cap( self::CAP_PERFORM_OPERATIONS );
			}
		}
	}
}
