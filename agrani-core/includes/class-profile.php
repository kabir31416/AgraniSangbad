<?php
/**
 * Public profile pages on the existing /author/ URLs.
 */

defined( 'ABSPATH' ) || exit;

class Agrani_Profile {

	/** Slug in the requested URL, before it is mapped to a user. */
	private static $requested = '';

	/** Author fields older themes print, blanked for private and hidden people. */
	const PERSONAL_FIELDS = array( 'description', 'user_description', 'user_url', 'url', 'facebook', 'twitter', 'linkedin', 'instagram', 'pinterest', 'tumblr', 'bloglovin', 'dribbble', 'bunyad_facebook', 'bunyad_twitter', 'bunyad_linkedin', 'bunyad_instagram', 'bunyad_pinterest', 'bunyad_tumblr', 'bunyad_bloglovin', 'bunyad_dribbble' );

	public static function init() {
		add_filter( 'author_link', array( __CLASS__, 'author_link' ), 10, 3 );
		add_filter( 'request', array( __CLASS__, 'resolve_request' ) );
		add_filter( 'wp_pre_insert_user_data', array( __CLASS__, 'reserve_slugs' ), 10, 3 );
		add_action( 'pre_get_posts', array( __CLASS__, 'published_only' ), 100 );
		add_action( 'template_redirect', array( __CLASS__, 'redirect_old_slug' ), 5 );
		add_filter( 'template_include', array( __CLASS__, 'template' ), 20 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'pre_get_avatar_data', array( __CLASS__, 'avatar' ), 10, 2 );
		add_filter( 'wp_robots', array( __CLASS__, 'robots' ) );
		add_filter( 'wp_sitemaps_users_query_args', array( __CLASS__, 'sitemap' ) );
		add_filter( 'rest_prepare_user', array( __CLASS__, 'rest_user' ), 10, 2 );
		foreach ( self::PERSONAL_FIELDS as $field ) {
			add_filter( 'get_the_author_' . $field, array( __CLASS__, 'blank_personal_field' ), 10, 2 );
		}
	}

	public static function author_link( $link, $user_id, $nicename ) {
		$slug = (string) get_user_meta( (int) $user_id, Agrani_Staff::SLUG, true );
		if ( '' === $slug || '' === (string) $nicename ) {
			return $link;
		}
		$position = strrpos( $link, $nicename );
		return false === $position ? $link : substr_replace( $link, $slug, $position, strlen( $nicename ) );
	}

	/** Maps custom and former slugs to the user, and makes hidden people 404. */
	public static function resolve_request( $vars ) {
		$user_id = 0;

		if ( ! empty( $vars['author_name'] ) && is_string( $vars['author_name'] ) ) {
			self::$requested = $vars['author_name'];
			$user_id         = Agrani_Staff::user_by_slug( strtolower( $vars['author_name'] ) );
			if ( $user_id ) {
				$vars['author_name'] = get_userdata( $user_id )->user_nicename;
			} else {
				$user    = get_user_by( 'slug', sanitize_title_for_query( $vars['author_name'] ) );
				$user_id = $user ? $user->ID : 0;
			}
		} elseif ( ! empty( $vars['author'] ) && is_numeric( $vars['author'] ) ) {
			$user_id = (int) $vars['author'];
		}

		if ( $user_id && 'hidden' === Agrani_Staff::visibility( $user_id ) ) {
			return array( 'error' => '404' );
		}
		return $vars;
	}

	/** Stops a newly created account from taking over someone's profile URL. */
	public static function reserve_slugs( $data, $update, $user_id ) {
		if ( ! $update && isset( $data['user_nicename'] ) && Agrani_Staff::user_by_slug( $data['user_nicename'] ) ) {
			$data['user_nicename'] = substr( $data['user_nicename'], 0, 40 ) . '-' . strtolower( wp_generate_password( 6, false ) );
		}
		return $data;
	}

	public static function published_only( $query ) {
		if ( ! is_admin() && $query->is_main_query() && $query->is_author() ) {
			$query->set( 'post_status', 'publish' );
			$query->set( 'perm', '' );
		}
	}

