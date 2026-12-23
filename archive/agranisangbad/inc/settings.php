<?php
/**
 * Theme settings, in the Customizer. Advertisements and staff belong to Agrani
 * Core, and search metadata to the SEO plugin, so none of those appear here.
 */

defined( 'ABSPATH' ) || exit;

/** Setting key => default. */
function agrani_theme_defaults() {
	return array(
		'accent'         => '#c8141c',
		'show_date'      => 1,
		'sticky_menu'    => 1,
		'header_social'  => 1,
		'text_size'      => 'medium',
		'show_reading'   => 1,
		'show_updated'   => 1,
		'related_count'  => 6,
		'fallback_image' => 0,
		'footer_text'    => '',
		'home_latest'    => 5,
		'facebook'       => '',
		'x'              => '',
		'youtube'        => '',
		'instagram'      => '',
		'telegram'       => '',
		'whatsapp'       => '',
	);
}

function agrani_theme_option( $key ) {
	return get_theme_mod( 'agrani_' . $key, agrani_theme_defaults()[ $key ] ?? '' );
}

/** CSS variables that depend on settings. */
function agrani_theme_tokens() {
	$sizes = array( 'small' => '1.1875rem', 'medium' => '1.3125rem', 'large' => '1.4375rem' );
	$size  = $sizes[ agrani_theme_option( 'text_size' ) ] ?? $sizes['medium'];
	return ':root{--accent:' . sanitize_hex_color( agrani_theme_option( 'accent' ) ) . ';--text-article:' . $size . '}';
}

function agrani_theme_social_networks() {
	return array(
		'facebook'  => __( 'Facebook', 'agranisangbad' ),
		'x'         => __( 'X', 'agranisangbad' ),
		'youtube'   => __( 'YouTube', 'agranisangbad' ),
		'instagram' => __( 'Instagram', 'agranisangbad' ),
		'telegram'  => __( 'Telegram', 'agranisangbad' ),
		'whatsapp'  => __( 'WhatsApp', 'agranisangbad' ),
	);
}

/** Social pages: from the Customizer, else the ones already saved in SmartMag. */
function agrani_theme_social_links() {
	$old   = get_option( 'smartmag_theme_options', array() );
	$old   = is_array( $old ) && isset( $old['social_profiles'] ) && is_array( $old['social_profiles'] ) ? $old['social_profiles'] : array();
	$links = array();
	foreach ( array_keys( agrani_theme_social_networks() ) as $key ) {
		$legacy = $old[ 'x' === $key ? 'twitter' : $key ] ?? '';
		$url    = agrani_theme_option( $key );
		$url    = $url ? $url : ( is_string( $legacy ) && preg_match( '#^https?://#', $legacy ) ? $legacy : '' );
		if ( $url ) {
			$links[ $key ] = $url;
		}
	}
	return $links;
}

// Articles without a featured image can share the theme's fallback image.
add_filter(
	'agrani_default_share_image',
	function ( $id ) {
		return $id ? $id : (int) agrani_theme_option( 'fallback_image' );
	}
);

