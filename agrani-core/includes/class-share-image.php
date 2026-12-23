<?php
/**
 * Gives each article a sharing image that Facebook and others can fetch.
 *
 * Images uploaded with Bengali file names have URLs containing raw Bengali
 * letters. Browsers cope; link-preview crawlers often do not. When the featured
 * image has such a name, or an unsuitable size or format, a separate 1200x630
 * JPEG with a plain numeric name is written to uploads/agrani-share/. The
 * original image and its database record are never changed.
 */

defined( 'ABSPATH' ) || exit;

class Agrani_Share_Image {

	const DIR    = 'agrani-share';
	const WIDTH  = 1200;
	const HEIGHT = 630;

	public static function init() {
		add_action( 'wp_after_insert_post', array( __CLASS__, 'prepare' ), 20, 2 );
		add_action( 'delete_attachment', array( __CLASS__, 'forget' ) );

		foreach ( array( 'facebook', 'twitter' ) as $network ) {
			add_filter( "rank_math/opengraph/$network/image_array", array( __CLASS__, 'rank_math' ) );
			add_action( "rank_math/opengraph/$network/add_additional_images", array( __CLASS__, 'rank_math_default' ) );
		}
		add_filter( 'wpseo_opengraph_image', array( __CLASS__, 'plain_url' ) );
		add_filter( 'wpseo_twitter_image', array( __CLASS__, 'plain_url' ) );
		foreach ( array( 'width', 'height', 'type' ) as $part ) {
			add_filter( 'wpseo_opengraph_image_' . $part, array( __CLASS__, 'yoast_' . $part ) );
		}
	}

	/** Creates the image when an article is saved, so it exists before the first share. */
	public static function prepare( $post_id, $post ) {
		if ( 'post' === $post->post_type && 'publish' === $post->post_status ) {
			self::for_post( $post_id );
		}
	}

	/** @return array{url:string,width:int,height:int,type:string}|null */
	public static function for_post( $post_id ) {
		$id = (int) get_post_thumbnail_id( $post_id );
		return self::for_attachment( $id ? $id : self::default_id() );
	}

	/** Image for articles without one: Agrani Core setting, or the theme's fallback image. */
	public static function default_id() {
		$id = (int) apply_filters( 'agrani_default_share_image', (int) Agrani_Staff::settings()['share_image_id'] );
		return $id && wp_attachment_is_image( $id ) ? $id : 0;
	}

	public static function for_attachment( $id ) {
		$source = $id ? wp_get_attachment_image_src( $id, 'full' ) : false;
		if ( ! $source ) {
			return null;
		}
		$image = array(
			'url'    => self::encode( $source[0] ),
			'width'  => (int) $source[1],
			'height' => (int) $source[2],
			'type'   => (string) get_post_mime_type( $id ),
		);
		$file  = (string) get_attached_file( $id );
		if ( self::is_suitable( $source[0], $image, $file ) || ! is_readable( $file ) ) {
			return $image;
		}

		$uploads = wp_get_upload_dir();
		$name    = $id . '-' . substr( md5( $file . '|' . filemtime( $file ) ), 0, 8 ) . '.jpg';
		$target  = $uploads['basedir'] . '/' . self::DIR . '/' . $name;
		if ( ! file_exists( $target ) ) {
			// Remember a failure for a day instead of retrying on every page view.
			$failed = 'agrani_share_failed_' . $id;
			if ( get_transient( $failed ) ) {
				return $image;
			}
			if ( ! self::create( $id, $file, $target ) ) {
				set_transient( $failed, 1, DAY_IN_SECONDS );
				return $image;
			}
		}
		$url = $uploads['baseurl'] . '/' . self::DIR . '/' . $name;
		return array(
			'url'    => 'https' === wp_parse_url( home_url(), PHP_URL_SCHEME ) ? set_url_scheme( $url, 'https' ) : $url,
			'width'  => self::WIDTH,
			'height' => self::HEIGHT,
			'type'   => 'image/jpeg',
		);
	}

	private static function is_suitable( $url, $image, $file ) {
		$ratio = $image['height'] ? $image['width'] / $image['height'] : 0;
		return ! preg_match( '/[^\x21-\x7e]/', $url )
			&& in_array( $image['type'], array( 'image/jpeg', 'image/png' ), true )
			&& $image['width'] >= 600 && $image['height'] >= 315
			&& $ratio >= 1.4 && $ratio <= 2.3
			&& ( ! is_readable( $file ) || filesize( $file ) <= 5 * MB_IN_BYTES );
	}

	/** Percent-encodes everything outside printable ASCII. */
	public static function encode( $url ) {
		return (string) preg_replace_callback( '/[^\x21-\x7e]+/', function ( $m ) { return rawurlencode( $m[0] ); }, (string) $url );
	}

