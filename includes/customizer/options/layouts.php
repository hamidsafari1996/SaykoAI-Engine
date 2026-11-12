<?php
/**
 * Theme layout builder Customizer controls.
 *
 * @package SaykoAI_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register builder pickers on the theme Customizer sections.
 */
class SaykoAI_Companion_Layouts_Customizer {

	/**
	 * Constructor.
	 *
	 * @param WP_Customize_Manager $wp_customize Customizer manager.
	 */
	public function __construct( $wp_customize ) {
		$this->register_layout_controls( $wp_customize );
	}

	/**
	 * Register builder buttons and layout selects.
	 *
	 * @param WP_Customize_Manager $wp_customize Customizer manager.
	 * @return void
	 */
	private function register_layout_controls( $wp_customize ) {
		$builder_url = admin_url( 'edit.php?post_type=saykoai_template' );

		$this->add_builder_button(
			$wp_customize,
			'header_builder_button',
			'header_section',
			__( 'Header Builder', 'saykoai-companion' ),
			sprintf(
				/* translators: %s: HTML link to the template builder. */
				__( 'Design your header using Gutenberg blocks. %s', 'saykoai-companion' ),
				'<br><a href="' . esc_url( $builder_url ) . '" class="flex justify-center items-center bg-saykoai-green hover:bg-saykoai-green text-gray-50 dark:text-saykoai-dark-gray-2 font-medium px-4 py-2 w-full !not-italic mt-3" target="_top">' . esc_html__( 'Open Header Builder', 'saykoai-companion' ) . '</a>'
			)
		);
		$this->add_layout_select(
			$wp_customize,
			'saykoai_active_header_layout',
			'header_section',
			'header',
			__( 'Active Header Layout', 'saykoai-companion' ),
			__( 'Choose which header layout to use site-wide. Falls back to the default header if none selected.', 'saykoai-companion' )
		);

		$this->add_builder_button(
			$wp_customize,
			'footer_builder_button',
			'footer_section',
			__( 'Footer Builder', 'saykoai-companion' ),
			sprintf(
				/* translators: %s: HTML link to the template builder. */
				__( 'Design your footer using Gutenberg blocks. %s', 'saykoai-companion' ),
				'<br><a href="' . esc_url( $builder_url ) . '" class="flex justify-center items-center bg-saykoai-green hover:bg-saykoai-green text-gray-50 dark:text-saykoai-dark-gray-2 font-medium px-4 py-2 w-full !not-italic mt-3" target="_top">' . esc_html__( 'Open Footer Builder', 'saykoai-companion' ) . '</a>'
			)
		);
		$this->add_layout_select(
			$wp_customize,
			'saykoai_active_footer_layout',
			'footer_section',
			'footer',
			__( 'Active Footer Layout', 'saykoai-companion' ),
			__( 'Choose which footer layout to use site-wide. Falls back to the default footer if none selected.', 'saykoai-companion' )
		);

		$this->add_builder_button(
			$wp_customize,
			'sidebar_builder_button',
			'saykoai_sidebar_section',
			__( 'Sidebar Builder', 'saykoai-companion' ),
			sprintf(
				/* translators: %s: HTML link to the template builder. */
				__( 'Design your sidebar using Gutenberg blocks. %s', 'saykoai-companion' ),
				'<br><a href="' . esc_url( $builder_url ) . '" class="flex justify-center items-center bg-saykoai-green hover:bg-saykoai-green text-gray-50 dark:text-saykoai-dark-gray-2 font-medium px-4 py-2 w-full !not-italic mt-3" target="_top">' . esc_html__( 'Open Sidebar Builder', 'saykoai-companion' ) . '</a>'
			)
		);
		$this->add_layout_select(
			$wp_customize,
			'saykoai_active_sidebar_layout',
			'saykoai_sidebar_section',
			'sidebar',
			__( 'Active Sidebar Layout', 'saykoai-companion' ),
			__( 'Choose which sidebar layout to use site-wide. Falls back to the default sidebar if none selected.', 'saykoai-companion' )
		);

		$this->add_builder_button(
			$wp_customize,
			'single_post_builder_button',
			'saykoai_single_post_section',
			__( 'Single Post Builder', 'saykoai-companion' ),
			sprintf(
				/* translators: %s: HTML link to the template builder. */
				__( 'Design your single post layout using Gutenberg blocks. %s', 'saykoai-companion' ),
				'<br><a href="' . esc_url( $builder_url ) . '" class="flex justify-center items-center bg-saykoai-green hover:bg-saykoai-green text-gray-50 dark:text-saykoai-dark-gray-2 font-medium px-4 py-2 w-full !not-italic mt-3" target="_top">' . esc_html__( 'Open Single Post Builder', 'saykoai-companion' ) . '</a>'
			)
		);
		$this->add_layout_select(
			$wp_customize,
			'saykoai_active_single_post_layout',
			'saykoai_single_post_section',
			'single_post',
			__( 'Active Single Post Layout', 'saykoai-companion' ),
			__( 'Choose which single post layout to use. Falls back to the default layout if none selected.', 'saykoai-companion' )
		);

		if ( $wp_customize->get_section( 'saykoai_404_section' ) ) {
			$this->add_builder_button(
				$wp_customize,
				'error_404_builder_button',
				'saykoai_404_section',
				__( 'Template Builder', 'saykoai-companion' ),
				sprintf(
					/* translators: %s: HTML link to the template builder. */
					__( 'Design your 404 page layout using Gutenberg blocks. %s', 'saykoai-companion' ),
					'<br><a href="' . esc_url( $builder_url ) . '" class="flex justify-center items-center bg-saykoai-green hover:bg-saykoai-green text-gray-50 dark:text-saykoai-dark-gray-2 font-medium px-4 py-2 w-full !not-italic mt-3" target="_top">' . esc_html__( 'Open Template Builder', 'saykoai-companion' ) . '</a>'
				)
			);
			$this->add_layout_select(
				$wp_customize,
				'error_404_template_id',
				'saykoai_404_section',
				'layout',
				__( '404 Template', 'saykoai-companion' ),
				__( 'Choose a Template Builder item to render on the 404 page.', 'saykoai-companion' ),
				array(
					'default'           => 0,
					'sanitize_callback' => 'absint',
					'transport'         => 'refresh',
					'empty_label'       => __( '— Select Template —', 'saykoai-companion' ),
				)
			);
		}

		$archive_selects = array(
			array(
				'id'          => 'saykoai_active_blog_layout',
				'section'     => 'saykoai_blog_section',
				'layout_mod'  => 'blog_layout',
				'description' => __( 'Lists Template Builder items with Driver Type set to Layout. Used with the Gutenberg blog layout.', 'saykoai-companion' ),
			),
			array(
				'id'          => 'saykoai_active_category_layout',
				'section'     => 'saykoai_categories_section',
				'layout_mod'  => 'categories_layout',
				'description' => __( 'Lists Template Builder items with Driver Type set to Layout. Used with the Gutenberg category layout.', 'saykoai-companion' ),
			),
			array(
				'id'          => 'saykoai_active_search_layout',
				'section'     => 'saykoai_search_section',
				'layout_mod'  => 'search_layout',
				'description' => __( 'Lists Template Builder items with Driver Type set to Layout. Used with the Gutenberg search layout.', 'saykoai-companion' ),
			),
			array(
				'id'          => 'saykoai_active_author_layout',
				'section'     => 'saykoai_author_section',
				'layout_mod'  => 'author_layout',
				'description' => __( 'Lists Template Builder items with Driver Type set to Layout. Used with the Gutenberg author layout.', 'saykoai-companion' ),
			),
		);

		foreach ( $archive_selects as $archive ) {
			if ( ! $wp_customize->get_section( $archive['section'] ) ) {
				continue;
			}

			$this->add_layout_select(
				$wp_customize,
				$archive['id'],
				$archive['section'],
				'layout',
				__( 'Layout Template', 'saykoai-companion' ),
				$archive['description'],
				array(
					'active_callback' => $this->gutenberg_layout_callback( $archive['layout_mod'] ),
				)
			);
		}

		if ( class_exists( 'Saykoai_React_Tabs_Control' ) ) {
			Saykoai_React_Tabs_Control::add_control_to_tab( 'header_builder_button', 'general' );
			Saykoai_React_Tabs_Control::add_control_to_tab( 'saykoai_active_header_layout', 'general' );
			Saykoai_React_Tabs_Control::add_control_to_tab( 'sidebar_builder_button', 'general' );
			Saykoai_React_Tabs_Control::add_control_to_tab( 'saykoai_active_sidebar_layout', 'general' );
			Saykoai_React_Tabs_Control::add_control_to_tab( 'single_post_builder_button', 'general' );
			Saykoai_React_Tabs_Control::add_control_to_tab( 'saykoai_active_single_post_layout', 'general' );
			Saykoai_React_Tabs_Control::add_control_to_tab( 'saykoai_active_blog_layout', 'general' );
			Saykoai_React_Tabs_Control::add_control_to_tab( 'saykoai_active_category_layout', 'general' );
			Saykoai_React_Tabs_Control::add_control_to_tab( 'saykoai_active_search_layout', 'general' );
			Saykoai_React_Tabs_Control::add_control_to_tab( 'saykoai_active_author_layout', 'general' );
		}

		if ( isset( $wp_customize->selective_refresh ) ) {
			$wp_customize->selective_refresh->add_partial(
				'saykoai_active_header_layout',
				array(
					'selector'        => '#sa-masthead',
					'render_callback' => static function () {
						ob_start();
						if ( function_exists( 'saykoai_header' ) ) {
							saykoai_header();
						}
						return ob_get_clean();
					},
				)
			);
			$wp_customize->selective_refresh->add_partial(
				'saykoai_active_footer_layout',
				array(
					'selector'        => '#sa-colophon',
					'render_callback' => static function () {
						ob_start();
						if ( function_exists( 'saykoai_footer' ) ) {
							saykoai_footer();
						}
						return ob_get_clean();
					},
				)
			);
			$wp_customize->selective_refresh->add_partial(
				'saykoai_active_single_post_layout',
				array(
					'selector'        => '.single-post',
					'render_callback' => static function () {
						return '';
					},
				)
			);
		}
	}

