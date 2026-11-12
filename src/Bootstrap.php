<?php

namespace SaykoAI\Companion;

if (!defined('ABSPATH')) {
    exit;
}

use SaykoAI\Companion\Core\DriverResolver;
use SaykoAI\Companion\Core\TemplateEngine;
use SaykoAI\Companion\PostTypes\TemplatePostType;
use SaykoAI\Companion\PostTypes\ChatPostType;
use SaykoAI\Companion\Drivers\HeaderDriver;
use SaykoAI\Companion\Drivers\FooterDriver;
use SaykoAI\Companion\Drivers\SidebarDriver;
use SaykoAI\Companion\Drivers\SingleDriver;
use SaykoAI\Companion\Drivers\LayoutDriver;
use SaykoAI\Companion\Meta\TemplateMeta;
use SaykoAI\Companion\Meta\PostPageMeta;
use SaykoAI\Companion\Chat\ChatRepository;
use SaykoAI\Companion\Chat\ChatService;
use SaykoAI\Companion\Chat\ChatController;
use SaykoAI\Companion\Chat\ChatAjaxHandler;
use SaykoAI\Companion\Chat\ChatTemplateLoader;
use SaykoAI\Companion\Support\Assets;
use SaykoAI\Companion\Support\Helpers;
use SaykoAI\Companion\Support\I18n;

/**
 * Bootstrap
 * 
 * Connects all components to WordPress
 */
class Bootstrap
{
    /**
     * Template engine instance
     *
     * @var TemplateEngine
     */
    protected static TemplateEngine $engine;

    /**
     * Initialize the plugin
     *
     * @return void
     */
    public static function init(): void
    {
        if (function_exists('saykoai_companion_load_admin_helpers')) {
            saykoai_companion_load_admin_helpers();
        }

        // Load translations.
        self::init_i18n();

        // Initialize core components
        self::init_core();

        // Register post types
        self::init_post_types();

        // Register drivers
        self::init_drivers();

        // Initialize meta fields
        self::init_meta();

        // Initialize chat
        self::init_chat();

        self::init_customizer();

        // Initialize support
        self::init_support();

        // Admin dashboard (saykoai-dashboard)
        self::init_admin();
    }

    /**
     * Initialize internationalization.
     *
     * @return void
     */
    protected static function init_i18n(): void
    {
        $i18n = new I18n();
        $i18n->register();
    }

    /**
     * Initialize core components
     *
     * @return void
     */
    protected static function init_core(): void
    {
        $resolver = new DriverResolver();
        self::$engine = new TemplateEngine($resolver);
    }

    /**
     * Initialize post types
     *
     * @return void
     */
    protected static function init_post_types(): void
    {
        $template_post_type = new TemplatePostType();
        $chat_post_type = new ChatPostType();

        add_action('init', [$template_post_type, 'register']);
        add_action('init', [$chat_post_type, 'register']);
    }

    /**
     * Initialize drivers
     *
     * @return void
     */
    protected static function init_drivers(): void
    {
        $resolver = self::$engine->getResolver();

        $resolver->register(new HeaderDriver());
        $resolver->register(new FooterDriver());
        $resolver->register(new SidebarDriver());
        $resolver->register(new SingleDriver());
        $resolver->register(new LayoutDriver());
    }

    /**
     * Initialize meta fields
     *
     * @return void
     */
    protected static function init_meta(): void
    {
        $template_meta = new TemplateMeta();
        $template_meta->register();
        
        $post_page_meta = new PostPageMeta();
        $post_page_meta->register();
    }

    /**
     * Initialize chat
     *
     * @return void
     */
    protected static function init_chat(): void
    {
        $repository = new ChatRepository();
        $service = new ChatService($repository);
        $controller = new ChatController($service);
        $ajaxHandler = new ChatAjaxHandler($service);
        $templateLoader = new ChatTemplateLoader();

        // Register REST API routes
        $controller->register();
        
        // Register AJAX handlers
        $ajaxHandler->register();
        
        // Initialize template loader
        $templateLoader->init();
    }

    /**
     * Load Customizer settings that belong in the companion plugin.
     *
     * @return void
     */
    protected static function init_customizer(): void
    {
        $customizer = SAYKOAI_COMPANION_PLUGIN_DIR . 'includes/customizer/class-saykoai-companion-customizer.php';

        if (file_exists($customizer)) {
            require_once $customizer;
        }

        $layouts = SAYKOAI_COMPANION_PLUGIN_DIR . 'includes/layouts/front-layouts.php';
        if (file_exists($layouts)) {
            require_once $layouts;
        }

        $share = SAYKOAI_COMPANION_PLUGIN_DIR . 'includes/frontend/class-saykoai-social-share.php';
        if (file_exists($share)) {
            require_once $share;
        }
    }

    /**
     * Initialize support
     *
     * @return void
     */
    protected static function init_support(): void
    {
        $assets = new Assets();
        $assets->register();
    }

    /**
     * Initialize admin dashboard and related services.
     *
     * @return void
     */
    protected static function init_admin(): void
    {
        $bootstrap = SAYKOAI_COMPANION_PLUGIN_DIR . 'includes/admin/bootstrap.php';

        if (file_exists($bootstrap)) {
            require_once $bootstrap;
        }
    }

    /**
     * Get template engine instance
     *
     * @return TemplateEngine
     */
    public static function get_engine(): TemplateEngine
    {
        return self::$engine;
    }
}
