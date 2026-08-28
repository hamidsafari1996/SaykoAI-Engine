<?php

namespace SaykoAI\Companion\Meta;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Post and Page Meta
 * 
 * Manages meta fields for posts and pages (header/footer visibility)
 */
class PostPageMeta
{
    /**
     * Meta key prefix
     */
    const META_PREFIX = 'saykoai_';

    /**
     * Whether a post stores layout chrome meta consumed on the frontend.
     */
    private static function metaAppliesToPost(\WP_Post $post): bool
    {
        return in_array($post->post_type, ['post', 'page'], true);
    }

    /**
     * Post/page ID whose layout chrome meta should apply on the frontend.
     */
    private static function resolvePostPageMetaContextPostId(): int
    {
        if (is_singular(['post', 'page'])) {
            return (int) get_queried_object_id();
        }

        if (is_front_page() && is_page()) {
            return (int) get_queried_object_id();
        }

        if (is_home() && get_option('page_for_posts')) {
            return (int) get_option('page_for_posts');
        }

        return 0;
    }

    /**
     * Toggle / width / padding body classes from stored meta keys.
     */
    private static function applyLayoutChromeMetaBodyClasses(array $classes, int $meta_post_id): array
    {
        $disable_header = get_post_meta($meta_post_id, self::META_PREFIX . 'disable_header', true);
        $disable_footer = get_post_meta($meta_post_id, self::META_PREFIX . 'disable_footer', true);
        $width_mode       = get_post_meta($meta_post_id, self::META_PREFIX . 'width_mode', true);
        $padding_mode     = get_post_meta($meta_post_id, self::META_PREFIX . 'padding_mode', true);

        if ($disable_header === '1' || $disable_header === true || $disable_header === 1) {
            $classes[] = 'saykoai-header-disabled';
        }

        if ($disable_footer === '1' || $disable_footer === true || $disable_footer === 1) {
            $classes[] = 'saykoai-footer-disabled';
        }

        if ($width_mode === 'blocks') {
            $classes[] = 'saykoai-width-blocks';
        } else {
            $classes[] = 'saykoai-width-customizer';
        }

        if ($padding_mode === 'none') {
            $classes[] = 'saykoai-padding-none';
        } else {
            $classes[] = 'saykoai-padding-theme';
        }

        return $classes;
    }

    /**
     * Register meta fields
     *
     * @return void
     */
    public function register(): void
    {
        add_action('init', [$this, 'register_rest_meta'], 20);
        add_action('rest_after_insert_post', [$this, 'save_rest_meta_after'], 99, 3);
        add_action('rest_after_insert_page', [$this, 'save_rest_meta_after'], 99, 3);
        add_filter('rest_prepare_post', [$this, 'ensure_meta_in_response'], 10, 3);
        add_filter('rest_prepare_page', [$this, 'ensure_meta_in_response'], 10, 3);
        
        // Add body classes for disabled header/footer
        add_filter('body_class', [$this, 'add_body_classes']);
    }

