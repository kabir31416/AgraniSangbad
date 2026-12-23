<?php
/**
 * Elementor support, kept separate from the rest of the theme. Everything here
 * is harmless when Elementor is not installed.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pages that should fill the width with no title: built in Elementor, or using
 * one of SmartMag's page-builder templates, which this theme does not contain.
 */
function agrani_theme_is_full_width( $post_id ) {
	$template = get_post_meta( $post_id, '_wp_page_template', true );
	if ( in_array( $template, array( 'page-templates/blocks.php', 'page-templates/no-wrapper.php' ), true ) ) {
		return true;
	}
	return 'builder' === get_post_meta( $post_id, '_elementor_edit_mode', true );
}

// Elementor Pro theme builder, if it is ever added.
add_action(
	'elementor/theme/register_locations',
	function ( $manager ) {
		$manager->register_all_core_location();
	}
);

function agrani_theme_elementor_location( $location ) {
	return function_exists( 'elementor_theme_do_location' ) && elementor_theme_do_location( $location );
}
