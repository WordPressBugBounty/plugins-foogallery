<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * FooGallery Admin class
 */

if ( ! class_exists( 'FooGallery_Admin' ) ) {

	/**
	 * Class FooGallery_Admin
	 */
	class FooGallery_Admin {

		/**
		 *
		 */
		function __construct() {
			global $foogallery_admin_datasource_instance;

			add_action( 'admin_menu', array( 'FooGallery_Admin_Setup', 'redirect_activation_mode_bookmark' ), 0 );
			add_action( 'admin_menu', array( 'FooGallery_Admin_Setup', 'redirect_unregistered_trial_return' ), 0 );
			add_action( 'admin_post_foogallery_start_trial', array( 'FooGallery_Admin_Setup', 'handle_start_trial' ) );
			add_action( 'admin_post_foogallery_install_pro', array( 'FooGallery_Admin_Setup', 'handle_install_pro' ) );
			$foogallery_sdk = foogallery_fs();
			if ( is_object( $foogallery_sdk ) && method_exists( $foogallery_sdk, 'add_filter' ) ) {
				$foogallery_sdk->add_filter( 'after_connect_url', array( 'FooGallery_Admin_Setup', 'after_successful_connect_url' ) );
				$foogallery_sdk->add_filter( 'show_admin_notice', array( 'FooGallery_Admin_Setup', 'filter_sdk_admin_notice' ), 10, 2 );
				$foogallery_sdk->add_filter( 'redirect_on_activation', array( 'FooGallery_Admin_Setup', 'filter_sdk_redirect_on_activation' ) );
			}

			//init some other actions
			add_action( 'init', array( $this, 'init' ) );

			new FooGallery_Admin_Settings();
			new FooGallery_Admin_Menu();
			new FooGallery_Admin_Gallery_Editor();
			new FooGallery_Admin_Gallery_MetaBoxes();
			new FooGallery_Admin_Gallery_MetaBox_Items();
			new FooGallery_Admin_Gallery_MetaBox_Settings();
			new FooGallery_Admin_Gallery_MetaBox_Template();
			new FooGallery_Admin_Gallery_MetaBox_Fields();
			new FooGallery_Admin_Columns();
			new FooGallery_Admin_Extensions();
			new FooGallery_Attachment_Fields();
			new FooGallery_Admin_Notices();
			new FooGallery_Whitelabelling_Notice();
			if ( apply_filters( 'foogallery_enable_custom_css_update_notice', false ) ) {
				new FooGallery_Admin_Notice_CustomCSS();
			}
			new FooGallery_Admin_Gallery_Attachment_Modal();
			$foogallery_admin_datasource_instance = new FooGallery_Admin_Gallery_Datasources();

			// include PRO promotion.
			new FooGallery_Pro_Promotion();

			// Command Palette integration (WP 6.3+).
			new FooGallery_Command_Palette();
		}

		function init() {
			add_filter( 'foogallery_admin_has_settings_page', '__return_false' );
			add_action( 'foogallery_admin_print_styles', array( $this, 'admin_print_styles' ) );
			add_action( 'foogallery_admin_print_scripts', array( $this, 'admin_print_scripts' ) );
			// Add a links to the plugin listing
			add_filter( 'foogallery_admin_plugin_action_links', array( $this, 'plugin_listing_links' ) );
			//output shortcode for javascript
			add_action( 'admin_footer', array( $this, 'output_shortcode_variable' ), 200 );
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts_and_styles' ) );

			add_filter( 'fs_show_trial_foogallery', array( $this, 'force_trial_hide' ) );
			add_action( 'admin_init', array( $this, 'force_hide_trial_notice' ), 99 );
			add_action( 'admin_notices', array( 'FooGallery_Admin_Setup', 'render_notice' ) );
		}

		public function enqueue_scripts_and_styles( $hook ) {
			//check if the gallery edit page is being shown
			$screen = get_current_screen();
			if ( 'foogallery' !== $screen->id ) {
				return;
			}

			foogallery_enqueue_core_gallery_template_script();
			foogallery_enqueue_core_gallery_template_style();

            $foogallery = FooGallery_Plugin::get_instance();
            $handle = $foogallery->register_and_enqueue_js( 'admin-foogallery-edit.js' );

			if ( $handle ) {
				$foogallery->register_and_enqueue_js( 'admin-foogallery-favorites.js', array( 'jquery', $handle ) );
				$strings = apply_filters( 'foogallery_admin_il8n', array() );
				$strings = is_array( $strings ) ? $strings : array();

				$strings['mobileSettingsPromo'] = array(
					'title'      => __( 'Give {field} its own mobile value', 'foogallery' ),
					'body'       => __( 'Mobile currently inherits the desktop value. PRO Starter lets you tune it independently for mobile devices, with live mobile preview.', 'foogallery' ),
					'trial'      => __( 'Start 7-day free trial', 'foogallery' ),
					'upgrade'    => __( 'Upgrade to PRO Starter', 'foogallery' ),
					'compare'    => __( 'Compare plans', 'foogallery' ),
					'close'      => __( 'Close', 'foogallery' ),
					'trialUrl'   => foogallery_admin_freetrial_url(),
					'upgradeUrl' => foogallery_admin_pricing_url(),
					'compareUrl' => foogallery_admin_url(
						'https://fooplugins.com/foogallery-wordpress-gallery-plugin/compare-plans/',
						'promos',
						'mobile-settings'
					),
				);

				$strings['promoDismiss'] = array(
					'action' => FooGallery_Pro_Promotion::DISMISS_ACTION,
					'nonce'  => wp_create_nonce( FooGallery_Pro_Promotion::DISMISS_ACTION ),
					'show'   => __( 'Show details', 'foogallery' ),
					'hide'   => __( 'Hide details', 'foogallery' ),
				);

				if ( ! empty( $strings ) ) {
					$inline_script = 'window.FOOGALLERY = window.FOOGALLERY || {};'
						. 'window.FOOGALLERY.il8n = Object.assign({}, window.FOOGALLERY.il8n || {}, '
						. wp_json_encode( $strings )
						. ');';

					wp_add_inline_script( $handle, $inline_script, 'before' );
				}
			}

			do_action('foogallery_admin_enqueue_scripts' );
		}

		function admin_print_styles() {
			$page       = safe_get_from_request( 'page' );
			$foogallery = FooGallery_Plugin::get_instance();
			$foogallery->register_and_enqueue_css( 'admin-page-' . $page . '.css' );
		}

		function admin_print_scripts() {
			$page       = safe_get_from_request( 'page' );
			$foogallery = FooGallery_Plugin::get_instance();
			$foogallery->register_and_enqueue_js( 'admin-page-' . $page . '.js' );
		}

		/**
		 * @param $links
		 *
		 * @return string[]
		 */
		function plugin_listing_links( $links ) {
            if ( !is_array( $links ) ) {
	            $links = array();
            }

			// Add a 'Settings' link to the plugin listing
			$links[] = '<a href="' . esc_url( foogallery_admin_settings_url() ) . '"><b>' . __( 'Settings', 'foogallery' ) . '</b></a>';

			$links[] = '<a href="' . esc_url( foogallery_admin_help_url() ) . '"><b>' . __( 'Help', 'foogallery' ) . '</b></a>';
			$links[] = '<a href="' . esc_url( foogallery_admin_url_for_page( 'foogallery-license-trial' ) ) . '"><b>' . esc_html__( 'License & Trial', 'foogallery' ) . '</b></a>';

			return $links;
		}

		function output_shortcode_variable() {
			if ( foogallery_gallery_shortcode_tag() != FOOGALLERY_CPT_GALLERY ) {
				?>
				<script type="text/javascript">
					window.FOOGALLERY_SHORTCODE = '<?php echo esc_js( foogallery_gallery_shortcode_tag() ); ?>';
				</script>
			<?php
			}
		}

		/**
		 * Returns true if the Freemius SDK may show its own trial promotion notice.
		 *
		 * Off by default: that notice appears on every admin screen, while FooGallery
		 * already offers the trial in context (gallery editor, Help page, License & Trial).
		 *
		 * @return bool
		 */
		public static function allow_freemius_trial_notice() {
			/**
			 * Filters whether the Freemius site-wide trial promotion notice may be shown.
			 *
			 * @param bool $allow Default false.
			 */
			// force_hide_trial is a legacy value; the setting is no longer shown.
			return true === apply_filters( 'foogallery_allow_freemius_trial_notice', false )
				&& 'on' !== foogallery_get_setting( 'force_hide_trial', false );
		}

		function force_trial_hide( $show_trial ) {
			return self::allow_freemius_trial_notice() ? $show_trial : false;
		}

		/**
		 * Removes a Freemius trial promotion notice that was stored before it was disabled.
		 */
		function force_hide_trial_notice() {
			if ( self::allow_freemius_trial_notice() || ! class_exists( 'FS_Admin_Notice_Manager' ) ) {
				return;
			}

			$freemius_sdk = foogallery_fs();
			if ( ! is_object( $freemius_sdk ) || ! method_exists( $freemius_sdk, 'get_slug' ) ) {
				return;
			}

			$admin_notice_manager = FS_Admin_Notice_Manager::instance( $freemius_sdk->get_slug() );
			if ( $admin_notice_manager->has_sticky( 'trial_promotion' ) ) {
				$admin_notice_manager->remove_sticky( 'trial_promotion' );
			}
		}
	}
}
