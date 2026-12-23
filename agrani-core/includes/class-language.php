<?php
/**
 * Bengali-first interface.
 *
 * Source strings are English and translated through languages/*.po, so another
 * language can be added later. Article content is never touched.
 *
 * Visitors see Bengali. In the admin area a person's own language choice always
 * wins; only people who have chosen nothing get Bengali Agrani screens.
 */

defined( 'ABSPATH' ) || exit;

class Agrani_Language {

	const LOCALE = 'bn_BD';

	public static function init() {
		add_filter( 'locale', array( __CLASS__, 'visitor_locale' ) );
		// Before post types are registered, so their labels can be translated.
		add_action( 'init', array( __CLASS__, 'load' ), PHP_INT_MIN );
		add_action( 'change_locale', array( __CLASS__, 'load' ) );
	}

	/** Public pages and the login screen. The stored site language is not changed. */
	public static function visitor_locale( $locale ) {
		if ( 0 === strpos( $locale, 'bn' ) || ! self::is_visitor_request() || 'bn' !== Agrani_Staff::settings()['language'] ) {
			return $locale;
		}
		return self::LOCALE;
	}

	private static function is_visitor_request() {
		if ( is_admin() || wp_doing_cron() || wp_installing() || ( defined( 'WP_CLI' ) && WP_CLI ) || defined( 'XMLRPC_REQUEST' ) ) {
			return false;
		}
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : ''; // phpcs:ignore -- compared only.
		return ! isset( $_GET['rest_route'] ) && false === strpos( $uri, '/wp-json/' ); // phpcs:ignore
	}

	/** Whether Agrani's own text should be Bengali for the current request. */
	public static function is_bengali() {
		if ( 0 === strpos( determine_locale(), 'bn' ) ) {
			return true;
		}
		if ( ! is_admin() || 'bn' !== Agrani_Staff::settings()['language'] ) {
			return false;
		}
		$user = wp_get_current_user();
		return ! $user->exists() || '' === (string) $user->locale;
	}

	public static function load() {
		unload_textdomain( 'agrani-core', true );
		if ( self::is_bengali() ) {
			load_textdomain( 'agrani-core', AGRANI_CORE_DIR . 'languages/agrani-core-' . self::LOCALE . '.mo' );
		}
	}
}
