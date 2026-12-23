<?php
/**
 * Elementor widgets. Loaded only when Elementor is active.
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Widget_Base;

/** News list for building the homepage. */
class Agrani_Widget_News extends Widget_Base {

	public function get_name() {
		return 'agrani-news';
	}

	public function get_title() {
		return 'Agrani News';
	}

	public function get_icon() {
		return 'eicon-posts-grid';
	}

	public function get_categories() {
		return array( 'agrani' );
	}

	public function get_style_depends() {
		return array( 'agrani-core' );
	}

	protected function register_controls() {
		$categories = array( '' => __( 'All categories', 'agrani-core' ) );
		if ( is_admin() ) {
			foreach ( get_categories( array( 'hide_empty' => false ) ) as $category ) {
				$categories[ $category->term_id ] = $category->name;
			}
		}
		$this->start_controls_section( 'news', array( 'label' => __( 'News', 'agrani-core' ) ) );
		$this->add_control( 'heading', array( 'label' => __( 'Heading', 'agrani-core' ), 'type' => Controls_Manager::TEXT ) );
		$this->add_control( 'cat', array( 'label' => __( 'Category', 'agrani-core' ), 'type' => Controls_Manager::SELECT, 'options' => $categories, 'default' => '' ) );
		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'agrani-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'grid',
				'options' => array( 'lead' => __( 'Lead story with side stories', 'agrani-core' ), 'grid' => __( 'Grid', 'agrani-core' ), 'list' => __( 'List with small images', 'agrani-core' ) ),
			)
		);
		$this->add_control( 'columns', array( 'label' => __( 'Columns (grid)', 'agrani-core' ), 'type' => Controls_Manager::NUMBER, 'min' => 1, 'max' => 5, 'default' => 3 ) );
		$this->add_control( 'posts', array( 'label' => __( 'Number of stories', 'agrani-core' ), 'type' => Controls_Manager::NUMBER, 'min' => 1, 'max' => 24, 'default' => 6 ) );
		$this->add_control( 'offset', array( 'label' => __( 'Skip first', 'agrani-core' ), 'type' => Controls_Manager::NUMBER, 'min' => 0, 'default' => 0 ) );
		$this->add_control( 'excerpts', array( 'label' => __( 'Show excerpts', 'agrani-core' ), 'type' => Controls_Manager::SWITCHER, 'return_value' => '1', 'default' => '' ) );
		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		self::render_news( $settings, $settings['layout'], ! empty( $settings['excerpts'] ) );
	}

	private static function ids( $values, $taxonomy ) {
		$ids = array();
		foreach ( array_filter( (array) $values, 'is_scalar' ) as $value ) {
			if ( is_numeric( $value ) ) {
				$ids[] = (int) $value;
			} elseif ( '' !== $value ) {
				$term = get_term_by( 'slug', $value, $taxonomy );
				if ( $term ) {
					$ids[] = $term->term_id;
				}
			}
		}
		return $ids;
	}

	/** Builds a published-posts-only query from saved widget settings. */
	public static function query( array $s ) {
		$args = array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => max( 1, min( 24, (int) ( $s['posts'] ?? 4 ) ?: 4 ) ),
			'offset'              => max( 0, (int) ( $s['offset'] ?? 0 ) ) + max( 0, (int) ( $s['skip_posts'] ?? 0 ) ),
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
			'order'               => 'asc' === ( $s['sort_order'] ?? '' ) ? 'ASC' : 'DESC',
			'orderby'             => array( 'modified' => 'modified', 'random' => 'rand', 'comments' => 'comment_count', 'alphabetical' => 'title' )[ $s['sort_by'] ?? '' ] ?? 'date',
		);

		$taxonomy = $s['taxonomy'] ?? '';
		if ( $taxonomy && taxonomy_exists( $taxonomy ) ) {
			$terms = self::ids( ! empty( $s['tax_ids'] ) ? $s['tax_ids'] : ( $s['terms'] ?? array() ), $taxonomy );
			if ( $terms ) {
				$args['tax_query'] = array( array( 'taxonomy' => $taxonomy, 'terms' => $terms ) );
			}
		} else {
			$cats = self::ids( array_merge( (array) ( $s['cat'] ?? array() ), (array) ( $s['terms'] ?? array() ) ), 'category' );
			if ( $cats ) {
				$args['cat'] = implode( ',', $cats );
			}
		}

		$tags    = self::ids( $s['tags'] ?? array(), 'post_tag' );
		$no_tags = self::ids( $s['exclude_tags'] ?? array(), 'post_tag' );
		$no_cats = self::ids( $s['exclude_terms'] ?? array(), 'category' );
		$ids     = array_filter( array_map( 'absint', (array) ( $s['post_ids'] ?? array() ) ) );
		$no_ids  = array_filter( array_map( 'absint', (array) ( $s['exclude_ids'] ?? array() ) ) );
		if ( $tags ) {
			$args['tag__in'] = $tags;
		}
		if ( $no_tags ) {
			$args['tag__not_in'] = $no_tags;
		}
		if ( $no_cats ) {
			$args['category__not_in'] = $no_cats;
		}
		if ( $ids ) {
			$args['post__in'] = $ids;
		}
		if ( $no_ids ) {
			$args['post__not_in'] = $no_ids;
		}
		return new WP_Query( $args );
	}

	public static function heading( $text, $link = '', $more = '', $more_link = '' ) {
		$text = trim( wp_strip_all_tags( str_replace( '*', '', (string) $text ) ) );
		if ( '' === $text ) {
			return;
		}
		$text = esc_html( $text );
		echo '<div class="agrani-news__top"><h2 class="agrani-news__heading">' . ( $link ? '<a href="' . esc_url( $link ) . '">' . $text . '</a>' : $text ) . '</h2>'; // phpcs:ignore
		if ( $more && $more_link ) {
			echo '<a class="agrani-news__more" href="' . esc_url( $more_link ) . '">' . esc_html( $more ) . '</a>';
		}
		echo '</div>';
	}

	public static function render_news( array $s, $layout, $excerpts ) {
		$query   = self::query( $s );
		$heading = (string) ( $s['heading'] ?? '' );
		$cats    = self::ids( $s['cat'] ?? array(), 'category' );
		$term    = $cats ? get_category( $cats[0] ) : null;
		$link    = $term instanceof WP_Term ? get_category_link( $term ) : '';
		if ( '' === $heading && $term instanceof WP_Term ) {
			$heading = $term->name;
		}
		if ( ! $query->have_posts() ) {
			return;
		}

		$columns = max( 1, min( 5, (int) ( $s['columns'] ?? 3 ) ?: 3 ) );
		echo '<section class="agrani-news agrani-news--' . esc_attr( $layout ) . '" style="--agrani-columns:' . (int) $columns . '">';
		if ( 'none' !== ( $s['heading_type'] ?? '' ) ) {
			self::heading( $heading, ( $s['heading_link'] ?? '' ) ?: $link, $s['heading_more_text'] ?? '', ( $s['heading_more_link'] ?? '' ) ?: $link );
		}
		echo '<div class="agrani-news__items">';
		$index = 0;
		while ( $query->have_posts() ) {
			$query->the_post();
			$lead = 'lead' === $layout && 0 === $index;
			agrani_news_card( array( 'excerpt' => $excerpts || $lead, 'size' => $lead ? 'large' : 'medium_large' ) );
			++$index;
		}
		wp_reset_postdata();
		echo '</div></section>';
	}
}

