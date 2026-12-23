<?php
/**
 * Plugin Name: Agrani Hotfix for SmartMag
 * Description: Stops SmartMag's public block endpoint from returning unpublished posts or unlimited results, and repairs share icons overridden by the Use Any Font plugin. Safe to run on the live site while SmartMag is still active. Changes no data. Remove once SmartMag, smartmag-core and sphere-core are all gone.
 * Version: 1.0.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Agrani Sangbad
 * License: GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

const AGRANI_HOTFIX_MAX_POSTS = 24;

/**
 * Runs before SmartMag's own handler (priority 10) and constrains every query
 * made during the request, whichever code path builds it.
 */
function agrani_hotfix_guard() {
	add_action( 'pre_get_posts', 'agrani_hotfix_constrain_query', PHP_INT_MAX );
}
add_action( 'wp_ajax_nopriv_bunyad_block', 'agrani_hotfix_guard', 0 );
add_action( 'wp_ajax_bunyad_block', 'agrani_hotfix_guard', 0 );

/**
 * @param WP_Query $query Query about to run.
 */
function agrani_hotfix_constrain_query( $query ) {
	$types = array_filter( (array) $query->get( 'post_type' ) );

	// Attachments and menu items are loaded by the block's own rendering and
	// only ever by ID, so leave those internal lookups alone.
	if ( array( 'attachment' ) === $types ) {
		$query->set( 'post_status', 'inherit' );
	} else {
		$public = get_post_types( array( 'public' => true, 'exclude_from_search' => false ) );
		unset( $public['attachment'] );
		$types = array_values( array_intersect( $types, $public ) );

		$query->set( 'post_type', $types ? $types : 'post' );
		$query->set( 'post_status', 'publish' );
	}

	$query->set( 'perm', '' );

	$limit = (int) $query->get( 'posts_per_page' );
	if ( $limit < 1 || $limit > AGRANI_HOTFIX_MAX_POSTS ) {
		$query->set( 'posts_per_page', AGRANI_HOTFIX_MAX_POSTS );
	}
	$query->set( 'nopaging', false );
	$query->set( 'posts_per_archive_page', '' );
}

/**
 * Use Any Font forces the Bengali typeface on every <a> with !important. SmartMag
 * draws some share icons directly on <a>, so they turned into empty boxes.
 */
function agrani_hotfix_icon_font() {
	if ( wp_style_is( 'smartmag-icons', 'enqueued' ) ) {
		echo "<style id=\"agrani-hotfix-icons\">.tsi{font-family:'ts-icons'!important}</style>\n";
	}
}
add_action( 'wp_head', 'agrani_hotfix_icon_font', 100 );