	private static function create( $id, $file, $target ) {
		if ( ! function_exists( 'imagecreatetruecolor' ) || ! wp_mkdir_p( dirname( $target ) ) ) {
			return false;
		}
		wp_raise_memory_limit( 'image' );

		// The smallest stored size that is still large enough.
		$best = null;
		foreach ( (array) ( wp_get_attachment_metadata( $id )['sizes'] ?? array() ) as $size ) {
			$path = dirname( $file ) . '/' . $size['file'];
			if ( $size['width'] >= self::WIDTH && $size['height'] >= self::HEIGHT && ( ! $best || $size['width'] < $best[0] ) && is_readable( $path ) ) {
				$best = array( $size['width'], $path );
			}
		}
		$file = $best ? $best[1] : $file;
		$info = getimagesize( $file );
		if ( ! $info || ! self::fits_in_memory( $info[0] * $info[1] ) ) {
			return false;
		}
		$source = @imagecreatefromstring( (string) file_get_contents( $file ) ); // phpcs:ignore -- unsupported formats return false.
		if ( ! $source ) {
			return false;
		}

		$w      = imagesx( $source );
		$h      = imagesy( $source );
		$canvas = imagecreatetruecolor( self::WIDTH, self::HEIGHT );
		imagefill( $canvas, 0, 0, imagecolorallocate( $canvas, 255, 255, 255 ) );

		if ( $w >= 600 && $w / $h >= 1.4 && $w / $h <= 2.3 ) {
			self::cover( $canvas, $source, $w, $h );
		} else {
			// Tall, very wide or small pictures are shown whole over a blurred copy.
			$tiny = imagecreatetruecolor( 40, 21 );
			imagefill( $tiny, 0, 0, imagecolorallocate( $tiny, 255, 255, 255 ) );
			self::cover( $tiny, $source, $w, $h );
			for ( $i = 0; $i < 3; $i++ ) {
				imagefilter( $tiny, IMG_FILTER_GAUSSIAN_BLUR );
			}
			// imagescale() interpolates when enlarging; imagecopyresampled() would show blocks.
			$back  = imagescale( $tiny, self::WIDTH, self::HEIGHT, IMG_BILINEAR_FIXED );
			$scale = min( self::WIDTH / $w, self::HEIGHT / $h );
			$dw    = (int) round( $w * $scale );
			$dh    = (int) round( $h * $scale );
			$front = $scale > 1 ? imagescale( $source, $dw, $dh, IMG_BICUBIC ) : $source;
			if ( ! $back || ! $front ) {
				return false;
			}
			imagecopy( $canvas, $back, 0, 0, 0, 0, self::WIDTH, self::HEIGHT );
			imagecopyresampled( $canvas, $front, (int) ( ( self::WIDTH - $dw ) / 2 ), (int) ( ( self::HEIGHT - $dh ) / 2 ), 0, 0, $dw, $dh, imagesx( $front ), imagesy( $front ) );
		}

		$temp = $target . '.' . wp_generate_password( 6, false ) . '.tmp';
		$ok   = imagejpeg( $canvas, $temp, 84 ) && rename( $temp, $target ); // phpcs:ignore -- atomic within one directory.
		return $ok;
	}

	/** Fills the canvas, cropping the sides equally and keeping more of the top than the bottom. */
	private static function cover( $canvas, $source, $w, $h ) {
		$cw    = imagesx( $canvas );
		$ch    = imagesy( $canvas );
		$scale = max( $cw / $w, $ch / $h );
		$sw    = $cw / $scale;
		$sh    = $ch / $scale;
		imagecopyresampled( $canvas, $source, 0, 0, (int) ( ( $w - $sw ) / 2 ), (int) ( ( $h - $sh ) * 0.3 ), $cw, $ch, (int) $sw, (int) $sh );
	}

	private static function fits_in_memory( $pixels ) {
		$limit = wp_convert_hr_to_bytes( (string) ini_get( 'memory_limit' ) );
		return $limit <= 0 || memory_get_usage() + $pixels * 5 + 8 * MB_IN_BYTES < $limit;
	}

	/** Removes generated copies when their original is deleted. */
	public static function forget( $id ) {
		foreach ( (array) glob( wp_get_upload_dir()['basedir'] . '/' . self::DIR . '/' . (int) $id . '-*.jpg' ) as $file ) {
			wp_delete_file( $file );
		}
	}

	/* ---------- SEO plugins ---------- */

	/** Attachment behind an image URL chosen by an SEO plugin. */
	private static function attachment_id( $url, $id = 0 ) {
		if ( $id ) {
			return (int) $id;
		}
		$thumb = is_singular() ? (int) get_post_thumbnail_id( get_queried_object_id() ) : 0;
		if ( $thumb && in_array( $url, array_filter( array( wp_get_attachment_url( $thumb ), wp_get_attachment_image_url( $thumb, 'large' ), wp_get_attachment_image_url( $thumb, 'medium_large' ) ) ), true ) ) {
			return $thumb;
		}
		return attachment_url_to_postid( $url );
	}

	public static function rank_math( $image ) {
		if ( ! is_array( $image ) || empty( $image['url'] ) ) {
			return $image;
		}
		$ours = self::for_attachment( self::attachment_id( $image['url'], $image['id'] ?? 0 ) );
		return $ours ? array_merge( $image, $ours ) : array_merge( $image, array( 'url' => self::encode( $image['url'] ) ) );
	}

	public static function rank_math_default( $images ) {
		if ( is_singular( 'post' ) && ! $images->has_images() && self::default_id() ) {
			$images->add_image_by_id( self::default_id() );
		}
	}

	private static function yoast_image( $url ) {
		static $seen = array();
		if ( ! isset( $seen[ $url ] ) ) {
			$seen[ $url ] = self::for_attachment( self::attachment_id( $url ) );
		}
		return $seen[ $url ];
	}

	public static function plain_url( $url ) {
		$ours = $url ? self::yoast_image( $url ) : null;
		return $ours ? $ours['url'] : self::encode( $url );
	}

	/** Yoast filters the size separately, so it must match the picture chosen above. */
	private static function yoast_part( $value, $part ) {
		$ours = is_singular() && has_post_thumbnail() ? self::for_post( get_queried_object_id() ) : null;
		return $ours && false !== strpos( $ours['url'], '/' . self::DIR . '/' ) ? $ours[ $part ] : $value;
	}

	public static function yoast_width( $value ) {
		return self::yoast_part( $value, 'width' );
	}

	public static function yoast_height( $value ) {
		return self::yoast_part( $value, 'height' );
	}

	public static function yoast_type( $value ) {
		return self::yoast_part( $value, 'type' );
	}
}
