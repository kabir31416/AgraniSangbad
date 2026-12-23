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
	/** Bengali date for a Unix timestamp, in the site's time zone: ২৩ ডিসেম্বর ২০২৬, দুপুর ২:১৫ */
	function agrani_bn_date( $timestamp, $with_time = false ) {
		$months = array( 'জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর' );
		$date   = ( new DateTimeImmutable( '@' . (int) $timestamp ) )->setTimezone( wp_timezone() );
		$out    = $date->format( 'j' ) . ' ' . $months[ (int) $date->format( 'n' ) - 1 ] . ' ' . $date->format( 'Y' );
		if ( $with_time ) {
			$hour = (int) $date->format( 'G' );
			$part = $hour < 4 ? 'রাত' : ( $hour < 6 ? 'ভোর' : ( $hour < 12 ? 'সকাল' : ( $hour < 15 ? 'দুপুর' : ( $hour < 18 ? 'বিকেল' : ( $hour < 20 ? 'সন্ধ্যা' : 'রাত' ) ) ) ) );
			$out .= ', ' . $part . ' ' . $date->format( 'g:i' );
		}
		return agrani_bn_digits( $out );
	}
}

/** Date in the interface language. */
function agrani_date( $timestamp, $with_time = false ) {
	return Agrani_Language::is_bengali() ? agrani_bn_date( $timestamp, $with_time ) : wp_date( 'j F Y' . ( $with_time ? ', g:i a' : '' ), $timestamp );
}

/** Prints one news card for the current post in the loop. */
function agrani_news_card( $args = array() ) {
	$args = wp_parse_args( $args, array( 'excerpt' => true, 'image' => true, 'tag' => 'h3', 'size' => 'medium_large' ) );
	include AGRANI_CORE_DIR . 'templates/card.php';
}

/**
 * The site's approved logo: chosen in Agrani Core, else in the Customizer, else
 * the one already set in SmartMag. Empty when there is none.
 */
function agrani_site_logo_url() {
	foreach ( array( (int) Agrani_Staff::settings()['card_logo_id'], (int) get_theme_mod( 'custom_logo' ) ) as $id ) {
		$url = $id ? wp_get_attachment_image_url( $id, 'full' ) : '';
		if ( $url ) {
			return $url;
		}
	}
	$legacy = (array) get_option( 'smartmag_theme_options', array() );
	$logo   = isset( $legacy['image_logo'] ) && is_scalar( $legacy['image_logo'] ) ? (string) $legacy['image_logo'] : '';
	return (string) ( ctype_digit( $logo ) ? wp_get_attachment_image_url( (int) $logo, 'full' ) : esc_url_raw( $logo ) );
}

/** Prints an advertisement slot managed under Agrani Core. Nothing when it is empty. */
function agrani_ad( $slot ) {
	echo Agrani_Ads::html( $slot ); // phpcs:ignore -- administrator-supplied ad code.
}
