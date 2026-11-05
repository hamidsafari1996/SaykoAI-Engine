<?php

namespace SaykoAI\Companion\Drivers;

use SaykoAI\Companion\Core\Contracts\DriverInterface;

/**
 * Shared renderer for header, footer, sidebar, layout, and single templates.
 */
abstract class AbstractTemplateDriver implements DriverInterface
{
    /**
     * Render a matching saykoai_template post as Gutenberg HTML.
     *
     * @param array<string, mixed> $data Template data. Optional template_id selects a specific post.
     * @return string
     */
    public function render(array $data = []): string
    {
        $template_id = isset($data['template_id']) ? absint($data['template_id']) : 0;
        $post        = $this->find_template($template_id);

        if (!$post instanceof \WP_Post) {
            return '';
        }

        $content = (string) $post->post_content;

        if (function_exists('do_blocks')) {
            $content = do_blocks($content);
        }

        /**
         * Filter the rendered template HTML.
         *
         * @param string   $content Rendered HTML.
         * @param string   $driver  Driver name.
         * @param \WP_Post $post    Template post.
         */
        return (string) apply_filters('saykoai_companion_rendered_template', $content, $this->getName(), $post);
    }

    /**
     * @param int $template_id Preferred template post ID.
     * @return \WP_Post|null
     */
    protected function find_template(int $template_id): ?\WP_Post
    {
        $types = $this->getMetaTypes();

        if ($template_id > 0) {
            $post = get_post($template_id);

            if ($post instanceof \WP_Post && 'saykoai_template' === $post->post_type) {
                $stored = (string) get_post_meta($post->ID, 'saykoai_template_driver_type', true);

                if (in_array($stored, $types, true)) {
                    return $post;
                }
            }

            return null;
        }

        $posts = get_posts(
            [
                'post_type'              => 'saykoai_template',
                'post_status'            => 'publish',
                'posts_per_page'         => 1,
                'orderby'                => 'date',
                'order'                  => 'DESC',
                'meta_key'               => 'saykoai_template_driver_type', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Lookup by driver type.
                'meta_value'             => $this->getName(), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Paired with driver type meta.
                'no_found_rows'          => true,
                'update_post_meta_cache' => false,
                'update_post_term_cache' => false,
            ]
        );

        return !empty($posts) && $posts[0] instanceof \WP_Post ? $posts[0] : null;
    }

    /**
     * Meta driver_type values this driver accepts.
     *
     * @return string[]
     */
    protected function getMetaTypes(): array
    {
        return [$this->getName()];
    }
}
