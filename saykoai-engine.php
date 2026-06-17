<?php
/**
 * Plugin Name: SaykoAI Engine
 * Plugin URI: https://saykoai.com
 * Description: This plugin is the companion for the SaykoAI theme, it runs and adds its enhacements only if the SaykoAI theme is installed and active.
 * Version: 1.0.0
 * Author: Hamid Safari
 * Author URI: https://saykoai.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: saykoai-engine
 * Domain Path: /languages
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('SAYKOAI_ENGINE_VERSION', '1.0.0');
define('SAYKOAI_ENGINE_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('SAYKOAI_ENGINE_PLUGIN_URL', plugin_dir_url(__FILE__));
define('SAYKOAI_ENGINE_PLUGIN_FILE', __FILE__);
define('SAYKOAI_ENGINE_TEXT_DOMAIN', 'saykoai-engine');

// Autoloader
if (file_exists(SAYKOAI_ENGINE_PLUGIN_DIR . 'vendor/autoload.php')) {
    require_once SAYKOAI_ENGINE_PLUGIN_DIR . 'vendor/autoload.php';
} else {
    // Fallback autoloader if Composer autoloader is not available
    spl_autoload_register(function ($class) {
        // Project-specific namespace prefix
        $prefix = 'SaykoAI\\Engine\\';
        
        // Base directory for the namespace prefix
        $base_dir = SAYKOAI_ENGINE_PLUGIN_DIR . 'src/';
        
        // Does the class use the namespace prefix?
        $len = strlen($prefix);
        if (strncmp($prefix, $class, $len) !== 0) {
            // No, move to the next registered autoloader
            return;
        }
        
        // Get the relative class name
        $relative_class = substr($class, $len);
        
        // Replace the namespace prefix with the base directory, replace namespace
        // separators with directory separators in the relative class name, append
        // with .php
        $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';
        
        // If the file exists, require it
        if (file_exists($file)) {
            require $file;
        }
    });
}

// Bootstrap the plugin
require_once SAYKOAI_ENGINE_PLUGIN_DIR . 'src/Bootstrap.php';

// Initialize the plugin
\SaykoAI\Engine\Bootstrap::init();

// Template Settings sidebar moved to theme (inc/block-support.php) to avoid React #130