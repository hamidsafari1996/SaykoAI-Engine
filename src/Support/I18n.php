<?php

namespace SaykoAI\Companion\Support;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Internationalization (i18n)
 *
 * Exposes the text domain constant and script translation helper.
 */
class I18n
{
    /**
     * Plugin text domain. Must match the Text Domain header in saykoai-companion.php.
     */
    public const TEXT_DOMAIN = 'saykoai-companion';

    /**
     * Register hooks.
     *
     * @return void
     */
    public function register(): void
    {
        // WordPress 4.6+ loads plugin translations automatically.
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
            $path = SAYKOAI_COMPANION_PLUGIN_DIR . 'languages';
        }

        return (bool) wp_set_script_translations($handle, self::TEXT_DOMAIN, $path);
    }
}