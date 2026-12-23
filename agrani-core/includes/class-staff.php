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
			'photo_id'      => array( 'Profile photo', 'image', 'Basic information', '' ),
			'full_name'     => array( 'Full name', 'text', 'Basic information', 'Shown on the byline. Leave empty to use the WordPress display name.' ),
			'name_bn'       => array( 'Bengali name', 'text', 'Basic information', '' ),
			'name_en'       => array( 'English name', 'text', 'Basic information', '' ),
			'staff_type'    => array( 'Staff type', 'type', 'Basic information', 'For internal organisation only. Not shown publicly.' ),
			'designation'   => array( 'Public designation', 'text', 'Basic information', 'The public job title, e.g. সম্পাদক ও প্রকাশক. Independent of the WordPress role.' ),
			'department'    => array( 'Department', 'department', 'Basic information', '' ),
			'short_bio'     => array( 'Short biography', 'textarea', 'Basic information', 'Shown under every article and at the top of the profile.' ),
			'long_bio'      => array( 'Detailed biography', 'html', 'Basic information', '' ),

			'organization'  => array( 'Organization', 'text', 'Professional information', '' ),
			'position'      => array( 'Position', 'text', 'Professional information', '' ),
			'joining_date'  => array( 'Joining date', 'date', 'Professional information', '' ),
			'location'      => array( 'Reporting location', 'text', 'Professional information', '' ),
			'experience'    => array( 'Professional experience', 'textarea', 'Professional information', '' ),
			'expertise'     => array( 'Areas of expertise', 'text', 'Professional information', 'Separate with commas.' ),
			'qualification' => array( 'Qualifications', 'textarea', 'Professional information', '' ),

			'facebook'      => array( 'Facebook', 'url', 'Public contact and social links', '' ),
			'linkedin'      => array( 'LinkedIn', 'url', 'Public contact and social links', '' ),
			'twitter'       => array( 'X / Twitter', 'url', 'Public contact and social links', '' ),
			'instagram'     => array( 'Instagram', 'url', 'Public contact and social links', '' ),
			'website'       => array( 'Personal website', 'url', 'Public contact and social links', '' ),
			'public_email'  => array( 'Public professional email', 'email', 'Public contact and social links', 'Will be visible to everyone. The account email is never used.' ),
			'public_phone'  => array( 'Public contact number', 'text', 'Public contact and social links', 'Will be visible to everyone.' ),
		);
	}

	public static function visibilities() {
		return array(
			'public'  => 'Public – full profile page and QR code',
			'private' => 'Private – name and published news only',
			'hidden'  => 'Hidden – profile URL returns “not found”',
		);
	}

	public static function statuses() {
		return array(
			'draft'    => 'Draft',
			'approved' => 'Approved',
		);
	}

	public static function settings() {
		return wp_parse_args(
			(array) get_option( self::OPTION, array() ),
			array(
				'allow_editors' => 0,
				'departments'   => array( 'সম্পাদকীয়', 'বার্তা', 'প্রতিবেদন', 'ক্রীড়া', 'অনলাইন', 'আলোকচিত্র' ),
				'types'         => array( 'Administrator', 'Editor', 'Author', 'Reporter', 'Staff' ),
				'card_logo_id'  => 0,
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
			return new WP_Error( 'slug_format', 'The profile slug may contain only lowercase English letters, numbers and single hyphens.' );
		}

		$by_nicename = get_user_by( 'slug', $slug );
		$by_custom   = self::user_by_slug( $slug );
		if ( ( $by_nicename && (int) $by_nicename->ID !== $user->ID ) || ( $by_custom && $by_custom !== $user->ID ) ) {
			return new WP_Error( 'slug_taken', 'That profile slug belongs, or used to belong, to another person.' );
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
				return wp_attachment_is_image( $id ) ? (string) $id : new WP_Error( $key, 'The profile photo must be an image from the media library.' );
			case 'textarea':
				return sanitize_textarea_field( $value );
			case 'html':
				return wp_kses_post( $value );
			case 'url':
				$url = esc_url_raw( $value, array( 'http', 'https' ) );
				return ( $url && wp_parse_url( $url, PHP_URL_HOST ) ) ? $url : new WP_Error( $key, $label . ' must be a full web address starting with https://' );
			case 'email':
				return is_email( $value ) ? sanitize_email( $value ) : new WP_Error( $key, $label . ' is not a valid email address.' );
			case 'date':
				$date = DateTime::createFromFormat( '!Y-m-d', $value );
				return ( $date && $date->format( 'Y-m-d' ) === $value ) ? $value : new WP_Error( $key, $label . ' is not a valid date.' );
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
