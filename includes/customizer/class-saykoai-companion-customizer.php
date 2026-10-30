<?php
/**
 * Register plugin-territory Customizer settings (LLM APIs and PMPro chat limits).
 *
 * @package SaykoAI_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Load companion Customizer files after the theme has registered its controls.
 */
function saykoai_companion_register_customizer( $wp_customize ) {
	require_once SAYKOAI_COMPANION_PLUGIN_DIR . 'includes/customizer/controls/openai-models-checkbox.php';
	require_once SAYKOAI_COMPANION_PLUGIN_DIR . 'includes/customizer/options/llm/openai.php';
	require_once SAYKOAI_COMPANION_PLUGIN_DIR . 'includes/customizer/options/llm/custom-api.php';

	if ( class_exists( 'SaykoAI_LLM_OpenAI_Customizer' ) ) {
		new SaykoAI_LLM_OpenAI_Customizer( $wp_customize );
	}

	if ( class_exists( 'SaykoAI_LLM_Custom_API_Customizer' ) ) {
		new SaykoAI_LLM_Custom_API_Customizer( $wp_customize );
	}

	if ( function_exists( 'pmpro_getAllLevels' ) || class_exists( 'PMPro' ) ) {
		require_once SAYKOAI_COMPANION_PLUGIN_DIR . 'includes/customizer/options/PMPro/general.php';
		if ( class_exists( 'SaykoAI_PMPro_General_Customizer' ) ) {
			new SaykoAI_PMPro_General_Customizer( $wp_customize );
		}
	}
}
add_action( 'customize_register', 'saykoai_companion_register_customizer', 20 );

/**
 * REST + helper functions from the OpenAI options file must load on every request.
 */
function saykoai_companion_load_llm_helpers() {
	require_once SAYKOAI_COMPANION_PLUGIN_DIR . 'includes/customizer/options/llm/openai.php';
}
add_action( 'after_setup_theme', 'saykoai_companion_load_llm_helpers', 20 );
