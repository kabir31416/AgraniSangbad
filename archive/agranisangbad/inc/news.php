<?php
/**
 * News queries. Published posts only.
 */

defined( 'ABSPATH' ) || exit;

function agrani_theme_query( $args ) {
	return new WP_Query(
		$args + array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => 6,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		)
	);
}

/** Stories sharing a tag, topped up with the newest from the same categories. */
function agrani_theme_related( $post_id, $count ) {
	if ( $count < 1 ) {
		return array();
	}
	$tags = wp_get_post_tags( $post_id, array( 'fields' => 'ids' ) );
	$base = array( 'posts_per_page' => $count, 'post__not_in' => array( $post_id ) );
	$out  = $tags ? agrani_theme_query( array( 'tag__in' => $tags ) + $base )->posts : array();
	if ( count( $out ) < $count ) {
		$more = agrani_theme_query(
			array(
				'category__in'   => wp_get_post_categories( $post_id ),
				'posts_per_page' => $count - count( $out ),
				'post__not_in'   => array_merge( array( $post_id ), wp_list_pluck( $out, 'ID' ) ),
			)
		);
		$out  = array_merge( $out, $more->posts );
	}
	return $out;
}

/**
 * Most read stories of the past week, from the view counts that the installed
 * Post Views plugin already records. Empty when there are none: nothing is guessed.
 */
function agrani_theme_popular( $count = 5 ) {
	global $wpdb;
	$ids = get_transient( 'agrani_popular' );
	if ( ! is_array( $ids ) ) {
		$table = $wpdb->prefix . 'popularpostssummary';
		$ids   = array();
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) === $table ) {
			$ids = $wpdb->get_col( $wpdb->prepare( "SELECT s.postid FROM $table s JOIN $wpdb->posts p ON p.ID = s.postid AND p.post_status = 'publish' AND p.post_type = 'post' WHERE s.view_date >= %s GROUP BY s.postid ORDER BY SUM(s.pageviews) DESC LIMIT 10", wp_date( 'Y-m-d', time() - WEEK_IN_SECONDS ) ) ); // phpcs:ignore -- table name is built from the prefix.
		}
		set_transient( 'agrani_popular', $ids, 15 * MINUTE_IN_SECONDS );
	}
	$ids = array_slice( array_map( 'intval', $ids ), 0, $count );
	return $ids ? agrani_theme_query( array( 'post__in' => $ids, 'orderby' => 'post__in', 'posts_per_page' => $count ) )->posts : array();
}

/** Categories for the native homepage: chosen ones, else the largest. */
function agrani_theme_home_categories() {
	$ids = array();
	for ( $i = 1; $i <= 6; $i++ ) {
		$ids[] = (int) get_theme_mod( 'agrani_home_category_' . $i, 0 );
	}
	$ids = array_unique( array_filter( $ids ) );
	return $ids
		? get_categories( array( 'include' => $ids, 'orderby' => 'include', 'hide_empty' => true ) )
		: get_categories( array( 'orderby' => 'count', 'order' => 'DESC', 'number' => 6, 'parent' => 0 ) );
}
