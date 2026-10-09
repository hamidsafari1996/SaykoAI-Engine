<?php
/**
 * Erase previously imported demo content.
 *
 * @package SaykoAI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SaykoAI_Starter_Content_Eraser {

	/**
	 * Delete all posts and pages, restore WordPress default content, and reset Customizer settings.
	 */
	public static function handle_reset_posts_pages() {
		if ( ! current_user_can( 'delete_posts' ) || ! current_user_can( 'delete_pages' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to delete content.', 'saykoai-companion' ) ) );
		}

		if ( ! current_user_can( 'edit_theme_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to reset Customizer settings.', 'saykoai-companion' ) ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified upstream in SaykoAI_Starter_Import::dispatch_ajax().
		$slug = isset( $_POST['slug'] ) ? sanitize_title( wp_unslash( $_POST['slug'] ) ) : '';

		self::reset_posts_and_pages_to_fresh_wordpress( get_current_user_id(), $slug );

		wp_send_json_success();
	}

	/**
	 * Delete all posts/pages, restore default WordPress content, and reset Customizer settings.
	 *
	 * @param int    $user_id Author for recreated content.
	 * @param string $slug    Optional demo slug; clears installed-demo flag when it matches.
	 * @return true
	 */
	public static function reset_posts_and_pages_to_fresh_wordpress( $user_id, $slug = '' ) {
		self::delete_all_posts_and_pages();
		self::create_fresh_wordpress_posts_and_pages( (int) $user_id );
		self::reset_reading_settings_for_fresh_install();
		self::reset_customizer_to_defaults();

		$slug = sanitize_title( $slug );

		if ( $slug && SaykoAI_Starter_Demo_Session::is_demo_installed( $slug ) ) {
			SaykoAI_Starter_Demo_Session::clear_current_demo();
		}

		return true;
	}

	/**
	 * Restore Customizer settings to their initial/default state.
	 *
	 * Theme mods (colors, layout, logo, menu locations, etc.) return to the
	 * values registered by the theme. Additional CSS, widgets, and the site
	 * icon are cleared. Site title and tagline are left unchanged.
	 *
	 * @return void
	 */
	public static function reset_customizer_to_defaults() {
		self::reset_widget_assignments();
		self::reset_additional_css();
		self::delete_theme_mods_options();
		update_option( 'site_icon', 0 );

		/**
		 * Fires after Companion has reset Customizer storage to defaults.
		 *
		 * Themes can hook here to clear extra option bags used by the Customizer.
		 */
		do_action( 'saykoai_companion_reset_customizer' );
	}

	/**
	 * Delete stored theme mods so Customizer values fall back to theme defaults.
	 *
	 * @return void
	 */
	private static function delete_theme_mods_options() {
		$stylesheet = (string) get_option( 'stylesheet' );
		$template   = (string) get_option( 'template' );

		$option_names = array();

		if ( $stylesheet ) {
			$option_names[] = 'theme_mods_' . $stylesheet;
		}

		if ( $template && $template !== $stylesheet ) {
			$option_names[] = 'theme_mods_' . $template;
		}

		$theme_name = get_option( 'current_theme' );

		if ( false === $theme_name && function_exists( 'wp_get_theme' ) ) {
			$theme_name = wp_get_theme()->get( 'Name' );
		}

		if ( $theme_name ) {
			$option_names[] = 'mods_' . $theme_name;
		}

		foreach ( array_unique( $option_names ) as $option_name ) {
			update_option( $option_name, array() );
			delete_option( $option_name );
			wp_cache_delete( $option_name, 'options' );
		}

		remove_theme_mods();
	}

	/**
	 * Clear Appearance → Customize → Additional CSS.
	 *
	 * @return void
	 */
	private static function reset_additional_css() {
		if ( ! function_exists( 'wp_update_custom_css_post' ) ) {
			return;
		}

		wp_update_custom_css_post( '' );
	}

	public static function handle_erase() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified upstream in SaykoAI_Starter_Import::dispatch_ajax().
		$scope = isset( $_POST['scope'] ) ? sanitize_text_field( wp_unslash( $_POST['scope'] ) ) : 'all';

		if ( ! in_array( $scope, array( 'all', 'content', 'widgets' ), true ) ) {
			$scope = 'all';
		}

		if ( 'content' === $scope || 'all' === $scope ) {
			self::erase_default_pages();
			self::reset_previous_posts();
			self::reset_previous_terms();
			self::reset_menus();
		}

		if ( 'widgets' === $scope || 'all' === $scope ) {
			self::reset_widgets_data();
		}

		wp_send_json_success();
	}

	private static function reset_previous_posts() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$post_ids = $wpdb->get_col(
			"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key='saykoai_starter_imported_post'"
		);

		foreach ( $post_ids as $post_id ) {
			wp_delete_post( (int) $post_id, true );
		}
	}

	private static function reset_previous_terms() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$term_ids = $wpdb->get_col(
			"SELECT term_id FROM {$wpdb->termmeta} WHERE meta_key='saykoai_starter_imported_term'"
		);

		foreach ( $term_ids as $term_id ) {
			if ( ! $term_id ) {
				continue;
			}

			$term = get_term( $term_id );

			if ( ! $term || is_wp_error( $term ) ) {
				continue;
			}

			wp_delete_term( $term_id, $term->taxonomy );
		}
	}

	private static function erase_default_pages() {
		$sample_page      = get_page_by_path( 'sample-page', OBJECT, 'page' );
		$hello_world_post = get_page_by_path( 'hello-world', OBJECT, 'post' );

		if ( $sample_page ) {
			wp_delete_post( $sample_page->ID, true );
		}

		if ( $hello_world_post ) {
			wp_delete_post( $hello_world_post->ID, true );
		}
	}

	private static function reset_menus() {
		$menus = get_terms(
			array(
				'taxonomy'   => 'nav_menu',
				'hide_empty' => false,
			)
		);

		foreach ( $menus as $single_menu ) {
			if ( isset( $single_menu->term_id ) ) {
				wp_delete_nav_menu( $single_menu->term_id );
			}
		}
	}

	/**
	 * Permanently delete every post and page (any status).
	 */
	private static function delete_all_posts_and_pages() {
		$post_types = array( 'post', 'page' );

		foreach ( $post_types as $post_type ) {
			$post_ids = get_posts(
				array(
					'post_type'        => $post_type,
					'post_status'      => 'any',
					'posts_per_page'   => -1,
					'fields'           => 'ids',
					// Bulk delete must not be altered by front-end query filters.
					'suppress_filters' => true, // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.SuppressFilters_suppress_filters
				)
			);

			foreach ( $post_ids as $post_id ) {
				wp_delete_post( (int) $post_id, true );
			}
		}

		$revision_ids = get_posts(
			array(
				'post_type'        => 'revision',
				'post_status'      => 'inherit',
				'posts_per_page'   => -1,
				'fields'           => 'ids',
				// Include all revisions regardless of third-party query filters.
				'suppress_filters' => true, // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.SuppressFilters_suppress_filters
			)
		);

		foreach ( $revision_ids as $revision_id ) {
			wp_delete_post( (int) $revision_id, true );
		}
	}

	/**
	 * Recreate default Hello World post and core pages from a fresh WordPress install.
	 *
	 * @param int $user_id Author user ID.
	 */
	private static function create_fresh_wordpress_posts_and_pages( $user_id ) {
		$user_id = (int) $user_id;

		if ( $user_id <= 0 ) {
			$user_id = 1;
		}

		$first_post_content = "<!-- wp:paragraph -->\n<p>"
			. __( 'Welcome to WordPress. This is your first post. Edit or delete it, then start writing!', 'saykoai-companion' )
			. "</p>\n<!-- /wp:paragraph -->";

		$hello_post_id = wp_insert_post(
			array(
				'post_title'     => __( 'Hello world!', 'saykoai-companion' ),
				'post_name'      => sanitize_title( _x( 'hello-world', 'Default post slug', 'default' ) ), // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch -- core string
				'post_content'   => $first_post_content,
				'post_status'    => 'publish',
				'post_type'      => 'post',
				'post_author'    => $user_id,
				'comment_status' => 'open',
			),
			true
		);

		if ( ! is_wp_error( $hello_post_id ) && $hello_post_id ) {
			wp_insert_comment(
				array(
					'comment_post_ID'      => $hello_post_id,
					'comment_author'       => __( 'A WordPress Commenter', 'saykoai-companion' ),
					'comment_author_email' => 'wapuu@wordpress.example',
					'comment_author_url'   => esc_url( __( 'https://wordpress.org/', 'saykoai-companion' ) ),
					'comment_content'      => sprintf(
						/* translators: %s: Gravatar URL. */
						__(
							'Hi, this is a comment.
To get started with moderating, editing, and deleting comments, please visit the Comments screen in the dashboard.
Commenter avatars come from <a href="%s">Gravatar</a>.',
							'saykoai-companion'
						),
						esc_url( __( 'https://gravatar.com/', 'saykoai-companion' ) )
					),
					'comment_type'         => 'comment',
					'comment_approved'     => 1,
				)
			);
		}

		$first_page = "<!-- wp:paragraph -->\n<p>";
		$first_page .= __( "This is an example page. It's different from a blog post because it will stay in one place and will show up in your site navigation (in most themes). Most people start with an About page that introduces them to potential site visitors. It might say something like this:", 'saykoai-companion' );
		$first_page .= "</p>\n<!-- /wp:paragraph -->\n\n";
		$first_page .= "<!-- wp:quote -->\n<blockquote class=\"wp-block-quote\">\n<!-- wp:paragraph -->\n<p>";
		$first_page .= __( "Hi there! I'm a bike messenger by day, aspiring actor by night, and this is my website. I live in Los Angeles, have a great dog named Jack, and I like pi&#241;a coladas. (And gettin' caught in the rain.)", 'saykoai-companion' );
		$first_page .= "</p>\n<!-- /wp:paragraph -->\n</blockquote>\n<!-- /wp:quote -->\n\n";
		$first_page .= "<!-- wp:paragraph -->\n<p>";
		$first_page .= __( '...or something like this:', 'saykoai-companion' );
		$first_page .= "</p>\n<!-- /wp:paragraph -->\n\n";
		$first_page .= "<!-- wp:quote -->\n<blockquote class=\"wp-block-quote\">\n<!-- wp:paragraph -->\n<p>";
		$first_page .= __( 'The XYZ Doohickey Company was founded in 1971, and has been providing quality doohickeys to the public ever since. Located in Gotham City, XYZ employs over 2,000 people and does all kinds of awesome things for the Gotham community.', 'saykoai-companion' );
		$first_page .= "</p>\n<!-- /wp:paragraph -->\n</blockquote>\n<!-- /wp:quote -->\n\n";
		$first_page .= "<!-- wp:paragraph -->\n<p>";
		$first_page .= sprintf(
			/* translators: %s: Site admin URL. */
			__( 'As a new WordPress user, you should go to <a href="%s">your dashboard</a> to delete this page and create new pages for your content. Have fun!', 'saykoai-companion' ),
			admin_url()
		);
		$first_page .= "</p>\n<!-- /wp:paragraph -->";

		$sample_page_id = wp_insert_post(
			array(
				'post_title'     => __( 'Sample Page', 'saykoai-companion' ),
				'post_name'      => __( 'sample-page', 'saykoai-companion' ),
				'post_content'   => $first_page,
				'post_status'    => 'publish',
				'post_type'      => 'page',
				'post_author'    => $user_id,
				'comment_status' => 'closed',
			),
			true
		);

		if ( ! is_wp_error( $sample_page_id ) && $sample_page_id ) {
			update_post_meta( $sample_page_id, '_wp_page_template', 'default' );
		}

		if ( ! class_exists( 'WP_Privacy_Policy_Content' ) ) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-privacy-policy-content.php';
		}

		$privacy_policy_content = WP_Privacy_Policy_Content::get_default_content();

		if ( $privacy_policy_content ) {
			delete_option( 'wp_page_for_privacy_policy' );

			$privacy_page_id = wp_insert_post(
				array(
					'post_title'     => __( 'Privacy Policy', 'saykoai-companion' ),
					'post_name'      => __( 'privacy-policy', 'saykoai-companion' ),
					'post_content'   => $privacy_policy_content,
					'post_status'    => 'draft',
					'post_type'      => 'page',
					'post_author'    => $user_id,
					'comment_status' => 'closed',
				),
				true
			);

			if ( ! is_wp_error( $privacy_page_id ) && $privacy_page_id ) {
				update_post_meta( $privacy_page_id, '_wp_page_template', 'default' );
				update_option( 'wp_page_for_privacy_policy', $privacy_page_id );
			}
		}
	}

	/**
	 * Reset front-page reading options like a new WordPress install.
	 */
	private static function reset_reading_settings_for_fresh_install() {
		update_option( 'show_on_front', 'posts' );
		update_option( 'page_on_front', 0 );
		update_option( 'page_for_posts', 0 );
	}

	/**
	 * Move active widgets out of sidebars without touching theme mods.
	 *
	 * @return void
	 */
	private static function reset_widget_assignments() {
		$sidebars_widgets = get_option( 'sidebars_widgets', array() );

		if ( ! isset( $sidebars_widgets['wp_inactive_widgets'] ) ) {
			$sidebars_widgets['wp_inactive_widgets'] = array();
		}

		foreach ( $sidebars_widgets as $sidebar_id => $widgets ) {
			if ( ! $widgets || 'wp_inactive_widgets' === $sidebar_id || 'array_version' === $sidebar_id ) {
				continue;
			}

			foreach ( $widgets as $widget_id ) {
				$sidebars_widgets['wp_inactive_widgets'][] = $widget_id;
			}

			$sidebars_widgets[ $sidebar_id ] = array();
		}

		update_option( 'sidebars_widgets', $sidebars_widgets );
	}

	private static function reset_widgets_data() {
		self::reset_widget_assignments();

		$sidebars_widgets = get_option( 'sidebars_widgets', array() );
		unset( $sidebars_widgets['array_version'] );
		set_theme_mod(
			'sidebars_widgets',
			array(
				'time' => time(),
				'data' => $sidebars_widgets,
			)
		);
	}
}