<?php
/**
 * Bengali by default. Source strings are English, translated in languages/bn_BD.po,
 * so another language only needs another file.
 */

defined( 'ABSPATH' ) || exit;

// Agrani Core decides the visitor language when it is active; otherwise it is Bengali.
if ( ! class_exists( 'Agrani_Language' ) ) {
	add_filter(
		'locale',
		function ( $locale ) {
			return is_admin() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ? $locale : 'bn_BD';
		}
	);
}

function agrani_theme_is_bengali() {
	return class_exists( 'Agrani_Language' ) ? Agrani_Language::is_bengali() : ( 0 === strpos( determine_locale(), 'bn' ) );
}

add_action(
	'init',
	function () {
		if ( agrani_theme_is_bengali() ) {
			load_textdomain( 'agranisangbad', get_template_directory() . '/languages/bn_BD.mo' );
		}
	},
	PHP_INT_MIN + 1
);