	/**
	 * Hidden control that prints a builder admin link.
	 *
	 * @param WP_Customize_Manager $wp_customize Customizer manager.
	 * @param string               $id           Setting ID.
	 * @param string               $section      Section ID.
	 * @param string               $label        Control label.
	 * @param string               $description  Control description HTML.
	 * @return void
	 */
	private function add_builder_button( $wp_customize, $id, $section, $label, $description ) {
		if ( ! $wp_customize->get_section( $section ) ) {
			return;
		}

		$wp_customize->add_setting(
			$id,
			array(
				'sanitize_callback' => '__return_empty_string',
			)
		);

		$wp_customize->add_control(
			$id,
			array(
				'section'     => $section,
				'label'       => $label,
				'description' => $description,
				'type'        => 'hidden',
			)
		);
	}

	/**
	 * Select box of Template Builder items for a driver type.
	 *
	 * @param WP_Customize_Manager $wp_customize Customizer manager.
	 * @param string               $id           Setting ID.
	 * @param string               $section      Section ID.
	 * @param string               $driver_type  Template driver meta value.
	 * @param string               $label        Control label.
	 * @param string               $description  Control description.
	 * @param array                $args         Optional overrides.
	 * @return void
	 */
	private function add_layout_select( $wp_customize, $id, $section, $driver_type, $label, $description, $args = array() ) {
		if ( ! $wp_customize->get_section( $section ) || ! class_exists( 'Saykoai_Select_Box_Control' ) ) {
			return;
		}

		$args = wp_parse_args(
			$args,
			array(
				'default'           => '',
				'sanitize_callback' => array( 'Saykoai_Select_Box_Control', 'sanitize_select_box' ),
				'transport'         => 'postMessage',
				'empty_label'       => __( '— Default —', 'saykoai-companion' ),
				'active_callback'   => null,
			)
		);

		$wp_customize->add_setting(
			$id,
			array(
				'default'           => $args['default'],
				'transport'         => $args['transport'],
				'sanitize_callback' => $args['sanitize_callback'],
			)
		);

		$control_args = array(
			'label'       => $label,
			'description' => $description,
			'section'     => $section,
			'choices'     => $this->get_layout_choices( $driver_type, $args['empty_label'] ),
		);

		if ( $args['active_callback'] ) {
			$control_args['active_callback'] = $args['active_callback'];
		}

		$wp_customize->add_control(
			new Saykoai_Select_Box_Control(
				$wp_customize,
				$id,
				$control_args
			)
		);
	}

