<?php

namespace SaykoAI\Companion\Meta;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Template Meta
 * 
 * Manages meta fields and schema for templates
 */
class TemplateMeta
{
    /**
     * Meta key prefix
     */
    const META_PREFIX = 'saykoai_template_';

    /**
     * Register meta fields
     *
     * @return void
     */
    public function register(): void
    {
        // Metabox removed - settings are now in Gutenberg sidebar
        // add_action('add_meta_boxes', [$this, 'add_meta_boxes']);
        // Register meta after post type is registered (priority 20)
        add_action('init', [$this, 'register_rest_meta'], 20);
        // Ensure meta is saved when post is saved via REST API (both create and update)
        // Use high priority to run after WordPress's automatic handling
        add_action('rest_after_insert_saykoai_template', [$this, 'save_rest_meta_after'], 99, 3);
        // Ensure meta is in request before WordPress processes it
        add_filter('rest_pre_insert_saykoai_template', [$this, 'ensure_meta_in_request'], 10, 2);
        // Also hook into rest_prepare to ensure meta is returned correctly
        add_filter('rest_prepare_saykoai_template', [$this, 'ensure_meta_in_response'], 10, 3);
        // Fallback: save meta when post is saved via traditional means
        add_action('save_post_saykoai_template', [$this, 'save_post_meta'], 10, 2);
    }

    /**
     * Register meta fields for REST API
     *
     * @return void
     */
    public function register_rest_meta(): void
    {
        // Ensure post type exists before registering meta
        if (!post_type_exists('saykoai_template')) {
            return;
        }

        register_post_meta('saykoai_template', self::META_PREFIX . 'driver_type', [
            'type' => 'string',
            'single' => true,
            'show_in_rest' => true,
            'auth_callback' => function($allowed, $meta_key, $post_id) {
                if (!$post_id) {
                    return current_user_can('edit_posts');
                }
                $post = get_post($post_id);
                if (!$post) {
                    return false;
                }
                return current_user_can('edit_post', $post_id);
            },
            'sanitize_callback' => 'sanitize_text_field',
        ]);
    }

    /**
     * Ensure meta is in request before WordPress processes it
     *
     * @param \WP_Post|\stdClass $prepared_post Post object
     * @param \WP_REST_Request $request Request object
     * @return \WP_Post|\stdClass
     */
    public function ensure_meta_in_request($prepared_post, \WP_REST_Request $request)
    {
        $meta = $request->get_param('meta');
        if (!is_array($meta)) {
            $meta = [];
        }

        $post_id = isset($prepared_post->ID) ? $prepared_post->ID : $request->get_param('id');
        if (!$post_id) {
            $request->set_param('meta', $meta);
            return $prepared_post;
        }
        $pid = (int) $post_id;

        if (!isset($meta['saykoai_template_driver_type'])) {
            $existing_value = get_post_meta($pid, self::META_PREFIX . 'driver_type', true);
            if ($existing_value !== false && $existing_value !== '') {
                $meta['saykoai_template_driver_type'] = $existing_value;
            }
        }

        $request->set_param('meta', $meta);

        return $prepared_post;
    }

    /**
     * Ensure meta is in REST API response
     *
     * @param \WP_REST_Response $response Response object
     * @param \WP_Post $post Post object
     * @param \WP_REST_Request $request Request object
     * @return \WP_REST_Response
     */
    public function ensure_meta_in_response(\WP_REST_Response $response, \WP_Post $post, \WP_REST_Request $request)
    {
        $data = $response->get_data();
        if (!isset($data['meta'])) {
            $data['meta'] = [];
        }
        
        $driver_meta_key = 'saykoai_template_driver_type';
        $full_driver_key = self::META_PREFIX . 'driver_type';

        if (!isset($data['meta'][$driver_meta_key])) {
            $value = get_post_meta($post->ID, $full_driver_key, true);
            $data['meta'][$driver_meta_key] = $value;
        }

        $response->set_data($data);

        return $response;
    }