    /**
     * Register meta fields for REST API
     *
     * @return void
     */
    public function register_rest_meta(): void
    {
        // Register for posts
        register_post_meta('post', self::META_PREFIX . 'disable_header', [
            'type' => 'boolean',
            'single' => true,
            'show_in_rest' => true,
            'default' => false,
            'auth_callback' => function($allowed, $meta_key, $post_id) {
                if (!$post_id) {
                    return current_user_can('edit_posts');
                }
                return current_user_can('edit_post', $post_id);
            },
            'sanitize_callback' => 'rest_sanitize_boolean',
        ]);

        register_post_meta('post', self::META_PREFIX . 'width_mode', [
            'type' => 'string',
            'single' => true,
            'show_in_rest' => true,
            'default' => 'customizer',
            'auth_callback' => function($allowed, $meta_key, $post_id) {
                if (!$post_id) {
                    return current_user_can('edit_posts');
                }
                return current_user_can('edit_post', $post_id);
            },
            'sanitize_callback' => 'sanitize_text_field',
        ]);

        register_post_meta('post', self::META_PREFIX . 'padding_mode', [
            'type' => 'string',
            'single' => true,
            'show_in_rest' => true,
            'default' => 'theme',
            'auth_callback' => function($allowed, $meta_key, $post_id) {
                if (!$post_id) {
                    return current_user_can('edit_posts');
                }
                return current_user_can('edit_post', $post_id);
            },
            'sanitize_callback' => 'sanitize_text_field',
        ]);

        register_post_meta('post', self::META_PREFIX . 'disable_footer', [
            'type' => 'boolean',
            'single' => true,
            'show_in_rest' => true,
            'default' => false,
            'auth_callback' => function($allowed, $meta_key, $post_id) {
                if (!$post_id) {
                    return current_user_can('edit_posts');
                }
                return current_user_can('edit_post', $post_id);
            },
            'sanitize_callback' => 'rest_sanitize_boolean',
        ]);

        register_post_meta('post', self::META_PREFIX . 'disable_sidebar', [
            'type' => 'boolean',
            'single' => true,
            'show_in_rest' => true,
            'default' => false,
            'auth_callback' => function($allowed, $meta_key, $post_id) {
                if (!$post_id) {
                    return current_user_can('edit_posts');
                }
                return current_user_can('edit_post', $post_id);
            },
            'sanitize_callback' => 'rest_sanitize_boolean',
        ]);

        // Register for pages
        register_post_meta('page', self::META_PREFIX . 'disable_header', [
            'type' => 'boolean',
            'single' => true,
            'show_in_rest' => true,
            'default' => false,
            'auth_callback' => function($allowed, $meta_key, $post_id) {
                if (!$post_id) {
                    return current_user_can('edit_pages');
                }
                return current_user_can('edit_post', $post_id);
            },
            'sanitize_callback' => 'rest_sanitize_boolean',
        ]);

        register_post_meta('page', self::META_PREFIX . 'width_mode', [
            'type' => 'string',
            'single' => true,
            'show_in_rest' => true,
            'default' => 'customizer',
            'auth_callback' => function($allowed, $meta_key, $post_id) {
                if (!$post_id) {
                    return current_user_can('edit_pages');
                }
                return current_user_can('edit_post', $post_id);
            },
            'sanitize_callback' => 'sanitize_text_field',
        ]);

        register_post_meta('page', self::META_PREFIX . 'padding_mode', [
            'type' => 'string',
            'single' => true,
            'show_in_rest' => true,
            'default' => 'theme',
            'auth_callback' => function($allowed, $meta_key, $post_id) {
                if (!$post_id) {
                    return current_user_can('edit_pages');
                }
                return current_user_can('edit_post', $post_id);
            },
            'sanitize_callback' => 'sanitize_text_field',
        ]);

        register_post_meta('page', self::META_PREFIX . 'disable_footer', [
            'type' => 'boolean',
            'single' => true,
            'show_in_rest' => true,
            'default' => false,
            'auth_callback' => function($allowed, $meta_key, $post_id) {
                if (!$post_id) {
                    return current_user_can('edit_pages');
                }
                return current_user_can('edit_post', $post_id);
            },
            'sanitize_callback' => 'rest_sanitize_boolean',
        ]);

        register_post_meta('page', self::META_PREFIX . 'disable_sidebar', [
            'type' => 'boolean',
            'single' => true,
            'show_in_rest' => true,
            'default' => false,
            'auth_callback' => function($allowed, $meta_key, $post_id) {
                if (!$post_id) {
                    return current_user_can('edit_pages');
                }
                return current_user_can('edit_post', $post_id);
            },
            'sanitize_callback' => 'rest_sanitize_boolean',
        ]);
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
        if (!in_array($post->post_type, ['post', 'page'])) {
            return;
        }

        if (!current_user_can('edit_post', $post->ID)) {
            return;
        }

        $meta = $request->get_param('meta');
        if (!is_array($meta)) {
            return;
        }

        // Save disable_header
        if (array_key_exists(self::META_PREFIX . 'disable_header', $meta)) {
            $value = rest_sanitize_boolean($meta[self::META_PREFIX . 'disable_header']);
            update_post_meta($post->ID, self::META_PREFIX . 'disable_header', $value ? '1' : '0');
        }

        // Save width_mode
        if (array_key_exists(self::META_PREFIX . 'width_mode', $meta)) {
            $value = sanitize_text_field($meta[self::META_PREFIX . 'width_mode']);
            if (!in_array($value, ['customizer', 'blocks'], true)) {
                $value = 'customizer';
            }
            update_post_meta($post->ID, self::META_PREFIX . 'width_mode', $value);
        }

        // Save padding_mode
        if (array_key_exists(self::META_PREFIX . 'padding_mode', $meta)) {
            $value = sanitize_text_field($meta[self::META_PREFIX . 'padding_mode']);
            if (!in_array($value, ['theme', 'none'], true)) {
                $value = 'theme';
            }
            update_post_meta($post->ID, self::META_PREFIX . 'padding_mode', $value);
        }

        // Save disable_footer
        if (array_key_exists(self::META_PREFIX . 'disable_footer', $meta)) {
            $value = rest_sanitize_boolean($meta[self::META_PREFIX . 'disable_footer']);
            update_post_meta($post->ID, self::META_PREFIX . 'disable_footer', $value ? '1' : '0');
        }

        // Save disable_sidebar
        if (array_key_exists(self::META_PREFIX . 'disable_sidebar', $meta)) {
            $value = rest_sanitize_boolean($meta[self::META_PREFIX . 'disable_sidebar']);
            update_post_meta($post->ID, self::META_PREFIX . 'disable_sidebar', $value ? '1' : '0');
        }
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
        if (!in_array($post->post_type, ['post', 'page'])) {
            return $response;
        }

        $data = $response->get_data();
        if (!isset($data['meta'])) {
            $data['meta'] = [];
        }
        
        // Ensure disable_header is in the response
        if (!isset($data['meta'][self::META_PREFIX . 'disable_header'])) {
            $value = get_post_meta($post->ID, self::META_PREFIX . 'disable_header', true);
            $data['meta'][self::META_PREFIX . 'disable_header'] = ($value === '1' || $value === true || $value === 1);
        }
        
        // Ensure disable_footer is in the response
        if (!isset($data['meta'][self::META_PREFIX . 'disable_footer'])) {
            $value = get_post_meta($post->ID, self::META_PREFIX . 'disable_footer', true);
            $data['meta'][self::META_PREFIX . 'disable_footer'] = ($value === '1' || $value === true || $value === 1);
        }

        // Ensure width_mode is in the response
        if (!isset($data['meta'][self::META_PREFIX . 'width_mode'])) {
            $value = get_post_meta($post->ID, self::META_PREFIX . 'width_mode', true);
            if ($value !== 'blocks') {
                $value = 'customizer';
            }
            $data['meta'][self::META_PREFIX . 'width_mode'] = $value;
        }

        // Ensure padding_mode is in the response
        if (!isset($data['meta'][self::META_PREFIX . 'padding_mode'])) {
            $value = get_post_meta($post->ID, self::META_PREFIX . 'padding_mode', true);
            if ($value !== 'none') {
                $value = 'theme';
            }
            $data['meta'][self::META_PREFIX . 'padding_mode'] = $value;
        }

        // Ensure disable_sidebar is in the response
        if (!isset($data['meta'][self::META_PREFIX . 'disable_sidebar'])) {
            $value = get_post_meta($post->ID, self::META_PREFIX . 'disable_sidebar', true);
            $data['meta'][self::META_PREFIX . 'disable_sidebar'] = ($value === '1' || $value === true || $value === 1);
        }

        $response->set_data($data);
        return $response;
    }

