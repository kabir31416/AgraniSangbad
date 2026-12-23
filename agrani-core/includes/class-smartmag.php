<?php
/**
 * Bengali interface, SolaimanLipi and a better news page for SmartMag.
 *
 * SmartMag and SmartMag Core are not edited: their texts go through WordPress
 * translation, and their settings are adjusted for the current page view only.
 * Nothing here is saved, and nothing here runs in the admin area.
 */

defined( 'ABSPATH' ) || exit;

class Agrani_SmartMag {

	const MONTHS = array( 'January' => 'জানুয়ারি', 'February' => 'ফেব্রুয়ারি', 'March' => 'মার্চ', 'April' => 'এপ্রিল', 'May' => 'মে', 'June' => 'জুন', 'July' => 'জুলাই', 'August' => 'আগস্ট', 'September' => 'সেপ্টেম্বর', 'October' => 'অক্টোবর', 'November' => 'নভেম্বর', 'December' => 'ডিসেম্বর', 'Jan' => 'জানু', 'Feb' => 'ফেব্রু', 'Mar' => 'মার্চ', 'Apr' => 'এপ্রিল', 'Jun' => 'জুন', 'Jul' => 'জুলাই', 'Aug' => 'আগস্ট', 'Sep' => 'সেপ্ট', 'Oct' => 'অক্টো', 'Nov' => 'নভে', 'Dec' => 'ডিসে', 'Saturday' => 'শনিবার', 'Sunday' => 'রবিবার', 'Monday' => 'সোমবার', 'Tuesday' => 'মঙ্গলবার', 'Wednesday' => 'বুধবার', 'Thursday' => 'বৃহস্পতিবার', 'Friday' => 'শুক্রবার', 'Sat' => 'শনি', 'Sun' => 'রবি', 'Mon' => 'সোম', 'Tue' => 'মঙ্গল', 'Wed' => 'বুধ', 'Thu' => 'বৃহঃ', 'Fri' => 'শুক্র', 'am' => 'পূর্বাহ্ণ', 'pm' => 'অপরাহ্ণ', 'AM' => 'পূর্বাহ্ণ', 'PM' => 'অপরাহ্ণ' );

	/** Names of settings that hold a text shown to readers. */
	const TEXT_SETTING = '/(text|label|heading|title|format|message|info)$/';

	/** Default texts written directly into SmartMag's blocks, outside its translation file. */
	const FIXED = array(
		'Subscribe to Updates' => 'নতুন সংবাদ পেতে যুক্ত থাকুন',
		'Get the latest creative news from FooBar about art, design and business.' => 'সর্বশেষ সংবাদ সরাসরি আপনার ইমেইলে পান।',
		'Subscribe'            => 'যুক্ত হোন',
		'Home'                 => 'প্রচ্ছদ',
		'Latest'               => 'সর্বশেষ',
		'Latest News'          => 'সর্বশেষ',
		'Latest Posts'         => 'সর্বশেষ',
		'Popular'              => 'জনপ্রিয়',
		'Popular News'         => 'জনপ্রিয়',
		'Popular Posts'        => 'জনপ্রিয়',
		'Most Popular'         => 'সর্বাধিক পঠিত',
		'Trending News'        => 'আলোচিত',
		'Trending Now'         => 'আলোচিত',
		'Recent News'          => 'সাম্প্রতিক সংবাদ',
		'Recent'               => 'সাম্প্রতিক',
		'Related Posts'        => 'সংশ্লিষ্ট সংবাদ',
		'Related News'         => 'সংশ্লিষ্ট সংবাদ',
		'Comments'             => 'মন্তব্য',
		'Tags'                 => 'বিষয়',
		'About Us'             => 'আমাদের সম্পর্কে',
		'Contact Us'           => 'যোগাযোগ',
		'More News'            => 'আরও সংবাদ',
		'View More'            => 'আরও দেখুন',
		'Follow on'            => 'অনুসরণ করুন',
		'By signing up, you agree to the our terms and our <a href="#">Privacy Policy</a> agreement.' => 'যুক্ত হয়ে আপনি আমাদের শর্তাবলি ও <a href="#">গোপনীয়তা নীতি</a>তে সম্মতি দিচ্ছেন।',
	);

