<?php

namespace SaykoAI\Engine\PostTypes;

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
        register_post_type(
            self::POST_TYPE,
            [
                'labels' => [
                    'name' => __('Templates', 'saykoai-engine'),
                    'singular_name' => __('Template', 'saykoai-engine'),
                    'add_new' => __('Add New', 'saykoai-engine'),
                    'add_new_item' => __('Add New Template', 'saykoai-engine'),
                    'edit_item' => __('Edit Template', 'saykoai-engine'),
                    'new_item' => __('New Template', 'saykoai-engine'),
                    'view_item' => __('View Template', 'saykoai-engine'),
                    'search_items' => __('Search Templates', 'saykoai-engine'),
                    'not_found' => __('No templates found', 'saykoai-engine'),
                    'not_found_in_trash' => __('No templates found in trash', 'saykoai-engine'),
                ],
                'public' => false,
                'show_ui' => true,
                'show_in_menu' => 'saykoai-dashboard',
                'menu_icon' => 'dashicons-layout',
                'supports' => ['title', 'editor'],
                'has_archive' => false,
                'rewrite' => false,
                'show_in_rest' => true,
            ]
        );
    }
}
