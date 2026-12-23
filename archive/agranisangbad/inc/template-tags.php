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

/** A number or date in the interface language. */
function agrani_theme_number( $number ) {
	return agrani_theme_is_bengali() ? agrani_bn_digits( $number ) : (string) $number;
}

function agrani_theme_date( $timestamp, $with_time = false ) {
	if ( agrani_theme_is_bengali() ) {
		return agrani_bn_date( $timestamp, $with_time );
	}
	return wp_date( 'j F Y' . ( $with_time ? ', g:i a' : '' ), $timestamp );
}

function agrani_theme_today() {
	if ( ! agrani_theme_is_bengali() ) {
		return wp_date( 'l, j F Y' );
	}
	$days = array( 'রবিবার', 'সোমবার', 'মঙ্গলবার', 'বুধবার', 'বৃহস্পতিবার', 'শুক্রবার', 'শনিবার' );
	return $days[ (int) wp_date( 'w' ) ] . ', ' . agrani_bn_date( time() );
}

/** "২৩ ডিসেম্বর ২০২৬", "ডিসেম্বর ২০২৬" or "২০২৬", for date archives. */
function agrani_theme_archive_date() {
	$year = (int) get_query_var( 'year' );
	if ( is_year() || ! $year || ! get_query_var( 'monthnum' ) ) {
		return agrani_theme_number( $year ? $year : get_the_date( 'Y' ) );
	}
	$date = new DateTimeImmutable( sprintf( '%04d-%02d-%02d 12:00', $year, get_query_var( 'monthnum' ), max( 1, (int) get_query_var( 'day' ) ) ), wp_timezone() );
	$text = agrani_theme_date( $date->getTimestamp() );
	return is_day() ? $text : (string) preg_replace( '/^\S+\s/u', '', $text );
}

/** Whole minutes to read the article, at 180 words a minute. */
function agrani_theme_reading_minutes( $post_id ) {
	$words = preg_split( '/\s+/u', trim( wp_strip_all_tags( strip_shortcodes( get_post_field( 'post_content', $post_id ) ) ) ), -1, PREG_SPLIT_NO_EMPTY );
	return max( 1, (int) round( count( (array) $words ) / 180 ) );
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

/** Image for a card: the featured image, else the default image from the settings. */
function agrani_theme_card_image( $size, $attributes = array() ) {
	$attributes += array( 'alt' => '' );
	if ( has_post_thumbnail() ) {
		return get_the_post_thumbnail( null, $size, $attributes );
	}
	$fallback = (int) agrani_theme_option( 'fallback_image' );
	return $fallback ? wp_get_attachment_image( $fallback, $size, false, $attributes ) : '';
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
	$thumb = get_post_thumbnail_id();
	$image = wp_get_attachment_image_src( $thumb, 'full' );
	if ( ! $image ) {
		return;
	}
	// Tall and small pictures keep their own size instead of being stretched to the column.
	$natural = $image[1] < 600 || $image[2] > $image[1];
	$alt     = trim( (string) get_post_meta( $thumb, '_wp_attachment_image_alt', true ) );
	$caption = get_the_post_thumbnail_caption();
	echo '<figure class="article-media' . ( $natural ? ' article-media--natural' : '' ) . '">';
	echo wp_get_attachment_image( // phpcs:ignore -- escaped by WordPress.
		$thumb,
		'full',
		false,
		array(
			'alt'           => $alt ? $alt : wp_strip_all_tags( $caption ? $caption : get_the_title() ),
			'loading'       => 'eager',
			'fetchpriority' => 'high',
			'sizes'         => '(max-width: 1040px) 100vw, 800px',
		)
	);
	if ( $caption ) {
		echo '<figcaption>' . wp_kses_post( $caption ) . '</figcaption>';
	}
	echo '</figure>';
}

/** Where the reader is: home, parent category, category. Doubles as the category label. */
function agrani_theme_breadcrumb( $category ) {
	echo '<nav class="breadcrumb" aria-label="' . esc_attr__( 'Breadcrumb', 'agranisangbad' ) . '"><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Home', 'agranisangbad' ) . '</a>';
	if ( $category ) {
		foreach ( array_reverse( get_ancestors( $category->term_id, 'category' ) ) as $id ) {
			$parent = get_category( $id );
			echo '<a href="' . esc_url( get_category_link( $id ) ) . '">' . esc_html( $parent->name ) . '</a>';
		}
		echo '<a class="breadcrumb__current" href="' . esc_url( get_category_link( $category ) ) . '">' . esc_html( $category->name ) . '</a>';
	}
	echo '</nav>';
}

function agrani_theme_ad( $slot ) {
	if ( function_exists( 'agrani_ad' ) ) {
		agrani_ad( $slot );
	}
}

/** Prints posts with a template part, then restores the page's own post. */
function agrani_theme_each( $posts, $part, $args = array() ) {
	global $post;
	foreach ( $posts as $post ) { // phpcs:ignore -- restored below.
		setup_postdata( $post );
		get_template_part( $part, null, $args );
	}
	wp_reset_postdata();
}

function agrani_theme_pagination() {
	$html = get_the_posts_pagination(
		array(
			'prev_text'          => __( 'Previous', 'agranisangbad' ),
			'next_text'          => __( 'Next', 'agranisangbad' ),
			'screen_reader_text' => __( 'Page navigation', 'agranisangbad' ),
			'aria_label'         => __( 'Page navigation', 'agranisangbad' ),
		)
	);
	// Page numbers sit between tags; the links around them must stay as they are.
	echo preg_replace_callback( '/>([\d,]+)</', function ( $m ) { return '>' . agrani_theme_number( $m[1] ) . '<'; }, $html ); // phpcs:ignore -- built by WordPress.
}

function agrani_theme_comment( $comment, $args, $depth ) {
	?>
	<li id="comment-<?php comment_ID(); ?>" <?php comment_class(); ?>>
		<article class="comment-body">
			<p class="comment-meta"><strong><?php echo esc_html( get_comment_author() ); ?></strong> <time datetime="<?php echo esc_attr( get_comment_date( DATE_W3C ) ); ?>"><?php echo esc_html( agrani_theme_date( get_comment_date( 'U' ) - (int) ( get_option( 'gmt_offset' ) * HOUR_IN_SECONDS ), true ) ); ?></time></p>
			<?php if ( '0' === $comment->comment_approved ) : ?>
				<p><em><?php esc_html_e( 'Your comment is awaiting approval.', 'agranisangbad' ); ?></em></p>
			<?php endif; ?>
			<div class="comment-text"><?php comment_text(); ?></div>
			<?php comment_reply_link( array( 'depth' => $depth, 'max_depth' => $args['max_depth'], 'reply_text' => __( 'Reply', 'agranisangbad' ) ) ); ?>
		</article>
	<?php
}
