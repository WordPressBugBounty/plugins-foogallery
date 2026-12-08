<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class to handle preview scenarios, where rest/ajax calls are made from a gallery that is in preview mode.
 */
if (! class_exists('FooGallery_Previews')) {

	class FooGallery_Previews
	{
		/**
		 * Preview keys primed for the current Galleries list, by site ID.
		 *
		 * @var array
		 */
		private static $list_preview_keys = array();

		/**
		 * Prime editor preview transients before loading a gallery list.
		 *
		 * Missing transients are cached as missing too, so a cold list does not
		 * issue a separate option lookup for every gallery.
		 *
		 * @param WP_Post[] $gallery_posts         Gallery posts on the current list or picker.
		 * @param bool      $defer_expired_cleanup Leave expired rows for WordPress cleanup.
		 */
		public static function prime_gallery_preview_options( $gallery_posts, $defer_expired_cleanup = false ) {
			$user_id = get_current_user_id();
			if ( wp_using_ext_object_cache() || ! $user_id || empty( $gallery_posts ) ) {
				return;
			}

			$site_id      = get_current_blog_id();
			$option_names = array();
			foreach ( $gallery_posts as $post ) {
				$key            = self::format_preview_key( $post->ID, $user_id );
				$option_names[] = '_transient_' . $key;
				$option_names[] = '_transient_timeout_' . $key;
				if ( $defer_expired_cleanup ) {
					self::$list_preview_keys[ $site_id ][ $key ] = true;
				}
			}

			wp_prime_option_caches( $option_names );
		}

		/**
		 * FooGallery_Previews constructor.
		 */
		function __construct()
		{
			//override gallery settings specifically for previews.

			if ($this->should_init()) {
				$this->safe_init();
			}

			add_action('rest_api_init', function () {
				if ($this->should_init()) {
					$this->safe_init();
				}
			});
		}

		/**
		 * Check if the preview functionality should be initialized.
		 */
		private function should_init()
		{
			//first, check if we are in the admin
			if (is_admin()) {
				return true;
			}

			//then, check if we are a rest request in admin
			if (foogallery_is_rest_request_from_admin()) {
				return true;
			}

			return false;
		}

		/**
		 * Safely init the preview functionality.
		 */
		private function safe_init()
		{
			if (has_filter('foogallery_instance_get_setting')) {
				return;
			}

			add_filter('foogallery_instance_get_setting', array($this, 'override_instance_get_setting_for_previews'), 10, 4);
			add_action('foogallery_instance_after_load', array($this, 'override_gallery_properties_for_previews'), 10, 1);
			add_action('foogallery_preview_before_render', array($this, 'store_preview_data'), 10, 2);
		}

		/**
		 * Temporarily store the preview data, so it can be picked up by AJAX / Rest requests.
		 */
		public function store_preview_data($foogallery_id, $args)
		{
			$key = $this->get_preview_key( $foogallery_id );
			if ( false === $key || ! is_array( $args ) ) {
				return;
			}

			set_transient( $key, $args, 5 * MINUTE_IN_SECONDS );
		}

		/**
		 * Override the gallery settings for previews.
		 */
		public function override_instance_get_setting_for_previews($value, $key, $default, $gallery)
		{
			if (!isset($gallery) || !is_a($gallery, 'FooGallery')) {
				return $value;
			}

			$temp_preview_data = $this->get_preview_data($gallery);
			if (!is_array($temp_preview_data) || empty($temp_preview_data)) {
				return $value;
			}

			if (isset($temp_preview_data[$key])) {
				return $temp_preview_data[$key];
			}

			return $value;
		}

		/**
		 * Override gallery properties for previews.
		 *
		 * @param FooGallery $gallery The gallery instance being loaded.
		 */
		public function override_gallery_properties_for_previews($gallery)
		{
			if (!isset($gallery) || !is_a($gallery, 'FooGallery')) {
				return;
			}

			$temp_preview_data = $this->get_preview_data($gallery);
			if (!is_array($temp_preview_data) || empty($temp_preview_data)) {
				return;
			}

			if (array_key_exists('sort', $temp_preview_data)) {
				$sort = sanitize_text_field($temp_preview_data['sort']);
				$sort_options = foogallery_sorting_options();

				if (array_key_exists($sort, $sort_options)) {
					$gallery->sorting = $sort;
				}
			}
		}

		/**
		 * Resolve an editor-specific key after checking access to the gallery.
		 *
		 * @param int $gallery_id Gallery ID.
		 * @return string|false Transient key, or false when access is denied.
		 */
		private function get_preview_key( $gallery_id ) {
			$gallery_id = absint( $gallery_id );
			if ( ! $gallery_id || FOOGALLERY_CPT_GALLERY !== get_post_type( $gallery_id )
				|| ! current_user_can( 'edit_post', $gallery_id )
				|| ! current_user_can( 'read_post', $gallery_id ) ) {
				return false;
			}

			return self::format_preview_key( $gallery_id, get_current_user_id() );
		}

		/**
		 * Build the key shared by bulk priming and individual preview reads.
		 *
		 * @param int $gallery_id Gallery ID.
		 * @param int $user_id Editor user ID.
		 * @return string Transient key.
		 */
		private static function format_preview_key( $gallery_id, $user_id ) {
			return sprintf( 'foogallery_preview_data_%d_%d', $gallery_id, $user_id );
		}

		/**
		 * Read a preview from the options primed for this page.
		 *
		 * WordPress's scheduled transient cleanup removes expired rows. Treat them
		 * as missing here to avoid separate option deletes for each list row.
		 *
		 * @param string $key Editor-specific transient key.
		 * @return mixed Filtered transient value.
		 */
		private function read_preview_transient( $key ) {
			if ( ! isset( self::$list_preview_keys[ get_current_blog_id() ][ $key ] )
				|| wp_using_ext_object_cache() || wp_installing() ) {
				return get_transient( $key );
			}

			// Match get_transient()'s filters and autoload handling for options already primed above.
			$pre = apply_filters( "pre_transient_{$key}", false, $key );
			if ( false !== $pre ) {
				return $pre;
			}

			$option     = '_transient_' . $key;
			$alloptions = wp_load_alloptions();
			$timeout    = isset( $alloptions[ $option ] ) ? false : get_option( '_transient_timeout_' . $key );
			$value      = false !== $timeout && $timeout < time() ? false : get_option( $option );
			return apply_filters( "transient_{$key}", $value, $key );
		}

		/**
		 * Get stored preview data for a gallery.
		 *
		 * @param FooGallery $gallery The gallery instance being loaded.
		 *
		 * @return array|false
		 */
		private function get_preview_data($gallery)
		{
			$key = $this->get_preview_key( $gallery->ID );
			if ( false === $key ) {
				return false;
			}

			$temp_preview_data = $this->read_preview_transient( $key );

			if (!is_array($temp_preview_data) || empty($temp_preview_data)) {
				return false;
			}

			return $temp_preview_data;
		}
	}
}
