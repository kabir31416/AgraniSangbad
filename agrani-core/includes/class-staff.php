<?php
/**
 * Staff profile data, stored as user meta on the existing WordPress users.
 */

defined( 'ABSPATH' ) || exit;

class Agrani_Staff {

	const PREFIX   = 'agrani_staff_';
	const MEMBER   = 'agrani_staff_member';
	const SLUG     = 'agrani_staff_slug';
	const OLD_SLUG = 'agrani_staff_old_slug';
	const OPTION   = 'agrani_core_settings';

	/** Profile fields: key => [ label, type, group, help ]. */
	public static function fields() {
		return array(
			'photo_id'      => array( __( 'Profile photo', 'agrani-core' ), 'image', __( 'Basic information', 'agrani-core' ), '' ),
			'full_name'     => array( __( 'Full name', 'agrani-core' ), 'text', __( 'Basic information', 'agrani-core' ), __( 'Shown on the byline. Leave empty to use the WordPress display name.', 'agrani-core' ) ),
			'name_bn'       => array( __( 'Bengali name', 'agrani-core' ), 'text', __( 'Basic information', 'agrani-core' ), '' ),
			'name_en'       => array( __( 'English name', 'agrani-core' ), 'text', __( 'Basic information', 'agrani-core' ), '' ),
			'staff_type'    => array( __( 'Staff type', 'agrani-core' ), 'type', __( 'Basic information', 'agrani-core' ), __( 'For internal organisation only. Not shown publicly.', 'agrani-core' ) ),
			'designation'   => array( __( 'Public designation', 'agrani-core' ), 'text', __( 'Basic information', 'agrani-core' ), __( 'The public job title, e.g. সম্পাদক ও প্রকাশক. Independent of the WordPress role.', 'agrani-core' ) ),
			'department'    => array( __( 'Department', 'agrani-core' ), 'department', __( 'Basic information', 'agrani-core' ), '' ),
			'short_bio'     => array( __( 'Short biography', 'agrani-core' ), 'textarea', __( 'Basic information', 'agrani-core' ), __( 'Shown under every article and at the top of the profile.', 'agrani-core' ) ),
			'long_bio'      => array( __( 'Detailed biography', 'agrani-core' ), 'html', __( 'Basic information', 'agrani-core' ), '' ),

			'organization'  => array( __( 'Organization', 'agrani-core' ), 'text', __( 'Professional information', 'agrani-core' ), '' ),
			'position'      => array( __( 'Position', 'agrani-core' ), 'text', __( 'Professional information', 'agrani-core' ), '' ),
			'joining_date'  => array( __( 'Joining date', 'agrani-core' ), 'date', __( 'Professional information', 'agrani-core' ), '' ),
			'location'      => array( __( 'Reporting location', 'agrani-core' ), 'text', __( 'Professional information', 'agrani-core' ), '' ),
			'experience'    => array( __( 'Professional experience', 'agrani-core' ), 'textarea', __( 'Professional information', 'agrani-core' ), '' ),
			'expertise'     => array( __( 'Areas of expertise', 'agrani-core' ), 'text', __( 'Professional information', 'agrani-core' ), __( 'Separate with commas.', 'agrani-core' ) ),
			'qualification' => array( __( 'Qualifications', 'agrani-core' ), 'textarea', __( 'Professional information', 'agrani-core' ), '' ),

			'facebook'      => array( __( 'Facebook', 'agrani-core' ), 'url', __( 'Public contact and social links', 'agrani-core' ), '' ),
			'linkedin'      => array( __( 'LinkedIn', 'agrani-core' ), 'url', __( 'Public contact and social links', 'agrani-core' ), '' ),
			'twitter'       => array( __( 'X / Twitter', 'agrani-core' ), 'url', __( 'Public contact and social links', 'agrani-core' ), '' ),
			'instagram'     => array( __( 'Instagram', 'agrani-core' ), 'url', __( 'Public contact and social links', 'agrani-core' ), '' ),
			'website'       => array( __( 'Personal website', 'agrani-core' ), 'url', __( 'Public contact and social links', 'agrani-core' ), '' ),
			'public_email'  => array( __( 'Public professional email', 'agrani-core' ), 'email', __( 'Public contact and social links', 'agrani-core' ), __( 'Will be visible to everyone. The account email is never used.', 'agrani-core' ) ),
			'public_phone'  => array( __( 'Public contact number', 'agrani-core' ), 'text', __( 'Public contact and social links', 'agrani-core' ), __( 'Will be visible to everyone.', 'agrani-core' ) ),
		);
	}

