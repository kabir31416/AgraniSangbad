<?php
/**
 * Agrani Sangbad theme setup.
 *
 * Activating this theme writes nothing beyond WordPress's own record of the
 * active theme, menu locations and widget areas.
 */

defined( 'ABSPATH' ) || exit;

define( 'AGRANI_THEME_VERSION', '1.0.0' );

require_once get_template_directory() . '/inc/template-tags.php';
require_once get_template_directory() . '/inc/share.php';
require_once get_template_directory() . '/inc/elementor.php';

if ( ! isset( $content_width ) ) {
	$content_width = 760;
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
		register_nav_menus(
			array(
				'primary' => 'Main navigation',
				'footer'  => 'Footer links',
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
			'before_title'  => '<h2 class="widget-title">',
			'after_title'   => '</h2>',
		);
		register_sidebar( array( 'name' => 'Main Sidebar', 'id' => 'sidebar-1', 'description' => 'Beside articles and archives.' ) + $common );
		register_sidebar( array( 'name' => 'Footer Widgets', 'id' => 'footer-1' ) + $common );
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		$dir = get_template_directory_uri() . '/assets/';
		wp_enqueue_style( 'agrani-theme', $dir . 'theme.css', array(), AGRANI_THEME_VERSION );
		wp_add_inline_style( 'agrani-theme', ':root{--accent:' . sanitize_hex_color( get_theme_mod( 'agrani_accent', '#a3161d' ) ) . '}' );
		wp_enqueue_script( 'agrani-theme', $dir . 'theme.js', array(), AGRANI_THEME_VERSION, true );
		if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
			wp_enqueue_script( 'comment-reply' );
		}
	}
);

add_action(
	'customize_register',
	function ( $customizer ) {
		$customizer->add_section( 'agrani', array( 'title' => 'Agrani Sangbad', 'priority' => 30 ) );
		$customizer->add_setting( 'agrani_accent', array( 'default' => '#a3161d', 'sanitize_callback' => 'sanitize_hex_color' ) );
		$customizer->add_control( new WP_Customize_Color_Control( $customizer, 'agrani_accent', array( 'label' => 'Accent colour', 'section' => 'agrani' ) ) );
		$customizer->add_setting( 'agrani_footer_text', array( 'default' => '', 'sanitize_callback' => 'wp_kses_post' ) );
		$customizer->add_control( 'agrani_footer_text', array( 'label' => 'Footer text (editor, address, contact)', 'section' => 'agrani', 'type' => 'textarea' ) );
	}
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
