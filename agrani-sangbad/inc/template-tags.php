<?php
/**
 * Template helpers. The theme works without the Agrani Core plugin; when it is
 * active, staff details come from there.
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'agrani_bn_digits' ) ) {
	function agrani_bn_digits( $text ) {
		return strtr( (string) $text, array( '0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯' ) );
	}
}

if ( ! function_exists( 'agrani_bn_date' ) ) {
	function agrani_bn_date( $timestamp, $with_time = false ) {
		$months = array( 'জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর' );
		$date   = ( new DateTimeImmutable( '@' . (int) $timestamp ) )->setTimezone( wp_timezone() );
		$out    = $date->format( 'j' ) . ' ' . $months[ (int) $date->format( 'n' ) - 1 ] . ' ' . $date->format( 'Y' );
		if ( $with_time ) {
			$out .= ', ' . $date->format( 'H:i' );
		}
		return agrani_bn_digits( $out );
	}
}

function agrani_theme_today() {
	$days = array( 'রবিবার', 'সোমবার', 'মঙ্গলবার', 'বুধবার', 'বৃহস্পতিবার', 'শুক্রবার', 'শনিবার' );
	return $days[ (int) wp_date( 'w' ) ] . ', ' . agrani_bn_date( time() );
}

/** Author details that are safe to print, whether or not the plugin is active. */
function agrani_theme_byline( $user_id ) {
	if ( function_exists( 'agrani_staff_byline' ) ) {
		return agrani_staff_byline( $user_id );
	}
	$user = get_userdata( $user_id );
	return array(
		'name'        => $user ? $user->display_name : '',
		'designation' => '',
		'bio'         => $user ? $user->description : '',
		'photo'       => get_template_directory_uri() . '/assets/default-avatar.svg',
		'url'         => $user ? get_author_posts_url( $user_id ) : '',
	);
}

/** Wraps already-escaped HTML in a link when there is somewhere to go. */
function agrani_theme_maybe_link( $html, $url, $class = '' ) {
	return $url ? '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '">' . $html . '</a>' : $html;
}

/** Site logo: this theme's own, else the one already chosen in SmartMag, else the site name. */
function agrani_theme_logo() {
	if ( has_custom_logo() ) {
		return get_custom_logo();
	}
	$legacy = (array) get_option( 'smartmag_theme_options', array() );
	$logo   = isset( $legacy['image_logo'] ) && is_scalar( $legacy['image_logo'] ) ? $legacy['image_logo'] : '';
	$url    = is_numeric( $logo ) ? wp_get_attachment_image_url( (int) $logo, 'full' ) : $logo;
	$inside = $url ? '<img src="' . esc_url( $url ) . '" alt="' . esc_attr( get_bloginfo( 'name' ) ) . '">' : esc_html( get_bloginfo( 'name' ) );
	return '<a class="site-name" href="' . esc_url( home_url( '/' ) ) . '" rel="home">' . $inside . '</a>';
}

function agrani_theme_primary_category( $post_id ) {
	$chosen = (int) get_post_meta( $post_id, '_bunyad_cat_label', true );
	if ( $chosen && has_category( $chosen, $post_id ) ) {
		return get_category( $chosen );
	}
	$categories = get_the_category( $post_id );
	return $categories ? $categories[0] : null;
}

/** Featured video or image, honouring the per-article choices made in SmartMag. */
function agrani_theme_featured_media() {
	$id    = get_the_ID();
	$video = trim( (string) get_post_meta( $id, '_bunyad_featured_video', true ) );
	if ( $video ) {
		$embed = preg_match( '#^https?://\S+$#', $video ) ? ( wp_oembed_get( $video ) ?: do_shortcode( '[video src="' . esc_url( $video ) . '"]' ) ) : wp_kses(
			$video,
			array( 'iframe' => array( 'src' => true, 'width' => true, 'height' => true, 'title' => true, 'allow' => true, 'allowfullscreen' => true, 'frameborder' => true ) )
		);
		if ( $embed ) {
			echo '<div class="article-media article-media--video">' . $embed . '</div>'; // phpcs:ignore -- oEmbed output or filtered above.
			return;
		}
	}
	if ( ! has_post_thumbnail() || get_post_meta( $id, '_bunyad_featured_disable', true ) ) {
		return;
	}
	$caption = get_the_post_thumbnail_caption();
	echo '<figure class="article-media">';
	the_post_thumbnail( 'large', array( 'loading' => 'eager', 'fetchpriority' => 'high' ) );
	if ( $caption ) {
		echo '<figcaption>' . wp_kses_post( $caption ) . '</figcaption>';
	}
	echo '</figure>';
}

function agrani_theme_related() {
	return new WP_Query(
		array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => 3,
			'post__not_in'        => array( get_the_ID() ),
			'category__in'        => wp_get_post_categories( get_the_ID() ),
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		)
	);
}

function agrani_theme_pagination() {
	the_posts_pagination( array( 'prev_text' => 'আগের পাতা', 'next_text' => 'পরের পাতা', 'screen_reader_text' => 'পাতা' ) );
}