	public static function visibilities() {
		return array(
			'public'  => __( 'Public – full profile page and QR code', 'agrani-core' ),
			'private' => __( 'Private – name and published news only', 'agrani-core' ),
			'hidden'  => __( 'Hidden – profile URL returns “not found”', 'agrani-core' ),
		);
	}

	public static function statuses() {
		return array(
			'draft'    => __( 'Draft', 'agrani-core' ),
			'approved' => __( 'Approved', 'agrani-core' ),
		);
	}

	public static function settings() {
		return wp_parse_args(
			(array) get_option( self::OPTION, array() ),
			array(
				'allow_editors' => 0,
				'departments'   => array( 'সম্পাদকীয়', 'বার্তা', 'প্রতিবেদন', 'ক্রীড়া', 'অনলাইন', 'আলোকচিত্র' ),
				'types'         => array( 'প্রশাসক', 'সম্পাদক', 'লেখক', 'প্রতিবেদক', 'স্টাফ' ),
				'card_logo_id'   => 0,
				'language'       => 'bn',
				'news_page'      => 1,
				'share_image_id' => 0,
			)
		);
	}

	public static function get( $user_id, $key ) {
		return (string) get_user_meta( (int) $user_id, self::PREFIX . $key, true );
	}

	public static function is_member( $user_id ) {
		return '1' === get_user_meta( (int) $user_id, self::MEMBER, true );
	}

	/** 'public', 'private', 'hidden', or '' when the user has no approved staff profile. */
	public static function visibility( $user_id ) {
		if ( ! self::is_member( $user_id ) ) {
			return '';
		}
		$visibility = self::get( $user_id, 'visibility' );
		if ( 'private' === $visibility || 'hidden' === $visibility ) {
			return $visibility;
		}
		return ( 'public' === $visibility && 'approved' === self::get( $user_id, 'status' ) ) ? 'public' : '';
	}

	public static function is_public( $user_id ) {
		return 'public' === self::visibility( $user_id );
	}

	public static function name( $user_id ) {
		$name = self::get( $user_id, 'full_name' );
		if ( '' !== $name ) {
			return $name;
		}
		$user = get_userdata( (int) $user_id );
		return $user ? $user->display_name : '';
	}

	/** The slug used in the public URL. user_nicename itself is never changed. */
	public static function slug( $user_id ) {
		$slug = (string) get_user_meta( (int) $user_id, self::SLUG, true );
		if ( '' !== $slug ) {
			return $slug;
		}
		$user = get_userdata( (int) $user_id );
		return $user ? $user->user_nicename : '';
	}

	/** Finds the user a current or former custom slug belongs to. */
	public static function user_by_slug( $slug ) {
		if ( '' === (string) $slug ) {
			return 0;
		}
		$ids = get_users(
			array(
				'fields'     => 'ID',
				'number'     => 1,
				'blog_id'    => 0,
				'meta_query' => array(
					'relation' => 'OR',
					array( 'key' => self::SLUG, 'value' => $slug ),
					array( 'key' => self::OLD_SLUG, 'value' => $slug ),
				),
			)
		);
		return $ids ? (int) $ids[0] : 0;
	}

	/**
	 * Changes the public slug and remembers the previous one, so links and
	 * printed QR codes keep working.
	 *
	 * @return true|WP_Error
	 */
	public static function set_slug( $user_id, $slug ) {
		$user    = get_userdata( (int) $user_id );
		$slug    = strtolower( trim( (string) $slug ) );
		$current = self::slug( $user_id );

		if ( ! $user || $slug === $current ) {
			return true;
		}
		if ( '' === $slug ) {
			$slug = $user->user_nicename;
		} elseif ( $slug !== $user->user_nicename && ! preg_match( '/^[a-z0-9]+(-[a-z0-9]+)*$/', $slug ) ) {
			return new WP_Error( 'slug_format', __( 'The profile slug may contain only lowercase English letters, numbers and single hyphens.', 'agrani-core' ) );
		}

		$by_nicename = get_user_by( 'slug', $slug );
		$by_custom   = self::user_by_slug( $slug );
		if ( ( $by_nicename && (int) $by_nicename->ID !== $user->ID ) || ( $by_custom && $by_custom !== $user->ID ) ) {
			return new WP_Error( 'slug_taken', __( 'That profile slug belongs, or used to belong, to another person.', 'agrani-core' ) );
		}

		if ( $current !== $user->user_nicename ) {
			add_user_meta( $user->ID, self::OLD_SLUG, $current );
		}
		delete_user_meta( $user->ID, self::OLD_SLUG, $slug );

		if ( $slug === $user->user_nicename ) {
			delete_user_meta( $user->ID, self::SLUG );
		} else {
			update_user_meta( $user->ID, self::SLUG, $slug );
		}
		return true;
	}

