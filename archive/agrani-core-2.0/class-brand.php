<?php
/**
 * Agrani Sangbad branding for the login screen and dashboard.
 *
 * Only adds or relabels. Updates, Site Health, notices, plugin menus and the
 * login process itself are left exactly as WordPress provides them.
 */

defined( 'ABSPATH' ) || exit;

class Agrani_Brand {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'hooks' ), PHP_INT_MIN + 1 );
	}

	public static function hooks() {
		if ( ! Agrani_Staff::settings()['white_label'] ) {
			return;
		}
		add_action( 'login_enqueue_scripts', array( __CLASS__, 'login_styles' ) );
		add_filter( 'login_headerurl', array( __CLASS__, 'home' ) );
		add_filter( 'login_headertext', array( __CLASS__, 'name' ) );
		add_filter( 'login_title', array( __CLASS__, 'login_title' ), 10, 2 );
		add_filter( 'login_message', array( __CLASS__, 'login_message' ) );
		add_action( 'admin_bar_menu', array( __CLASS__, 'admin_bar' ), 999 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'bar_styles' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'bar_styles' ) );
		add_filter( 'admin_footer_text', array( __CLASS__, 'footer' ) );
		add_filter( 'admin_title', array( __CLASS__, 'admin_title' ) );
		if ( is_admin() ) {
			add_filter( 'post_type_labels_post', array( __CLASS__, 'news_labels' ) );
			add_action( 'admin_menu', array( __CLASS__, 'menu_labels' ), 999 );
			add_filter( 'custom_menu_order', '__return_true' );
			add_filter( 'menu_order', array( __CLASS__, 'menu_order' ) );
		}
	}

	public static function home() {
		return home_url( '/' );
	}

	public static function name() {
		return get_bloginfo( 'name' );
	}

	public static function login_title( $title, $page ) {
		return $page . ' – ' . get_bloginfo( 'name' );
	}

	public static function admin_title( $title ) {
		return str_replace( ' &#8212; WordPress', '', $title );
	}

	public static function login_styles() {
		$logo = agrani_site_logo_url();
		wp_enqueue_style( 'agrani-login', AGRANI_CORE_URL . 'assets/login.css', array( 'login' ), AGRANI_CORE_VERSION );
		if ( $logo ) {
			wp_add_inline_style( 'agrani-login', '.login h1 a{background-image:url("' . esc_url_raw( $logo ) . '")}' );
		} else {
			wp_add_inline_style( 'agrani-login', '.login h1 a{background:none;height:auto;text-indent:0;font-size:28px;line-height:1.5;color:#17232b}' );
		}
	}

	/** Introduces the plain sign-in form only, so other messages stay prominent. */
	public static function login_message( $message ) {
		$action = isset( $_REQUEST['action'] ) ? sanitize_key( $_REQUEST['action'] ) : 'login'; // phpcs:ignore -- display only.
		if ( '' !== (string) $message || 'login' !== $action ) {
			return $message;
		}
		return '<p class="agrani-login-intro">' . esc_html__( 'Newsroom sign-in', 'agrani-core' ) . '</p>';
	}

	/** The W menu becomes the site's name; its links stay available underneath. */
	public static function admin_bar( $bar ) {
		$node = $bar->get_node( 'wp-logo' );
		if ( $node ) {
			$node->title = '<span class="agrani-bar-mark" aria-hidden="true">অ</span><span class="screen-reader-text">' . esc_html__( 'About WordPress', 'agrani-core' ) . '</span>';
			$bar->add_node( $node );
		}
	}

	public static function bar_styles() {
		if ( is_admin_bar_showing() ) {
			wp_add_inline_style( 'admin-bar', '#wpadminbar .agrani-bar-mark{display:inline-block;min-width:22px;height:22px;margin-top:5px;border-radius:3px;background:#c8141c;color:#fff;font:700 15px/22px SolaimanLipi,"Noto Sans Bengali",sans-serif;text-align:center}@media (max-width:782px){#wpadminbar .agrani-bar-mark{min-width:32px;height:32px;margin-top:7px;font-size:20px;line-height:32px}}' );
		}
	}

	public static function footer() {
		return esc_html(
			/* translators: %s: site name */
			sprintf( __( '%s newsroom dashboard, powered by WordPress', 'agrani-core' ), get_bloginfo( 'name' ) )
		);
	}

	/**
	 * Bengali names for WordPress's own top menus, for people who see the admin in
	 * Bengali. Addresses and permissions stay the same; counters such as pending
	 * updates are kept.
	 */
	public static function menu_labels() {
		global $menu;
		if ( ! Agrani_Language::is_bengali() ) {
			return;
		}
		$labels = array(
			'index.php'               => __( 'Dashboard', 'agrani-core' ),
			'upload.php'              => __( 'Media', 'agrani-core' ),
			'edit-comments.php'       => __( 'Comments', 'agrani-core' ),
			'edit.php?post_type=page' => __( 'Pages', 'agrani-core' ),
			'themes.php'              => __( 'Appearance', 'agrani-core' ),
			'plugins.php'             => __( 'Plugins', 'agrani-core' ),
			'users.php'               => __( 'User accounts', 'agrani-core' ),
			'profile.php'             => __( 'My account', 'agrani-core' ),
			'tools.php'               => __( 'Tools', 'agrani-core' ),
			'options-general.php'     => __( 'Settings', 'agrani-core' ),
		);
		foreach ( (array) $menu as $key => $item ) {
			if ( isset( $labels[ $item[2] ] ) ) {
				$counter             = strpos( $item[0], '<span' );
				$menu[ $key ][0] = esc_html( $labels[ $item[2] ] ) . ( false === $counter ? '' : ' ' . substr( $item[0], $counter ) ); // phpcs:ignore -- relabelling is the purpose.
			}
		}
	}

	/** Posts are called news. */
	public static function news_labels( $labels ) {
		$news = array(
			'name'               => __( 'News', 'agrani-core' ),
			'singular_name'      => __( 'News story', 'agrani-core' ),
			'menu_name'          => __( 'News', 'agrani-core' ),
			'name_admin_bar'     => __( 'News story', 'agrani-core' ),
			'add_new'            => __( 'Add news', 'agrani-core' ),
			'add_new_item'       => __( 'Add news', 'agrani-core' ),
			'edit_item'          => __( 'Edit news', 'agrani-core' ),
			'new_item'           => __( 'New story', 'agrani-core' ),
			'view_item'          => __( 'View news', 'agrani-core' ),
			'view_items'         => __( 'View news', 'agrani-core' ),
			'search_items'       => __( 'Search news', 'agrani-core' ),
			'not_found'          => __( 'No news found.', 'agrani-core' ),
			'not_found_in_trash' => __( 'No news found in Trash.', 'agrani-core' ),
			'all_items'          => __( 'All news', 'agrani-core' ),
		);
		foreach ( $news as $key => $label ) {
			$labels->$key = $label;
		}
		return $labels;
	}

	/** Newsroom items first. Nothing is hidden. */
	public static function menu_order( $order ) {
		$first = array( 'index.php', 'separator1', 'edit.php', 'upload.php', 'edit-comments.php', Agrani_Admin::PAGE );
		$first = array_values( array_intersect( $first, $order ) );
		return array_merge( $first, array_values( array_diff( $order, $first ) ) );
	}
}