	public static function init() {
		// SmartMag reads its default texts while functions.php runs, so translations go first.
		add_action( 'setup_theme', array( __CLASS__, 'load' ) );
		// The theme registers its own language folder at 12; run again after it.
		add_action( 'after_setup_theme', array( __CLASS__, 'load' ), 99 );
		add_action( 'after_setup_theme', array( __CLASS__, 'calendar_names' ), 100 );
		add_action( 'init', array( __CLASS__, 'load' ), 0 );
		add_action( 'change_locale', array( __CLASS__, 'load' ) );

		foreach ( array( 'get_the_date' => 3, 'get_the_modified_date' => 3, 'get_the_time' => 3, 'get_the_modified_time' => 3, 'get_comment_date' => 3, 'get_comment_time' => 3 ) as $hook => $args ) {
			add_filter( $hook, array( __CLASS__, 'date' ), 20, $args );
		}
		add_filter( 'date_i18n', array( __CLASS__, 'date' ), 20, 2 );
		foreach ( array( 'number_format_i18n', 'comments_number', 'get_comments_number_text' ) as $hook ) {
			add_filter( $hook, array( __CLASS__, 'digits' ), 20 );
		}
		foreach ( array( 'paginate_links_output', 'wp_link_pages_link' ) as $hook ) {
			add_filter( $hook, array( __CLASS__, 'html_digits' ), 20 );
		}
		add_filter( 'bunyad_post_meta_item', array( __CLASS__, 'meta_item' ), 20, 2 );
		add_filter( 'widget_title', array( __CLASS__, 'widget_title' ), 5 );
		add_filter( 'gettext_bunyad', array( __CLASS__, 'counted_text' ), 20, 2 );
		add_filter( 'gettext_with_context_bunyad', array( __CLASS__, 'counted_text' ), 20, 2 );
		add_filter( 'bunyad_blocks_setup_props', array( __CLASS__, 'block_props' ), 10, 2 );
		add_filter( 'bunyad_options_elements', array( __CLASS__, 'default_settings' ) );
		add_filter( 'get_archives_link', array( __CLASS__, 'html_digits' ), 20 );

		// Before SmartMag chooses the sidebar at priority 10.
		add_action( 'wp', array( __CLASS__, 'settings' ), 5 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 999 );
		add_action( 'wp_head', array( __CLASS__, 'preload' ), 2 );
		add_action( 'dynamic_sidebar_before', array( __CLASS__, 'sidebar_latest' ), 10, 2 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
	}

	/** SmartMag is the theme in use, and this is a page a reader sees. */
	private static function on() {
		return class_exists( 'Bunyad', false ) && class_exists( 'Bunyad_Theme_SmartMag', false ) && self::is_public();
	}

	private static function is_public() {
		return Agrani_Language::is_reader_request() && ! ( isset( $GLOBALS['wp_query'] ) && is_feed() );
	}

	private static function bengali() {
		return self::is_public() && Agrani_Language::is_bengali();
	}

	public static function load() {
		if ( ! Agrani_Language::is_reader_request() || ! Agrani_Language::is_bengali() ) {
			return;
		}
		foreach ( array( 'bunyad', 'bunyad-widgets', 'sphere-core', 'default', 'elementor' ) as $domain ) {
			load_textdomain( $domain, AGRANI_CORE_DIR . 'languages/smartmag/' . $domain . '-bn_BD.mo', Agrani_Language::LOCALE );
		}
	}

	/** WordPress reads month and day names earlier; read them again in Bengali. */
	public static function calendar_names() {
		if ( self::bengali() && isset( $GLOBALS['wp_locale'] ) ) {
			$GLOBALS['wp_locale']->init();
		}
	}

	public static function digits( $text ) {
		return self::bengali() ? agrani_bn_digits( $text ) : $text;
	}

	public static function meta_item( $html, $item = '' ) {
		return in_array( $item, array( 'comments', 'read_time', 'views' ), true ) ? self::html_digits( $html ) : $html;
	}

	/** A widget title someone wrote is kept; an English default is translated. */
	public static function widget_title( $title ) {
		return self::bengali() ? self::translate_default( $title ) : $title;
	}

	/** Digits in the text between tags; addresses, attributes and entities stay as they are. */
	public static function html_digits( $html ) {
		if ( ! is_string( $html ) || ! self::bengali() ) {
			return $html;
		}
		return preg_replace_callback(
			'/<[^>]*>|&#?\w+;|\d+/',
			function ( $m ) {
				return ctype_digit( $m[0] ) ? agrani_bn_digits( $m[0] ) : $m[0];
			},
			$html
		);
	}

	/** Bengali month and day names and digits. Machine-readable formats are left alone. */
	public static function date( $text, $format = '', $post = null ) {
		if ( ! is_string( $text ) || ! self::bengali() || preg_match( '/^(Y[-\/]?m|[a-zA-Z]$)|[cUrTPOZ]/', str_replace( '\\', '', (string) $format ) ) ) {
			return $text;
		}
		$text = preg_replace( '/(\d)(st|nd|rd|th)\b/', '$1', $text );
		$text = preg_replace_callback(
			'/\p{Latin}+/u',
			function ( $m ) {
				return self::MONTHS[ $m[0] ] ?? $m[0];
			},
			$text
		);
		// December 23, 2026 is written ২৩ ডিসেম্বর ২০২৬.
		$text = preg_replace( '/(' . implode( '|', self::MONTHS ) . ') (\d{1,2}), (\d{4})/u', '$2 $1 $3', $text );
		return agrani_bn_digits( $text );
	}

	/** Two theme texts insert the number after translation, so it is placed here in Bengali. */
	public static function counted_text( $translation, $text ) {
		if ( 'Search Results: %s (%d)' === $text && self::bengali() ) {
			return str_replace( '%d', agrani_bn_digits( $GLOBALS['wp_query']->found_posts ), $translation );
		}
		if ( ' (Page %d)' === $text && self::bengali() ) {
			return str_replace( '%d', agrani_bn_digits( max( 1, (int) get_query_var( 'paged' ) ) ), $translation );
		}
		return $translation;
	}

	/** An untouched English default, wherever it was stored, becomes its translation. */
	private static function translate_default( $value ) {
		if ( ! is_string( $value ) || '' === $value || ! preg_match( '/[A-Za-z]{2}/', $value ) || strlen( $value ) > 300 ) {
			return $value;
		}
		return self::FIXED[ $value ] ?? translate( $value, 'bunyad' ); // phpcs:ignore -- looked up, not extracted.
	}

	/** SmartMag's own default texts for settings nobody has changed. */
	public static function default_settings( $elements ) {
		if ( is_array( $elements ) && self::bengali() ) {
			foreach ( $elements as $key => $element ) {
				if ( isset( $element['value'] ) && preg_match( self::TEXT_SETTING, (string) $key ) ) {
					$elements[ $key ]['value'] = self::translate_default( $element['value'] );
				}
			}
		}
		return $elements;
	}

	public static function block_props( $props, $id = '' ) {
		if ( is_array( $props ) && self::bengali() ) {
			// SmartMag drops texts equal to its English defaults, so they are put back in Bengali.
			if ( 'newsletter' === $id ) {
				$props += array(
					'headline'    => 'Subscribe to Updates',
					'message'     => 'Get the latest creative news from FooBar about art, design and business.',
					'submit_text' => 'Subscribe',
					'disclaimer'  => 'By signing up, you agree to the our terms and our <a href="#">Privacy Policy</a> agreement.',
				);
			}
			foreach ( $props as $key => $value ) {
				if ( preg_match( '/(heading|headline|text|message|label|disclaimer)$/', (string) $key ) ) {
					$props[ $key ] = self::translate_default( $value );
				}
			}
		}
		return $props;
	}

	/** The header date: day, date, month, year when the setting is empty or not a date format. */
	private static function header_format( $format ) {
		$plain = preg_replace( '/\\\\./', '', (string) $format );
		return '' === $plain || preg_match( '/_|\d/', $plain ) ? 'l, j F Y' : $format;
	}

	/** Page-view-only changes to SmartMag's settings. */
	public static function settings() {
		if ( ! self::on() ) {
			return;
		}
		$options = Bunyad::options();
		if ( Agrani_Language::is_bengali() ) {
			$options->set( 'header_date_format', self::header_format( $options->header_date_format ) );
			foreach ( (array) $options->get_all() as $key => $value ) {
				if ( preg_match( self::TEXT_SETTING, (string) $key ) ) {
					$translated = self::translate_default( $value );
					if ( $translated !== $value ) {
						$options->set( $key, $translated );
					}
				}
			}
		}
		if ( self::is_news_page() ) {
			$options->set( self::news_settings() );
		}
	}

	/** An ordinary article, unless the editor chose a layout for it. */
	private static function is_news_page() {
		if ( ! self::on() || ! is_singular( 'post' ) || ! Agrani_Staff::settings()['news_page'] || ( function_exists( 'is_amp_endpoint' ) && is_amp_endpoint() ) ) {
			return false;
		}
		$id = get_queried_object_id();
		return ! get_post_meta( $id, '_bunyad_layout_template', true ) && ! get_post_meta( $id, '_bunyad_layout_style', true );
	}

	/** The news page, arranged with SmartMag's own settings and components. */
	private static function news_settings() {
		$share = array( 'facebook', 'whatsapp', 'telegram', 'twitter', 'linkedin', 'link' );
		return array(
			'post_layout_template'        => 'modern',
			'single_sidebar'              => 'right',
			'post_meta_single_global'     => 0,
			'post_meta_single_above'      => array( 'cat' ),
			'post_meta_single_below'      => array( 'author', 'date', 'updated', 'read_time' ),
			'post_meta_single_labels'     => array(),
			'post_meta_single_author_img' => 1,
			'single_featured_crop'        => 0,
			'single_share_top'            => 1,
			'single_share_top_services'   => $share,
			'single_share_top_style'      => 'b4',
			'single_share_top_location'   => 'below',
			'single_share_top_large'      => 0,
			'single_share_float'          => 0,
			'single_share_bot_services'   => $share,
			'related_posts_number'        => 6,
		);
	}

	public static function body_class( $classes ) {
		if ( self::is_news_page() ) {
			$classes[] = 'agrani-news-page';
		}
		return $classes;
	}

	/** SmartMag's small list block, above the widgets already in the sidebar. */
	public static function sidebar_latest( $index, $has_widgets ) {
		if ( 'smartmag-primary' !== $index || ! self::is_news_page() ) {
			return;
		}
		echo '<div class="widget agrani-latest">';
		Bunyad::blocks()->load( 'Heading', array( 'heading' => __( 'Latest', 'agrani-core' ), 'type' => Bunyad::options()->sidebar_titles_style, 'html_tag' => 'h5' ) )->render();
		Bunyad::blocks()->load_loop(
			'posts-small',
			array(
				'query'              => new WP_Query(
					array(
						'post_status'         => 'publish',
						'posts_per_page'      => 6,
						'post__not_in'        => array( get_queried_object_id() ),
						'ignore_sticky_posts' => true,
						'no_found_rows'       => true,
					)
				),
				'columns'            => 1,
				'pagination'         => false,
				'excerpts'           => false,
				'meta_items_default' => false,
				'meta_above'         => array(),
				'meta_below'         => array( 'date' ),
			)
		)->render();
		echo '</div>';
	}

	public static function preload() {
		if ( self::on() ) {
			echo '<link rel="preload" href="' . esc_url( AGRANI_CORE_URL . 'assets/fonts/solaimanlipi-regular.woff2' ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
		}
	}

	public static function assets() {
		if ( ! self::on() ) {
			return;
		}
		// Use Any Font forces another typeface on every element. Its settings stay as they are.
		wp_dequeue_style( 'uaf_client_css' );
		wp_enqueue_style( 'agrani-smartmag', AGRANI_CORE_URL . 'assets/smartmag.css', array(), AGRANI_CORE_VERSION );
	}
}
