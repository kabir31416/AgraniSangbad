<?php
/**
 * Bengali-first interface.
 *
 * Source strings are English and translated through languages/*.po, so another
 * language can be added later. Article content is never touched.
 *
 * Readers see Bengali. The dashboard and sign-in screen are left to WordPress's
 * own language settings.
 */

defined( 'ABSPATH' ) || exit;

class Agrani_Language {

	const LOCALE = 'bn_BD';

	public static function init() {
		add_filter( 'locale', array( __CLASS__, 'visitor_locale' ) );
		add_filter( 'pre_determine_locale', array( __CLASS__, 'ajax_locale' ) );
		// Before post types are registered, so their labels can be translated.
		add_action( 'init', array( __CLASS__, 'load' ), PHP_INT_MIN );
		add_action( 'change_locale', array( __CLASS__, 'load' ) );
	}

	/** Requests SmartMag's scripts send from public pages. */
	const READER_AJAX = array( 'bunyad_block', 'bunyad_live_search', 'bunyad_rate', 'sphere_likes' );

	/** Public pages. The stored site language is not changed. */
	public static function visitor_locale( $locale ) {
		if ( 0 === strpos( $locale, 'bn' ) || ! self::is_reader_request() || 'bn' !== Agrani_Staff::settings()['language'] ) {
			return $locale;
		}
		return self::LOCALE;
	}

	/** WordPress would use the signed-in person's dashboard language for these. */
	public static function ajax_locale( $locale ) {
		return ! $locale && self::is_reader_ajax() && 'bn' === Agrani_Staff::settings()['language'] ? self::LOCALE : $locale;
	}

	private static function is_reader_ajax() {
		return wp_doing_ajax() && isset( $_REQUEST['action'] ) && in_array( $_REQUEST['action'], self::READER_AJAX, true ); // phpcs:ignore -- compared only.
	}

	public static function is_reader_request() {
		if ( self::is_reader_ajax() ) {
			return true;
		}
		if ( is_admin() || 'wp-login.php' === ( $GLOBALS['pagenow'] ?? '' ) || wp_doing_cron() || wp_installing() || ( defined( 'WP_CLI' ) && WP_CLI ) || defined( 'XMLRPC_REQUEST' ) ) {
			return false;
		}
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : ''; // phpcs:ignore -- compared only.
		return ! isset( $_GET['rest_route'] ) && false === strpos( $uri, '/wp-json/' ); // phpcs:ignore
	}

	/** Whether Agrani's own text should be Bengali for the current request. */
	public static function is_bengali() {
		return 0 === strpos( determine_locale(), 'bn' );
	}

	public static function load() {
		unload_textdomain( 'agrani-core', true );
		if ( self::is_bengali() ) {
			load_textdomain( 'agrani-core', AGRANI_CORE_DIR . 'languages/agrani-core-' . self::LOCALE . '.mo' );
		}
	}
}
