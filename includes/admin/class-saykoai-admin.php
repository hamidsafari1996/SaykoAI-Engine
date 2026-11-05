<?php
/**
 * SaykoAI Admin Dashboard
 *
 * @package SaykoAI
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * SaykoAI Admin class
 */
class SaykoAI_Admin {

	/**
	 * Constructor
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ), 0 );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_menu_icon_styles' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_enqueue_scripts' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_theme_installer_scripts' ) );
		add_action( 'wp_ajax_saykoai_toggle_option', array( $this, 'ajax_toggle_option' ) );
	}

	/**
	 * Add admin menu
	 */
	public function add_admin_menu() {
		add_menu_page(
			__( 'SaykoAI Dashboard', 'saykoai-companion' ),
			__( 'SaykoAI', 'saykoai-companion' ),
			'manage_options',
			'saykoai-dashboard',
			array( $this, 'admin_page' ),
			saykoai_companion_admin_url( 'images/saykologo.svg' ),
			80
		);

		// Dashboard submenu
		add_submenu_page(
			'saykoai-dashboard',
			__( 'Dashboard', 'saykoai-companion' ),
			__( 'Dashboard', 'saykoai-companion' ),
			'manage_options',
			'saykoai-dashboard',
			array( $this, 'admin_page' )
		);

	}
	/**
	 * Output inline styles so the custom menu icon matches other admin icons (20px)
	 * Uses ::after to render the icon for consistent size inside and outside the dashboard panel.
	 */
	public function admin_menu_icon_styles() {
		$icon_url = esc_url( saykoai_companion_admin_url( 'images/saykologo.svg' ) );
		$css      = '
			#adminmenu li#toplevel_page_saykoai-dashboard .wp-menu-image {
				position: relative;
				background: none !important;
			}
			#adminmenu li#toplevel_page_saykoai-dashboard .wp-menu-image img {
				display: none !important;
			}
			#adminmenu li#toplevel_page_saykoai-dashboard .wp-menu-image::after {
				content: "" !important;
				display: block !important;
				position: absolute;
				left: 50%;
				top: 50%;
				transform: translate(-50%, -50%);
				width: 20px !important;
				height: 20px !important;
				background-image: url("' . $icon_url . '");
				background-size: 20px 20px !important;
				background-position: center;
				background-repeat: no-repeat;
			}
			#adminmenu span.fs-submenu-item.fs-sub:before{
				content: none;
			}
		';

		wp_register_style( 'saykoai-admin-menu', false, array(), SAYKOAI_COMPANION_VERSION );
		wp_enqueue_style( 'saykoai-admin-menu' );
		wp_add_inline_style( 'saykoai-admin-menu', $css );
	}

	/**
	 * Enqueue admin scripts and styles
	 */
	public function admin_enqueue_scripts( $hook ) {
		// Only load styles and scripts on the SaykoAI dashboard page
		if ( 'toplevel_page_saykoai-dashboard' !== $hook && 'saykoai-dashboard_page_saykoai-dashboard' !== $hook ) {
			return;
		}

		if ( ! SaykoAI_Theme_Installer::should_show_companion_features() ) {
			wp_enqueue_style( 'common' );
			wp_enqueue_style( 'saykoai-admin', saykoai_companion_admin_url( 'css/admin-min.css' ), array( 'common' ), SAYKOAI_COMPANION_VERSION );
			return;
		}

		wp_enqueue_style( 'common' );
		wp_enqueue_style( 'saykoai-admin', saykoai_companion_admin_url( 'css/admin-min.css' ), array( 'common' ), SAYKOAI_COMPANION_VERSION );

		// Enqueue admin dashboard script
		wp_enqueue_script(
			'saykoai-admin-dashboard',
			saykoai_companion_admin_url( 'js/admin-dashboard.js' ),
			array( 'jquery', 'wp-i18n' ),
			SAYKOAI_COMPANION_VERSION,
			true
		);

		if ( class_exists( '\SaykoAI\Companion\Support\I18n' ) ) {
			\SaykoAI\Companion\Support\I18n::setScriptTranslations( 'saykoai-admin-dashboard' );
		}

		// Enqueue jQuery (should already be loaded, but ensure it)
		wp_enqueue_script( 'jquery' );

		// Localize script for admin dashboard (custom fonts, changelog, etc.)
		$current_tab = $this->get_current_tab();

		if ( 'useful-plugins' === $current_tab ) {
			wp_enqueue_script(
				'saykoai-useful-plugins',
				saykoai_companion_admin_url( 'js/useful-plugins.js' ),
				array( 'jquery' ),
				SAYKOAI_COMPANION_VERSION,
				true
			);

			wp_localize_script(
				'saykoai-useful-plugins',
				'saykoaiUsefulPlugins',
				array(
					'ajax_url' => admin_url( 'admin-ajax.php' ),
					'nonce'    => wp_create_nonce( SaykoAI_Useful_Plugins::NONCE_ACTION ),
					'i18n'     => array(
						'installing'    => __( 'Installing…', 'saykoai-companion' ),
						'activating'    => __( 'Activating…', 'saykoai-companion' ),
						'deactivating'  => __( 'Deactivating…', 'saykoai-companion' ),
						'generic_error' => __( 'Something went wrong. Please try again.', 'saykoai-companion' ),
						'coming_soon'   => __( 'This feature will soon be available through the official WordPress.org repository.', 'saykoai-companion' ),
					),
				)
			);
		}

		if ( 'starter-sites' === $current_tab ) {
			require_once saykoai_companion_admin_path( 'starter-sites/class-starter-license.php' );

			wp_enqueue_script(
				'saykoai-starter-sites',
				saykoai_companion_admin_url( 'js/starter-sites.js' ),
				array( 'jquery', 'wp-i18n' ),
				SAYKOAI_COMPANION_VERSION,
				true
			);

			if ( class_exists( '\SaykoAI\Companion\Support\I18n' ) ) {
				\SaykoAI\Companion\Support\I18n::setScriptTranslations( 'saykoai-starter-sites' );
			}

			wp_localize_script(
				'saykoai-starter-sites',
				'saykoaiStarterSites',
				array(
					'ajax_url'  => admin_url( 'admin-ajax.php' ),
					'nonce'     => wp_create_nonce( 'saykoai_starter_sites' ),
					'home_url'  => home_url( '/' ),
					'blocksLicensed'   => SaykoAI_Starter_License::has_valid_license(),
					'pricing_url'      => 'https://saykoai.site/#Pricing',
					'pluginMap'        => SaykoAI_Admin::get_starter_plugin_names(),
					'excludedPlugins'  => SaykoAI_Admin::get_starter_wizard_excluded_plugins(),
					'bundledPlugins'   => SaykoAI_Admin::get_starter_bundled_plugins(),
					'i18n'      => array(
						'import_content'       => __( 'Import Content', 'saykoai-companion' ),
						'import_content_desc'  => __( 'This will import posts, pages, comments, navigation menus, custom fields, terms and custom posts.', 'saykoai-companion' ),
						'import_settings'      => __( 'Import Settings', 'saykoai-companion' ),
						'import_settings_desc' => __( 'Import theme customizer settings and widgets.', 'saykoai-companion' ),
						'cleanup'              => __( 'Cleanup previous settings and content', 'saykoai-companion' ),
						'cleanup_desc'         => __( 'This option will remove the previous imported content and will perform a fresh and clean install.', 'saykoai-companion' ),
						'plugins_title'        => __( 'Install & Activate Plugins', 'saykoai-companion' ),
						'plugins_desc'         => __( 'The following plugins are required for this starter site in order to work properly.', 'saykoai-companion' ),
						'installing'           => __( 'Installing', 'saykoai-companion' ),
						'installing_desc'      => __( 'Please be patient and do not refresh this page. The import process may take a while depending on your server.', 'saykoai-companion' ),
						'back'                 => __( 'Back', 'saykoai-companion' ),
						'next'                 => __( 'Next', 'saykoai-companion' ),
						'install'              => __( 'Install', 'saykoai-companion' ),
						'preview'              => __( 'Preview', 'saykoai-companion' ),
						'import'               => __( 'Import', 'saykoai-companion' ),
						'modify'               => __( 'Modify', 'saykoai-companion' ),
						'close'                => __( 'Close', 'saykoai-companion' ),
						'view_site'            => __( 'View Site', 'saykoai-companion' ),
						'retry'                => __( 'Try Again', 'saykoai-companion' ),
						'complete'             => __( 'Import Complete!', 'saykoai-companion' ),
						'complete_desc'        => __( 'Your starter site has been imported successfully.', 'saykoai-companion' ),
						'error'                => __( 'Import Failed', 'saykoai-companion' ),
						'generic_error'        => __( 'Something went wrong during the import. Please try again.', 'saykoai-companion' ),
						'fetching'             => __( 'Fetching demo package…', 'saykoai-companion' ),
						'registering'          => __( 'Preparing demo…', 'saykoai-companion' ),
						'plugins_step'         => __( 'Installing plugins…', 'saykoai-companion' ),
						'erase_step'           => __( 'Cleaning previous content…', 'saykoai-companion' ),
						'options_step'         => __( 'Importing settings…', 'saykoai-companion' ),
						'widgets_step'         => __( 'Importing widgets…', 'saykoai-companion' ),
						'content_step'         => __( 'Importing content…', 'saykoai-companion' ),
						'fluentforms_step'     => __( 'Importing Fluent Forms…', 'saykoai-companion' ),
						'finish_step'          => __( 'Finishing import…', 'saykoai-companion' ),
						'pro_purchase_title'   => __( 'This is a Pro starter site', 'saykoai-companion' ),
						'pro_purchase_desc'    => __( 'Purchase SaykoAI Blocks to unlock this starter site and get instant access to premium demos and AI Gutenberg blocks.', 'saykoai-companion' ),
						'pro_purchase_cta'     => __( 'Get SaykoAI Blocks', 'saykoai-companion' ),
						'modify_delete_confirm' => __( 'This will permanently delete all posts and pages, restore the default WordPress content (Hello world!, Sample Page, etc.), and reset Customizer settings to their defaults. Plugins will not be changed. Continue?', 'saykoai-companion' ),
						'modify_deleting'       => __( 'Resetting content and Customizer settings…', 'saykoai-companion' ),
						'cancel'               => __( 'Cancel', 'saykoai-companion' ),
					),
				)
			);
		}

		wp_localize_script( 'saykoai-admin-dashboard', 'saykoaiAdminDashboard', array(
			'ajax_url'     => admin_url( 'admin-ajax.php' ),
			'font_nonce'   => wp_create_nonce( 'saykoai_custom_fonts' ),
			'toggle_nonce' => wp_create_nonce( 'saykoai_admin_toggle' ),
			'i18n'         => array(
				'preload'          => __( 'Preload', 'saykoai-companion' ),
				'delete_font'      => __( 'Delete this font?', 'saykoai-companion' ),
				'no_fonts_yet'     => __( 'No custom fonts yet. Add one above.', 'saykoai-companion' ),
				'error_label'      => __( 'Error', 'saykoai-companion' ),
				'request_failed'   => __( 'Request failed.', 'saykoai-companion' ),
				'select_woff2'     => __( 'Please select a .woff2 font file.', 'saykoai-companion' ),
				'font_added'       => __( 'Font added successfully.', 'saykoai-companion' ),
				'upload_failed'    => __( 'Upload failed.', 'saykoai-companion' ),
				'uploading'        => __( 'Uploading...', 'saykoai-companion' ),
				'add_font'         => __( 'Add Font', 'saykoai-companion' ),
				'delete_btn'       => __( 'Delete', 'saykoai-companion' ),
			),
		) );
	}

	/**
	 * Enqueue theme installer assets when the SaykoAI theme is missing.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_theme_installer_scripts( $hook ) {
		if ( ! class_exists( 'SaykoAI_Theme_Installer' ) ) {
			return;
		}

		SaykoAI_Theme_Installer::enqueue_scripts( $hook );
	}

	/**
	 * Plugins that must install successfully during demo import (bundled / critical).
	 *
	 * SaykoAI Blocks and Companion are excluded from the wizard; users install those separately.
	 *
	 * @return string[]
	 */
	public static function get_starter_required_plugins() {
		return apply_filters( 'saykoai_starter_required_plugins', array() );
	}

	/**
	 * Plugins omitted from the starter sites import wizard and install step.
	 *
	 * @return string[]
	 */
	public static function get_starter_wizard_excluded_plugins() {
		return apply_filters(
			'saykoai_starter_wizard_excluded_plugins',
			array(
				'saykoai-blocks',
				'saykoai-companion',
				'saykoai-engine',
				'paid-memberships-pro',
				'pmpro-update-manager',
			)
		);
	}

	/**
	 * Remove wizard-excluded plugins from a slug list.
	 *
	 * @param string[] $plugins Plugin slugs.
	 * @return string[]
	 */
	public static function filter_starter_wizard_plugins( array $plugins ) {
		$excluded = array_flip( self::get_starter_wizard_excluded_plugins() );

		return array_values(
			array_unique(
				array_filter(
					array_map( 'sanitize_key', $plugins ),
					static function ( $slug ) use ( $excluded ) {
						return $slug && ! isset( $excluded[ $slug ] );
					}
				)
			)
		);
	}

	/**
	 * Bundled plugins not available on WordPress.org.
	 *
	 * @return string[]
	 */
	public static function get_starter_bundled_plugins() {
		return apply_filters(
			'saykoai_starter_bundled_plugins',
			array(
				'saykoai-blocks',
				'saykoai-companion',
			)
		);
	}

	/**
	 * Human-readable plugin names for starter sites wizard.
	 *
	 * @return array<string, string>
	 */
	public static function get_starter_plugin_names() {
		return array(
			'gutenberg'                                      => 'Gutenberg',
			'stackable-ultimate-gutenberg-blocks'            => 'Stackable - Gutenberg Blocks',
			'wpforms-lite'                                   => 'WPForms - Contact Form',
			'woocommerce'                                    => 'WooCommerce',
			'elementor'                                      => 'Elementor',
			'advanced-custom-fields'                         => 'Advanced Custom Fields (ACF)',
			'greenshift-animation-and-page-builder-blocks'   => 'Greenshift – Gutenberg Blocks',
			'greenshiftquery'                                => 'Greenshift Query',
			'saykoai-blocks'                                 => 'SaykoAI Blocks',
			'saykoai-companion'                                 => 'SaykoAI Companion',
			'paid-memberships-pro'                           => 'Paid Memberships Pro',
			'pmpro-update-manager'                           => 'PMPro Update Manager',
			'fluentform'                                     => 'Fluent Forms',
			'translatepress-multilingual'                    => 'TranslatePress',
		);
	}

	/**
	 * AJAX handler to toggle boolean options from admin toggles
	 */
	public function ajax_toggle_option() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'saykoai-companion' ) ), 403 );
		}
		check_ajax_referer( 'saykoai_admin_toggle', 'nonce' );
		$option = isset( $_POST['option'] ) ? sanitize_key( wp_unslash( $_POST['option'] ) ) : '';
		$value  = isset( $_POST['value'] ) ? absint( wp_unslash( $_POST['value'] ) ) : 0;
		// Whitelist options that can be toggled
		$allowed = array(
			'saykoai_enable_product_reviews',
		);
		if ( ! in_array( $option, $allowed, true ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid option', 'saykoai-companion' ) ), 400 );
		}
		update_option( $option, (bool) $value );
		wp_send_json_success( array( 'saved' => true ) );
	}

	/**
	 * Get available tabs
	 */
	private function get_tabs() {
		return array(
			'home'           => __( 'Home', 'saykoai-companion' ),
			'starter-sites'  => __( 'Starter Sites', 'saykoai-companion' ),
			'extensions'     => __( 'Extensions', 'saykoai-companion' ),
			'useful-plugins' => __( 'Useful Plugins', 'saykoai-companion' ),
			'changelog'      => __( 'Changelog', 'saykoai-companion' ),
		);
	}

	/**
	 * Build a nonce-protected URL for a dashboard tab.
	 *
	 * @param string $tab_key Tab slug.
	 * @return string
	 */
	private function get_tab_url( $tab_key ) {
		return wp_nonce_url(
			admin_url( 'admin.php?page=saykoai-dashboard&tab=' . rawurlencode( $tab_key ) ),
			'saykoai_admin_nonce'
		);
	}

	/**
	 * Get current tab from the request.
	 *
	 * @return string
	 */
	private function get_current_tab() {
		$tabs = $this->get_tabs();
		$tab  = 'home';

		if ( isset( $_GET['_wpnonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'saykoai_admin_nonce' ) ) {
			$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'home';
		} elseif ( current_user_can( 'manage_options' ) && isset( $_GET['tab'] ) ) {
			// Fallback for legacy/bookmarked tab URLs on this capability-protected screen.
			$tab = sanitize_key( wp_unslash( $_GET['tab'] ) );
		}

		return array_key_exists( $tab, $tabs ) ? $tab : 'home';
	}

	/**
	 * Render admin page
	 */
	public function admin_page() {
		$theme_installed = SaykoAI_Theme_Installer::should_show_companion_features();
		$current_tab     = $this->get_current_tab();
		$tabs            = $this->get_tabs();
		?>
		<div class="wrap">
			<!-- Header Section with Logo and Description - Above all tabs -->
			<div class="bg-gray-100 -mx-5 -mt-2">
				<div class="max-w-6xl mx-auto px-6 border-x-[.5px] border-stone-300 pt-24 pb-10">
					<div class="text-center">
						<div class="flex items-center justify-center mb-6">
							<div class="flex items-center justify-center">
								<svg width="86" height="89" viewBox="0 0 86 89" fill="none" xmlns="http://www.w3.org/2000/svg">
									<g filter="url(#filter0_f_220_34)">
									<g clip-path="url(#paint0_angular_220_34_clip_path)" data-figma-skip-parse="true"><g transform="matrix(-0.0232548 -0.0235108 0.0235108 -0.0232548 43.0687 48.7499)"><foreignObject x="-1401.29" y="-1401.29" width="2802.59" height="2802.59"><div xmlns="http://www.w3.org/1999/xhtml" style="background:conic-gradient(from 90deg,rgba(51, 169, 240, 1) 0deg,rgba(68, 98, 227, 1) 72deg,rgba(106, 62, 199, 1) 108deg,rgba(194, 90, 200, 1) 144deg,rgba(242, 46, 56, 1) 180deg,rgba(250, 151, 107, 1) 216deg,rgba(51, 169, 240, 1) 360deg);height:100%;width:100%;opacity:1"></div></foreignObject></g></g><path d="M56.2 18.4999H29.8C18.8648 18.4999 10 27.3647 10 38.2999V59.1999C10 70.1352 18.8648 78.9999 29.8 78.9999H56.2C67.1352 78.9999 76 70.1352 76 59.1999V38.2999C76 27.3647 67.1352 18.4999 56.2 18.4999Z" data-figma-gradient-fill="{&#34;type&#34;:&#34;GRADIENT_ANGULAR&#34;,&#34;stops&#34;:[{&#34;color&#34;:{&#34;r&#34;:0.20000000298023224,&#34;g&#34;:0.66274511814117432,&#34;b&#34;:0.94117647409439087,&#34;a&#34;:1.0},&#34;position&#34;:0.0},{&#34;color&#34;:{&#34;r&#34;:0.26666668057441711,&#34;g&#34;:0.38431373238563538,&#34;b&#34;:0.89019608497619629,&#34;a&#34;:1.0},&#34;position&#34;:0.20000000298023224},{&#34;color&#34;:{&#34;r&#34;:0.41568627953529358,&#34;g&#34;:0.24313725531101227,&#34;b&#34;:0.78039216995239258,&#34;a&#34;:1.0},&#34;position&#34;:0.30000001192092896},{&#34;color&#34;:{&#34;r&#34;:0.76078432798385620,&#34;g&#34;:0.35294118523597717,&#34;b&#34;:0.78431373834609985,&#34;a&#34;:1.0},&#34;position&#34;:0.40000000596046448},{&#34;color&#34;:{&#34;r&#34;:0.94901961088180542,&#34;g&#34;:0.18039216101169586,&#34;b&#34;:0.21960784494876862,&#34;a&#34;:1.0},&#34;position&#34;:0.50},{&#34;color&#34;:{&#34;r&#34;:0.98039215803146362,&#34;g&#34;:0.59215688705444336,&#34;b&#34;:0.41960784792900085,&#34;a&#34;:1.0},&#34;position&#34;:0.60000002384185791},{&#34;color&#34;:{&#34;r&#34;:0.20000000298023224,&#34;g&#34;:0.66274511814117432,&#34;b&#34;:0.94117647409439087,&#34;a&#34;:1.0},&#34;position&#34;:1.0}],&#34;stopsVar&#34;:[{&#34;color&#34;:{&#34;r&#34;:0.20000000298023224,&#34;g&#34;:0.66274511814117432,&#34;b&#34;:0.94117647409439087,&#34;a&#34;:1.0},&#34;position&#34;:0.0},{&#34;color&#34;:{&#34;r&#34;:0.26666668057441711,&#34;g&#34;:0.38431373238563538,&#34;b&#34;:0.89019608497619629,&#34;a&#34;:1.0},&#34;position&#34;:0.20000000298023224},{&#34;color&#34;:{&#34;r&#34;:0.41568627953529358,&#34;g&#34;:0.24313725531101227,&#34;b&#34;:0.78039216995239258,&#34;a&#34;:1.0},&#34;position&#34;:0.30000001192092896},{&#34;color&#34;:{&#34;r&#34;:0.76078432798385620,&#34;g&#34;:0.35294118523597717,&#34;b&#34;:0.78431373834609985,&#34;a&#34;:1.0},&#34;position&#34;:0.40000000596046448},{&#34;color&#34;:{&#34;r&#34;:0.94901961088180542,&#34;g&#34;:0.18039216101169586,&#34;b&#34;:0.21960784494876862,&#34;a&#34;:1.0},&#34;position&#34;:0.50},{&#34;color&#34;:{&#34;r&#34;:0.98039215803146362,&#34;g&#34;:0.59215688705444336,&#34;b&#34;:0.41960784792900085,&#34;a&#34;:1.0},&#34;position&#34;:0.60000002384185791},{&#34;color&#34;:{&#34;r&#34;:0.20000000298023224,&#34;g&#34;:0.66274511814117432,&#34;b&#34;:0.94117647409439087,&#34;a&#34;:1.0},&#34;position&#34;:1.0}],&#34;transform&#34;:{&#34;m00&#34;:-46.509525299072266,&#34;m01&#34;:47.021549224853516,&#34;m02&#34;:42.812717437744141,&#34;m10&#34;:-47.021560668945312,&#34;m11&#34;:-46.5095214843750,&#34;m12&#34;:95.515472412109375},&#34;opacity&#34;:1.0,&#34;blendMode&#34;:&#34;NORMAL&#34;,&#34;visible&#34;:true}"/>
									</g>
									<g id="left-eye">
									<path d="M36.4 44.8999C36.4 41.2548 33.4451 38.2999 29.8 38.2999C26.155 38.2999 23.2 41.2548 23.2 44.8999V58.0999C23.2 61.7449 26.155 64.6999 29.8 64.6999C33.4451 64.6999 36.4 61.7449 36.4 58.0999V44.8999Z" fill="#111111"/>
									</g>
									<g id="right-eye">
									<path d="M62.7999 44.8999C62.7999 41.2548 59.845 38.2999 56.1999 38.2999C52.5548 38.2999 49.5999 41.2548 49.5999 44.8999V58.0999C49.5999 61.7449 52.5548 64.6999 56.1999 64.6999C59.845 64.6999 62.7999 61.7449 62.7999 58.0999V44.8999Z" fill="#111111"/>
									</g>
									<g filter="url(#filter1_f_220_34)">
									<g clip-path="url(#paint1_angular_220_34_clip_path)" data-figma-skip-parse="true"><g transform="matrix(0.0275 0 0 0.0044 43 11.9)"><foreignObject x="-2136.36" y="-2136.36" width="4272.73" height="4272.73"><div xmlns="http://www.w3.org/1999/xhtml" style="background:conic-gradient(from 90deg,rgba(51, 169, 240, 1) 0deg,rgba(68, 98, 227, 1) 72deg,rgba(106, 62, 199, 1) 108deg,rgba(242, 46, 56, 1) 144deg,rgba(194, 90, 200, 1) 180deg,rgba(250, 151, 107, 1) 216deg,rgba(51, 169, 240, 1) 360deg);height:100%;width:100%;opacity:1"></div></foreignObject></g></g><path d="M14.1523 14.1943C12.9894 14.9386 12.65 16.4847 13.3943 17.6476C14.1386 18.8106 15.6847 19.15 16.8476 18.4057L15.5 16.3L14.1523 14.1943ZM69.1523 18.4057C70.3153 19.15 71.8614 18.8106 72.6056 17.6476C73.3499 16.4847 73.0105 14.9386 71.8476 14.1943L70.5 16.3L69.1523 18.4057ZM15.5 16.3L16.8476 18.4057C25.6883 12.7476 34.3942 10 43 10C51.6057 10 60.3116 12.7476 69.1523 18.4057L70.5 16.3L71.8476 14.1943C62.355 8.11907 52.7275 5 43 5C33.2724 5 23.6449 8.11907 14.1523 14.1943L15.5 16.3Z" data-figma-gradient-fill="{&#34;type&#34;:&#34;GRADIENT_ANGULAR&#34;,&#34;stops&#34;:[{&#34;color&#34;:{&#34;r&#34;:0.20000000298023224,&#34;g&#34;:0.66274511814117432,&#34;b&#34;:0.94117647409439087,&#34;a&#34;:1.0},&#34;position&#34;:0.0},{&#34;color&#34;:{&#34;r&#34;:0.26666668057441711,&#34;g&#34;:0.38431373238563538,&#34;b&#34;:0.89019608497619629,&#34;a&#34;:1.0},&#34;position&#34;:0.20000000298023224},{&#34;color&#34;:{&#34;r&#34;:0.41568627953529358,&#34;g&#34;:0.24313725531101227,&#34;b&#34;:0.78039216995239258,&#34;a&#34;:1.0},&#34;position&#34;:0.30000001192092896},{&#34;color&#34;:{&#34;r&#34;:0.94901961088180542,&#34;g&#34;:0.18039216101169586,&#34;b&#34;:0.21960784494876862,&#34;a&#34;:1.0},&#34;position&#34;:0.40000000596046448},{&#34;color&#34;:{&#34;r&#34;:0.76078432798385620,&#34;g&#34;:0.35294118523597717,&#34;b&#34;:0.78431373834609985,&#34;a&#34;:1.0},&#34;position&#34;:0.50},{&#34;color&#34;:{&#34;r&#34;:0.98039215803146362,&#34;g&#34;:0.59215688705444336,&#34;b&#34;:0.41960784792900085,&#34;a&#34;:1.0},&#34;position&#34;:0.60000002384185791},{&#34;color&#34;:{&#34;r&#34;:0.20000000298023224,&#34;g&#34;:0.66274511814117432,&#34;b&#34;:0.94117647409439087,&#34;a&#34;:1.0},&#34;position&#34;:1.0}],&#34;stopsVar&#34;:[{&#34;color&#34;:{&#34;r&#34;:0.20000000298023224,&#34;g&#34;:0.66274511814117432,&#34;b&#34;:0.94117647409439087,&#34;a&#34;:1.0},&#34;position&#34;:0.0},{&#34;color&#34;:{&#34;r&#34;:0.26666668057441711,&#34;g&#34;:0.38431373238563538,&#34;b&#34;:0.89019608497619629,&#34;a&#34;:1.0},&#34;position&#34;:0.20000000298023224},{&#34;color&#34;:{&#34;r&#34;:0.41568627953529358,&#34;g&#34;:0.24313725531101227,&#34;b&#34;:0.78039216995239258,&#34;a&#34;:1.0},&#34;position&#34;:0.30000001192092896},{&#34;color&#34;:{&#34;r&#34;:0.94901961088180542,&#34;g&#34;:0.18039216101169586,&#34;b&#34;:0.21960784494876862,&#34;a&#34;:1.0},&#34;position&#34;:0.40000000596046448},{&#34;color&#34;:{&#34;r&#34;:0.76078432798385620,&#34;g&#34;:0.35294118523597717,&#34;b&#34;:0.78431373834609985,&#34;a&#34;:1.0},&#34;position&#34;:0.50},{&#34;color&#34;:{&#34;r&#34;:0.98039215803146362,&#34;g&#34;:0.59215688705444336,&#34;b&#34;:0.41960784792900085,&#34;a&#34;:1.0},&#34;position&#34;:0.60000002384185791},{&#34;color&#34;:{&#34;r&#34;:0.20000000298023224,&#34;g&#34;:0.66274511814117432,&#34;b&#34;:0.94117647409439087,&#34;a&#34;:1.0},&#34;position&#34;:1.0}],&#34;transform&#34;:{&#34;m00&#34;:55.000003814697266,&#34;m01&#34;:0.0,&#34;m02&#34;:15.499961853027344,&#34;m10&#34;:0.0,&#34;m11&#34;:8.8000001907348633,&#34;m12&#34;:7.50},&#34;opacity&#34;:1.0,&#34;blendMode&#34;:&#34;NORMAL&#34;,&#34;visible&#34;:true}"/>
									</g>
									<defs>
									<filter id="filter0_f_220_34" x="0" y="8.49994" width="86" height="80.5" filterUnits="userSpaceOnUse" color-interpolation-filters="sRGB">
									<feFlood flood-opacity="0" result="BackgroundImageFix"/>
									<feBlend mode="normal" in="SourceGraphic" in2="BackgroundImageFix" result="shape"/>
									<feGaussianBlur stdDeviation="5" result="effect1_foregroundBlur_220_34"/>
									</filter>
									<clipPath id="paint0_angular_220_34_clip_path"><path d="M56.2 18.4999H29.8C18.8648 18.4999 10 27.3647 10 38.2999V59.1999C10 70.1352 18.8648 78.9999 29.8 78.9999H56.2C67.1352 78.9999 76 70.1352 76 59.1999V38.2999C76 27.3647 67.1352 18.4999 56.2 18.4999Z"/></clipPath><filter id="filter1_f_220_34" x="7.99965" y="0" width="70.0006" height="23.8003" filterUnits="userSpaceOnUse" color-interpolation-filters="sRGB">
									<feFlood flood-opacity="0" result="BackgroundImageFix"/>
									<feBlend mode="normal" in="SourceGraphic" in2="BackgroundImageFix" result="shape"/>
									<feGaussianBlur stdDeviation="2.5" result="effect1_foregroundBlur_220_34"/>
									</filter>
									<clipPath id="paint1_angular_220_34_clip_path"><path d="M14.1523 14.1943C12.9894 14.9386 12.65 16.4847 13.3943 17.6476C14.1386 18.8106 15.6847 19.15 16.8476 18.4057L15.5 16.3L14.1523 14.1943ZM69.1523 18.4057C70.3153 19.15 71.8614 18.8106 72.6056 17.6476C73.3499 16.4847 73.0105 14.9386 71.8476 14.1943L70.5 16.3L69.1523 18.4057ZM15.5 16.3L16.8476 18.4057C25.6883 12.7476 34.3942 10 43 10C51.6057 10 60.3116 12.7476 69.1523 18.4057L70.5 16.3L71.8476 14.1943C62.355 8.11907 52.7275 5 43 5C33.2724 5 23.6449 8.11907 14.1523 14.1943L15.5 16.3Z"/></clipPath></defs>
								</svg>
							</div>
						</div>
						<p class="text-gray-600 text-lg max-w-2xl mx-auto leading-relaxed">
							<?php esc_html_e( 'Powerful WordPress theme for quickly building AI and SaaS websites with full customization features.', 'saykoai-companion' ); ?>
						</p>
					</div>
				</div>
			</div>

			<?php if ( $theme_installed ) : ?>
			<!-- Clean Blocksy-style Navigation -->
			<div class="bg-gray-100 border-y-[.5px] border-stone-300 -mx-5">
				<div class="max-w-6xl mx-auto px-6 border-x-[.5px] border-stone-300">
					<nav class="flex justify-center" aria-label="Tabs">
						<?php foreach ( $tabs as $tab_key => $tab_name ) :
							$active_class = $current_tab === $tab_key ? 'border-blue-500 text-black' : 'text-gray-500 hover:text-gray-700 hover:border-gray-300';
						?>
							<a href="<?php echo esc_url( $this->get_tab_url( $tab_key ) ); ?>"
							   class="<?php echo esc_attr( $active_class ); ?> whitespace-nowrap py-4 px-10 border-l-[.5px] border-stone-300 font-medium text-sm transition-colors text-center">
								<?php echo esc_html( $tab_name ); ?>
							</a>
						<?php endforeach; ?>
						<span class="border-l-[.5px] border-stone-300"></span>
					</nav>
				</div>
			</div>
			<?php endif; ?>

			<!-- Tab Content -->
			<div class="tab-content bg-gray-100 -mx-5 px-5 h-full">
				<?php
				if ( $theme_installed ) {
					$this->render_tab_content( $current_tab );
				} else {
					SaykoAI_Theme_Installer::render_install_box();
				}
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Render tab content
	 */
	private function render_tab_content( $tab ) {
		$view_file = saykoai_companion_admin_path( 'views/tab-' . $tab . '.php' );
		
		if ( file_exists( $view_file ) ) {
			include $view_file;
		} else {
			echo '<div class="notice notice-error"><p>' . sprintf( 
				/* translators: %s: tab name */
				esc_html__( 'View file for "%s" tab not found.', 'saykoai-companion' ), 
				esc_html( $tab ) 
			) . '</p></div>';
		}
	}
}

// Initialize the admin class
new SaykoAI_Admin();