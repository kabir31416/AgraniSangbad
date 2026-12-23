<?php
/**
 * Read-only record of the site's content, for comparing before and after a
 * theme change, plus a report of what depends on SmartMag.
 */

defined( 'ABSPATH' ) || exit;

class Agrani_Snapshot {

	private static function pairs( $sql ) {
		global $wpdb;
		$out = array();
		foreach ( $wpdb->get_results( $sql, ARRAY_N ) as $row ) { // phpcs:ignore -- constant SQL from this class.
			$out[ $row[0] ] = $row[1];
		}
		return $out;
	}

	/** One hash over many rows, read in batches so large sites fit in memory. */
	private static function digest( $table, $id, $columns ) {
		global $wpdb;
		$hash  = hash_init( 'sha256' );
		$last  = 0;
		$where = $table === $wpdb->posts ? "AND post_type NOT IN ('revision','customize_changeset','oembed_cache') AND post_status <> 'auto-draft'" : '';
		do {
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT $columns FROM $table WHERE $id > %d $where ORDER BY $id LIMIT 500", $last ), ARRAY_N ); // phpcs:ignore
			foreach ( $rows as $row ) {
				hash_update( $hash, wp_json_encode( $row ) . "\n" );
				$last = (int) $row[0];
			}
		} while ( $rows );
		return hash_final( $hash );
	}

	public static function build() {
		global $wpdb;

		$permalinks = hash_init( 'sha256' );
		$sample     = $wpdb->get_col( "SELECT ID FROM $wpdb->posts WHERE post_type='post' AND post_status='publish' ORDER BY ID LIMIT 200" );
		$sample     = array_merge( $sample, $wpdb->get_col( "SELECT ID FROM $wpdb->posts WHERE post_type='post' AND post_status='publish' ORDER BY ID DESC LIMIT 200" ) );
		foreach ( array_unique( $sample ) as $id ) {
			hash_update( $permalinks, $id . ' ' . get_permalink( (int) $id ) . "\n" );
		}

		$content = array(
			'posts_by_type_and_status' => self::pairs( "SELECT CONCAT(post_type,' / ',post_status), COUNT(*) FROM $wpdb->posts WHERE post_type NOT IN ('revision','customize_changeset','oembed_cache') AND post_status <> 'auto-draft' GROUP BY 1 ORDER BY 1" ),
			'terms_by_taxonomy'        => self::pairs( "SELECT taxonomy, COUNT(*) FROM $wpdb->term_taxonomy GROUP BY 1 ORDER BY 1" ),
			'users'                    => (string) $wpdb->get_var( "SELECT COUNT(*) FROM $wpdb->users" ),
			'comments'                 => (string) $wpdb->get_var( "SELECT COUNT(*) FROM $wpdb->comments" ),
			'featured_images'          => (string) $wpdb->get_var( "SELECT COUNT(*) FROM $wpdb->postmeta WHERE meta_key='_thumbnail_id'" ),
			'permalink_structure'      => (string) get_option( 'permalink_structure' ),
			'category_base'            => (string) get_option( 'category_base' ),
			'tag_base'                 => (string) get_option( 'tag_base' ),
			'front_page'               => get_option( 'show_on_front' ) . ' / ' . get_option( 'page_on_front' ),
			'digest_posts'             => self::digest( $wpdb->posts, 'ID', 'ID,post_author,post_date_gmt,post_modified_gmt,post_status,post_name,post_parent,post_type,post_title,post_excerpt,MD5(post_content)' ),
			'digest_users'             => self::digest( $wpdb->users, 'ID', 'ID,user_nicename,display_name' ),
			'digest_terms'             => self::digest( $wpdb->terms, 'term_id', 'term_id,name,slug' ),
			'digest_term_tree'         => self::digest( $wpdb->term_taxonomy, 'term_taxonomy_id', 'term_taxonomy_id,term_id,taxonomy,parent' ),
			'digest_comments'          => self::digest( $wpdb->comments, 'comment_ID', 'comment_ID,comment_post_ID,user_id,comment_approved,MD5(comment_content)' ),
			'digest_permalinks'        => hash_final( $permalinks ),
			'digest_roles'             => hash( 'sha256', (string) wp_json_encode( get_option( $wpdb->prefix . 'user_roles' ) ) ),
		);

		return array(
			'generated' => gmdate( 'c' ),
			'site'      => home_url(),
			'theme'     => wp_get_theme()->get( 'Name' ) . ' ' . wp_get_theme()->get( 'Version' ),
			'versions'  => array( 'wordpress' => get_bloginfo( 'version' ), 'php' => PHP_VERSION ),
			'plugins'   => array_values( (array) get_option( 'active_plugins', array() ) ),
			'content'   => $content,
			'smartmag'  => self::smartmag_usage(),
		);
	}

