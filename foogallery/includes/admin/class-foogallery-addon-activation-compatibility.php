<?php
/**
 * Compatibility for Freemius add-ons with a headerless legacy loader.
 *
 * @package FooGallery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Keep FooGallery add-on activation and the parent admin menu available. */
class FooGallery_Addon_Activation_Compatibility {
	/** Register the narrowly scoped admin hooks. */
	public static function register() {
		add_action( 'admin_init', array( __CLASS__, 'redirect_headerless_activation' ), 1 );
		if ( defined( 'WP_FS__LOWEST_PRIORITY' ) ) {
			add_action( 'admin_menu', array( __CLASS__, 'protect_loaded_addon_menus' ), WP_FS__LOWEST_PRIORITY - 1 );
			add_action( 'network_admin_menu', array( __CLASS__, 'protect_loaded_addon_menus' ), WP_FS__LOWEST_PRIORITY - 1 );
		}
	}

	/**
	 * Find a single real plugin header in the same FooGallery add-on directory.
	 *
	 * @param string   $requested Basename chosen by the SDK.
	 * @param array    $plugins WordPress get_plugins() result.
	 * @param callable $exists  Optional file existence callback for tests.
	 * @return string
	 */
	public static function resolve_activation_basename( $requested, $plugins, $exists = 'file_exists' ) {
		if ( ! is_string( $requested ) || isset( $plugins[ $requested ] ) || validate_file( $requested ) ) {
			return $requested;
		}

		$directory = dirname( $requested );
		$slug      = preg_replace( '/-premium$/', '', $directory );
		$addons    = array( 'foogallery-social', 'foogallery-proofing', 'foogallery-user-uploads', 'foogallery-whitelabel', 'foogallery-whitelabelling' );
		if ( ! in_array( $slug, $addons, true ) ||
			( $directory !== $slug && $directory !== $slug . '-premium' ) ||
			$requested !== $directory . '/' . $slug . '.php' ||
			! is_callable( $exists ) ||
			! call_user_func( $exists, WP_PLUGIN_DIR . '/' . $requested )
		) {
			return $requested;
		}

		$candidates = array();
		foreach ( $plugins as $basename => $data ) {
			if ( dirname( $basename ) === $directory ) {
				$candidates[] = $basename;
			}
		}

		return 1 === count( $candidates ) ? $candidates[0] : $requested;
	}

	/**
	 * Redirect an authenticated activation link to WordPress's real plugin header.
	 * WordPress still enforces its own capability, nonce, and activation checks.
	 */
	public static function redirect_headerless_activation() {
		global $pagenow;

		if ( 'plugins.php' !== $pagenow || ! isset( $_GET['action'], $_GET['plugin'], $_GET['_wpnonce'] ) || 'activate' !== $_GET['action'] || ! is_string( $_GET['plugin'] ) || ! is_string( $_GET['_wpnonce'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Verified below before redirect.
			return;
		}

		$requested = sanitize_text_field( wp_unslash( $_GET['plugin'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce verified below.
		$nonce     = sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce verified below.

		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$actual = self::resolve_activation_basename( $requested, get_plugins() );
		if ( $actual === $requested || ! self::can_redirect_activation( $requested, $actual, $nonce ) ) {
			return;
		}

		$url = add_query_arg(
			'_wpnonce',
			wp_create_nonce( 'activate-plugin_' . $actual ),
			self_admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( $actual ) )
		);
		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Require the original activation nonce and core capability for both paths.
	 *
	 * @param string $requested Original SDK basename.
	 * @param string $actual    WordPress plugin basename.
	 * @param string $nonce     Original activation nonce.
	 * @return bool
	 */
	public static function can_redirect_activation( $requested, $actual, $nonce ) {
		return current_user_can( 'activate_plugin', $requested ) &&
			current_user_can( 'activate_plugin', $actual ) &&
			(bool) wp_verify_nonce( $nonce, 'activate-plugin_' . $requested );
	}

	/** Prevent initialized add-on SDKs from replacing the parent's CPT menu. */
	public static function protect_loaded_addon_menus() {
		$page      = isset( $_GET['page'] ) && is_string( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only page selection.
		$parent_fs = foogallery_fs();
		if ( is_object( $parent_fs ) && method_exists( $parent_fs, 'get_installed_addons' ) ) {
			self::protect_parent_menu( $parent_fs, $parent_fs->get_installed_addons(), current_filter(), $page );
		}
	}

	/**
	 * Remove only an add-on callback that claims the parent's raw menu slug.
	 *
	 * @param object $parent_fs Parent Freemius instance.
	 * @param array  $addons    Initialized Freemius add-on instances.
	 * @param string $hook      Site or network admin menu hook.
	 * @param string $page      Current admin page slug.
	 */
	public static function protect_parent_menu( $parent_fs, $addons, $hook, $page = '' ) {
		if ( ! is_object( $parent_fs ) || ! method_exists( $parent_fs, 'get_id' ) || ! method_exists( $parent_fs, 'get_unique_affix' ) || ! is_array( $addons ) || ! in_array( $hook, array( 'admin_menu', 'network_admin_menu' ), true ) || ! class_exists( 'FS_Admin_Menu_Manager' ) || ! method_exists( 'FS_Admin_Menu_Manager', 'instance' ) || ! defined( 'WP_FS__MODULE_TYPE_PLUGIN' ) || ! defined( 'WP_FS__LOWEST_PRIORITY' ) ) {
			return;
		}

		$parent_menu = FS_Admin_Menu_Manager::instance( $parent_fs->get_id(), WP_FS__MODULE_TYPE_PLUGIN, $parent_fs->get_unique_affix() );
		if ( ! is_object( $parent_menu ) || ! method_exists( $parent_menu, 'get_raw_slug' ) ) {
			return;
		}
		$parent_raw_slug = $parent_menu->get_raw_slug();
		foreach ( $addons as $addon ) {
			if ( $addon === $parent_fs || ! is_object( $addon ) || ! method_exists( $addon, 'is_addon_of' ) || ! $addon->is_addon_of( $parent_fs->get_id() ) || ! method_exists( $addon, 'is_activation_mode' ) || ! $addon->is_activation_mode() || ! method_exists( $addon, 'get_id' ) || ! method_exists( $addon, 'get_unique_affix' ) || ! method_exists( $addon, 'get_menu_slug' ) ) {
				continue;
			}

			$addon_page = $addon->get_menu_slug();
			if ( $page === $addon_page || 0 === strpos( $page, $addon_page . '-' ) ) {
				continue;
			}

			$addon_menu = FS_Admin_Menu_Manager::instance( $addon->get_id(), WP_FS__MODULE_TYPE_PLUGIN, $addon->get_unique_affix() );
			if ( is_object( $addon_menu ) && method_exists( $addon_menu, 'get_raw_slug' ) && $parent_raw_slug === $addon_menu->get_raw_slug() ) {
				remove_action( $hook, array( $addon, '_prepare_admin_menu' ), WP_FS__LOWEST_PRIORITY );
			}
		}
	}
}
