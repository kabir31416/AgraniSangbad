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
		$hooks[] = add_menu_page( __( 'Staff Management', 'agrani-core' ), 'Agrani Core', 'agrani_manage_staff', self::PAGE, array( __CLASS__, 'page_staff' ), 'dashicons-id-alt', 71 );
		add_submenu_page( self::PAGE, __( 'Staff Management', 'agrani-core' ), __( 'All Staff', 'agrani-core' ), 'agrani_manage_staff', self::PAGE, array( __CLASS__, 'page_staff' ) );
		$hooks[] = add_submenu_page( self::PAGE, __( 'Add New Staff', 'agrani-core' ), __( 'Add New Staff', 'agrani-core' ), 'agrani_manage_staff', 'agrani-staff-add', array( __CLASS__, 'page_add' ) );
		add_submenu_page( self::PAGE, __( 'Staff Settings', 'agrani-core' ), __( 'Staff Settings', 'agrani-core' ), 'agrani_staff_settings', 'agrani-staff-settings', array( __CLASS__, 'page_settings' ) );
		add_submenu_page( self::PAGE, __( 'Site Snapshot', 'agrani-core' ), __( 'Site Snapshot', 'agrani-core' ), 'agrani_staff_settings', 'agrani-snapshot', array( __CLASS__, 'page_snapshot' ) );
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
		wp_localize_script( 'agrani-staff-card', 'agraniStaff', Agrani_QR::messages() );
	}

	public static function url( $args = array() ) {
		return add_query_arg( $args, admin_url( 'admin.php?page=' . self::PAGE ) );
	}

	public static function deny() {
		wp_die( __( 'You are not allowed to do that.', 'agrani-core' ), '', array( 'response' => 403 ) );
	}

	private static function notice_key() {
		return 'agrani_notice_' . get_current_user_id();
	}

	public static function notice( $messages, $type ) {
		set_transient( self::notice_key(), array( $type, (array) $messages ), 60 );
	}

	public static function show_notice() {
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
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Staff Management', 'agrani-core' ); ?></h1>
			<a class="page-title-action" href="<?php echo esc_url( admin_url( 'admin.php?page=agrani-staff-add' ) ); ?>"><?php esc_html_e( 'Add New Staff', 'agrani-core' ); ?></a>
			<hr class="wp-header-end">
			<?php self::show_notice(); ?>
			<form method="get">
				<input type="hidden" name="page" value="<?php echo esc_attr( self::PAGE ); ?>">
				<?php
				$table->search_box( __( 'Search by name', 'agrani-core' ), 'agrani-staff' );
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
			<h1><?php esc_html_e( 'Add New Staff', 'agrani-core' ); ?></h1>
			<?php self::show_notice(); ?>
			<p><?php esc_html_e( 'A staff profile is attached to an existing WordPress account, so that person\'s published news appears on it automatically.', 'agrani-core' ); ?></p>
			<?php if ( $users ) : ?>
				<form method="get">
					<input type="hidden" name="page" value="agrani-staff-add">
					<label for="agrani-user"><?php esc_html_e( 'Account', 'agrani-core' ); ?></label>
					<select name="user" id="agrani-user" required>
						<option value=""><?php esc_html_e( 'Choose…', 'agrani-core' ); ?></option>
						<?php foreach ( $users as $user ) : ?>
							<option value="<?php echo (int) $user->ID; ?>"><?php echo esc_html( $user->display_name . ' (' . $user->user_login . ')' ); ?></option>
						<?php endforeach; ?>
					</select>
					<?php submit_button( __( 'Continue', 'agrani-core' ), 'primary', '', false ); ?>
				</form>
			<?php else : ?>
				<p><strong><?php esc_html_e( 'Every eligible account already has a staff profile.', 'agrani-core' ); ?></strong></p>
			<?php endif; ?>
			<?php if ( current_user_can( 'create_users' ) ) : ?>
				<p><?php esc_html_e( 'Is the person new? Create an account first, then return here.', 'agrani-core' ); ?> <a href="<?php echo esc_url( admin_url( 'user-new.php' ) ); ?>"><?php esc_html_e( 'Create their WordPress account', 'agrani-core' ); ?></a></p>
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
			<h1><?php echo esc_html( ( $member ? __( 'Edit staff', 'agrani-core' ) : __( 'New staff profile', 'agrani-core' ) ) . ': ' . $user->display_name ); ?></h1>
			<?php self::show_notice(); ?>
			<?php if ( $suggest ) : ?>
				<div class="notice notice-info inline"><p><?php esc_html_e( 'Some fields are pre-filled from the existing WordPress profile. Check them: nothing is saved or published until you press Save.', 'agrani-core' ); ?></p></div>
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
						<h2><?php esc_html_e( 'Publishing', 'agrani-core' ); ?></h2>
						<p><label for="agrani-status"><?php esc_html_e( 'Profile status', 'agrani-core' ); ?></label>
							<select name="staff[status]" id="agrani-status"><?php self::options( Agrani_Staff::statuses(), $status ); ?></select></p>
						<p><label for="agrani-visibility"><?php esc_html_e( 'Visibility', 'agrani-core' ); ?></label>
							<select name="staff[visibility]" id="agrani-visibility"><?php self::options( Agrani_Staff::visibilities(), $visibility ); ?></select></p>
						<p class="description"><?php esc_html_e( 'The full profile and QR code appear only when the status is Approved and the visibility is Public.', 'agrani-core' ); ?></p>
						<p><label for="agrani-slug"><?php esc_html_e( 'Profile slug', 'agrani-core' ); ?></label>
							<input type="text" name="staff[slug]" id="agrani-slug" value="<?php echo esc_attr( urldecode( Agrani_Staff::slug( $user_id ) ) ); ?>"></p>
						<p class="description"><?php esc_html_e( 'Previous slugs keep redirecting here, so old links and printed QR codes still work.', 'agrani-core' ); ?></p>
						<?php submit_button( __( 'Save', 'agrani-core' ), 'primary', 'submit', false ); ?>
					</div>
					<div class="agrani-box">
						<h2><?php esc_html_e( 'Account', 'agrani-core' ); ?></h2>
						<p><?php esc_html_e( 'WordPress role', 'agrani-core' ); ?>: <strong><?php echo esc_html( self::role_label( $user ) ); ?></strong><br>
						<?php esc_html_e( 'Published news', 'agrani-core' ); ?>: <strong><?php echo (int) count_user_posts( $user_id, 'post', true ); ?></strong></p>
						<?php if ( current_user_can( 'edit_user', $user_id ) ) : ?>
							<p><a href="<?php echo esc_url( get_edit_user_link( $user_id ) ); ?>"><?php esc_html_e( 'Edit WordPress account', 'agrani-core' ); ?></a></p>
						<?php endif; ?>
						<?php if ( $member ) : ?>
							<p><a class="agrani-remove" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=agrani_staff_remove&user_id=' . $user_id ), 'agrani_staff_remove_' . $user_id ) ); ?>"><?php esc_html_e( 'Remove from staff list', 'agrani-core' ); ?></a><br>
							<span class="description"><?php esc_html_e( 'Keeps the account, the articles and the saved profile details.', 'agrani-core' ); ?></span></p>
						<?php endif; ?>
					</div>
					<div class="agrani-box" id="qr">
						<h2><?php esc_html_e( 'Profile page and QR code', 'agrani-core' ); ?></h2>
						<?php if ( $public ) : ?>
							<p><a href="<?php echo esc_url( get_author_posts_url( $user_id ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( urldecode( get_author_posts_url( $user_id ) ) ); ?></a></p>
							<?php echo Agrani_QR::panel( $user_id ); // phpcs:ignore -- escaped at source. ?>
						<?php else : ?>
							<p><?php esc_html_e( 'The QR code appears here once the profile is Approved and Public.', 'agrani-core' ); ?></p>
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
					echo '<button type="button" class="button" data-photo="choose">' . esc_html__( 'Choose photo', 'agrani-core' ) . '</button> <button type="button" class="button-link" data-photo="clear">' . esc_html__( 'Remove', 'agrani-core' ) . '</button>';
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
			self::notice( array_merge( array( __( 'Saved, except for the following:', 'agrani-core' ) ), $errors ), 'warning' );
		} else {
			self::notice( __( 'Staff profile saved.', 'agrani-core' ), 'success' );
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
		self::notice( __( 'Removed from the staff list. The account and articles are unchanged.', 'agrani-core' ), 'success' );
		wp_safe_redirect( self::url() );
		exit;
	}

	/* ---------- Settings ---------- */

	public static function page_settings() {
		$settings = Agrani_Staff::settings();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Staff Settings', 'agrani-core' ); ?></h1>
			<?php self::show_notice(); ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="agrani_staff_settings">
				<?php wp_nonce_field( 'agrani_staff_settings' ); ?>
				<table class="form-table" role="presentation">
					<tr><th scope="row"><?php esc_html_e( 'Editors', 'agrani-core' ); ?></th><td><label><input type="checkbox" name="allow_editors" value="1" <?php checked( $settings['allow_editors'] ); ?>> <?php esc_html_e( 'Allow Editors to manage staff profiles', 'agrani-core' ); ?></label>
						<p class="description"><?php esc_html_e( 'Editors can never edit an administrator profile or change these settings.', 'agrani-core' ); ?></p></td></tr>
					<tr><th scope="row"><label for="agrani-language"><?php esc_html_e( 'Interface language', 'agrani-core' ); ?></label></th><td><select id="agrani-language" name="language"><?php self::options( array( 'bn' => __( 'Bengali', 'agrani-core' ), 'site' => __( 'Same as the WordPress site language', 'agrani-core' ) ), $settings['language'] ); ?></select>
						<p class="description"><?php esc_html_e( 'Applies to the public site and the sign-in screen. Each person\'s own dashboard language is respected.', 'agrani-core' ); ?></p></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Dashboard branding', 'agrani-core' ); ?></th><td><label><input type="checkbox" name="white_label" value="1" <?php checked( $settings['white_label'] ); ?>> <?php esc_html_e( 'Use Agrani Sangbad branding and newsroom widgets', 'agrani-core' ); ?></label></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Default sharing image', 'agrani-core' ); ?></th><td>
						<?php $share = $settings['share_image_id'] ? wp_get_attachment_image_url( $settings['share_image_id'], 'medium' ) : ''; ?>
						<div class="agrani-photo agrani-photo--logo" data-default=""><img src="<?php echo esc_url( $share ); ?>" alt=""<?php echo $share ? '' : ' hidden'; ?>>
							<input type="hidden" name="share_image_id" value="<?php echo (int) $settings['share_image_id']; ?>">
							<button type="button" class="button" data-photo="choose"><?php esc_html_e( 'Choose photo', 'agrani-core' ); ?></button> <button type="button" class="button-link" data-photo="clear"><?php esc_html_e( 'Remove', 'agrani-core' ); ?></button></div>
						<p class="description"><?php esc_html_e( 'Shown on Facebook and elsewhere for news without a featured image. Best at 1200×630.', 'agrani-core' ); ?></p></td></tr>
					<tr><th scope="row"><label for="agrani-departments-list"><?php esc_html_e( 'Departments', 'agrani-core' ); ?></label></th><td><textarea class="regular-text" rows="7" id="agrani-departments-list" name="departments"><?php echo esc_textarea( implode( "\n", $settings['departments'] ) ); ?></textarea><p class="description"><?php esc_html_e( 'One per line.', 'agrani-core' ); ?></p></td></tr>
					<tr><th scope="row"><label for="agrani-types"><?php esc_html_e( 'Staff types', 'agrani-core' ); ?></label></th><td><textarea class="regular-text" rows="6" id="agrani-types" name="types"><?php echo esc_textarea( implode( "\n", $settings['types'] ) ); ?></textarea><p class="description"><?php esc_html_e( 'One per line.', 'agrani-core' ); ?></p></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'QR card logo', 'agrani-core' ); ?></th><td>
						<?php $logo = $settings['card_logo_id'] ? wp_get_attachment_image_url( $settings['card_logo_id'], 'medium' ) : ''; ?>
						<div class="agrani-photo agrani-photo--logo" data-default=""><img src="<?php echo esc_url( $logo ); ?>" alt=""<?php echo $logo ? '' : ' hidden'; ?>>
							<input type="hidden" name="card_logo_id" value="<?php echo (int) $settings['card_logo_id']; ?>">
							<button type="button" class="button" data-photo="choose"><?php esc_html_e( 'Choose logo', 'agrani-core' ); ?></button> <button type="button" class="button-link" data-photo="clear"><?php esc_html_e( 'Remove', 'agrani-core' ); ?></button></div>
						<p class="description"><?php esc_html_e( 'Leave empty to use the site logo from the Customizer, or the site name if there is none.', 'agrani-core' ); ?></p></td></tr>
				</table>
				<?php submit_button( __( 'Save', 'agrani-core' ) ); ?>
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
		$image = function ( $key ) {
			$id = isset( $_POST[ $key ] ) ? absint( $_POST[ $key ] ) : 0; // phpcs:ignore -- nonce checked above.
			return $id && wp_attachment_is_image( $id ) ? $id : 0;
		};
		update_option(
			Agrani_Staff::OPTION,
			array(
				'allow_editors' => empty( $_POST['allow_editors'] ) ? 0 : 1,
				'departments'   => $lines( 'departments' ),
				'types'         => $lines( 'types' ),
				'card_logo_id'   => $image( 'card_logo_id' ),
				'share_image_id' => $image( 'share_image_id' ),
				'language'       => 'site' === ( $_POST['language'] ?? '' ) ? 'site' : 'bn',
				'white_label'    => empty( $_POST['white_label'] ) ? 0 : 1,
			),
			false
		);
		self::notice( __( 'Settings saved.', 'agrani-core' ), 'success' );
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
			<h1><?php esc_html_e( 'Site Snapshot', 'agrani-core' ); ?></h1>
			<?php self::show_notice(); ?>
			<p><?php esc_html_e( 'Reads the database and changes nothing. Download a snapshot before switching themes, then upload it afterwards to confirm no content changed.', 'agrani-core' ); ?></p>
			<?php if ( is_array( $result ) ) : ?>
				<div class="notice notice-<?php echo $result ? 'warning' : 'success'; ?> inline"><p><strong><?php echo $result ? __( 'These differ from the uploaded snapshot:', 'agrani-core' ) : __( 'No content differences from the uploaded snapshot.', 'agrani-core' ); ?></strong></p>
				<?php foreach ( $result as $line ) : ?>
					<p><?php echo esc_html( $line ); ?></p>
				<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="agrani_snapshot">
				<?php wp_nonce_field( 'agrani_snapshot' ); ?>
				<p><button class="button button-primary" name="do" value="download"><?php esc_html_e( 'Download snapshot', 'agrani-core' ); ?></button></p>
				<p><label><?php esc_html_e( 'Earlier snapshot', 'agrani-core' ); ?> <input type="file" name="before" accept=".json,application/json"></label> <button class="button" name="do" value="compare"><?php esc_html_e( 'Compare', 'agrani-core' ); ?></button></p>
			</form>
			<?php foreach ( array( 'smartmag' => __( 'What depends on SmartMag', 'agrani-core' ), 'content' => __( 'Content', 'agrani-core' ) ) as $part => $title ) : ?>
				<h2><?php echo esc_html( $title ); ?></h2>
				<table class="widefat striped" style="max-width:60em"><tbody>
				<?php
				foreach ( $now[ $part ] as $key => $value ) {
					$text = is_array( $value ) ? implode( "\n", array_map( function ( $k, $v ) { return "$k: $v"; }, array_keys( $value ), $value ) ) : (string) $value;
					echo '<tr><th scope="row">' . esc_html( str_replace( '_', ' ', $key ) ) . '</th><td>' . ( '' === $text ? __( 'None', 'agrani-core' ) : nl2br( esc_html( $text ) ) ) . '</td></tr>';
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
			self::notice( __( 'Choose a snapshot file downloaded from this page.', 'agrani-core' ), 'error' );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=agrani-snapshot' ) );
		exit;
	}
}
