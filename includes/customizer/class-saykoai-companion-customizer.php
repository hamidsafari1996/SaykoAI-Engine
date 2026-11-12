<?php
/**
 * Register plugin-territory Customizer settings and front-end assets.
 *
 * @package SaykoAI_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Load companion Customizer files after the theme has registered its controls.
 *
 * @param WP_Customize_Manager $wp_customize Customizer manager.
 */
function saykoai_companion_register_customizer( $wp_customize ) {
	require_once SAYKOAI_COMPANION_PLUGIN_DIR . 'includes/customizer/controls/openai-models-checkbox.php';
	require_once SAYKOAI_COMPANION_PLUGIN_DIR . 'includes/customizer/options/llm/openai.php';
	require_once SAYKOAI_COMPANION_PLUGIN_DIR . 'includes/customizer/options/llm/custom-api.php';

	if ( class_exists( 'SaykoAI_Group_Title' ) && method_exists( $wp_customize, 'register_section_type' ) ) {
		$wp_customize->register_section_type( 'SaykoAI_Group_Title' );

		if ( ! $wp_customize->get_section( 'saykoai_root_llm_title' ) ) {
			$wp_customize->add_section(
				new SaykoAI_Group_Title(
					$wp_customize,
					'saykoai_root_llm_title',
					array(
						'title'           => esc_html__( 'LLM', 'saykoai-companion' ),
						'priority'        => 10,
						'kind'            => 'option',
						'active_callback' => '__return_true',
					)
				)
			);
			$wp_customize->add_setting(
				'saykoai_root_llm_title_dummy',
				array(
					'sanitize_callback' => '__return_empty_string',
				)
			);
			$wp_customize->add_control(
				'saykoai_root_llm_title_dummy',
				array(
					'type'    => 'hidden',
					'section' => 'saykoai_root_llm_title',
				)
			);
		}

		if ( ( function_exists( 'pmpro_getAllLevels' ) || class_exists( 'PMPro' ) ) && ! $wp_customize->get_section( 'saykoai_root_pmpro_title' ) ) {
			$wp_customize->add_section(
				new SaykoAI_Group_Title(
					$wp_customize,
					'saykoai_root_pmpro_title',
					array(
						'title'           => esc_html__( 'PMPro', 'saykoai-companion' ),
						'priority'        => 20,
						'kind'            => 'option',
						'active_callback' => '__return_true',
					)
				)
			);
			$wp_customize->add_setting(
				'saykoai_root_pmpro_title_dummy',
				array(
					'sanitize_callback' => '__return_empty_string',
				)
			);
			$wp_customize->add_control(
				'saykoai_root_pmpro_title_dummy',
				array(
					'type'    => 'hidden',
					'section' => 'saykoai_root_pmpro_title',
				)
			);
		}
	}

	if ( class_exists( 'SaykoAI_LLM_OpenAI_Customizer' ) ) {
		new SaykoAI_LLM_OpenAI_Customizer( $wp_customize );
	}

	if ( class_exists( 'SaykoAI_LLM_Custom_API_Customizer' ) ) {
		new SaykoAI_LLM_Custom_API_Customizer( $wp_customize );
	}

	$has_theme_controls = class_exists( 'Saykoai_React_Tabs_Control' );

	if ( $has_theme_controls ) {
		saykoai_companion_require_customizer_class(
			'SaykoAI_LLM_Single_Chat_Customizer',
			'includes/customizer/options/llm/single-chat.php',
			$wp_customize
		);
		saykoai_companion_require_customizer_class(
			'SaykoAI_Cursor_Customizer',
			'includes/customizer/options/general/cursor.php',
			$wp_customize
		);
		saykoai_companion_require_customizer_class(
			'SaykoAI_Companion_Layouts_Customizer',
			'includes/customizer/options/layouts.php',
			$wp_customize
		);
	}

	if ( function_exists( 'pmpro_getAllLevels' ) || class_exists( 'PMPro' ) ) {
		saykoai_companion_require_customizer_class(
			'SaykoAI_PMPro_General_Customizer',
			'includes/customizer/options/PMPro/general.php',
			$wp_customize
		);

		if ( $has_theme_controls ) {
			saykoai_companion_require_customizer_class(
				'SaykoAI_PMPro_Membership_Login_Page_Customizer',
				'includes/customizer/options/PMPro/membership-login-page.php',
				$wp_customize
			);
			saykoai_companion_require_customizer_class(
				'SaykoAI_PMPro_Blocks_Customizer',
				'includes/customizer/options/PMPro/blocks.php',
				$wp_customize
			);
			saykoai_companion_require_customizer_class(
				'SaykoAI_PMPro_Blocks_Button_Customizer',
				'includes/customizer/options/PMPro/blocks-button.php',
				$wp_customize
			);
			saykoai_companion_require_customizer_class(
				'SaykoAI_PMPro_Blocks_Tag_A_Customizer',
				'includes/customizer/options/PMPro/blocks-tag-a.php',
				$wp_customize
			);
			saykoai_companion_require_customizer_class(
				'SaykoAI_PMPro_Tables_Customizer',
				'includes/customizer/options/PMPro/tables.php',
				$wp_customize
			);
		}
	}
}