	/** What will look different once SmartMag and its plugins are off. */
	private static function smartmag_usage() {
		global $wpdb;

		$widgets = array();
		$rows    = $wpdb->get_col( "SELECT m.meta_value FROM $wpdb->postmeta m JOIN $wpdb->posts p ON p.ID=m.post_id WHERE m.meta_key='_elementor_data' AND p.post_type<>'revision'" );
		foreach ( $rows as $json ) {
			if ( preg_match_all( '/"widgetType":"((?:smartmag|ts|sphere)-[a-z0-9_-]+)"/', $json, $found ) ) {
				foreach ( $found[1] as $name ) {
					$widgets[ $name ] = ( $widgets[ $name ] ?? 0 ) + 1;
				}
			}
		}

		$shortcodes = array();
		foreach ( array_merge( Agrani_Legacy::WRAPPERS, Agrani_Legacy::BLOCKS ) as $tag ) {
			$count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $wpdb->posts WHERE post_status NOT IN ('auto-draft','inherit') AND post_content REGEXP %s", '\\[' . $tag . '[] ]' ) );
			if ( $count ) {
				$shortcodes[ '[' . $tag . ']' ] = $count;
			}
		}

		$sidebars = array();
		foreach ( (array) get_option( 'sidebars_widgets', array() ) as $sidebar => $ids ) {
			foreach ( is_array( $ids ) ? $ids : array() as $id ) {
				if ( preg_match( '/^(bunyad|smartmag|sphere)/', $id ) ) {
					$sidebars[ $sidebar ] = ( $sidebars[ $sidebar ] ?? 0 ) + 1;
				}
			}
		}

		return array(
			'elementor_blocks'      => $widgets,
			'posts_with_shortcodes' => $shortcodes,
			'sidebar_widgets'       => $sidebars,
			'custom_layouts'        => self::pairs( "SELECT post_status, COUNT(*) FROM $wpdb->posts WHERE post_type='spc-el-layouts' GROUP BY 1" ),
			'post_settings'         => self::pairs( "SELECT meta_key, COUNT(*) FROM $wpdb->postmeta WHERE meta_key LIKE '\_bunyad\_%' AND meta_value<>'' GROUP BY 1 ORDER BY 2 DESC LIMIT 40" ),
			'page_templates'        => self::pairs( "SELECT meta_value, COUNT(*) FROM $wpdb->postmeta WHERE meta_key='_wp_page_template' GROUP BY 1" ),
		);
	}

	/** @return string[] Differences in content between two snapshots. */
	public static function compare( array $before, array $after ) {
		$out = array();
		foreach ( $before as $key => $value ) {
			$now = $after[ $key ] ?? null;
			if ( is_array( $value ) ) {
				foreach ( array_unique( array_merge( array_keys( $value ), array_keys( (array) $now ) ) ) as $item ) {
					$a = (string) ( $value[ $item ] ?? '0' );
					$b = (string) ( $now[ $item ] ?? '0' );
					if ( $a !== $b ) {
						$out[] = "$key: $item was $a, now $b";
					}
				}
			} elseif ( (string) $value !== (string) $now ) {
				$out[] = 0 === strpos( $key, 'digest_' ) ? "$key: the underlying records have changed" : "$key was “{$value}”, now “{$now}”";
			}
		}
		return $out;
	}

	/**
	 * Prints a snapshot as JSON, or compares with an earlier one.
	 *
	 * ## OPTIONS
	 *
	 * [--compare=<file>]
	 * : Earlier snapshot to compare with.
	 */
	public static function cli( $args, $options ) {
		$now = self::build();
		if ( empty( $options['compare'] ) ) {
			WP_CLI::line( wp_json_encode( $now, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
			return;
		}
		$before = json_decode( (string) file_get_contents( $options['compare'] ), true ); // phpcs:ignore
		if ( ! isset( $before['content'] ) ) {
			WP_CLI::error( 'That file is not a snapshot.' );
		}
		$differences = self::compare( $before['content'], $now['content'] );
		foreach ( $differences as $line ) {
			WP_CLI::line( $line );
		}
		$differences ? WP_CLI::error( count( $differences ) . ' difference(s).' ) : WP_CLI::success( 'No content differences.' );
	}
}
