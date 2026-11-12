<?php
/**
 * Gutenberg layout rendering for the SaykoAI theme.
 *
 * @package SaykoAI_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether a post is a usable layout of the given driver type.
 *
 * @param WP_Post $post               Layout post.
 * @param string  $driver_type        Template driver meta value.
 * @param array   $legacy_post_types  Legacy CPT names still accepted.
 * @return bool
 */
function saykoai_companion_is_layout_post( $post, $driver_type, $legacy_post_types = array() ) {
	if ( ! $post instanceof WP_Post ) {
		return false;
	}

	if ( in_array( $post->post_type, $legacy_post_types, true ) ) {
		return true;
	}

	if ( 'saykoai_template' !== $post->post_type ) {
		return false;
	}

	return get_post_meta( $post->ID, 'saykoai_template_driver_type', true ) === $driver_type;
}

/**
 * Whether the current user may view a layout post.
 *
 * @param WP_Post $post Layout post.
 * @return bool
 */
function saykoai_companion_can_view_layout_post( $post ) {
	if ( ! $post instanceof WP_Post ) {
		return false;
	}

	return ( 'publish' === $post->post_status ) || current_user_can( 'edit_post', $post->ID );
}

/**
 * Resolve a stored theme_mod ID to a valid layout post ID.
 *
 * @param string $theme_mod_key      Theme mod key.
 * @param string $driver_type        Template driver meta value.
 * @param array  $legacy_post_types  Legacy CPT names still accepted.
 * @return int
 */
function saykoai_companion_resolve_layout_id( $theme_mod_key, $driver_type, $legacy_post_types = array() ) {
	$id = absint( get_theme_mod( $theme_mod_key, 0 ) );
	if ( $id <= 0 ) {
		return 0;
	}

	$post = get_post( $id );
	if ( ! $post || ! saykoai_companion_is_layout_post( $post, $driver_type, $legacy_post_types ) ) {
		return 0;
	}

	if ( ! saykoai_companion_can_view_layout_post( $post ) ) {
		return 0;
	}

	return $id;
}

/**
 * Template posts for a driver type, filtered in PHP (Customizer dropdowns).
 *
 * @param string $driver_type Template driver meta value.
 * @return WP_Post[]
 */