/**
 * Load a companion Customizer class once, then instantiate it.
 *
 * @param string               $class_name Class name.
 * @param string               $relative   Path under the plugin directory.
 * @param WP_Customize_Manager $wp_customize Customizer manager.
 */
function saykoai_companion_require_customizer_class( $class_name, $relative, $wp_customize ) {
	if ( ! class_exists( $class_name ) ) {
		$file = SAYKOAI_COMPANION_PLUGIN_DIR . $relative;
		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}

	if ( class_exists( $class_name ) ) {
		new $class_name( $wp_customize );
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

/**
 * Load live CSS generators that used to live in the theme.
 */
function saykoai_companion_load_live_css_files() {
	static $loaded = false;

	if ( $loaded ) {
		return;
	}

	if ( function_exists( 'get_parent_theme_file_path' ) ) {
		$helper_files = array(
			'/inc/customizer/helpers.php',
			'/inc/customizer/live-preview/helpers.php',
		);
		foreach ( $helper_files as $relative ) {
			if ( function_exists( 'saykoai_extract_number' ) && function_exists( 'saykoai_sanitize_color' ) ) {
				break;
			}
			$theme_helpers = get_parent_theme_file_path( $relative );
			if ( is_readable( $theme_helpers ) ) {
				require_once $theme_helpers;
			}
		}
	}

	if ( ! function_exists( 'saykoai_extract_number' ) || ! function_exists( 'saykoai_sanitize_color' ) ) {
		return;
	}

	$files = array(
		'saykoai_dynamic_css_cursor'                   => 'includes/customizer/live-preview/cursor.php',
		'saykoai_dynamic_css_llm_single_chat'          => 'includes/customizer/live-preview/llm-single-chat.php',
		'saykoai_dynamic_css_pmpro_general'            => 'includes/customizer/live-preview/pmpro/general.php',
		'saykoai_dynamic_css_pmpro_membership_login_page' => 'includes/customizer/live-preview/pmpro/membership-login-page.php',
		'saykoai_dynamic_css_pmpro_blocks_general'     => 'includes/customizer/live-preview/pmpro/blocks-general.php',
		'saykoai_dynamic_css_pmpro_blocks_button'      => 'includes/customizer/live-preview/pmpro/blocks-button.php',
		'saykoai_dynamic_css_pmpro_blocks_tag_a'       => 'includes/customizer/live-preview/pmpro/blocks-tag-a.php',
		'saykoai_dynamic_css_pmpro_tables'             => 'includes/customizer/live-preview/pmpro/tables.php',
		'saykoai_dynamic_css_pmpro_success_tag'        => 'includes/customizer/live-preview/pmpro/success-tag.php',
	);

	foreach ( $files as $function_name => $relative ) {
		if ( function_exists( $function_name ) ) {
			continue;
		}

		$file = SAYKOAI_COMPANION_PLUGIN_DIR . $relative;
		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}

	$loaded = true;
}

/**
 * Build plugin-territory Customizer CSS.
 *
 * @return string
 */
function saykoai_companion_build_dynamic_css() {
	saykoai_companion_load_live_css_files();

	$css = ':root {';
	if ( function_exists( 'saykoai_dynamic_css_cursor' ) ) {
		$css .= saykoai_dynamic_css_cursor();
	}
	if ( function_exists( 'saykoai_dynamic_css_llm_single_chat' ) ) {
		$css .= saykoai_dynamic_css_llm_single_chat();
	}
	$css .= '}';

	$popup_template_id = absint( get_theme_mod( 'pmpro_limit_popup_template_id', 0 ) );
	if ( 0 === $popup_template_id ) {
		if ( function_exists( 'saykoai_dynamic_css_pmpro_general' ) ) {
			$css .= saykoai_dynamic_css_pmpro_general();
		}
		if ( function_exists( 'saykoai_dynamic_css_pmpro_membership_login_page' ) ) {
			$css .= saykoai_dynamic_css_pmpro_membership_login_page();
		}
		if ( function_exists( 'saykoai_dynamic_css_pmpro_blocks_general' ) ) {
			$css .= saykoai_dynamic_css_pmpro_blocks_general();
		}
		if ( function_exists( 'saykoai_dynamic_css_pmpro_blocks_button' ) ) {
			$css .= saykoai_dynamic_css_pmpro_blocks_button();
		}
		if ( function_exists( 'saykoai_dynamic_css_pmpro_blocks_tag_a' ) ) {
			$css .= saykoai_dynamic_css_pmpro_blocks_tag_a();
		}
		if ( function_exists( 'saykoai_dynamic_css_pmpro_tables' ) ) {
			$css .= saykoai_dynamic_css_pmpro_tables();
		}
		if ( function_exists( 'saykoai_dynamic_css_pmpro_success_tag' ) ) {
			$css .= saykoai_dynamic_css_pmpro_success_tag();
		}
	}

	$css = function_exists( 'saykoai_finalize_dynamic_css' ) ? saykoai_finalize_dynamic_css( $css ) : wp_strip_all_tags( $css );
	if ( '' === trim( $css ) || ':root{}' === preg_replace( '/\s+/', '', $css ) ) {
		return '';
	}

	return $css;
}

/**
 * Append companion CSS to the theme dynamic stylesheet when available.
 *
 * @param string $css Theme CSS.
 * @return string
 */
function saykoai_companion_append_dynamic_css( $css ) {
	$extra = saykoai_companion_build_dynamic_css();
	if ( '' === $extra ) {
		return $css;
	}

	$GLOBALS['saykoai_companion_dynamic_css_appended'] = true;

	return $css . $extra;
}
add_filter( 'saykoai_dynamic_css', 'saykoai_companion_append_dynamic_css' );

/**
 * Print plugin-territory Customizer CSS when the theme filter did not run.
 */
function saykoai_companion_output_dynamic_css() {
	if ( ! empty( $GLOBALS['saykoai_companion_dynamic_css_appended'] ) ) {
		return;
	}

	$css = saykoai_companion_build_dynamic_css();
	if ( '' === $css ) {
		return;
	}

	$deps = array();
	if ( wp_style_is( 'saykoai-dynamic-css', 'registered' ) || wp_style_is( 'saykoai-dynamic-css', 'enqueued' ) ) {
		$deps[] = 'saykoai-dynamic-css';
	}

	wp_register_style( 'saykoai-companion-dynamic', false, $deps, SAYKOAI_COMPANION_VERSION );
	wp_enqueue_style( 'saykoai-companion-dynamic' );
	wp_add_inline_style( 'saykoai-companion-dynamic', $css );
}
add_action( 'wp_enqueue_scripts', 'saykoai_companion_output_dynamic_css', 12 );

/**
 * Load the custom cursor script.
 */
function saykoai_companion_enqueue_cursor_script() {
	$path = SAYKOAI_COMPANION_PLUGIN_DIR . 'assets/js/cursor.js';
	if ( ! is_readable( $path ) ) {
		return;
	}

	wp_enqueue_script(
		'saykoai-companion-cursor',
		SAYKOAI_COMPANION_PLUGIN_URL . 'assets/js/cursor.js',
		array(),
		(string) filemtime( $path ),
		true
	);
}
add_action( 'wp_enqueue_scripts', 'saykoai_companion_enqueue_cursor_script', 20 );
