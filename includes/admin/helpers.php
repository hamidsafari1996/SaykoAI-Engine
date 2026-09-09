<?php
/**
 * Admin path/URL helpers for SaykoAI Companion dashboard.
 *
 * @package SAYKOAI_COMPANION
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Absolute path to a file under includes/admin/.
 *
 * @param string $file Optional relative path.
 * @return string
 */
function saykoai_companion_admin_path( $file = '' ) {
	$base = SAYKOAI_COMPANION_PLUGIN_DIR . 'includes/admin/';

	if ( '' === $file ) {
		return $base;
	}

	return $base . ltrim( $file, '/' );
}

/**
 * Plugin text domain for translation functions.
 *
 * @return string
 */
function saykoai_companion_text_domain() {
	return defined( 'SAYKOAI_COMPANION_TEXT_DOMAIN' ) ? SAYKOAI_COMPANION_TEXT_DOMAIN : 'saykoai-companion';
}

/**
 * Public URL to a file under assets/admin/.
 *
 * @param string $file Optional relative path.
 * @return string
 */
function saykoai_companion_admin_url( $file = '' ) {
	$base = SAYKOAI_COMPANION_PLUGIN_URL . 'assets/admin/';

	if ( '' === $file ) {
		return $base;
	}

	return $base . ltrim( $file, '/' );
}

/**
 * SaykoAI theme stylesheet slug.
 *
 * @return string
 */
function saykoai_companion_theme_slug() {
	return apply_filters( 'saykoai_companion_theme_slug', 'saykoai' );
}

/**
 * Whether the SaykoAI theme is installed (present in wp-content/themes).
 *
 * @return bool
 */
function saykoai_companion_is_theme_installed() {
	$theme = wp_get_theme( saykoai_companion_theme_slug() );

	return $theme->exists();
}

/**
 * Whether the SaykoAI theme is the active parent theme.
 *
 * @return bool
 */
function saykoai_companion_is_theme_active() {
	return saykoai_companion_theme_slug() === get_template();
}

/**
 * Whether SaykoAI Companion theme-dependent features should be available.
 *
 * @return bool
 */
function saykoai_companion_is_theme_ready() {
	return saykoai_companion_is_theme_installed() && saykoai_companion_is_theme_active();
}
