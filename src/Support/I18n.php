<?php

namespace SaykoAI\Engine\Support;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Internationalization (i18n)
 *
 * Loads plugin translations and exposes the text domain constant.
 */
class I18n
{
    /**
     * Plugin text domain. Must match the Text Domain header in saykoai-engine.php.
     */
    public const TEXT_DOMAIN = 'saykoai-engine';

    /**
     * Register hooks.
     *
     * @return void
     */
    public function register(): void
    {
        add_action('init', [$this, 'loadTextdomain']);
    }

    /**
     * Load plugin translation files from the languages directory.
     *
     * @return void
     */
    public function loadTextdomain(): void
    {
        load_plugin_textdomain(
            self::TEXT_DOMAIN,
            false,
            dirname(plugin_basename(SAYKOAI_ENGINE_PLUGIN_FILE)) . '/languages'
        );
    }

    /**
     * Set script translations for a registered script handle.
     *
     * @param string $handle Script handle.
     * @param string $path   Optional path relative to the plugin root (defaults to languages).
     * @return bool
     */
    public static function setScriptTranslations(string $handle, string $path = ''): bool
    {
        if ($path === '') {
            $path = SAYKOAI_ENGINE_PLUGIN_DIR . 'languages';
        }

        return (bool) wp_set_script_translations($handle, self::TEXT_DOMAIN, $path);
    }
}