/**
 * Stand-ins for the SmartMag blocks saved in existing Elementor pages, so those
 * pages keep showing news. They are not offered in the editor's widget list.
 */
abstract class Agrani_Widget_SmartMag extends Widget_Base {

	const SLUG   = '';
	const LAYOUT = 'grid';

	/** Settings kept as hidden controls so that re-saving a page does not drop them. */
	const KEYS = array( 'query_type', 'section_data', 'cat', 'terms', 'taxonomy', 'tax_ids', 'tags', 'offset', 'skip_posts', 'sort_by', 'sort_order', 'post_ids', 'exclude_ids', 'exclude_terms', 'exclude_tags', 'post_formats', 'link', 'html_tag', 'code_amp', 'label', 'links_list', 'view', 'services', 'more', 'more_text', 'more_link', 'heading_type', 'heading_link', 'heading_more', 'heading_more_text', 'heading_more_link' );

	public static function classes() {
		return array( 'Agrani_SM_Grid', 'Agrani_SM_Large', 'Agrani_SM_Overlay', 'Agrani_SM_FeatGrid', 'Agrani_SM_FocusGrid', 'Agrani_SM_NewsFocus', 'Agrani_SM_Highlights', 'Agrani_SM_PostsList', 'Agrani_SM_PostsSmall', 'Agrani_SM_PostsGallery', 'Agrani_SM_Heading', 'Agrani_SM_Codes', 'Agrani_SM_Social', 'Agrani_SM_Links' );
	}

	public function get_name() {
		return static::SLUG;
	}

	public function get_title() {
		return __( 'Imported block', 'agrani-core' ) . ' (' . static::SLUG . ')';
	}

	public function get_icon() {
		return 'eicon-history';
	}

	public function show_in_panel() {
		return false;
	}

	public function get_style_depends() {
		return array( 'agrani-core' );
	}

	protected function register_controls() {
		$this->start_controls_section( 'imported', array( 'label' => __( 'Imported block', 'agrani-core' ) ) );
		$this->add_control( 'heading', array( 'label' => __( 'Heading', 'agrani-core' ), 'type' => Controls_Manager::TEXT ) );
		$this->add_control( 'posts', array( 'label' => __( 'Number of stories', 'agrani-core' ), 'type' => Controls_Manager::NUMBER ) );
		$this->add_control( 'columns', array( 'label' => __( 'Columns', 'agrani-core' ), 'type' => Controls_Manager::NUMBER ) );
		$this->add_control( 'code', array( 'label' => __( 'Ad / HTML code', 'agrani-core' ), 'type' => Controls_Manager::TEXTAREA ) );
		foreach ( self::KEYS as $key ) {
			$this->add_control( $key, array( 'type' => Controls_Manager::HIDDEN ) );
		}
		$this->end_controls_section();
	}

