<?php

namespace SaykoAI\Companion\Support;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Assets
 * 
 * Manages script and style enqueuing
 */
class Assets
{
    /**
     * Register assets
     *
     * @return void
     */
    public function register(): void
    {
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_frontend_assets']);
        add_action('enqueue_block_editor_assets', [$this, 'enqueue_gutenberg_assets']);
    }

    /**
     * Enqueue admin assets
     *
     * @return void
     */
    public function enqueue_admin_assets(): void
    {
        $screen = get_current_screen();

        if (!$screen) {
            return;
        }

        // Enqueue admin styles (only if file exists)
        $admin_css_path = SAYKOAI_COMPANION_PLUGIN_DIR . 'assets/css/admin.css';
        if (file_exists($admin_css_path)) {
        wp_enqueue_style(
            'saykoai-companion-admin',
            SAYKOAI_COMPANION_PLUGIN_URL . 'assets/css/admin.css',
            [],
            SAYKOAI_COMPANION
        );
        }

        // Enqueue admin scripts (only if file exists)
        $admin_js_path = SAYKOAI_COMPANION_PLUGIN_DIR . 'assets/js/admin.js';
        if (file_exists($admin_js_path)) {
        wp_enqueue_script(
            'saykoai-companion-admin',
            SAYKOAI_COMPANION_PLUGIN_URL . 'assets/js/admin.js',
            ['jquery'],
            SAYKOAI_COMPANION,
            true
        );
        }
    }

    /**
     * Enqueue frontend assets
     *
     * @return void
     */
    public function enqueue_frontend_assets(): void
    {
        // Enqueue frontend styles (only if file exists)
        $frontend_css_path = SAYKOAI_COMPANION_PLUGIN_DIR . 'assets/css/frontend.css';
        if (file_exists($frontend_css_path)) {
        wp_enqueue_style(
            'saykoai-companion-frontend',
            SAYKOAI_COMPANION_PLUGIN_URL . 'assets/css/frontend.css',
            [],
            SAYKOAI_COMPANION
        );
        }

        // Enqueue frontend scripts (only if file exists)
        $frontend_js_path = SAYKOAI_COMPANION_PLUGIN_DIR . 'assets/js/frontend.js';
        if (file_exists($frontend_js_path)) {
        wp_enqueue_script(
            'saykoai-companion-frontend',
            SAYKOAI_COMPANION_PLUGIN_URL . 'assets/js/frontend.js',
            ['jquery'],
            SAYKOAI_COMPANION,
            true
        );
        }
    }

    /**
     * Enqueue Gutenberg editor assets
     *
     * @return void
     */
    public function enqueue_gutenberg_assets(): void
    {
        $screen = get_current_screen();

        if (!$screen || $screen->post_type !== 'saykoai_template') {
            return;
        }

        // Enqueue Gutenberg script only if compiled version exists.
        // The raw src/UI/Gutenberg/index.js uses ES6 imports that browsers cannot resolve;
        // loading it causes "Unexpected token '<'" when imports 404 and return HTML.
        $compiled_path = SAYKOAI_COMPANION_PLUGIN_DIR . 'assets/js/gutenberg.js';
        $compiled_url = SAYKOAI_COMPANION_PLUGIN_URL . 'assets/js/gutenberg.js';
        
        if (file_exists($compiled_path)) {
            wp_enqueue_script(
                'saykoai-companion-gutenberg',
                $compiled_url,
                [
                    'wp-plugins',
                    'wp-edit-post',
                    'wp-element',
                    'wp-components',
                    'wp-data',
                    'wp-i18n',
                    'wp-editor',
                ],
                SAYKOAI_COMPANION,
                true
            );

            I18n::setScriptTranslations('saykoai-companion-gutenberg');
        }
    }
}
