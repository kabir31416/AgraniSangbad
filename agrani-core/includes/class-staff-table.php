<?php
/**
 * The All Staff table.
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class Agrani_Staff_Table extends WP_List_Table {

	private $counts = array();

	public function __construct() {
		parent::__construct( array( 'singular' => 'staff', 'plural' => 'staff', 'ajax' => false ) );
	}

	public function get_columns() {
		return array(
			'name'        => __( 'Full name', 'agrani-core' ),
			'photo'       => __( 'Photo', 'agrani-core' ),
			'designation' => __( 'Designation', 'agrani-core' ),
			'role'        => __( 'WordPress role', 'agrani-core' ),
			'department'  => __( 'Department', 'agrani-core' ),
			'status'      => __( 'Profile status', 'agrani-core' ),
			'news'        => __( 'Published news', 'agrani-core' ),
			'url'         => __( 'Profile URL', 'agrani-core' ),
			'qr'          => __( 'QR code', 'agrani-core' ),
		);
	}

	private static function input( $key ) {
		return isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : ''; // phpcs:ignore -- read-only filters.
	}

	public function prepare_items() {
		$this->_column_headers = array( $this->get_columns(), array(), array(), 'name' );

		$per_page = 20;
		$meta     = array( array( 'key' => Agrani_Staff::MEMBER, 'value' => '1' ) );
		if ( '' !== self::input( 'department' ) ) {
			$meta[] = array( 'key' => Agrani_Staff::PREFIX . 'department', 'value' => self::input( 'department' ) );
		}

		$state = self::input( 'state' );
		if ( 'draft' === $state ) {
			$meta[] = array( 'key' => Agrani_Staff::PREFIX . 'status', 'value' => 'draft' );
		} elseif ( isset( Agrani_Staff::visibilities()[ $state ] ) ) {
			$meta[] = array( 'key' => Agrani_Staff::PREFIX . 'status', 'value' => 'approved' );
			$meta[] = array( 'key' => Agrani_Staff::PREFIX . 'visibility', 'value' => $state );
		}

		$args = array( 'number' => $per_page, 'paged' => $this->get_pagenum(), 'orderby' => 'display_name', 'meta_query' => $meta );
		if ( isset( wp_roles()->roles[ self::input( 'staff_role' ) ] ) ) {
			$args['role'] = self::input( 'staff_role' );
		}

		$search = self::input( 's' );
		if ( '' !== $search ) {
			$args['include'] = self::search( $search );
		}

		$query       = new WP_User_Query( $args );
		$this->items = $query->get_results();
		$this->counts = $this->items ? count_many_users_posts( wp_list_pluck( $this->items, 'ID' ), 'post', true ) : array();
		$this->set_pagination_args( array( 'total_items' => $query->get_total(), 'per_page' => $per_page ) );
	}

	/** IDs of users whose display, full, Bengali or English name matches. */
	private static function search( $term ) {
		global $wpdb;
		$like = '%' . $wpdb->esc_like( $term ) . '%';
		$ids  = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT ID FROM $wpdb->users WHERE display_name LIKE %s UNION SELECT user_id FROM $wpdb->usermeta WHERE meta_key IN ('agrani_staff_full_name','agrani_staff_name_bn','agrani_staff_name_en') AND meta_value LIKE %s",
				$like,
				$like
			)
		);
		return $ids ? array_map( 'intval', $ids ) : array( 0 );
	}

	protected function extra_tablenav( $which ) {
		if ( 'top' !== $which ) {
			return;
		}
		global $wpdb;
		$departments = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT meta_value FROM $wpdb->usermeta WHERE meta_key = %s AND meta_value <> '' ORDER BY meta_value", Agrani_Staff::PREFIX . 'department' ) );
		$filters     = array(
			'staff_role' => array( __( 'All roles', 'agrani-core' ), array_map( 'translate_user_role', wp_roles()->get_names() ) ),
			'department' => array( __( 'All departments', 'agrani-core' ), $departments ? array_combine( $departments, $departments ) : array() ),
			'state'      => array( __( 'All statuses', 'agrani-core' ), array( 'public' => __( 'Public', 'agrani-core' ), 'private' => __( 'Private', 'agrani-core' ), 'hidden' => __( 'Hidden', 'agrani-core' ), 'draft' => __( 'Draft', 'agrani-core' ) ) ),
		);
		echo '<div class="alignleft actions">';
		foreach ( $filters as $name => $filter ) {
			echo '<select name="' . esc_attr( $name ) . '" aria-label="' . esc_attr( $filter[0] ) . '"><option value="">' . esc_html( $filter[0] ) . '</option>';
			foreach ( $filter[1] as $value => $label ) {
				echo '<option value="' . esc_attr( $value ) . '"' . selected( self::input( $name ), (string) $value, false ) . '>' . esc_html( $label ) . '</option>';
			}
			echo '</select>';
		}
		submit_button( __( 'Filter', 'agrani-core' ), '', '', false );
		echo '</div>';
	}

	public function no_items() {
		echo esc_html__( 'No staff profiles match.', 'agrani-core' ) . ' ';
		echo '<a href="' . esc_url( admin_url( 'admin.php?page=agrani-staff-add' ) ) . '">' . esc_html__( 'Add a staff member', 'agrani-core' ) . '</a>';
	}

	protected function column_name( $user ) {
		$name = esc_html( Agrani_Staff::name( $user->ID ) );
		if ( ! Agrani_Access::can_edit( $user->ID ) ) {
			return '<strong>' . $name . '</strong>';
		}
		$url = esc_url( Agrani_Admin::url( array( 'user' => $user->ID ) ) );
		return '<strong><a href="' . $url . '">' . $name . '</a></strong>' . $this->row_actions( array( 'edit' => '<a href="' . $url . '">' . esc_html__( 'Edit', 'agrani-core' ) . '</a>' ), true );
	}

	protected function column_photo( $user ) {
		$url = wp_get_attachment_image_url( (int) Agrani_Staff::get( $user->ID, 'photo_id' ), 'thumbnail' );
		return '<img class="agrani-thumb" src="' . esc_url( $url ? $url : AGRANI_CORE_URL . 'assets/default-avatar.svg' ) . '" alt="" width="40" height="40">';
	}

	protected function column_role( $user ) {
		return esc_html( Agrani_Admin::role_label( $user ) );
	}

	protected function column_status( $user ) {
		if ( 'approved' !== Agrani_Staff::get( $user->ID, 'status' ) ) {
			return '<span class="agrani-state">' . esc_html__( 'Draft', 'agrani-core' ) . '</span>';
		}
		$visibility = Agrani_Staff::get( $user->ID, 'visibility' );
		return '<span class="agrani-state agrani-state--' . esc_attr( $visibility ) . '">' . esc_html( self::short_states()[ $visibility ] ?? '' ) . '</span>';
	}

	private static function short_states() {
		return array( 'public' => __( 'Public', 'agrani-core' ), 'private' => __( 'Private', 'agrani-core' ), 'hidden' => __( 'Hidden', 'agrani-core' ) );
	}

	protected function column_news( $user ) {
		return (int) ( $this->counts[ $user->ID ] ?? 0 );
	}

	protected function column_url( $user ) {
		if ( ! Agrani_Staff::is_public( $user->ID ) ) {
			return '—';
		}
		$url = get_author_posts_url( $user->ID );
		return '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( urldecode( (string) wp_parse_url( $url, PHP_URL_PATH ) ) ) . '</a>';
	}

	protected function column_qr( $user ) {
		if ( ! Agrani_Staff::is_public( $user->ID ) ) {
			return '—';
		}
		return Agrani_Access::can_edit( $user->ID )
			? '<a class="button button-small" href="' . esc_url( Agrani_Admin::url( array( 'user' => $user->ID ) ) . '#qr' ) . '">' . esc_html__( 'View QR code', 'agrani-core' ) . '</a>'
			: __( 'Available', 'agrani-core' );
	}

	protected function column_default( $user, $column ) {
		return esc_html( Agrani_Staff::get( $user->ID, $column ) ?: '—' );
	}
}
