<?php
/**
 * Newsroom widgets on the dashboard. Every figure is read from WordPress when
 * the page loads, and each widget checks what its viewer may see.
 */

defined( 'ABSPATH' ) || exit;

class Agrani_Dashboard {

	public static function init() {
		add_action( 'wp_dashboard_setup', array( __CLASS__, 'setup' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_agrani_quick_news', array( __CLASS__, 'save_quick_news' ) );
	}

	private static function enabled() {
		return Agrani_Staff::settings()['white_label'] && current_user_can( 'edit_posts' );
	}

	public static function assets( $hook ) {
		if ( 'index.php' === $hook && self::enabled() ) {
			wp_enqueue_style( 'agrani-admin', AGRANI_CORE_URL . 'assets/admin.css', array(), AGRANI_CORE_VERSION );
		}
	}

	public static function setup() {
		if ( ! self::enabled() ) {
			return;
		}
		remove_action( 'welcome_panel', 'wp_welcome_panel' );
		add_action( 'welcome_panel', array( __CLASS__, 'welcome' ) );
		// Replaced by the quick news form below.
		remove_meta_box( 'dashboard_quick_press', 'dashboard', 'side' );

		$widgets = array(
			'agrani_counts' => array( __( 'News at a glance', 'agrani-core' ), 'counts', 'normal' ),
			'agrani_latest' => array( __( 'Latest published news', 'agrani-core' ), 'latest', 'normal' ),
			'agrani_quick'  => array( __( 'Quick news', 'agrani-core' ), 'quick_news', 'side' ),
		);
		if ( current_user_can( 'edit_others_posts' ) ) {
			$widgets['agrani_recent'] = array( __( 'Recent changes', 'agrani-core' ), 'recent', 'side' );
		}
		foreach ( $widgets as $id => $widget ) {
			add_meta_box( $id, $widget[0], array( __CLASS__, $widget[1] ), 'dashboard', $widget[2], 'high' );
		}
	}

	public static function welcome() {
		$logo = agrani_site_logo_url();
		?>
		<div class="agrani-welcome">
			<?php if ( $logo ) : ?>
				<img src="<?php echo esc_url( $logo ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
			<?php else : ?>
				<h2><?php bloginfo( 'name' ); ?></h2>
			<?php endif; ?>
			<p>
				<a class="button button-primary button-hero" href="<?php echo esc_url( admin_url( 'post-new.php' ) ); ?>"><?php esc_html_e( 'Write news', 'agrani-core' ); ?></a>
				<a class="button button-hero" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'View site', 'agrani-core' ); ?></a>
			</p>
		</div>
		<?php
	}

	private static function number( $number ) {
		return Agrani_Language::is_bengali() ? agrani_bn_digits( number_format( (int) $number ) ) : number_format_i18n( (int) $number );
	}

	/** Number of stories in a status: everyone's, or the viewer's own. */
	private static function count( $status, $own ) {
		if ( ! $own ) {
			return (int) ( wp_count_posts( 'post' )->$status ?? 0 );
		}
		$query = new WP_Query( array( 'post_type' => 'post', 'post_status' => $status, 'author' => get_current_user_id(), 'posts_per_page' => 1, 'fields' => 'ids' ) );
		return (int) $query->found_posts;
	}

	public static function counts() {
		$own   = ! current_user_can( 'edit_others_posts' );
		$rows  = array(
			'publish' => __( 'Published news', 'agrani-core' ),
			'draft'   => $own ? __( 'My drafts', 'agrani-core' ) : __( 'Draft news', 'agrani-core' ),
			'pending' => $own ? __( 'My news awaiting review', 'agrani-core' ) : __( 'News awaiting review', 'agrani-core' ),
			'future'  => $own ? __( 'My scheduled news', 'agrani-core' ) : __( 'Scheduled news', 'agrani-core' ),
		);
		$total = 0;
		$out   = '';
		foreach ( $rows as $status => $label ) {
			$count  = self::count( $status, $own && 'publish' !== $status );
			$total += $count;
			$link   = add_query_arg( array( 'post_status' => $status ) + ( $own && 'publish' !== $status ? array( 'author' => get_current_user_id() ) : array() ), admin_url( 'edit.php' ) );
			$out   .= '<li><a href="' . esc_url( $link ) . '"><strong>' . esc_html( self::number( $count ) ) . '</strong> ' . esc_html( $label ) . '</a></li>';
		}
		if ( ! $own ) {
			$out = '<li><a href="' . esc_url( admin_url( 'edit.php' ) ) . '"><strong>' . esc_html( self::number( $total ) ) . '</strong> ' . esc_html__( 'Total news', 'agrani-core' ) . '</a></li>' . $out;
		}
		if ( current_user_can( 'list_users' ) || current_user_can( 'agrani_manage_staff' ) ) {
			$people = new WP_User_Query( array( 'capability' => 'edit_posts', 'fields' => 'ID', 'number' => 1 ) );
			$url    = admin_url( current_user_can( 'agrani_manage_staff' ) ? 'admin.php?page=' . Agrani_Admin::PAGE : 'users.php' );
			$out   .= '<li><a href="' . esc_url( $url ) . '"><strong>' . esc_html( self::number( $people->get_total() ) ) . '</strong> ' . esc_html__( 'Writers and staff', 'agrani-core' ) . '</a></li>';
		}
		echo '<ul class="agrani-counts">' . $out . '</ul>'; // phpcs:ignore -- escaped above.
	}

	private static function story_list( $posts, $describe ) {
		if ( ! $posts ) {
			echo '<p>' . esc_html__( 'No news found.', 'agrani-core' ) . '</p>';
			return;
		}
		echo '<ul class="agrani-stories">';
		foreach ( $posts as $post ) {
			$edit  = current_user_can( 'edit_post', $post->ID ) ? get_edit_post_link( $post->ID ) : '';
			$link  = $edit ? $edit : ( 'publish' === $post->post_status ? get_permalink( $post ) : '' );
			$title = esc_html( get_the_title( $post ) ?: __( '(no title)', 'agrani-core' ) );
			echo '<li>' . ( $link ? '<a href="' . esc_url( $link ) . '">' . $title . '</a>' : $title ) . '<span>' . esc_html( $describe( $post ) ) . '</span></li>'; // phpcs:ignore
		}
		echo '</ul>';
	}

	public static function latest() {
		self::story_list(
			get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 6 ) ),
			function ( $post ) {
				return agrani_staff_byline( $post->post_author )['name'] . ', ' . agrani_date( get_post_timestamp( $post ), true );
			}
		);
	}

	public static function recent() {
		$statuses = array(
			'publish' => __( 'Published', 'agrani-core' ),
			'draft'   => __( 'Draft', 'agrani-core' ),
			'pending' => __( 'Awaiting review', 'agrani-core' ),
			'future'  => __( 'Scheduled', 'agrani-core' ),
		);
		self::story_list(
			get_posts( array( 'post_type' => 'post', 'post_status' => array_keys( $statuses ), 'orderby' => 'modified', 'numberposts' => 6 ) ),
			function ( $post ) use ( $statuses ) {
				$editor = get_userdata( (int) get_post_meta( $post->ID, '_edit_last', true ) ?: (int) $post->post_author );
				return $statuses[ $post->post_status ] . ', ' . ( $editor ? $editor->display_name . ', ' : '' ) . agrani_date( get_post_timestamp( $post, 'modified' ), true );
			}
		);
	}

	public static function quick_news() {
		$notice = get_transient( 'agrani_quick_' . get_current_user_id() );
		if ( is_array( $notice ) ) {
			delete_transient( 'agrani_quick_' . get_current_user_id() );
			echo '<div class="notice notice-' . esc_attr( $notice[0] ) . ' inline"><p>' . esc_html( $notice[1] ) . '</p></div>';
		}
		?>
		<form class="agrani-quick" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="agrani_quick_news">
			<?php wp_nonce_field( 'agrani_quick_news' ); ?>
			<p><label for="agrani-quick-title"><?php esc_html_e( 'Headline', 'agrani-core' ); ?></label>
				<input type="text" class="widefat" id="agrani-quick-title" name="title" required></p>
			<p><label for="agrani-quick-text"><?php esc_html_e( 'News text', 'agrani-core' ); ?></label>
				<textarea class="widefat" rows="5" id="agrani-quick-text" name="text" required></textarea></p>
			<p><label for="agrani-quick-category"><?php esc_html_e( 'Category', 'agrani-core' ); ?></label>
				<?php wp_dropdown_categories( array( 'name' => 'category', 'id' => 'agrani-quick-category', 'hide_empty' => false, 'hierarchical' => true, 'selected' => (int) get_option( 'default_category' ) ) ); ?></p>
			<p>
				<?php if ( current_user_can( 'publish_posts' ) ) : ?>
					<button class="button button-primary" name="do" value="publish"><?php esc_html_e( 'Publish', 'agrani-core' ); ?></button>
				<?php else : ?>
					<button class="button button-primary" name="do" value="pending"><?php esc_html_e( 'Send for review', 'agrani-core' ); ?></button>
				<?php endif; ?>
				<button class="button" name="do" value="draft"><?php esc_html_e( 'Save draft', 'agrani-core' ); ?></button>
			</p>
		</form>
		<?php
	}

	public static function save_quick_news() {
		check_admin_referer( 'agrani_quick_news' );
		if ( ! current_user_can( 'edit_posts' ) ) {
			Agrani_Admin::deny();
		}
		$text   = function ( $key ) {
			return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? trim( wp_unslash( $_POST[ $key ] ) ) : ''; // phpcs:ignore -- cleaned below.
		};
		$do     = $text( 'do' );
		$status = 'publish' === $do && current_user_can( 'publish_posts' ) ? 'publish' : ( 'draft' === $do ? 'draft' : 'pending' );
		$title  = sanitize_text_field( $text( 'title' ) );
		$body   = sanitize_textarea_field( $text( 'text' ) );
		$cat    = absint( $text( 'category' ) );

		if ( '' === $title || '' === $body ) {
			$notice = array( 'error', __( 'Enter a headline and the news text.', 'agrani-core' ) );
		} else {
			$id = wp_insert_post(
				wp_slash(
					array(
						'post_type'     => 'post',
						'post_status'   => $status,
						'post_title'    => $title,
						'post_content'  => $body,
						'post_category' => $cat && term_exists( $cat, 'category' ) ? array( $cat ) : array(),
					)
				),
				true
			);
			$done   = array(
				'publish' => __( 'News published. Add a featured image so it looks right when shared.', 'agrani-core' ),
				'pending' => __( 'Sent for review.', 'agrani-core' ),
				'draft'   => __( 'Draft saved.', 'agrani-core' ),
			);
			$notice = is_wp_error( $id ) ? array( 'error', $id->get_error_message() ) : array( 'success', $done[ $status ] );
		}
		set_transient( 'agrani_quick_' . get_current_user_id(), $notice, 60 );
		wp_safe_redirect( admin_url( 'index.php#agrani_quick' ) );
		exit;
	}
}