add_action(
	'customize_register',
	function ( $customizer ) {
		$defaults = agrani_theme_defaults();
		$section  = function ( $id, $title, $description = '' ) use ( $customizer ) {
			$customizer->add_section( 'agrani_' . $id, array( 'title' => $title, 'panel' => 'agrani', 'description' => $description ) );
		};
		$setting  = function ( $key, $sanitize ) use ( $customizer, $defaults ) {
			$customizer->add_setting( 'agrani_' . $key, array( 'default' => $defaults[ $key ] ?? 0, 'sanitize_callback' => $sanitize ) );
			return 'agrani_' . $key;
		};
		$control  = function ( $key, $section, $label, $type, $sanitize, $extra = array() ) use ( $customizer, $setting ) {
			$customizer->add_control( $setting( $key, $sanitize ), array( 'label' => $label, 'section' => 'agrani_' . $section, 'type' => $type ) + $extra );
		};
		$tick     = function ( $value ) {
			return $value ? 1 : 0;
		};

		$customizer->add_panel( 'agrani', array( 'title' => __( 'AgraniSangbad settings', 'agranisangbad' ), 'priority' => 25 ) );

		$section( 'header', __( 'Header', 'agranisangbad' ), __( 'The logo is under Site Identity, and the menu under Menus.', 'agranisangbad' ) );
		$control( 'show_date', 'header', __( 'Show today\'s date', 'agranisangbad' ), 'checkbox', $tick );
		$control( 'header_social', 'header', __( 'Show social links', 'agranisangbad' ), 'checkbox', $tick );
		$control( 'sticky_menu', 'header', __( 'Keep the menu visible while scrolling', 'agranisangbad' ), 'checkbox', $tick );

		$section( 'home', __( 'Homepage', 'agranisangbad' ), __( 'Used when the homepage shows latest posts, or a page uses the News homepage template. A homepage built in Elementor is not affected.', 'agranisangbad' ) );
		$control( 'home_latest', 'home', __( 'Stories in the top block', 'agranisangbad' ), 'number', 'absint', array( 'input_attrs' => array( 'min' => 3, 'max' => 9 ) ) );
		$categories = array( 0 => __( 'Automatic', 'agranisangbad' ) ) + wp_list_pluck( get_categories( array( 'hide_empty' => false ) ), 'name', 'term_id' );
		for ( $i = 1; $i <= 6; $i++ ) {
			/* translators: %s: section number */
			$control( 'home_category_' . $i, 'home', sprintf( __( 'Category section %s', 'agranisangbad' ), agrani_theme_number( $i ) ), 'select', 'absint', array( 'choices' => $categories ) );
		}

		$section( 'article', __( 'News page', 'agranisangbad' ) );
		$control( 'show_reading', 'article', __( 'Show reading time', 'agranisangbad' ), 'checkbox', $tick );
		$control( 'show_updated', 'article', __( 'Show updated time', 'agranisangbad' ), 'checkbox', $tick );
		$control( 'related_count', 'article', __( 'Number of related stories', 'agranisangbad' ), 'number', 'absint', array( 'input_attrs' => array( 'min' => 0, 'max' => 12 ) ) );
		$customizer->add_control( new WP_Customize_Media_Control( $customizer, $setting( 'fallback_image', 'absint' ), array( 'label' => __( 'Default image', 'agranisangbad' ), 'description' => __( 'For news without a featured image, on cards and when shared.', 'agranisangbad' ), 'section' => 'agrani_article', 'mime_type' => 'image' ) ) );

		$section( 'type', __( 'Typography and colour', 'agranisangbad' ) );
		$control(
			'text_size',
			'type',
			__( 'Article text size', 'agranisangbad' ),
			'select',
			function ( $value ) {
				return in_array( $value, array( 'small', 'medium', 'large' ), true ) ? $value : 'medium';
			},
			array( 'choices' => array( 'small' => __( 'Small', 'agranisangbad' ), 'medium' => __( 'Medium', 'agranisangbad' ), 'large' => __( 'Large', 'agranisangbad' ) ) )
		);
		$customizer->add_control( new WP_Customize_Color_Control( $customizer, $setting( 'accent', 'sanitize_hex_color' ), array( 'label' => __( 'Accent colour', 'agranisangbad' ), 'section' => 'agrani_type' ) ) );

		$section( 'social', __( 'Social media', 'agranisangbad' ), __( 'Leave empty to keep using the links saved earlier.', 'agranisangbad' ) );
		foreach ( agrani_theme_social_networks() as $key => $label ) {
			$control( $key, 'social', $label, 'url', 'esc_url_raw' );
		}

		$section( 'footer', __( 'Footer', 'agranisangbad' ) );
		$control( 'footer_text', 'footer', __( 'Editor, address and contact', 'agranisangbad' ), 'textarea', 'wp_kses_post' );
	}
);