	protected function render() {
		$s = (array) $this->get_data( 'settings' );

		// The block took its query from the surrounding section.
		if ( 'section' === ( $s['query_type'] ?? '' ) && ! empty( $s['section_data'] ) && is_array( $s['section_data'] ) ) {
			$s = array_replace( $s, array_diff_key( $s['section_data'], array_flip( array( 'posts', 'skip_posts', 'heading', 'query_type' ) ) ) );
		}
		if ( empty( $s['posts'] ) ) {
			$s['posts'] = in_array( static::LAYOUT, array( 'lead' ), true ) ? 5 : 4;
		}
		Agrani_Widget_News::render_news( $s, static::LAYOUT, false );
	}
}

class Agrani_SM_Grid extends Agrani_Widget_SmartMag { const SLUG = 'smartmag-grid'; }
class Agrani_SM_Large extends Agrani_Widget_SmartMag { const SLUG = 'smartmag-large'; }
class Agrani_SM_Overlay extends Agrani_Widget_SmartMag { const SLUG = 'smartmag-overlay'; }
class Agrani_SM_FeatGrid extends Agrani_Widget_SmartMag { const SLUG = 'smartmag-featgrid'; const LAYOUT = 'lead'; }
class Agrani_SM_FocusGrid extends Agrani_Widget_SmartMag { const SLUG = 'smartmag-focusgrid'; const LAYOUT = 'lead'; }
class Agrani_SM_NewsFocus extends Agrani_Widget_SmartMag { const SLUG = 'smartmag-newsfocus'; const LAYOUT = 'lead'; }
class Agrani_SM_Highlights extends Agrani_Widget_SmartMag { const SLUG = 'smartmag-highlights'; const LAYOUT = 'lead'; }
class Agrani_SM_PostsList extends Agrani_Widget_SmartMag { const SLUG = 'smartmag-postslist'; const LAYOUT = 'list'; }
class Agrani_SM_PostsSmall extends Agrani_Widget_SmartMag { const SLUG = 'smartmag-postssmall'; const LAYOUT = 'list'; }
class Agrani_SM_PostsGallery extends Agrani_Widget_SmartMag { const SLUG = 'smartmag-postsgallery'; }

class Agrani_SM_Heading extends Agrani_Widget_SmartMag {
	const SLUG = 'smartmag-heading';
	protected function render() {
		$s = (array) $this->get_data( 'settings' );
		Agrani_Widget_News::heading( $s['heading'] ?? '', $s['link'] ?? '', $s['more_text'] ?? '', $s['more_link'] ?? '' );
	}
}

class Agrani_SM_Social extends Agrani_Widget_SmartMag {
	const SLUG = 'smartmag-socialicons';
	protected function render() {
		$options  = (array) get_option( 'smartmag_theme_options', array() );
		$profiles = isset( $options['social_profiles'] ) ? (array) $options['social_profiles'] : array();
		$icons    = require AGRANI_CORE_DIR . 'includes/icons.php';
		echo '<ul class="agrani-social">';
		foreach ( array_filter( (array) ( $this->get_data( 'settings' )['services'] ?? array_keys( $profiles ) ), 'is_string' ) as $service ) {
			if ( ! isset( $icons[ $service ] ) || empty( $profiles[ $service ] ) || ! is_string( $profiles[ $service ] ) ) {
				continue;
			}
			list( $label, $path ) = $icons[ $service ];
			echo '<li><a href="' . esc_url( $profiles[ $service ] ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr( $label ) . '"><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="currentColor" d="' . esc_attr( $path ) . '"/></svg></a></li>';
		}
		echo '</ul>';
	}
}

class Agrani_SM_Codes extends Agrani_Widget_SmartMag {
	const SLUG = 'smartmag-codes';
	protected function render() {
		// Ad code. Elementor lets only users with unfiltered_html save scripts here.
		echo '<div class="agrani-ad">' . do_shortcode( (string) ( $this->get_data( 'settings' )['code'] ?? '' ) ) . '</div>'; // phpcs:ignore
	}
}

class Agrani_SM_Links extends Agrani_Widget_SmartMag {
	const SLUG = 'ts-links-list';
	protected function render() {
		echo '<ul class="agrani-links' . ( 'vertical' === ( $this->get_data( 'settings' )['view'] ?? '' ) ? ' agrani-links--vertical' : '' ) . '">';
		foreach ( (array) ( $this->get_data( 'settings' )['links_list'] ?? array() ) as $item ) {
			$text = esc_html( $item['text'] ?? '' );
			$url  = esc_url( $item['link']['url'] ?? '' );
			echo '<li>' . ( $url ? '<a href="' . $url . '">' . $text . '</a>' : $text ) . '</li>'; // phpcs:ignore
		}
		echo '</ul>';
	}
}
