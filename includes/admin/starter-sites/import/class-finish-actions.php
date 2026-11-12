<?php
/**
 * Final demo import actions.
 *
 * @package SaykoAI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SaykoAI_Starter_Finish_Actions {

	public static function handle_import() {
		$demo = SaykoAI_Starter_Demo_Session::get_installing_demo();

		if ( ! empty( $demo['demo']['pages_ids_options'] ) ) {
			self::apply_pages_ids_options( $demo['demo'] );
		}

		self::replace_urls( $demo );
		self::patch_attachment_ids_in_mods();
		self::apply_site_identity( $demo['demo'] );
		self::patch_nav_menu_locations();
		self::cleanup_duplicate_menu_items();

		global $wp_rewrite;
		$wp_rewrite->flush_rules();

		SaykoAI_Starter_Demo_Session::clear_installing_demo();

		wp_send_json_success( array( 'home_url' => home_url( '/' ) ) );
	}

	private static function replace_urls( $demo ) {
		$source_url = isset( $demo['site_url'] ) ? $demo['site_url'] : '';

		if ( empty( $source_url ) && ! empty( $demo['demo']['site_url'] ) ) {
			$source_url = $demo['demo']['site_url'];
		}

		if ( empty( $source_url ) ) {
			return;
		}

		$from = untrailingslashit( trim( $source_url ) );
		$to   = untrailingslashit( get_site_url() );

		global $wpdb;

		$from_menu = trailingslashit( $source_url );
		$to_menu   = trailingslashit( get_site_url() );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->postmeta}
				SET meta_value = REPLACE(meta_value, %s, %s)
				WHERE meta_key = %s
				AND meta_value LIKE %s",
				$from_menu,
				$to_menu,
				'_menu_item_url',
				'%' . $wpdb->esc_like( $from_menu ) . '%'
			)
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->posts} SET post_content = REPLACE(post_content, %s, %s)",
				$from,
				$to
			)
		);

		$wp_uploads = wp_upload_dir();

		if ( ! empty( $wp_uploads['baseurl'] ) ) {
			$from_uploads = $from . '/wp-content/uploads';
			$to_uploads   = $wp_uploads['baseurl'];

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->query(
				$wpdb->prepare(
					"UPDATE {$wpdb->posts} SET post_content = REPLACE(post_content, %s, %s)",
					$from_uploads,
					$to_uploads
				)
			);
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->postmeta} SET meta_value = REPLACE(meta_value, %s, %s) WHERE meta_value LIKE %s",
				$from,
				$to,
				'%' . $wpdb->esc_like( $from ) . '%'
			)
		);

		if ( ! empty( $wp_uploads['baseurl'] ) ) {
			$from_uploads = $from . '/wp-content/uploads';
			$to_uploads   = $wp_uploads['baseurl'];

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->query(
				$wpdb->prepare(
					"UPDATE {$wpdb->postmeta} SET meta_value = REPLACE(meta_value, %s, %s) WHERE meta_value LIKE %s",
					$from_uploads,
					$to_uploads,
					'%' . $wpdb->esc_like( $from_uploads ) . '%'
				)
			);
		}

		$from_escaped = str_replace( '/', '\\/', $from );
		$to_escaped   = str_replace( '/', '\\/', $to );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->posts} SET post_content = REPLACE(post_content, %s, %s) WHERE post_content LIKE %s",
				$from_escaped,
				$to_escaped,
				'%' . $wpdb->esc_like( $from_escaped ) . '%'
			)
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->postmeta} SET meta_value = REPLACE(meta_value, %s, %s) WHERE meta_value LIKE %s",
				$from_escaped,
				$to_escaped,
				'%' . $wpdb->esc_like( $from_escaped ) . '%'
			)
		);
	}

	private static function patch_attachment_ids_in_mods() {
		$processed_posts = self::get_processed_posts();

		if ( empty( $processed_posts ) ) {
			return;
		}

		$all_mods = get_theme_mods();

		if ( ! is_array( $all_mods ) ) {
			return;
		}

		foreach ( $all_mods as $key => $val ) {
			if ( 'custom_logo' === $key ) {
				continue;
			}

			$new_val = self::patch_attachment_ids_in_value( $val, $processed_posts );

			if ( $new_val !== $val ) {
				set_theme_mod( $key, $new_val );
			}
		}
	}

	/**
	 * Resolve homepage pages from titles stored in the demo payload.
	 *
	 * @param array<string, mixed> $decoded Demo payload.
	 */
	private static function apply_pages_ids_options( $decoded ) {
		if ( empty( $decoded['pages_ids_options'] ) || ! is_array( $decoded['pages_ids_options'] ) ) {
			return;
		}

		$pages_ids = $decoded['pages_ids_options'];

		if ( ! empty( $pages_ids['page_on_front'] ) ) {
			$page_id = self::resolve_page_id_by_title( $pages_ids['page_on_front'] );
			if ( $page_id > 0 ) {
				update_option( 'show_on_front', 'page' );
				update_option( 'page_on_front', $page_id );
			}
		}

		if ( ! empty( $pages_ids['page_for_posts'] ) ) {
			$page_id = self::resolve_page_id_by_title( $pages_ids['page_for_posts'] );
			if ( $page_id > 0 ) {
				update_option( 'page_for_posts', $page_id );
			}
		}
	}

	/**
	 * Resolve a published page ID from its title.
	 *
	 * @param string $title Page title.
	 * @return int
	 */
	private static function resolve_page_id_by_title( $title ) {
		$title = trim( (string) $title );
		if ( '' === $title ) {
			return 0;
		}

		if ( function_exists( 'saykoai_resolve_page_id_by_title' ) ) {
			return (int) saykoai_resolve_page_id_by_title( $title );
		}

		$query = new WP_Query(
			array(
				'post_type'              => 'page',
				'title'                  => $title,
				'post_status'            => 'any',
				'posts_per_page'         => 1,
				'no_found_rows'          => true,
				'ignore_sticky_posts'    => true,
				'update_post_term_cache' => false,
				'update_post_meta_cache' => false,
				'orderby'                => 'post_date ID',
				'order'                  => 'ASC',
			)
		);

		if ( ! empty( $query->posts ) ) {
			return (int) $query->posts[0]->ID;
		}

		return 0;
	}

	/**
	 * Remap site identity attachment IDs after demo content import.
	 *
	 * @param array<string, mixed> $demo_content Demo payload.
	 */
	private static function apply_site_identity( $demo_content ) {
		$processed_posts = self::get_processed_posts();
		$options_payload = isset( $demo_content['options'] ) && is_array( $demo_content['options'] )
			? $demo_content['options']
			: array();

		if ( isset( $options_payload['blogname'] ) ) {
			update_option( 'blogname', sanitize_text_field( $options_payload['blogname'] ) );
		}

		if ( isset( $options_payload['blogdescription'] ) ) {
			update_option( 'blogdescription', sanitize_text_field( $options_payload['blogdescription'] ) );
		}

		if ( isset( $options_payload['site_icon'] ) ) {
			$icon_id = absint( $options_payload['site_icon'] );
			$mapped  = self::get_remapped_post_id( $icon_id, $processed_posts );
			if ( $mapped ) {
				$icon_id = $mapped;
			}
			if ( 0 === $icon_id || false !== get_post_status( $icon_id ) ) {
				update_option( 'site_icon', $icon_id );
			}
		}

		$logo_id = absint( get_theme_mod( 'custom_logo', 0 ) );
		if ( isset( $options_payload['custom_logo'] ) ) {
			$logo_id = absint( $options_payload['custom_logo'] );
		}
		$mapped_logo = self::get_remapped_post_id( $logo_id, $processed_posts );
		if ( $mapped_logo ) {
			set_theme_mod( 'custom_logo', $mapped_logo );
		}
	}

	private static function get_processed_posts() {
		$last_import = get_option( SaykoAI_Starter_Demo_Session::OPTION_LAST, array() );

		if ( empty( $last_import['processed_posts'] ) || ! is_array( $last_import['processed_posts'] ) ) {
			return array();
		}

		return $last_import['processed_posts'];
	}

	private static function patch_attachment_ids_in_value( $value, $processed_posts ) {
		if ( is_array( $value ) ) {
			if ( isset( $value['attachment_id'] ) && is_numeric( $value['attachment_id'] ) ) {
				$mapped = self::get_remapped_post_id( (int) $value['attachment_id'], $processed_posts );
				if ( $mapped ) {
					$value['attachment_id'] = $mapped;
				}
				return $value;
			}

			foreach ( $value as $k => $v ) {
				$value[ $k ] = self::patch_attachment_ids_in_value( $v, $processed_posts );
			}

			return $value;
		}

		if ( is_numeric( $value ) ) {
			$mapped = self::get_remapped_post_id( (int) $value, $processed_posts );
			return $mapped ? $mapped : $value;
		}

		return $value;
	}

	private static function get_remapped_post_id( $old_id, $processed_posts ) {
		if ( ! $old_id ) {
			return 0;
		}

		if ( isset( $processed_posts[ $old_id ] ) ) {
			return (int) $processed_posts[ $old_id ];
		}

		if ( isset( $processed_posts[ (string) $old_id ] ) ) {
			return (int) $processed_posts[ (string) $old_id ];
		}

		return 0;
	}

	private static function patch_nav_menu_locations() {
		$last_import = get_option( SaykoAI_Starter_Demo_Session::OPTION_LAST, array() );

		if ( empty( $last_import['processed_terms'] ) ) {
			return;
		}

		$processed_terms        = $last_import['processed_terms'];
		$old_nav_menu_locations = get_theme_mod( 'nav_menu_locations', array() );
		$should_update          = false;

		foreach ( $old_nav_menu_locations as $location => $menu_id ) {
			if ( isset( $processed_terms[ $menu_id ] ) ) {
				$should_update                       = true;
				$old_nav_menu_locations[ $location ] = $processed_terms[ $menu_id ];
			}
		}

		if ( $should_update ) {
			set_theme_mod( 'nav_menu_locations', $old_nav_menu_locations );
		}
	}

	private static function cleanup_duplicate_menu_items() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$duplicates = $wpdb->get_results(
			"SELECT meta_value as original_id, GROUP_CONCAT(post_id ORDER BY post_id) as post_ids
			FROM {$wpdb->postmeta}
			WHERE meta_key = 'saykoai_starter_original_post_id'
			GROUP BY meta_value
			HAVING COUNT(*) > 1"
		);

		if ( empty( $duplicates ) ) {
			return;
		}

		foreach ( $duplicates as $duplicate ) {
			$post_ids = explode( ',', $duplicate->post_ids );
			array_shift( $post_ids );

			foreach ( $post_ids as $post_id ) {
				wp_delete_post( (int) $post_id, true );
			}
		}
	}
}
