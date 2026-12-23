<?php
/**
 * Fills in sharing metadata that nothing else on the site has printed.
 *
 * The finished <head> is inspected, so an SEO plugin always wins and no tag is
 * ever duplicated, whichever SEO plugin is in use.
 */

defined( 'ABSPATH' ) || exit;

class Agrani_Meta {

	private static $level = 0;

	public static function init() {
		add_action( 'wp_head', array( __CLASS__, 'start' ), PHP_INT_MIN );
		add_action( 'wp_head', array( __CLASS__, 'finish' ), PHP_INT_MAX );
		add_filter( 'rank_math/opengraph/facebook/og_locale', array( __CLASS__, 'seo_locale' ) );
		add_filter( 'wpseo_og_locale', array( __CLASS__, 'seo_locale' ) );
	}

	private static function applies() {
		return is_singular( 'post' ) || ( is_author() && Agrani_Staff::is_public( get_queried_object_id() ) );
	}

	public static function start() {
		if ( self::applies() ) {
			ob_start();
			self::$level = ob_get_level();
		}
	}

	public static function finish() {
		if ( ! self::$level ) {
			return;
		}
		// Another plugin closed our buffer: the head is already sent, so print nothing extra.
		if ( ob_get_level() !== self::$level ) {
			self::$level = 0;
			return;
		}
		$head        = (string) ob_get_clean();
		self::$level = 0;
		echo self::safe_image_urls( $head ) . self::missing_tags( $head ); // phpcs:ignore -- escaped in missing_tags().
	}

	/** Any SEO plugin: image addresses with raw Bengali letters are unreadable to some crawlers. */
	private static function safe_image_urls( $head ) {
		return (string) preg_replace_callback(
			'/(<meta[^>]+(?:property|name)=["\'](?:og:image(?::secure_url|:url)?|twitter:image)["\'][^>]+content=["\'])([^"\']+)/i',
			function ( $m ) {
				return $m[1] . Agrani_Share_Image::encode( $m[2] );
			},
			$head
		);
	}

	private static function has( $head, $attribute, $name ) {
		return (bool) preg_match( '/<meta[^>]+' . $attribute . '=["\']' . preg_quote( $name, '/' ) . '["\']/i', $head );
	}

