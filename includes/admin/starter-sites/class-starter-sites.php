<?php
/**
 * Starter Sites module bootstrap.
 *
 * @package SaykoAI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SaykoAI_Starter_Sites {

	public function __construct() {
		require_once saykoai_engine_admin_path( 'starter-sites/import/class-demo-session.php' );
		require_once saykoai_engine_admin_path( 'starter-sites/class-starter-api.php' );
		require_once saykoai_engine_admin_path( 'starter-sites/class-starter-import.php' );

		new SaykoAI_Starter_Import();
	}
}

new SaykoAI_Starter_Sites();
