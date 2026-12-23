<?php
/**
 * AgraniSangbad Theme setup.
 *
 * Activating this theme writes nothing beyond WordPress's own record of the
 * active theme, menu locations and widget areas.
 */

defined( 'ABSPATH' ) || exit;

define( 'AGRANI_THEME_VERSION', '2.0.1' );

require_once get_template_directory() . '/inc/language.php';
require_once get_template_directory() . '/inc/settings.php';
require_once get_template_directory() . '/inc/template-tags.php';
require_once get_template_directory() . '/inc/news.php';
require_once get_template_directory() . '/inc/share.php';
require_once get_template_directory() . '/inc/elementor.php';

if ( ! isset( $content_width ) ) {
	$content_width = 800;
}

add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'title-tag' );
		add_theme_support( 'automatic-feed-links' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'post-formats', array( 'gallery', 'video', 'audio' ) );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'align-wide' );
		add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
		add_theme_support( 'custom-logo', array( 'height' => 90, 'width' => 360, 'flex-height' => true, 'flex-width' => true ) );
	}
);

add_action(
	'init',
	function () {
		register_nav_menus(
			array(
				'primary' => __( 'Main navigation', 'agranisangbad' ),
				'footer'  => __( 'Footer links', 'agranisangbad' ),
			)
		);
	}
);

add_action(
	'widgets_init',
	function () {
		$common = array(
			'before_widget' => '<section id="%1$s" class="widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h2 class="section-title">',
			'after_title'   => '</h2>',
		);
		register_sidebar( array( 'name' => __( 'Main sidebar', 'agranisangbad' ), 'id' => 'sidebar-1', 'description' => __( 'Beside articles and archives.', 'agranisangbad' ) ) + $common );
		register_sidebar( array( 'name' => __( 'Footer widgets', 'agranisangbad' ), 'id' => 'footer-1' ) + $common );
	}
);

function agrani_theme_fonts() {
	wp_enqueue_style( 'agrani-fonts', get_template_directory_uri() . '/assets/fonts.css', array(), AGRANI_THEME_VERSION );
}
add_action( 'login_enqueue_scripts', 'agrani_theme_fonts' );

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( 'index.php' === $hook || false !== strpos( $hook, 'agrani-' ) ) {
			agrani_theme_fonts();
		}
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		$dir = get_template_directory_uri() . '/assets/';
		agrani_theme_fonts();
		wp_enqueue_style( 'agrani-theme', $dir . 'theme.css', array( 'agrani-fonts' ), AGRANI_THEME_VERSION );
		wp_add_inline_style( 'agrani-theme', agrani_theme_tokens() );
		wp_enqueue_script( 'agrani-theme', $dir . 'theme.js', array(), AGRANI_THEME_VERSION, true );
		wp_localize_script(
			'agrani-theme',
			'agraniTheme',
			array(
				'copied' => __( 'Link copied', 'agranisangbad' ),
				'failed' => __( 'Could not copy', 'agranisangbad' ),
			)
		);
		if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
			wp_enqueue_script( 'comment-reply' );
		}
	}
);

/*
 * SmartMag Core starts under any theme, then calls theme code that only SmartMag
 * has, which stops the page with a fatal error. While this theme is active it is
 * not started. The plugin, its settings and its widgets stay stored for a return
 * to SmartMag. The plugin queues its start at priority 1, to run at priority 10.
 */
add_action(
	'after_setup_theme',
	function () {
		if ( class_exists( 'SmartMag_Core', false ) && is_callable( array( 'SmartMag_Core', 'instance' ) ) ) {
			remove_action( 'after_setup_theme', array( SmartMag_Core::instance(), 'init' ) );
		}
	},
	5
);

// The regular weight is needed for the first paint of every page.
add_action(
	'wp_head',
	function () {
		echo '<link rel="preload" href="' . esc_url( get_template_directory_uri() . '/assets/fonts/solaimanlipi-regular.woff2' ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
	},
	2
);

// The Use Any Font plugin forces one typeface on every element with !important,
// which would override SolaimanLipi. Its settings are untouched.
add_action(
	'wp_enqueue_scripts',
	function () {
		wp_dequeue_style( 'uaf_client_css' );
	},
	999
);

// Archives and search list published stories only, for every visitor.
add_action(
	'pre_get_posts',
	function ( $query ) {
		if ( ! is_admin() && $query->is_main_query() && ( $query->is_archive() || $query->is_search() || $query->is_home() ) ) {
			$query->set( 'post_status', 'publish' );
		}
	}
);