	private static function missing_tags( $head ) {
		$data = is_author() ? self::profile_data() : self::article_data();
		$out  = "\n";

		if ( ! preg_match( '/<link[^>]+rel=["\']canonical["\']/i', $head ) ) {
			$out .= '<link rel="canonical" href="' . esc_url( $data['url'] ) . "\">\n";
		}
		if ( $data['description'] && ! self::has( $head, 'name', 'description' ) ) {
			$out .= '<meta name="description" content="' . esc_attr( $data['description'] ) . "\">\n";
		}

		// If any Open Graph title exists, an SEO plugin owns the whole set.
		if ( ! self::has( $head, 'property', 'og:title' ) ) {
			foreach ( $data['og'] as $property => $content ) {
				if ( '' !== (string) $content && ! self::has( $head, 'property', $property ) ) {
					$out .= '<meta property="' . esc_attr( $property ) . '" content="' . esc_attr( $content ) . "\">\n";
				}
			}
			if ( ! self::has( $head, 'name', 'twitter:card' ) ) {
				$out .= '<meta name="twitter:card" content="' . ( empty( $data['og']['og:image'] ) ? 'summary' : 'summary_large_image' ) . "\">\n";
			}
		}

		if ( false === stripos( $head, 'application/ld+json' ) ) {
			$out .= '<script type="application/ld+json">' . wp_json_encode( $data['schema'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ) . "</script>\n";
		}
		return $out;
	}

	/** Facebook knows Bengali as bn_IN and rejects bn_BD. */
	private static function og_locale() {
		return 0 === strpos( get_locale(), 'bn' ) ? 'bn_IN' : get_locale();
	}

	/** SEO plugins fall back to en_US because Facebook's list has no bn_BD. */
	public static function seo_locale( $locale ) {
		return 0 === strpos( get_locale(), 'bn' ) ? 'bn_IN' : $locale;
	}

	private static function article_data() {
		$post        = get_queried_object();
		$url         = wp_get_canonical_url( $post ) ?: get_permalink( $post );
		$title       = wp_strip_all_tags( get_the_title( $post ) );
		$description = post_password_required( $post ) ? '' : wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_excerpt ?: $post->post_content ) ), 32, '…' );
		$image       = Agrani_Share_Image::for_post( $post->ID );
		$category    = get_the_category( $post->ID );
		$byline      = agrani_staff_byline( $post->post_author );
		$author      = array_filter( array( '@type' => 'Person', 'name' => $byline['name'], 'url' => $byline['url'], 'jobTitle' => $byline['designation'] ) );

		return array(
			'url'         => $url,
			'description' => $description,
			'og'          => array(
				'og:locale'              => self::og_locale(),
				'og:type'                => 'article',
				'og:site_name'           => get_bloginfo( 'name' ),
				'og:title'               => $title,
				'og:description'         => $description,
				'og:url'                 => $url,
				'og:image'               => $image ? $image['url'] : '',
				'og:image:secure_url'    => $image && 0 === strpos( $image['url'], 'https://' ) ? $image['url'] : '',
				'og:image:width'         => $image ? $image['width'] : '',
				'og:image:height'        => $image ? $image['height'] : '',
				'og:image:type'          => $image ? $image['type'] : '',
				'og:image:alt'           => $image ? $title : '',
				'article:published_time' => get_the_date( DATE_W3C, $post ),
				'article:modified_time'  => get_the_modified_date( DATE_W3C, $post ),
				'article:author'         => $byline['url'],
				'article:section'        => $category ? $category[0]->name : '',
			),
			'schema'      => array_filter(
				array(
					'@context'         => 'https://schema.org',
					'@type'            => 'NewsArticle',
					'headline'         => $title,
					'description'      => $description,
					'mainEntityOfPage' => $url,
					'datePublished'    => get_the_date( DATE_W3C, $post ),
					'dateModified'     => get_the_modified_date( DATE_W3C, $post ),
					'image'            => $image ? array( $image['url'] ) : null,
					'author'           => $author,
					'publisher'        => array( '@type' => 'Organization', 'name' => get_bloginfo( 'name' ), 'url' => home_url( '/' ) ),
				)
			),
		);
	}

	private static function profile_data() {
		$id     = get_queried_object_id();
		$url    = get_author_posts_url( $id );
		$name   = Agrani_Staff::name( $id );
		$job    = Agrani_Staff::get( $id, 'designation' );
		$bio    = Agrani_Staff::get( $id, 'short_bio' );
		$photo  = Agrani_Staff::get( $id, 'photo_id' ) ? Agrani_Share_Image::encode( agrani_staff_photo_url( $id, 'large' ) ) : '';
		$social = array();
		foreach ( array( 'facebook', 'linkedin', 'twitter', 'instagram', 'website' ) as $key ) {
			$social[] = Agrani_Staff::get( $id, $key );
		}
		return array(
			'url'         => $url,
			'description' => $bio,
			'og'          => array(
				'og:locale'      => self::og_locale(),
				'og:type'        => 'profile',
				'og:site_name'   => get_bloginfo( 'name' ),
				'og:title'       => $job ? "$name – $job" : $name,
				'og:description' => $bio,
				'og:url'         => $url,
				'og:image'       => $photo,
			),
			'schema'      => array(
				'@context'   => 'https://schema.org',
				'@type'      => 'ProfilePage',
				'mainEntity' => array_filter(
					array(
						'@type'       => 'Person',
						'name'        => $name,
						'jobTitle'    => $job,
						'description' => $bio,
						'url'         => $url,
						'image'       => $photo,
						'sameAs'      => array_values( array_filter( $social ) ),
					)
				),
			),
		);
	}
}
