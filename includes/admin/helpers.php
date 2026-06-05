<?php
/**
 * Admin path/URL helpers for SaykoAI Engine dashboard.
 *
 * @package SaykoAI_Engine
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
function saykoai_engine_admin_path( $file = '' ) {
	$base = SAYKOAI_ENGINE_PLUGIN_DIR . 'includes/admin/';

	if ( '' === $file ) {
		return $base;
	}

	return $base . ltrim( $file, '/' );
}

/**
 * Public URL to a file under assets/admin/.
 *
 * @param string $file Optional relative path.
 * @return string
 */
function saykoai_engine_admin_url( $file = '' ) {
	$base = SAYKOAI_ENGINE_PLUGIN_URL . 'assets/admin/';

	if ( '' === $file ) {
		return $base;
	}

	return $base . ltrim( $file, '/' );
}
