<?php

namespace SaykoAI\Engine\PostTypes;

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
            'name' => __('Chats', 'saykoai-engine'),
            'singular_name' => __('Chat', 'saykoai-engine'),
            'add_new' => __('Add New', 'saykoai-engine'),
            'add_new_item' => __('Add New Chat', 'saykoai-engine'),
            'edit_item' => __('Edit Chat', 'saykoai-engine'),
            'new_item' => __('New Chat', 'saykoai-engine'),
            'view_item' => __('View Chat', 'saykoai-engine'),
            'search_items' => __('Search Chats', 'saykoai-engine'),
            'not_found' => __('No chats found', 'saykoai-engine'),
            'not_found_in_trash' => __('No chats found in Trash', 'saykoai-engine'),
            'all_items' => __('All Chats', 'saykoai-engine'),
        ];

        $args = [
            'labels' => $labels,
            'public' => false,
            'publicly_queryable' => true,
            'exclude_from_search' => true,
            'show_ui' => true,
            'show_in_menu' => true,
            'menu_position' => 25,
            'menu_icon' => 'dashicons-format-chat',
            'supports' => ['title', 'editor', 'author'],
            'capability_type' => 'post',
            'map_meta_cap' => true,
            'has_archive' => false,
            'rewrite' => [
                'slug' => 'chat',
                'with_front' => false
            ],
            'show_in_rest' => true,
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
            'auth_callback' => function() { return current_user_can('read'); }
        ]);

        // block_id used by UI placement
        register_post_meta(self::POST_TYPE, 'block_id', [
            'type' => 'string',
            'single' => true,
            'show_in_rest' => true,
            'auth_callback' => function() { return current_user_can('read'); }
        ]);

        // model selected for this chat
        register_post_meta(self::POST_TYPE, 'model', [
            'type' => 'string',
            'single' => true,
            'show_in_rest' => true,
            'auth_callback' => function() { return current_user_can('read'); }
        ]);

        // messages JSON array
        register_post_meta(self::POST_TYPE, 'messages', [
            'type' => 'string',
            'single' => true,
            'show_in_rest' => true,
            'auth_callback' => function() { return current_user_can('read'); }
        ]);
    }
}