function saykoai_companion_get_templates_by_driver( $driver_type ) {
	$driver_type = is_string( $driver_type ) ? $driver_type : '';
	$posts       = get_posts(
		array(
			'post_type'      => 'saykoai_template',
			'posts_per_page' => -1,
			'post_status'    => array( 'publish', 'draft' ),
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);

	if ( empty( $posts ) || is_wp_error( $posts ) ) {
		return array();
	}

	update_meta_cache( 'post', wp_list_pluck( $posts, 'ID' ) );

	$matched = array();
	foreach ( $posts as $post ) {
		if ( ! $post instanceof WP_Post ) {
			continue;
		}
		if ( get_post_meta( $post->ID, 'saykoai_template_driver_type', true ) === $driver_type ) {
			$matched[] = $post;
		}
	}

	return $matched;
}

/**
 * Label for a template select choice.
 *
 * @param WP_Post $post Template post.
 * @return string
 */
function saykoai_companion_template_choice_label( $post ) {
	if ( ! $post instanceof WP_Post ) {
		return '';
	}

	return $post->post_title . ( 'publish' === $post->post_status ? '' : ' (' . ucfirst( $post->post_status ) . ')' );
}

/**
 * Render Gutenberg blocks from a layout post.
 *
 * @param int $post_id Layout post ID.
 * @return string
 */
function saykoai_companion_get_layout_blocks( $post_id ) {
	$post = get_post( (int) $post_id );
	if ( ! $post || '' === trim( (string) $post->post_content ) ) {
		return '';
	}

	return do_blocks( $post->post_content );
}

/**
 * Active header layout ID, including the LLM single-chat override.
 *
 * @return int
 */
function saykoai_companion_get_active_header_layout_id() {
	if ( function_exists( 'saykoai_is_single_chat_page' ) && saykoai_is_single_chat_page() ) {
		$chat_header_id = saykoai_companion_resolve_layout_id( 'llm_single_chat_header', 'header', array( 'sayko_header' ) );
		if ( $chat_header_id > 0 ) {
			return $chat_header_id;
		}
	}

	return saykoai_companion_resolve_layout_id( 'saykoai_active_header_layout', 'header', array( 'sayko_header' ) );
}

/**
 * Active footer layout ID, including the LLM single-chat override.
 *
 * @return int
 */
function saykoai_companion_get_active_footer_layout_id() {
	if ( function_exists( 'saykoai_is_single_chat_page' ) && saykoai_is_single_chat_page() ) {
		$chat_footer_id = saykoai_companion_resolve_layout_id( 'llm_single_chat_footer', 'footer', array( 'sayko_footer' ) );
		if ( $chat_footer_id > 0 ) {
			return $chat_footer_id;
		}
	}

	return saykoai_companion_resolve_layout_id( 'saykoai_active_footer_layout', 'footer', array( 'sayko_footer' ) );
}

/**
 * Filter: expose the active header layout ID to the theme.
 *
 * @param int $layout_id Layout ID.
 * @return int
 */
function saykoai_companion_filter_active_header_layout_id( $layout_id ) {
	$id = saykoai_companion_get_active_header_layout_id();
	return $id > 0 ? $id : (int) $layout_id;
}
add_filter( 'saykoai_active_header_layout_id', 'saykoai_companion_filter_active_header_layout_id' );

/**
 * Filter: expose the active footer layout ID to the theme.
 *
 * @param int $layout_id Layout ID.
 * @return int
 */
function saykoai_companion_filter_active_footer_layout_id( $layout_id ) {
	$id = saykoai_companion_get_active_footer_layout_id();
	return $id > 0 ? $id : (int) $layout_id;
}
add_filter( 'saykoai_active_footer_layout_id', 'saykoai_companion_filter_active_footer_layout_id' );

/**
 * Filter: whether a builder sidebar layout is selected.
 *
 * @param bool $has Whether a builder sidebar is active.
 * @return bool
 */
function saykoai_companion_filter_has_builder_sidebar( $has ) {
	if ( $has ) {
		return true;
	}

	return saykoai_companion_resolve_layout_id( 'saykoai_active_sidebar_layout', 'sidebar', array( 'sayko_sidebar' ) ) > 0;
}
add_filter( 'saykoai_has_builder_sidebar', 'saykoai_companion_filter_has_builder_sidebar' );

/**
 * Render a Gutenberg header when a layout is selected.
 *
 * @param bool $rendered Whether another callback already rendered the header.
 * @return bool
 */
function saykoai_companion_render_custom_header( $rendered ) {
	if ( $rendered ) {
		return $rendered;
	}

	$id = saykoai_companion_get_active_header_layout_id();
	if ( $id <= 0 ) {
		return false;
	}

	$effect = get_theme_mod( 'header_effects', 'default' );
	$sticky = get_theme_mod( 'header_sticky_enabled', false );

	echo '<header id="sa-masthead" class="site-header sa-site-header" data-effect="' . esc_attr( $effect ) . '"' . ( $sticky ? ' data-sticky="true"' : '' ) . '><div class="sa-container">';
	echo saykoai_companion_get_layout_blocks( $id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Trusted Gutenberg layout content.
	echo '</div></header>';

	return true;
}
add_filter( 'saykoai_render_custom_header', 'saykoai_companion_render_custom_header' );

/**
 * Render a Gutenberg footer when a layout is selected.
 *
 * @param bool $rendered Whether another callback already rendered the footer.
 * @return bool
 */
function saykoai_companion_render_custom_footer( $rendered ) {
	if ( $rendered ) {
		return $rendered;
	}

	$id = saykoai_companion_get_active_footer_layout_id();
	if ( $id <= 0 ) {
		return false;
	}

	echo '<footer id="sa-colophon" class="site-footer sa-site-footer"><div class="sa-container">';
	echo saykoai_companion_get_layout_blocks( $id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Trusted Gutenberg layout content.
	echo '</div></footer>';

	return true;
}
add_filter( 'saykoai_render_custom_footer', 'saykoai_companion_render_custom_footer' );

/**
 * Render a Gutenberg sidebar when a layout is selected.
 *
 * @param bool $rendered Whether another callback already rendered the sidebar.
 * @return bool
 */
function saykoai_companion_render_custom_sidebar( $rendered ) {
	if ( $rendered ) {
		return $rendered;
	}

	$id = saykoai_companion_resolve_layout_id( 'saykoai_active_sidebar_layout', 'sidebar', array( 'sayko_sidebar' ) );
	if ( $id <= 0 ) {
		return false;
	}

	$is_single = is_single();
	$is_page   = is_page();

	if ( $is_single ) {
		if ( function_exists( 'saykoai_single_post_has_sidebar' ) && ! saykoai_single_post_has_sidebar() ) {
			return false;
		}
		$layout      = function_exists( 'saykoai_get_single_post_layout' ) ? saykoai_get_single_post_layout() : 'right-sidebar';
		$scope_class = 'single-post-sidebar';
	} elseif ( $is_page ) {
		if ( function_exists( 'saykoai_pages_has_sidebar' ) && ! saykoai_pages_has_sidebar() ) {
			return false;
		}
		$layout      = function_exists( 'saykoai_get_pages_layout' ) ? saykoai_get_pages_layout() : 'right-sidebar';
		$scope_class = 'page-sidebar';
	} else {
		return false;
	}

	$attrs = function_exists( 'saykoai_get_sidebar_wrapper_attributes' )
		? saykoai_get_sidebar_wrapper_attributes( $scope_class, $layout )
		: array(
			'class'           => 'widget-area ' . $scope_class,
			'layout'          => $layout,
			'mobile_position' => 'top',
		);

	echo '<aside id="sidebar" class="' . esc_attr( $attrs['class'] ) . '" data-position="' . esc_attr( $attrs['layout'] ) . '" data-mobile-position="' . esc_attr( $attrs['mobile_position'] ) . '">';
	echo saykoai_companion_get_layout_blocks( $id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Trusted Gutenberg layout content.
	echo '</aside>';

	return true;
}
add_filter( 'saykoai_render_custom_sidebar', 'saykoai_companion_render_custom_sidebar' );

/**
 * Render a Gutenberg 404 layout when selected.
 *
 * @param bool $rendered Whether another callback already rendered the 404 page.
 * @return bool
 */
function saykoai_companion_render_custom_404( $rendered ) {
	if ( $rendered ) {
		return $rendered;
	}

	$id = saykoai_companion_resolve_layout_id( 'error_404_template_id', 'layout', array( 'sayko_template' ) );
	if ( $id <= 0 ) {
		return false;
	}

	$content = saykoai_companion_get_layout_blocks( $id );
	if ( '' === $content ) {
		return false;
	}

	echo '<div class="sa-container">' . $content . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Trusted Gutenberg layout content.

	return true;
}
add_filter( 'saykoai_render_custom_404', 'saykoai_companion_render_custom_404' );

/**
 * Render a Gutenberg single post layout when selected.
 *
 * @param bool $rendered Whether another callback already rendered the post.
 * @return bool
 */
function saykoai_companion_render_custom_single_post( $rendered ) {
	if ( $rendered || ! is_single() ) {
		return $rendered;
	}

	$id = saykoai_companion_resolve_layout_id( 'saykoai_active_single_post_layout', 'single_post', array( 'sayko_single_post' ) );
	if ( $id <= 0 ) {
		return false;
	}

	$layout_classes = function_exists( 'saykoai_get_single_post_classes' ) ? saykoai_get_single_post_classes() : array();
	$show_title     = function_exists( 'saykoai_single_post_show_title' ) ? saykoai_single_post_show_title() : true;
	$content        = saykoai_companion_get_layout_blocks( $id );

	echo '<div class="' . esc_attr( implode( ' ', $layout_classes ) ) . '">';
	echo '<div class="is-layout-constrained">';

	if ( '' !== $content ) {
		echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Trusted Gutenberg layout content.
	} else {
		echo '<article id="post-' . esc_attr( (string) get_the_ID() ) . '" class="' . esc_attr( implode( ' ', get_post_class() ) ) . '">';
		if ( $show_title ) {
			echo '<header class="entry-header">';
			the_title( '<h1 class="entry-title">', '</h1>' );
			echo '</header>';
		}
		if ( function_exists( 'saykoai_render_single_post_excerpt' ) ) {
			saykoai_render_single_post_excerpt();
		}
		echo '<div class="entry-content is-layout-constrained">';
		the_content();
		wp_link_pages(
			array(
				'before' => '<div class="page-links">' . esc_html__( 'Pages:', 'saykoai-companion' ),
				'after'  => '</div>',
			)
		);
		echo '</div>';
		echo '</article>';
	}

	echo '</div>';
	echo '</div>';

	return true;
}
add_filter( 'saykoai_render_custom_single_post', 'saykoai_companion_render_custom_single_post' );

/**
 * Render a Gutenberg archive layout when selected.
 *
 * @param bool $rendered   Whether another callback already rendered the archive.
 * @param bool $show_title Whether to output the archive title.
 * @return bool
 */
function saykoai_companion_render_custom_archive_layout( $rendered, $show_title = true ) {
	if ( $rendered ) {
		return $rendered;
	}

	$template_id = function_exists( 'saykoai_get_archive_gutenberg_layout_post_id' )
		? saykoai_get_archive_gutenberg_layout_post_id()
		: 0;

	if ( ! $template_id ) {
		return false;
	}

	$post = get_post( $template_id );
	if ( ! $post || ! saykoai_companion_is_layout_post( $post, 'layout', array( 'sayko_template' ) ) ) {
		return false;
	}

	if ( ! saykoai_companion_can_view_layout_post( $post ) ) {
		return false;
	}

	$content = $post->post_content;
	if ( '' === trim( (string) $content ) ) {
		return false;
	}

	if ( $show_title ) {
		if ( is_author() ) {
			echo '<h1 class="page-title author-title">' . esc_html( get_the_author() ) . '</h1>';
			$desc = get_the_author_meta( 'description' );
			if ( $desc ) {
				echo '<p class="archive-description author-description">' . esc_html( $desc ) . '</p>';
			}
		} elseif ( is_search() ) {
			echo '<h1 class="page-title search-title">' . esc_html( get_search_query() ) . '</h1>';
		} elseif ( is_home() ) {
			if ( function_exists( 'saykoai_render_blog_archive_header' ) ) {
				saykoai_render_blog_archive_header();
			}
		} elseif ( is_category() ) {
			echo '<h1 class="page-title category-title">' . esc_html( single_cat_title( '', false ) ) . '</h1>';
		} else {
			the_archive_title( '<h1 class="page-title category-title">', '</h1>' );
		}
		if ( ! is_home() ) {
			the_archive_description( '<p class="archive-description">', '</p>' );
		}
	}

	$html = do_blocks( $content );

	echo '<div class="saykoai-archive-gutenberg-entry entry-content">';
	echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Trusted Gutenberg layout content.
	echo '</div>';

	return true;
}
add_filter( 'saykoai_render_custom_archive_layout', 'saykoai_companion_render_custom_archive_layout', 10, 2 );

/**
 * Keep theme single.php when a builder single-post layout is active.
 *
 * @param string $template Template path.
 * @return string
 */
function saykoai_companion_template_include( $template ) {
	if ( ! is_singular( 'post' ) ) {
		return $template;
	}

	$id = saykoai_companion_resolve_layout_id( 'saykoai_active_single_post_layout', 'single_post', array( 'sayko_single_post' ) );
	if ( $id <= 0 ) {
		return $template;
	}

	$our_single = get_theme_file_path( '/single.php' );
	if ( file_exists( $our_single ) ) {
		return $our_single;
	}

	return $template;
}
add_filter( 'template_include', 'saykoai_companion_template_include', 9999 );

/**
 * Scan builder layouts for block fonts.
 *
 * @param array $contents Block contents to scan.
 * @return array
 */
function saykoai_companion_font_scan_layout_contents( $contents ) {
	$ids = array(
		saykoai_companion_get_active_header_layout_id(),
		saykoai_companion_get_active_footer_layout_id(),
		saykoai_companion_resolve_layout_id( 'saykoai_active_sidebar_layout', 'sidebar', array( 'sayko_sidebar' ) ),
		saykoai_companion_resolve_layout_id( 'saykoai_active_single_post_layout', 'single_post', array( 'sayko_single_post' ) ),
		saykoai_companion_resolve_layout_id( 'error_404_template_id', 'layout', array( 'sayko_template' ) ),
	);

	if ( function_exists( 'saykoai_get_archive_gutenberg_layout_post_id' ) ) {
		$ids[] = saykoai_get_archive_gutenberg_layout_post_id();
	}

	foreach ( $ids as $id ) {
		if ( $id <= 0 ) {
			continue;
		}
		$post = get_post( (int) $id );
		if ( $post && ! empty( $post->post_content ) && has_blocks( $post->post_content ) ) {
			$contents[] = $post->post_content;
		}
	}

	return $contents;
}
add_filter( 'saykoai_font_scan_layout_contents', 'saykoai_companion_font_scan_layout_contents' );

/**
 * Enqueue the theme Template Settings editor sidebar on template CPT screens.
 *
 * @return void
 */
function saykoai_companion_enqueue_template_editor() {
	if ( 'saykoai' !== get_template() ) {
		return;
	}

	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || ! $screen->is_block_editor() || 'saykoai_template' !== $screen->post_type ) {
		return;
	}

	if ( wp_script_is( 'saykoai-template-settings-sidebar', 'enqueued' ) ) {
		return;
	}

	$script_path = get_parent_theme_file_path( '/inc/build/js/editor-template-settings.js' );
	$style_path  = get_parent_theme_file_path( '/inc/build/css/editor-template-settings-styles.css' );
	if ( ! file_exists( $script_path ) ) {
		return;
	}

	wp_enqueue_style(
		'saykoai-template-settings-sidebar-styles',
		get_parent_theme_file_uri( '/inc/build/css/editor-template-settings-styles.css' ),
		array(),
		file_exists( $style_path ) ? filemtime( $style_path ) : wp_get_theme()->get( 'Version' )
	);

	wp_enqueue_script(
		'saykoai-template-settings-sidebar',
		get_parent_theme_file_uri( '/inc/build/js/editor-template-settings.js' ),
		array( 'wp-plugins', 'wp-edit-post', 'wp-element', 'wp-components', 'wp-data', 'wp-i18n', 'wp-editor' ),
		filemtime( $script_path ),
		true
	);
}
add_action( 'enqueue_block_editor_assets', 'saykoai_companion_enqueue_template_editor' );
