<?php
/**
 * Admin screens: All Staff, Add New Staff, Staff Settings, Site Snapshot.
 */

defined( 'ABSPATH' ) || exit;

class Agrani_Admin {

	const PAGE = 'agrani-staff';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_agrani_staff_save', array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_post_agrani_staff_remove', array( __CLASS__, 'handle_remove' ) );
		add_action( 'admin_post_agrani_staff_settings', array( __CLASS__, 'handle_settings' ) );
		add_action( 'admin_post_agrani_snapshot', array( __CLASS__, 'handle_snapshot' ) );
	}

	public static function menu() {
		$hooks   = array();
		$hooks[] = add_menu_page( 'Staff Management', 'Agrani Core', 'agrani_manage_staff', self::PAGE, array( __CLASS__, 'page_staff' ), 'dashicons-id-alt', 71 );
		add_submenu_page( self::PAGE, 'Staff Management', 'All Staff', 'agrani_manage_staff', self::PAGE, array( __CLASS__, 'page_staff' ) );
		$hooks[] = add_submenu_page( self::PAGE, 'Add New Staff', 'Add New Staff', 'agrani_manage_staff', 'agrani-staff-add', array( __CLASS__, 'page_add' ) );
		add_submenu_page( self::PAGE, 'Staff Settings', 'Staff Settings', 'agrani_staff_settings', 'agrani-staff-settings', array( __CLASS__, 'page_settings' ) );
		add_submenu_page( self::PAGE, 'Site Snapshot', 'Site Snapshot', 'agrani_staff_settings', 'agrani-snapshot', array( __CLASS__, 'page_snapshot' ) );
		foreach ( $hooks as $hook ) {
			add_action( 'load-' . $hook, array( __CLASS__, 'check_target' ) );
		}
	}

	/** Refuses before any output, so the response carries a real 403. */
	public static function check_target() {
		$user_id = isset( $_GET['user'] ) ? absint( $_GET['user'] ) : 0; // phpcs:ignore -- read only.
		if ( $user_id && ! Agrani_Access::can_edit( $user_id ) ) {
			self::deny();
		}
	}

	public static function assets( $hook ) {
		if ( false === strpos( $hook, 'agrani-' ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'agrani-core', AGRANI_CORE_URL . 'assets/public.css', array(), AGRANI_CORE_VERSION );
		wp_enqueue_style( 'agrani-admin', AGRANI_CORE_URL . 'assets/admin.css', array(), AGRANI_CORE_VERSION );
		wp_enqueue_script( 'agrani-admin', AGRANI_CORE_URL . 'assets/admin.js', array(), AGRANI_CORE_VERSION, true );
		wp_enqueue_script( 'agrani-staff-card', AGRANI_CORE_URL . 'assets/staff-card.js', array(), AGRANI_CORE_VERSION, true );
	}

	public static function url( $args = array() ) {
		return add_query_arg( $args, admin_url( 'admin.php?page=' . self::PAGE ) );
	}

	private static function deny() {
		wp_die( 'You are not allowed to do that.', '', array( 'response' => 403 ) );
	}

	private static function notice_key() {
		return 'agrani_notice_' . get_current_user_id();
	}

	private static function notice( $messages, $type ) {
		set_transient( self::notice_key(), array( $type, (array) $messages ), 60 );
	}

	private static function show_notice() {
		$notice = get_transient( self::notice_key() );
		if ( ! $notice ) {
			return;
		}
		delete_transient( self::notice_key() );
		echo '<div class="notice notice-' . esc_attr( $notice[0] ) . ' is-dismissible"><p>' . implode( '<br>', array_map( 'esc_html', $notice[1] ) ) . '</p></div>';
	}

	/* ---------- All Staff ---------- */

	public static function page_staff() {
		$user_id = isset( $_GET['user'] ) ? absint( $_GET['user'] ) : 0; // phpcs:ignore -- read only.
		if ( $user_id ) {
			self::page_edit( $user_id );
			return;
		}
		require_once AGRANI_CORE_DIR . 'includes/class-staff-table.php';
		$table = new Agrani_Staff_Table();
		$table->prepare_items();
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline">Staff Management</h1>
			<a class="page-title-action" href="<?php echo esc_url( admin_url( 'admin.php?page=agrani-staff-add' ) ); ?>">Add New Staff</a>
			<hr class="wp-header-end">
			<?php self::show_notice(); ?>
			<form method="get">
				<input type="hidden" name="page" value="<?php echo esc_attr( self::PAGE ); ?>">
				<?php
				$table->search_box( 'Search by name', 'agrani-staff' );
				$table->display();
				?>
			</form>
		</div>
		<?php
	}

	/* ---------- Add / edit ---------- */

	public static function page_add() {
		$user_id = isset( $_GET['user'] ) ? absint( $_GET['user'] ) : 0; // phpcs:ignore -- read only.
		if ( $user_id ) {
			self::page_edit( $user_id );
			return;
		}
		$users = array_filter(
			get_users(
				array(
					'orderby'    => 'display_name',
					'fields'     => array( 'ID', 'display_name', 'user_login' ),
					'role__not_in' => array( 'subscriber' ),
					'meta_query' => array(
						'relation' => 'OR',
						array( 'key' => Agrani_Staff::MEMBER, 'compare' => 'NOT EXISTS' ),
						array( 'key' => Agrani_Staff::MEMBER, 'value' => '1', 'compare' => '!=' ),
					),
				)
			),
			function ( $user ) {
				return Agrani_Access::can_edit( (int) $user->ID );
			}
		);
		?>
		<div class="wrap">
			<h1>Add New Staff</h1>
			<?php self::show_notice(); ?>
			<p>A staff profile is attached to an existing WordPress account, so the person's published news appears on it automatically.</p>
			<?php if ( $users ) : ?>
				<form method="get">
					<input type="hidden" name="page" value="agrani-staff-add">
					<label for="agrani-user">Account</label>
					<select name="user" id="agrani-user" required>
						<option value="">Choose…</option>
						<?php foreach ( $users as $user ) : ?>
							<option value="<?php echo (int) $user->ID; ?>"><?php echo esc_html( $user->display_name . ' (' . $user->user_login . ')' ); ?></option>
						<?php endforeach; ?>
					</select>
					<?php submit_button( 'Continue', 'primary', '', false ); ?>
				</form>
			<?php else : ?>
				<p><strong>Every eligible account already has a staff profile.</strong></p>
			<?php endif; ?>
			<?php if ( current_user_can( 'create_users' ) ) : ?>
				<p>Is the person new? <a href="<?php echo esc_url( admin_url( 'user-new.php' ) ); ?>">Create their WordPress account</a> first, then return here.</p>
			<?php endif; ?>
		</div>
		<?php
	}

	private static function page_edit( $user_id ) {
		if ( ! Agrani_Access::can_edit( $user_id ) ) {
			self::deny();
		}
		$user     = get_userdata( $user_id );
		$member   = Agrani_Staff::is_member( $user_id );
		$suggest  = $member ? array() : Agrani_Staff::suggestions( $user_id );
		$settings = Agrani_Staff::settings();
		$public   = Agrani_Staff::is_public( $user_id );
		$groups   = array();
		foreach ( Agrani_Staff::fields() as $key => $field ) {
			$groups[ $field[2] ][ $key ] = $field;
		}
		$status     = Agrani_Staff::get( $user_id, 'status' ) ?: 'draft';
		$visibility = Agrani_Staff::get( $user_id, 'visibility' ) ?: 'public';
		?>
		<div class="wrap agrani-edit">
			<h1><?php echo esc_html( ( $member ? 'Edit staff: ' : 'New staff profile: ' ) . $user->display_name ); ?></h1>
			<?php self::show_notice(); ?>
			<?php if ( $suggest ) : ?>
				<div class="notice notice-info inline"><p>Some fields are pre-filled from this person's existing WordPress profile. Check them: nothing is saved or published until you press Save.</p></div>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="agrani_staff_save">
				<input type="hidden" name="user_id" value="<?php echo (int) $user_id; ?>">
				<?php wp_nonce_field( 'agrani_staff_save_' . $user_id ); ?>
				<div class="agrani-edit__main">
					<?php foreach ( $groups as $title => $fields ) : ?>
						<h2><?php echo esc_html( $title ); ?></h2>
						<table class="form-table" role="presentation">
							<?php
							foreach ( $fields as $key => $field ) {
								$value = $member ? Agrani_Staff::get( $user_id, $key ) : ( $suggest[ $key ] ?? '' );
								self::field_row( $key, $field, $value, $settings );
							}
							?>
						</table>
					<?php endforeach; ?>
				</div>
				<div class="agrani-edit__side">
					<div class="agrani-box">
						<h2>Publishing</h2>
						<p><label for="agrani-status">Profile status</label>
							<select name="staff[status]" id="agrani-status"><?php self::options( Agrani_Staff::statuses(), $status ); ?></select></p>
						<p><label for="agrani-visibility">Visibility</label>
							<select name="staff[visibility]" id="agrani-visibility"><?php self::options( Agrani_Staff::visibilities(), $visibility ); ?></select></p>
						<p class="description">The full profile and QR code appear only when the status is Approved and the visibility is Public.</p>
						<p><label for="agrani-slug">Profile slug</label>
							<input type="text" name="staff[slug]" id="agrani-slug" value="<?php echo esc_attr( urldecode( Agrani_Staff::slug( $user_id ) ) ); ?>"></p>
						<p class="description">Previous slugs keep redirecting here, so old links and printed QR codes still work.</p>
						<?php submit_button( 'Save', 'primary', 'submit', false ); ?>
					</div>
					<div class="agrani-box">
						<h2>Account</h2>
						<p>WordPress role: <strong><?php echo esc_html( self::role_label( $user ) ); ?></strong><br>
						Published news: <strong><?php echo (int) count_user_posts( $user_id, 'post', true ); ?></strong></p>
						<?php if ( current_user_can( 'edit_user', $user_id ) ) : ?>
							<p><a href="<?php echo esc_url( get_edit_user_link( $user_id ) ); ?>">Edit WordPress account</a></p>
						<?php endif; ?>
						<?php if ( $member ) : ?>
							<p><a class="agrani-remove" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=agrani_staff_remove&user_id=' . $user_id ), 'agrani_staff_remove_' . $user_id ) ); ?>">Remove from staff list</a><br>
							<span class="description">Keeps the account, the articles and the saved profile details.</span></p>
						<?php endif; ?>
					</div>
					<div class="agrani-box" id="qr">
						<h2>Profile page and QR code</h2>
						<?php if ( $public ) : ?>
							<p><a href="<?php echo esc_url( get_author_posts_url( $user_id ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( urldecode( get_author_posts_url( $user_id ) ) ); ?></a></p>
							<?php echo Agrani_QR::panel( $user_id ); // phpcs:ignore -- escaped at source. ?>
						<?php else : ?>
							<p>The QR code appears here once the profile is Approved and Public.</p>
						<?php endif; ?>
					</div>
				</div>
			</form>
		</div>
		<?php
	}

	private static function options( $choices, $selected ) {
		foreach ( $choices as $value => $label ) {
			echo '<option value="' . esc_attr( $value ) . '"' . selected( $selected, $value, false ) . '>' . esc_html( $label ) . '</option>';
		}
	}

	private static function field_row( $key, $field, $value, $settings ) {
		list( $label, $type, , $help ) = $field;
		$id   = 'agrani-' . $key;
		$name = 'staff[' . $key . ']';
		echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label></th><td>';
		switch ( $type ) {
			case 'image':
				$url = $value ? wp_get_attachment_image_url( (int) $value, 'thumbnail' ) : '';
				$default = AGRANI_CORE_URL . 'assets/default-avatar.svg';
				echo '<div class="agrani-photo" data-default="' . esc_url( $default ) . '"><img src="' . esc_url( $url ? $url : $default ) . '" alt="" width="96" height="96">';
				echo '<input type="hidden" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
				if ( current_user_can( 'upload_files' ) ) {
					echo '<button type="button" class="button" data-photo="choose">Choose photo</button> <button type="button" class="button-link" data-photo="clear">Remove</button>';
				}
				echo '</div>';
				break;
			case 'textarea':
			case 'html':
				echo '<textarea class="large-text" rows="' . ( 'html' === $type ? 9 : 3 ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">' . esc_textarea( $value ) . '</textarea>';
				break;
			case 'type':
				echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
				$types = array_unique( array_filter( array_merge( $settings['types'], array( $value ) ) ) );
				self::options( array( '' => '—' ) + array_combine( $types, $types ), $value );
				echo '</select>';
				break;
			case 'department':
				echo '<input type="text" class="regular-text" list="agrani-departments" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"><datalist id="agrani-departments">';
				foreach ( $settings['departments'] as $department ) {
					echo '<option value="' . esc_attr( $department ) . '">';
				}
				echo '</datalist>';
				break;
			default:
				$input = in_array( $type, array( 'url', 'email', 'date' ), true ) ? $type : 'text';
				echo '<input type="' . esc_attr( $input ) . '" class="regular-text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
		}
		if ( $help ) {
			echo '<p class="description">' . esc_html( $help ) . '</p>';
		}
		echo '</td></tr>';
	}

	public static function role_label( $user ) {
		$names = wp_roles()->get_names();
		$out   = array();
		foreach ( $user->roles as $role ) {
			$out[] = translate_user_role( $names[ $role ] ?? $role );
		}
		return $out ? implode( ', ', $out ) : '—';
	}

	public static function handle_save() {
		$user_id = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		check_admin_referer( 'agrani_staff_save_' . $user_id );
		if ( ! Agrani_Access::can_edit( $user_id ) ) {
			self::deny();
		}
		$data   = isset( $_POST['staff'] ) && is_array( $_POST['staff'] ) ? wp_unslash( $_POST['staff'] ) : array(); // phpcs:ignore -- cleaned per field in Agrani_Staff::sanitize().
		$errors = Agrani_Staff::save( $user_id, $data );
		if ( $errors ) {
			self::notice( array_merge( array( 'Saved, except for the following:' ), $errors ), 'warning' );
		} else {
			self::notice( 'Staff profile saved.', 'success' );
		}
		wp_safe_redirect( self::url( array( 'user' => $user_id ) ) );
		exit;
	}

	public static function handle_remove() {
		$user_id = isset( $_GET['user_id'] ) ? absint( $_GET['user_id'] ) : 0;
		check_admin_referer( 'agrani_staff_remove_' . $user_id );
		if ( ! Agrani_Access::can_edit( $user_id ) ) {
			self::deny();
		}
		update_user_meta( $user_id, Agrani_Staff::MEMBER, '0' );
		self::notice( 'Removed from the staff list. The account and articles are unchanged.', 'success' );
		wp_safe_redirect( self::url() );
		exit;
	}

	/* ---------- Settings ---------- */

	public static function page_settings() {
		$settings = Agrani_Staff::settings();
		?>
		<div class="wrap">
			<h1>Staff Settings</h1>
			<?php self::show_notice(); ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="agrani_staff_settings">
				<?php wp_nonce_field( 'agrani_staff_settings' ); ?>
				<table class="form-table" role="presentation">
					<tr><th scope="row">Editors</th><td><label><input type="checkbox" name="allow_editors" value="1" <?php checked( $settings['allow_editors'] ); ?>> Allow Editors to manage staff profiles</label>
						<p class="description">Editors can never edit an Administrator's profile or change these settings.</p></td></tr>
					<tr><th scope="row"><label for="agrani-departments-list">Departments</label></th><td><textarea class="regular-text" rows="7" id="agrani-departments-list" name="departments"><?php echo esc_textarea( implode( "\n", $settings['departments'] ) ); ?></textarea><p class="description">One per line.</p></td></tr>
					<tr><th scope="row"><label for="agrani-types">Staff types</label></th><td><textarea class="regular-text" rows="6" id="agrani-types" name="types"><?php echo esc_textarea( implode( "\n", $settings['types'] ) ); ?></textarea><p class="description">One per line.</p></td></tr>
					<tr><th scope="row">QR card logo</th><td>
						<?php $logo = $settings['card_logo_id'] ? wp_get_attachment_image_url( $settings['card_logo_id'], 'medium' ) : ''; ?>
						<div class="agrani-photo agrani-photo--logo" data-default=""><img src="<?php echo esc_url( $logo ); ?>" alt=""<?php echo $logo ? '' : ' hidden'; ?>>
							<input type="hidden" name="card_logo_id" value="<?php echo (int) $settings['card_logo_id']; ?>">
							<button type="button" class="button" data-photo="choose">Choose logo</button> <button type="button" class="button-link" data-photo="clear">Remove</button></div>
						<p class="description">Leave empty to use the site logo from the Customizer, or the site name if there is none.</p></td></tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	public static function handle_settings() {
		check_admin_referer( 'agrani_staff_settings' );
		if ( ! current_user_can( 'agrani_staff_settings' ) ) {
			self::deny();
		}
		$lines = function ( $key ) {
			$text = isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? sanitize_textarea_field( wp_unslash( $_POST[ $key ] ) ) : ''; // phpcs:ignore
			return array_values( array_unique( array_filter( array_map( 'trim', explode( "\n", $text ) ) ) ) );
		};
		$logo = isset( $_POST['card_logo_id'] ) ? absint( $_POST['card_logo_id'] ) : 0;
		update_option(
			Agrani_Staff::OPTION,
			array(
				'allow_editors' => empty( $_POST['allow_editors'] ) ? 0 : 1,
				'departments'   => $lines( 'departments' ),
				'types'         => $lines( 'types' ),
				'card_logo_id'  => $logo && wp_attachment_is_image( $logo ) ? $logo : 0,
			),
			false
		);
		self::notice( 'Settings saved.', 'success' );
		wp_safe_redirect( admin_url( 'admin.php?page=agrani-staff-settings' ) );
		exit;
	}

	/* ---------- Snapshot ---------- */

	public static function page_snapshot() {
		$result = get_transient( 'agrani_compare_' . get_current_user_id() );
		delete_transient( 'agrani_compare_' . get_current_user_id() );
		$now = Agrani_Snapshot::build();
		?>
		<div class="wrap">
			<h1>Site Snapshot</h1>
			<?php self::show_notice(); ?>
			<p>Reads the database and changes nothing. Download a snapshot before switching themes, then upload it afterwards to confirm no content changed.</p>
			<?php if ( is_array( $result ) ) : ?>
				<div class="notice notice-<?php echo $result ? 'warning' : 'success'; ?> inline"><p><strong><?php echo $result ? 'These differ from the uploaded snapshot:' : 'No content differences from the uploaded snapshot.'; ?></strong></p>
				<?php foreach ( $result as $line ) : ?>
					<p><?php echo esc_html( $line ); ?></p>
				<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="agrani_snapshot">
				<?php wp_nonce_field( 'agrani_snapshot' ); ?>
				<p><button class="button button-primary" name="do" value="download">Download snapshot</button></p>
				<p><label>Earlier snapshot <input type="file" name="before" accept=".json,application/json"></label> <button class="button" name="do" value="compare">Compare</button></p>
			</form>
			<?php foreach ( array( 'smartmag' => 'What depends on SmartMag', 'content' => 'Content' ) as $part => $title ) : ?>
				<h2><?php echo esc_html( $title ); ?></h2>
				<table class="widefat striped" style="max-width:60em"><tbody>
				<?php
				foreach ( $now[ $part ] as $key => $value ) {
					$text = is_array( $value ) ? implode( "\n", array_map( function ( $k, $v ) { return "$k: $v"; }, array_keys( $value ), $value ) ) : (string) $value;
					echo '<tr><th scope="row">' . esc_html( str_replace( '_', ' ', $key ) ) . '</th><td>' . ( '' === $text ? 'None' : nl2br( esc_html( $text ) ) ) . '</td></tr>';
				}
				?>
				</tbody></table>
			<?php endforeach; ?>
		</div>
		<?php
	}

	public static function handle_snapshot() {
		check_admin_referer( 'agrani_snapshot' );
		if ( ! current_user_can( 'agrani_staff_settings' ) ) {
			self::deny();
		}
		$now = Agrani_Snapshot::build();
		if ( 'compare' !== ( $_POST['do'] ?? '' ) ) {
			nocache_headers();
			header( 'Content-Type: application/json; charset=utf-8' );
			header( 'Content-Disposition: attachment; filename="agrani-snapshot-' . gmdate( 'Ymd-His' ) . '.json"' );
			echo wp_json_encode( $now, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
			exit;
		}
		$file   = $_FILES['before']['tmp_name'] ?? ''; // phpcs:ignore -- used only as a path checked below.
		$before = is_string( $file ) && is_uploaded_file( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore
		if ( isset( $before['content'] ) && is_array( $before['content'] ) ) {
			set_transient( 'agrani_compare_' . get_current_user_id(), Agrani_Snapshot::compare( $before['content'], $now['content'] ), 60 );
		} else {
			self::notice( 'Choose a snapshot file downloaded from this page.', 'error' );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=agrani-snapshot' ) );
		exit;
	}
}
