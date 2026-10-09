<?php
/**
 * Plugin Name: SaykoAI Companion
 * Plugin URI: https://saykoai.site
 * Description: This plugin is the companion for the SaykoAI theme, it runs and adds its enhacements only if the SaykoAI theme is installed and active.
 * Version: 1.0.1
 * Author: Hamid Safari
 * Author URI: https://saykoai.site
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: saykoai-companion
 * Domain Path: /languages
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('SAYKOAI_COMPANION_VERSION', '1.0.1');
define('SAYKOAI_COMPANION_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('SAYKOAI_COMPANION_PLUGIN_URL', plugin_dir_url(__FILE__));
define('SAYKOAI_COMPANION_PLUGIN_FILE', __FILE__);
define('SAYKOAI_COMPANION_TEXT_DOMAIN', 'saykoai-companion');

if (!function_exists('saykoai_companion_load_admin_helpers')) {
    /**
     * Load admin helper functions once (canonical path for require_once on Windows).
     */
    function saykoai_companion_load_admin_helpers() {
        static $loaded = false;

        if ($loaded) {
            return;
        }

        $helpers = SAYKOAI_COMPANION_PLUGIN_DIR . 'includes/admin/helpers.php';

        if (!file_exists($helpers)) {
            return;
        }

        $resolved = realpath($helpers);
        require_once $resolved ? $resolved : $helpers;
        $loaded = true;
    }
}

// Autoloader
if (file_exists(SAYKOAI_COMPANION_PLUGIN_DIR . 'vendor/autoload.php')) {
    require_once SAYKOAI_COMPANION_PLUGIN_DIR . 'vendor/autoload.php';
} else {
    // Fallback autoloader if Composer autoloader is not available
    spl_autoload_register(function ($class) {
        // Project-specific namespace prefix
        $prefix = 'SaykoAI\\Engine\\';
        
        // Base directory for the namespace prefix
        $base_dir = SAYKOAI_COMPANION_PLUGIN_DIR . 'src/';
        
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
require_once SAYKOAI_COMPANION_PLUGIN_DIR . 'src/Bootstrap.php';

// Initialize the plugin
\SaykoAI\Companion\Bootstrap::init();

// Template Settings sidebar moved to theme (inc/block-support.php) to avoid React #130