	/** Cleans one submitted value. Returns WP_Error when it should be rejected. */
	public static function sanitize( $key, $value ) {
		$fields = self::fields();
		list( $label, $type ) = $fields[ $key ];
		$value = is_scalar( $value ) ? trim( (string) $value ) : '';

		if ( '' === $value ) {
			return '';
		}

		switch ( $type ) {
			case 'image':
				$id = absint( $value );
				if ( ! $id ) {
					return '';
				}
				return wp_attachment_is_image( $id ) ? (string) $id : new WP_Error( $key, __( 'The profile photo must be an image from the media library.', 'agrani-core' ) );
			case 'textarea':
				return sanitize_textarea_field( $value );
			case 'html':
				return wp_kses_post( $value );
			case 'url':
				$url = esc_url_raw( $value, array( 'http', 'https' ) );
				return ( $url && wp_parse_url( $url, PHP_URL_HOST ) ) ? $url : new WP_Error( $key, sprintf( /* translators: %s: field name */ __( '%s: enter a full web address starting with https://', 'agrani-core' ), $label ) );
			case 'email':
				return is_email( $value ) ? sanitize_email( $value ) : new WP_Error( $key, sprintf( /* translators: %s: field name */ __( '%s: this is not a valid email address.', 'agrani-core' ), $label ) );
			case 'date':
				$date = DateTime::createFromFormat( '!Y-m-d', $value );
				return ( $date && $date->format( 'Y-m-d' ) === $value ) ? $value : new WP_Error( $key, sprintf( /* translators: %s: field name */ __( '%s: this is not a valid date.', 'agrani-core' ), $label ) );
			default:
				return sanitize_text_field( $value );
		}
	}

	/**
	 * Saves a submitted form. Fields that fail validation keep their old value.
	 *
	 * @param array $data Unslashed input.
	 * @return string[] Error messages.
	 */
	public static function save( $user_id, array $data ) {
		$errors = array();

		foreach ( array_keys( self::fields() ) as $key ) {
			if ( ! array_key_exists( $key, $data ) ) {
				continue;
			}
			$value = self::sanitize( $key, $data[ $key ] );
			if ( is_wp_error( $value ) ) {
				$errors[] = $value->get_error_message();
			} else {
				update_user_meta( $user_id, self::PREFIX . $key, wp_slash( $value ) );
			}
		}

		// Anything unexpected falls back to the least revealing choice that still works.
		$visibility = $data['visibility'] ?? '';
		$status     = $data['status'] ?? '';
		update_user_meta( $user_id, self::PREFIX . 'visibility', isset( self::visibilities()[ $visibility ] ) ? $visibility : 'private' );
		update_user_meta( $user_id, self::PREFIX . 'status', isset( self::statuses()[ $status ] ) ? $status : 'draft' );
		update_user_meta( $user_id, self::MEMBER, '1' );

		if ( isset( $data['slug'] ) && is_scalar( $data['slug'] ) ) {
			$result = self::set_slug( $user_id, $data['slug'] );
			if ( is_wp_error( $result ) ) {
				$errors[] = $result->get_error_message();
			}
		}
		return $errors;
	}

	/** Existing public details that can pre-fill an empty form. Nothing is saved until an admin submits it. */
	public static function suggestions( $user_id ) {
		$user   = get_userdata( $user_id );
		$legacy = array(
			'facebook'  => array( 'bunyad_facebook', 'facebook' ),
			'linkedin'  => array( 'bunyad_linkedin', 'linkedin' ),
			'twitter'   => array( 'bunyad_twitter', 'twitter' ),
			'instagram' => array( 'bunyad_instagram', 'instagram' ),
		);
		$out = array(
			'full_name' => $user->display_name,
			'short_bio' => wp_strip_all_tags( $user->description ),
			'website'   => $user->user_url,
		);
		foreach ( $legacy as $key => $meta_keys ) {
			foreach ( $meta_keys as $meta_key ) {
				$value = (string) get_user_meta( $user_id, $meta_key, true );
				if ( preg_match( '#^https?://#i', $value ) ) {
					$out[ $key ] = $value;
					break;
				}
			}
		}
		return array_filter( $out );
	}
}
