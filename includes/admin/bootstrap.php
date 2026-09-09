<?php
/**
 * Bootstrap SaykoAI Companion admin dashboard and related services.
 *
 * @package SAYKOAI_COMPANION
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once SAYKOAI_COMPANION_PLUGIN_DIR . 'includes/admin/helpers.php';
require_once saykoai_companion_admin_path( 'class-saykoai-custom-fonts.php' );

new SaykoAI_Custom_Fonts();

if ( is_admin() ) {
	require_once saykoai_companion_admin_path( 'class-saykoai-useful-plugins.php' );
	require_once saykoai_companion_admin_path( 'class-saykoai-theme-installer.php' );
	require_once saykoai_companion_admin_path( 'class-saykoai-admin.php' );
	require_once saykoai_companion_admin_path( 'class-saykoai-plugin-installer.php' );
	require_once saykoai_companion_admin_path( 'starter-sites/class-starter-sites.php' );

	new SaykoAI_Useful_Plugins();
}