    /**
     * Save meta fields after post is saved via REST API
     *
     * @param \WP_Post $post Post object
     * @param \WP_REST_Request $request Request object
     * @param bool $creating Whether this is a new post
     * @return void
     */
    public function save_rest_meta_after(\WP_Post $post, \WP_REST_Request $request, bool $creating): void
    {
        if (!current_user_can('edit_post', $post->ID)) {
            return;
        }

        $meta = $request->get_param('meta');
        if (!is_array($meta)) {
            return;
        }

        $driver_request_key = 'saykoai_template_driver_type';
        $full_driver_key = self::META_PREFIX . 'driver_type';

        if (array_key_exists($driver_request_key, $meta)) {
            $value = sanitize_text_field($meta[$driver_request_key]);
            $result = update_post_meta($post->ID, $full_driver_key, $value);
            if ($result === false) {
                add_post_meta($post->ID, $full_driver_key, $value, true);
            }
        }
    }

    /**
     * Add meta boxes
     *
     * @return void
     */
    public function add_meta_boxes(): void
    {
        add_meta_box(
            'saykoai_template_meta',
            __('Template Settings', 'saykoai-companion'),
            [$this, 'render_meta_box'],
            'saykoai_template',
            'side',
            'high'
        );
    }

    /**
     * Render meta box
     *
     * @param \WP_Post $post Current post object
     * @return void
     */
    public function render_meta_box(\WP_Post $post): void
    {
        wp_nonce_field('saykoai_template_meta', 'saykoai_template_meta_nonce');

        // Meta fields will be rendered here
        $driver_type = get_post_meta($post->ID, self::META_PREFIX . 'driver_type', true);

        ?>
        <table class="form-table">
            <tr>
                <th><label for="driver_type"><?php esc_html_e('Driver Type', 'saykoai-companion'); ?></label></th>
                <td>
                    <select name="driver_type" id="driver_type">
                        <option value=""><?php esc_html_e('Select...', 'saykoai-companion'); ?></option>
                        <option value="header" <?php selected($driver_type, 'header'); ?>><?php esc_html_e('Header', 'saykoai-companion'); ?></option>
                        <option value="footer" <?php selected($driver_type, 'footer'); ?>><?php esc_html_e('Footer', 'saykoai-companion'); ?></option>
                        <option value="sidebar" <?php selected($driver_type, 'sidebar'); ?>><?php esc_html_e('Sidebar', 'saykoai-companion'); ?></option>
                        <option value="side_panel" <?php selected($driver_type, 'side_panel'); ?>><?php esc_html_e('Side Panel', 'saykoai-companion'); ?></option>
                        <option value="single_post" <?php selected($driver_type, 'single_post'); ?>><?php esc_html_e('Single Post', 'saykoai-companion'); ?></option>
                        <option value="single_chat" <?php selected($driver_type, 'single_chat'); ?>><?php esc_html_e('Single Chat', 'saykoai-companion'); ?></option>
                        <option value="layout" <?php selected($driver_type, 'layout'); ?>><?php esc_html_e('Layout', 'saykoai-companion'); ?></option>
                    </select>
                </td>
            </tr>
        </table>
        <?php
    }


    /**
     * Save meta fields when post is saved (fallback for non-REST saves)
     *
     * @param int $post_id Post ID
     * @param \WP_Post $post Post object
     * @return void
     */
    public function save_post_meta(int $post_id, \WP_Post $post): void
    {
        // Skip autosave
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        // Skip REST API saves (handled by save_rest_meta)
        if (defined('REST_REQUEST') && REST_REQUEST) {
            return;
        }

        // Check permissions
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        // Verify nonce
        if (!isset($_POST['saykoai_template_meta_nonce']) ||
            !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['saykoai_template_meta_nonce'] ?? '')), 'saykoai_template_meta')) {
            return;
        }

        // Save meta fields if present in POST data
        if (isset($_POST['driver_type'])) {
            update_post_meta($post_id, self::META_PREFIX . 'driver_type', sanitize_text_field(wp_unslash($_POST['driver_type'])));
        }
    }

    /**
     * Save meta fields (old method - kept for reference)
     *
     * @param int $post_id Post ID
     * @param \WP_Post $post Post object
     * @return void
     */
    public function save_meta(int $post_id, \WP_Post $post): void
    {
        // Verify nonce
        if (!isset($_POST['saykoai_template_meta_nonce']) ||
            !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['saykoai_template_meta_nonce'] ?? '')), 'saykoai_template_meta')) {
            return;
        }

        // Check autosave
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        // Check permissions
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        // Save meta fields
        if (isset($_POST['driver_type'])) {
            update_post_meta($post_id, self::META_PREFIX . 'driver_type', sanitize_text_field(wp_unslash($_POST['driver_type'])));
        }
    }
}