    /**
     * Add body classes for disabled header/footer
     *
     * @param array $classes Body classes
     * @return array
     */
    public function add_body_classes(array $classes): array
    {
        $post_id = self::resolvePostPageMetaContextPostId();
        if ($post_id <= 0) {
            return $classes;
        }

        return self::applyLayoutChromeMetaBodyClasses($classes, $post_id);
    }

    /**
     * Check if header should be displayed for current post/page
     *
     * @param int|null $post_id Post ID (null for current post)
     * @return bool
     */
    public static function should_show_header(?int $post_id = null): bool
    {
        if ($post_id !== null) {
            return self::headerEnabledForMetaPostId((int) $post_id);
        }

        $context_id = self::resolvePostPageMetaContextPostId();

        return self::resolveHeaderShowWithLoopFallback((int) $context_id);
    }

    private static function resolveHeaderShowWithLoopFallback(int $context_id): bool
    {
        if ($context_id > 0) {
            return self::headerEnabledForMetaPostId($context_id);
        }

        // Avoid using $post inside archive loops — metadata would come from unrelated posts.
        if (! is_singular()) {
            return true;
        }

        $target_id = 0;
        global $post;
        if (isset($post) && is_object($post) && isset($post->ID)) {
            $target_id = (int) $post->ID;
        }
        if ($target_id <= 0 && in_the_loop()) {
            $target_id = (int) get_the_ID();
        }
        if ($target_id <= 0) {
            return true;
        }

        return self::headerEnabledForMetaPostId($target_id);
    }

    private static function headerEnabledForMetaPostId(int $post_id): bool
    {
        if ($post_id <= 0) {
            return true;
        }

        $post = get_post($post_id);
        if (!$post || !self::metaAppliesToPost($post)) {
            return true;
        }

        $disable_header = get_post_meta($post_id, self::META_PREFIX . 'disable_header', true);

        return !($disable_header === '1' || $disable_header === true || $disable_header === 1);
    }

    /**
     * Check if footer should be displayed for current post/page
     *
     * @param int|null $post_id Post ID (null for current post)
     * @return bool
     */
    public static function should_show_footer(?int $post_id = null): bool
    {
        if ($post_id !== null) {
            return self::footerEnabledForMetaPostId((int) $post_id);
        }

        $context_id = self::resolvePostPageMetaContextPostId();

        return self::resolveFooterShowWithLoopFallback((int) $context_id);
    }

    private static function resolveFooterShowWithLoopFallback(int $context_id): bool
    {
        if ($context_id > 0) {
            return self::footerEnabledForMetaPostId($context_id);
        }

        if (!is_singular()) {
            return true;
        }

        $target_id = 0;
        global $post;
        if (isset($post) && is_object($post) && isset($post->ID)) {
            $target_id = (int) $post->ID;
        }

        if ($target_id <= 0 && in_the_loop()) {
            $target_id = (int) get_the_ID();
        }

        if ($target_id <= 0) {
            return true;
        }

        return self::footerEnabledForMetaPostId($target_id);
    }

    private static function footerEnabledForMetaPostId(int $post_id): bool
    {
        if ($post_id <= 0) {
            return true;
        }

        $post = get_post($post_id);
        if (!$post || !self::metaAppliesToPost($post)) {
            return true;
        }

        $disable_footer = get_post_meta($post_id, self::META_PREFIX . 'disable_footer', true);

        return !($disable_footer === '1' || $disable_footer === true || $disable_footer === 1);
    }
}