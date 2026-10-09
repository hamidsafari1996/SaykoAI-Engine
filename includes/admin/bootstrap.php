<?php
/**
 * Bootstrap SaykoAI Companion admin dashboard and related services.
 *
 * @package SAYKOAI_COMPANION
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( function_exists( 'saykoai_companion_load_admin_helpers' ) ) {
	saykoai_companion_load_admin_helpers();
}

require_once saykoai_companion_admin_path( 'class-saykoai-custom-fonts.php' );

new SaykoAI_Custom_Fonts();

$saykoai_companion_load_admin_modules = is_admin() || ( defined( 'WP_PHPUNIT' ) && WP_PHPUNIT );

if ( $saykoai_companion_load_admin_modules ) {
	require_once saykoai_companion_admin_path( 'class-saykoai-useful-plugins.php' );
	require_once saykoai_companion_admin_path( 'class-saykoai-theme-installer.php' );
	require_once saykoai_companion_admin_path( 'class-saykoai-admin.php' );
	require_once saykoai_companion_admin_path( 'class-saykoai-plugin-installer.php' );
	require_once saykoai_companion_admin_path( 'starter-sites/class-starter-sites.php' );

	new SaykoAI_Useful_Plugins();
}
