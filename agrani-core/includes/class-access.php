<?php
/**
 * Capabilities. Computed at run time so stored roles are never modified.
 *
 * agrani_manage_staff    Edit staff profiles.
 * agrani_staff_settings  Change plugin settings and use the snapshot tool.
 *
 * Either can also be granted to a role or user with any role editor.
 */

defined( 'ABSPATH' ) || exit;

class Agrani_Access {

	public static function init() {
		add_filter( 'user_has_cap', array( __CLASS__, 'grant' ), 10, 4 );
	}

	public static function grant( $allcaps, $caps, $args, $user ) {
		if ( ! empty( $allcaps['edit_users'] ) ) {
			$allcaps['agrani_manage_staff'] = true;
		} elseif ( in_array( 'agrani_manage_staff', $caps, true )
			&& $user instanceof WP_User
			&& in_array( 'editor', $user->roles, true )
			&& Agrani_Staff::settings()['allow_editors'] ) {
			$allcaps['agrani_manage_staff'] = true;
		}
		if ( ! empty( $allcaps['manage_options'] ) ) {
			$allcaps['agrani_staff_settings'] = true;
		}
		return $allcaps;
	}

	/** Non-administrators may not edit an administrator's profile. */
	public static function can_edit( $target_id ) {
		if ( ! current_user_can( 'agrani_manage_staff' ) || ! get_userdata( $target_id ) ) {
			return false;
		}
		return current_user_can( 'manage_options' ) || ! user_can( $target_id, 'manage_options' );
	}
}
