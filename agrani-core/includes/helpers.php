<?php
/**
 * Functions for themes and templates.
 */

defined( 'ABSPATH' ) || exit;

/** Whether a user has an approved profile that anyone may view. */
function agrani_staff_is_public( $user_id ) {
	return Agrani_Staff::is_public( (int) $user_id );
}

/**
 * Byline details that are safe to print for any author.
 *
 * `url` is empty when there is nothing to link to. Designation, bio and photo
 * are filled in only for public profiles.
 *
 * @return array{name:string,designation:string,bio:string,photo:string,url:string}
 */
function agrani_staff_byline( $user_id ) {
	$user_id = (int) $user_id;
	$user    = get_userdata( $user_id );
	$byline  = array(
		'name'        => $user ? $user->display_name : '',
		'designation' => '',
		'bio'         => '',
		'photo'       => agrani_staff_photo_url( $user_id ),
		'url'         => '',
	);

	if ( ! $user ) {
		return $byline;
	}

	if ( Agrani_Staff::is_public( $user_id ) ) {
		$byline['name']        = Agrani_Staff::name( $user_id );
		$byline['designation'] = Agrani_Staff::get( $user_id, 'designation' );
		$byline['bio']         = Agrani_Staff::get( $user_id, 'short_bio' );
	}

	// Authors who were never set up as staff keep the archive link they have today.
	if ( ! in_array( Agrani_Staff::visibility( $user_id ), array( 'private', 'hidden' ), true ) ) {
		$byline['url'] = get_author_posts_url( $user_id );
	}

	return $byline;
}

/** Staff photo URL, or the bundled default avatar. Never Gravatar. */
function agrani_staff_photo_url( $user_id, $size = 'medium' ) {
	if ( Agrani_Staff::is_public( (int) $user_id ) ) {
		$url = wp_get_attachment_image_url( (int) Agrani_Staff::get( $user_id, 'photo_id' ), $size );
		if ( $url ) {
			return $url;
		}
	}
	return AGRANI_CORE_URL . 'assets/default-avatar.svg';
}

if ( ! function_exists( 'agrani_bn_digits' ) ) {
	function agrani_bn_digits( $text ) {
		return strtr( (string) $text, array( '0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯' ) );
	}
}

if ( ! function_exists( 'agrani_bn_date' ) ) {
	/** Bengali date for a Unix timestamp, in the site's time zone. */
	function agrani_bn_date( $timestamp, $with_time = false ) {
		$months = array( 'জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর' );
		$zone   = wp_timezone();
		$date   = ( new DateTimeImmutable( '@' . (int) $timestamp ) )->setTimezone( $zone );
		$out    = $date->format( 'j' ) . ' ' . $months[ (int) $date->format( 'n' ) - 1 ] . ' ' . $date->format( 'Y' );
		if ( $with_time ) {
			$out .= ', ' . $date->format( 'H:i' );
		}
		return agrani_bn_digits( $out );
	}
}

/** Prints one news card for the current post in the loop. */
function agrani_news_card( $args = array() ) {
	$args = wp_parse_args( $args, array( 'excerpt' => true, 'image' => true, 'tag' => 'h3', 'size' => 'medium_large' ) );
	include AGRANI_CORE_DIR . 'templates/card.php';
}
