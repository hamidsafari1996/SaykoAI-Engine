<?php

namespace SaykoAI\Companion\Support;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Helpers
 * 
 * Utility functions
 */
class Helpers
{
    /**
     * Get template by ID
     *
     * @param int $template_id Template ID
     * @return \WP_Post|null
     */
    public static function get_template(int $template_id): ?\WP_Post
    {
        $post = get_post($template_id);

        if (!$post || $post->post_type !== 'saykoai_template') {
            return null;
        }

        return $post;
    }

    /**
     * Get template meta
     *
     * @param int $template_id Template ID
     * @param string $key Meta key (without prefix)
     * @param mixed $default Default value
     * @return mixed
     */
    public static function get_template_meta(int $template_id, string $key, $default = '')
    {
        return get_post_meta($template_id, 'saykoai_template_' . $key, true) ?: $default;
    }

    /**
     * Sanitize template data
     *
     * @param array $data Raw data
     * @return array Sanitized data
     */
    public static function sanitize_template_data(array $data): array
    {
        $sanitized = [];

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $sanitized[$key] = self::sanitize_template_data($value);
            } else {
                $sanitized[$key] = sanitize_text_field($value);
            }
        }

        return $sanitized;
    }

    /**
     * Check if current user can manage templates
     *
     * @return bool
     */
    public static function can_manage_templates(): bool
    {
        return current_user_can('edit_posts');
    }
}

/**
 * Helper function: Check if header should be shown for current post/page
 *
 * @param int|null $post_id Post ID (null for current post)
 * @return bool
 */
function saykoai_should_show_header(?int $post_id = null): bool
{
    return \SaykoAI\Companion\Meta\PostPageMeta::should_show_header($post_id);
}

/**
 * Helper function: Check if footer should be shown for current post/page
 *
 * @param int|null $post_id Post ID (null for current post)
 * @return bool
 */
function saykoai_should_show_footer(?int $post_id = null): bool
{
    return \SaykoAI\Companion\Meta\PostPageMeta::should_show_footer($post_id);
}