	/**
	 * Layout choices for a driver type.
	 *
	 * @param string $driver_type Template driver meta value.
	 * @param string $empty_label First empty option label.
	 * @return array
	 */
	private function get_layout_choices( $driver_type, $empty_label ) {
		$choices = array(
			'' => $empty_label,
		);

		if ( 0 === $empty_label || '0' === $empty_label ) {
			$choices = array(
				0 => $empty_label,
			);
		}

		if ( __( '— Select Template —', 'saykoai-companion' ) === $empty_label ) {
			$choices = array(
				0 => $empty_label,
			);
		}

		$layouts = get_posts(
			array(
				'post_type'      => 'saykoai_template',
				'posts_per_page' => -1,
				'post_status'    => array( 'publish', 'draft' ),
				'orderby'        => 'title',
				'order'          => 'ASC',
				'meta_query'     => array(
					array(
						'key'   => 'saykoai_template_driver_type',
						'value' => $driver_type,
					),
				),
			)
		);

		if ( is_wp_error( $layouts ) || empty( $layouts ) ) {
			return $choices;
		}

		foreach ( $layouts as $layout ) {
			if ( ! $layout || ! is_object( $layout ) || ! isset( $layout->ID ) ) {
				continue;
			}

			$choices[ (string) $layout->ID ] = $layout->post_title . ( 'publish' === $layout->post_status ? '' : ' (' . ucfirst( $layout->post_status ) . ')' );
		}

		return $choices;
	}

	/**
	 * Show a control only when a layout radio is set to Gutenberg.
	 *
	 * @param string $setting_id Layout setting ID.
	 * @return callable
	 */
	private function gutenberg_layout_callback( $setting_id ) {
		return static function ( $control ) use ( $setting_id ) {
			$setting = $control->manager->get_setting( $setting_id );
			if ( ! $setting ) {
				return false;
			}

			$raw  = $setting->value();
			$data = is_string( $raw ) ? json_decode( $raw, true ) : $raw;

			return is_array( $data ) && isset( $data['selected'] ) && 'gutenberg' === $data['selected'];
		};
	}
}
