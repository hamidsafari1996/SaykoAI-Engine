<?php

namespace SaykoAI\Companion\PostTypes;

/**
 * Chat Post Type
 * 
 * Registers and manages the chat custom post type and related meta
 */
class ChatPostType
{
    /**
     * Post type slug
     */
    const POST_TYPE = 'saykoai_chat';

    /**
     * Register the post type and meta fields
     *
     * @return void
     */
    public function register(): void
    {
        $this->registerPostType();
        $this->registerMeta();
    }

    /**
     * Register the post type
     *
     * @return void
     */
    protected function registerPostType(): void
    {
        $labels = [
            'name' => __('Chats', 'saykoai-companion'),
            'singular_name' => __('Chat', 'saykoai-companion'),
            'add_new' => __('Add New', 'saykoai-companion'),
            'add_new_item' => __('Add New Chat', 'saykoai-companion'),
            'edit_item' => __('Edit Chat', 'saykoai-companion'),
            'new_item' => __('New Chat', 'saykoai-companion'),
            'view_item' => __('View Chat', 'saykoai-companion'),
            'search_items' => __('Search Chats', 'saykoai-companion'),
            'not_found' => __('No chats found', 'saykoai-companion'),
            'not_found_in_trash' => __('No chats found in Trash', 'saykoai-companion'),
            'all_items' => __('All Chats', 'saykoai-companion'),
        ];

        $args = [
            'labels' => $labels,
            'public' => false,
            'publicly_queryable' => true,
            'exclude_from_search' => true,
            'show_ui' => false,
            'show_in_menu' => false,
            'menu_icon' => 'dashicons-format-chat',
            'supports' => ['title', 'editor', 'author'],
            'capability_type' => 'post',
            'map_meta_cap' => true,
            'has_archive' => false,
            'rewrite' => [
                'slug' => 'chat',
                'with_front' => false
            ],
            'show_in_rest' => false,
        ];

        register_post_type(self::POST_TYPE, $args);
    }

    /**
     * Register meta fields for the chat post type
     *
     * @return void
     */
    protected function registerMeta(): void
    {
        // chat_id: external identifier used by frontend
        register_post_meta(self::POST_TYPE, 'chat_id', [
            'type' => 'string',
            'single' => true,
            'show_in_rest' => true,
            'auth_callback' => function ($allowed, $meta_key, $post_id) {
                unset($allowed, $meta_key);

                if (current_user_can('manage_options')) {
                    return true;
                }

                if (!$post_id) {
                    return is_user_logged_in();
                }

                return (int) get_post_field('post_author', $post_id) === get_current_user_id();
            }
        ]);

        // block_id used by UI placement
        register_post_meta(self::POST_TYPE, 'block_id', [
            'type' => 'string',
            'single' => true,
            'show_in_rest' => true,
            'auth_callback' => function ($allowed, $meta_key, $post_id) {
                unset($allowed, $meta_key);

                if (current_user_can('manage_options')) {
                    return true;
                }

                if (!$post_id) {
                    return is_user_logged_in();
                }

                return (int) get_post_field('post_author', $post_id) === get_current_user_id();
            }
        ]);

        // model selected for this chat
        register_post_meta(self::POST_TYPE, 'model', [
            'type' => 'string',
            'single' => true,
            'show_in_rest' => true,
            'auth_callback' => function ($allowed, $meta_key, $post_id) {
                unset($allowed, $meta_key);

                if (current_user_can('manage_options')) {
                    return true;
                }

                if (!$post_id) {
                    return is_user_logged_in();
                }

                return (int) get_post_field('post_author', $post_id) === get_current_user_id();
            }
        ]);

        // messages JSON array
        register_post_meta(self::POST_TYPE, 'messages', [
            'type' => 'string',
            'single' => true,
            'show_in_rest' => true,
            'auth_callback' => function ($allowed, $meta_key, $post_id) {
                unset($allowed, $meta_key);

                if (current_user_can('manage_options')) {
                    return true;
                }

                if (!$post_id) {
                    return is_user_logged_in();
                }

                return (int) get_post_field('post_author', $post_id) === get_current_user_id();
            }
        ]);
    }
}
