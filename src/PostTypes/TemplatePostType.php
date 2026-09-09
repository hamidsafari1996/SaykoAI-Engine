<?php

namespace SaykoAI\Companion\PostTypes;

/**
 * Template Post Type
 * 
 * Registers and manages the template custom post type
 */
class TemplatePostType
{
    /**
     * Post type slug
     */
    const POST_TYPE = 'saykoai_template';

    /**
     * Register the post type
     *
     * @return void
     */
    public function register(): void
    {
        $show_ui = saykoai_companion_is_theme_installed();

        register_post_type(
            self::POST_TYPE,
            [
                'labels' => [
                    'name' => __('Templates', 'saykoai-companion'),
                    'singular_name' => __('Template', 'saykoai-companion'),
                    'add_new' => __('Add New', 'saykoai-companion'),
                    'add_new_item' => __('Add New Template', 'saykoai-companion'),
                    'edit_item' => __('Edit Template', 'saykoai-companion'),
                    'new_item' => __('New Template', 'saykoai-companion'),
                    'view_item' => __('View Template', 'saykoai-companion'),
                    'search_items' => __('Search Templates', 'saykoai-companion'),
                    'not_found' => __('No templates found', 'saykoai-companion'),
                    'not_found_in_trash' => __('No templates found in trash', 'saykoai-companion'),
                ],
                'public' => false,
                'show_ui' => $show_ui,
                'show_in_menu' => $show_ui ? 'saykoai-dashboard' : false,
                'menu_icon' => 'dashicons-layout',
                'supports' => ['title', 'editor'],
                'has_archive' => false,
                'rewrite' => false,
                'show_in_rest' => true,
            ]
        );
    }
}
