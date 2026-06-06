<?php

namespace SaykoAI\Engine;

if (!defined('ABSPATH')) {
    exit;
}

use SaykoAI\Engine\Core\DriverResolver;
use SaykoAI\Engine\Core\TemplateEngine;
use SaykoAI\Engine\PostTypes\TemplatePostType;
use SaykoAI\Engine\PostTypes\ChatPostType;
use SaykoAI\Engine\Drivers\HeaderDriver;
use SaykoAI\Engine\Drivers\FooterDriver;
use SaykoAI\Engine\Drivers\SidebarDriver;
use SaykoAI\Engine\Drivers\SingleDriver;
use SaykoAI\Engine\Drivers\LayoutDriver;
use SaykoAI\Engine\Meta\TemplateMeta;
use SaykoAI\Engine\Meta\PostPageMeta;
use SaykoAI\Engine\Chat\ChatRepository;
use SaykoAI\Engine\Chat\ChatService;
use SaykoAI\Engine\Chat\ChatController;
use SaykoAI\Engine\Chat\ChatAjaxHandler;
use SaykoAI\Engine\Chat\ChatTemplateLoader;
use SaykoAI\Engine\Support\Assets;
use SaykoAI\Engine\Support\Helpers;
use SaykoAI\Engine\Support\I18n;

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
        $bootstrap = SAYKOAI_ENGINE_PLUGIN_DIR . 'includes/admin/bootstrap.php';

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