	public static function redirect_old_slug() {
		if ( ! is_author() || '' === self::$requested ) {
			return;
		}
		$user_id = (int) get_queried_object_id();
		$slug    = Agrani_Staff::slug( $user_id );
		if ( ! $user_id || sanitize_title( self::$requested ) === sanitize_title( $slug ) ) {
			return;
		}
		$url = get_author_posts_url( $user_id );
		if ( is_feed() ) {
			$url = get_author_feed_link( $user_id );
		} elseif ( is_paged() ) {
			global $wp_rewrite;
			$url = trailingslashit( $url ) . user_trailingslashit( $wp_rewrite->pagination_base . '/' . (int) get_query_var( 'paged' ), 'paged' );
		}
		wp_safe_redirect( $url, 301 );
		exit;
	}

	private static function is_profile_page() {
		return is_author() && Agrani_Staff::is_public( get_queried_object_id() );
	}

	/** Public profiles render from this plugin, so they survive a theme change. */
	public static function template( $template ) {
		return self::is_profile_page() && ! is_feed() ? AGRANI_CORE_DIR . 'templates/profile.php' : $template;
	}

	public static function assets() {
		wp_register_style( 'agrani-core', AGRANI_CORE_URL . 'assets/public.css', array(), AGRANI_CORE_VERSION );
		wp_register_script( 'agrani-staff-card', AGRANI_CORE_URL . 'assets/staff-card.js', array(), AGRANI_CORE_VERSION, true );
		if ( self::is_profile_page() ) {
			wp_enqueue_style( 'agrani-core' );
			wp_enqueue_script( 'agrani-staff-card' );
			wp_localize_script( 'agrani-staff-card', 'agraniStaff', Agrani_QR::messages() );
		}
	}

	public static function avatar( $args, $who ) {
		$user_id = 0;
		if ( is_numeric( $who ) ) {
			$user_id = (int) $who;
		} elseif ( $who instanceof WP_User ) {
			$user_id = $who->ID;
		} elseif ( $who instanceof WP_Post ) {
			$user_id = (int) $who->post_author;
		} elseif ( $who instanceof WP_Comment ) {
			$user_id = (int) $who->user_id;
		} elseif ( is_string( $who ) && ! is_admin() ) {
			$user    = get_user_by( 'email', $who );
			$user_id = $user ? $user->ID : 0;
		}
		if ( $user_id && empty( $args['force_default'] ) && Agrani_Staff::is_public( $user_id ) && Agrani_Staff::get( $user_id, 'photo_id' ) ) {
			$args['url']          = agrani_staff_photo_url( $user_id, 'thumbnail' );
			$args['found_avatar'] = true;
		}
		return $args;
	}

	public static function robots( $robots ) {
		if ( is_author() && 'private' === Agrani_Staff::visibility( get_queried_object_id() ) ) {
			$robots['noindex'] = true;
		}
		return $robots;
	}

	private static function concealed_ids() {
		return array_map(
			'intval',
			get_users(
				array(
					'fields'     => 'ID',
					'meta_query' => array(
						array( 'key' => Agrani_Staff::MEMBER, 'value' => '1' ),
						array( 'key' => Agrani_Staff::PREFIX . 'visibility', 'value' => array( 'private', 'hidden' ), 'compare' => 'IN' ),
					),
				)
			)
		);
	}

	public static function sitemap( $args ) {
		$args['exclude'] = array_merge( (array) ( $args['exclude'] ?? array() ), self::concealed_ids() );
		return $args;
	}

	private static function is_concealed( $user_id ) {
		return in_array( Agrani_Staff::visibility( $user_id ), array( 'private', 'hidden' ), true );
	}

	public static function rest_user( $response, $user ) {
		if ( self::is_concealed( $user->ID ) && ! current_user_can( 'list_users' ) && get_current_user_id() !== $user->ID ) {
			$data = $response->get_data();
			foreach ( array( 'description', 'url', 'link', 'slug' ) as $key ) {
				if ( isset( $data[ $key ] ) ) {
					$data[ $key ] = '';
				}
			}
			unset( $data['avatar_urls'] );
			$response->set_data( $data );
		}
		return $response;
	}

	public static function blank_personal_field( $value, $user_id = 0 ) {
		return ( ! is_admin() && self::is_concealed( (int) $user_id ) ) ? '' : $value;
	}
}
