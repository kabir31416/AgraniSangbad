<?php
/**
 * Keeps content written for SmartMag presentable after SmartMag is gone.
 *
 * Read-only: stored content and Elementor data are never rewritten. Everything
 * here stands down while SmartMag's own plugins are active.
 */

defined( 'ABSPATH' ) || exit;

class Agrani_Legacy {

	/** Shortcodes that wrap text: the text is kept. */
	const WRAPPERS = array( 'pullquote', 'dropcap', 'tabs', 'tab', 'columns', 'column', 'button', 'accordions', 'accordion', 'toggle', 'list', 'li', 'social' );

	/** Shortcodes that only print a widget: nothing is shown. */
	const BLOCKS = array( 'social_icon', 'separator', 'feedburner', 'review', 'ts_review', 'latest_gallery', 'ts_loop_feat_grid', 'ts_loop_grid', 'ts_loop_large', 'ts_loop_overlay', 'ts_loop_posts_list', 'ts_loop_posts_small', 'ts_loop_news_focus', 'ts_loop_focus_grid', 'ts_loop_highlights', 'ts_block_newsletter', 'ts_block_heading', 'ts_breadcrumbs', 'ts_social_icons' );

	public static function init() {
		add_action( 'init', array( __CLASS__, 'shortcodes' ), 99 );
		// Nothing to stand in for while SmartMag itself is the theme.
		if ( 'smart-mag' === get_template() ) {
			return;
		}
		add_action( 'elementor/widgets/register', array( __CLASS__, 'elementor_widgets' ), 99 );
		add_action( 'elementor/elements/categories_registered', array( __CLASS__, 'elementor_category' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'elementor_assets' ), 20 );
		add_filter( 'agrani_theme_footer', array( __CLASS__, 'elementor_footer' ) );
	}

	/** SmartMag Core can be active yet not started, when another theme is in use. */
	private static function smartmag_running() {
		return class_exists( 'SmartMag_Core', false ) && ! empty( SmartMag_Core::instance()->did_init );
	}

	public static function shortcodes() {
		foreach ( self::WRAPPERS as $tag ) {
			if ( ! shortcode_exists( $tag ) ) {
				add_shortcode( $tag, array( __CLASS__, 'keep_content' ) );
			}
		}
		foreach ( self::BLOCKS as $tag ) {
			if ( ! shortcode_exists( $tag ) ) {
				add_shortcode( $tag, '__return_empty_string' );
			}
		}
	}

	public static function keep_content( $atts, $content = '', $tag = '' ) {
		$content = do_shortcode( (string) $content );
		$title   = is_array( $atts ) && isset( $atts['title'] ) ? $atts['title'] : '';

		if ( 'button' === $tag && ! empty( $atts['link'] ) ) {
			return '<a href="' . esc_url( $atts['link'] ) . '">' . wp_kses_post( $content ) . '</a>';
		}
		if ( 'list' === $tag ) {
			return '<ul>' . $content . '</ul>';
		}
		if ( 'li' === $tag ) {
			return '<li>' . $content . '</li>';
		}
		return ( $title ? '<p><strong>' . esc_html( $title ) . '</strong></p>' : '' ) . $content;
	}

	/** Renders the footer that was designed in Elementor and chosen in SmartMag's options. */
	public static function elementor_footer( $html ) {
		$options = (array) get_option( 'smartmag_theme_options', array() );
		$id      = isset( $options['footer_custom'] ) ? absint( $options['footer_custom'] ) : 0;
		if ( ! $id || 'publish' !== get_post_status( $id ) || ! did_action( 'elementor/loaded' ) || self::smartmag_running() ) {
			return $html;
		}
		return (string) \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $id, true );
	}

	public static function elementor_category( $manager ) {
		$manager->add_category( 'agrani', array( 'title' => 'Agrani Sangbad' ) );
	}

	public static function elementor_widgets( $manager ) {
		require_once AGRANI_CORE_DIR . 'includes/elementor-widgets.php';
		$manager->register( new Agrani_Widget_News() );

		if ( self::smartmag_running() ) {
			return;
		}
		foreach ( Agrani_Widget_SmartMag::classes() as $class ) {
			$manager->register( new $class() );
		}
	}

	public static function elementor_assets() {
		if ( did_action( 'elementor/loaded' ) ) {
			wp_enqueue_style( 'agrani-core' );
		}
	}
}
