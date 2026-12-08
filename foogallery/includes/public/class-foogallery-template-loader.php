<?php

/**
 * Template loader for FooGallery
 *
 * @package FooGallery
 * @author  Brad vincent
 */
class FooGallery_Template_Loader {
	/**
	 * Exact saved gallery authorized for a scoped editor preview on this loader instance.
	 *
	 * @var FooGallery|null
	 */
	private $authorized_preview_gallery = null;

	/**
	 * Locates and renders the gallery based on the template
	 * Will look in the following locations
	 *  wp-content/themes/{child-theme}/foogallery/gallery-{template}.php
	 *    wp-content/themes/{theme}/foogallery/gallery-{template}.php
	 *  wp-content/plugins/foogallery/templates/gallery-{template}.php
	 *
	 * @param      $args array       Arguments passed in from the shortcode
	 */
	public function render_template( $args ) {
		global $foogallery_mobile_caption_field_snapshot;

		// A render-scoped metadata snapshot, independent of retained gallery globals.
		// Restore an outer scope if a template triggers a nested render.
		$previous_snapshot                        = $foogallery_mobile_caption_field_snapshot;
		$foogallery_mobile_caption_field_snapshot = array();
		try {
			$this->render_template_in_context( $args );
		} finally {
			$foogallery_mobile_caption_field_snapshot = $previous_snapshot;
		}
	}

	/**
	 * Render one saved gallery for a caller that has already authenticated preview access.
	 *
	 * The gallery ID is bound to this loader instance and rechecked at the render sink.
	 * A shortcode or block attribute cannot enable this path.
	 *
	 * @param int   $gallery_id Gallery ID.
	 * @param array $args       Optional preview arguments.
	 * @return void
	 */
	public function render_preview( $gallery_id, $args = array() ) {
		$gallery_id = absint( $gallery_id );
		$gallery    = $gallery_id ? FooGallery::get_by_id( $gallery_id ) : false;
		$post       = $gallery instanceof FooGallery ? $gallery->_post : null;
		if (
			! $post ||
			! ( $post instanceof WP_Post ) ||
			(int) $gallery->ID !== $gallery_id ||
			(int) $post->ID !== $gallery_id ||
			FOOGALLERY_CPT_GALLERY !== $post->post_type ||
			'trash' === $post->post_status ||
			! current_user_can( 'read_post', $gallery_id )
		) {
			return;
		}

		$previous_preview_gallery = $this->authorized_preview_gallery;
		$this->authorized_preview_gallery = $gallery;
		$args = is_array( $args ) ? $args : array();
		$args['id']      = $gallery_id;
		$args['preview'] = true;

		try {
			$this->render_template( $args );
		} finally {
			$this->authorized_preview_gallery = $previous_preview_gallery;
		}
	}

	/**
	 * Render inside the mobile caption metadata scope.
	 *
	 * @param array $args Gallery arguments.
	 */
	protected function render_template_in_context( $args ) {
		//do some work before we locate the template
		global $current_foogallery;
		global $current_foogallery_arguments;
		global $current_foogallery_template;

		$args = foogallery_strip_custom_attribute_render_args( $args );
		$args = foogallery_sanitize_thumbnail_dimension_settings( $args );
		// Keep an empty result from an explicit override distinct from the block's empty default.
		if ( ! empty( $args['attachment_ids'] ) ) {
			$args['attachment_ids'] = $this->get_viewable_attachment_ids( $args['attachment_ids'] );
		} elseif ( is_array( $args ) ) {
			unset( $args['attachment_ids'] );
		}

		//set the arguments
		$current_foogallery_arguments = $args;

		//load our gallery
		$current_foogallery = $this->find_gallery( $args );

		if ( false === $current_foogallery ) {
			//we could not find the gallery!
			esc_html_e( 'The gallery was not found!', 'foogallery' );
			$current_foogallery = null;
			return;
		}

		// Public embeds only render publicly visible stored galleries, even for logged-in users.
		// This prevents a private gallery from entering page or gallery output caches.
		if ( ! $this->is_gallery_renderable_in_context( $current_foogallery ) ) {
			$current_foogallery = null;
			return;
		}

		// check if the gallery is password protected
		if ( post_password_required( $current_foogallery->_post ) ) {
			echo get_the_password_form( $current_foogallery->_post ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			$current_foogallery = null;
			return;
		}

		if ( isset( $args['attachment_ids'] ) ) {
			$current_foogallery->set_attachment_ids( $args['attachment_ids'] );
		}

		//find the gallery template we will use to render the gallery
		$current_foogallery_template = $this->get_arg( $args, 'template', $current_foogallery->gallery_template );
		//set a default if we have no gallery template
		if ( empty( $current_foogallery_template ) ) {
			$current_foogallery_template = foogallery_get_default( 'gallery_template' );
		}

        // Allow for the template of the gallery to be overridden!
        $current_foogallery_template = apply_filters( 'foogallery_render_template_template_override', $current_foogallery_template, $current_foogallery, $current_foogallery_arguments );

		//override the template if needed
		if ( $current_foogallery->gallery_template !== $current_foogallery_template ) {
			$old_gallery_template = $current_foogallery->gallery_template;

			$current_foogallery->gallery_template = $current_foogallery_template;

			//we need to move the settings across
			if ( isset( $current_foogallery->settings ) && is_array( $current_foogallery->settings ) ) {
				$new_settings = array();
				foreach ( $current_foogallery->settings as $setting_key => $setting_value ) {
					$setting_key                  = $this->str_replace_first( "{$old_gallery_template}_", "{$current_foogallery_template}_", $setting_key );
					$new_settings[ $setting_key ] = $setting_value;
				}

				$current_foogallery->settings = $new_settings;
			}
		}

		$args                         = $this->complete_thumbnail_dimension_args( $args, $current_foogallery );
		$current_foogallery_arguments = $args;

		//allow for any other gallery argument overrides
        $current_foogallery = apply_filters( 'foogallery_render_template_argument_overrides', $current_foogallery, $args );

		// Recheck the final gallery because this filter may substitute its object.
		if ( ! $this->is_gallery_renderable_in_context( $current_foogallery ) ) {
			$current_foogallery = null;
			return;
		}
		if ( post_password_required( $current_foogallery->_post ) ) {
			echo get_the_password_form( $current_foogallery->_post ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			$current_foogallery = null;
			return;
		}

		//check that we have a datasource. If not then set it to the default
		if ( empty( $current_foogallery->datasource_name ) ) {
			$current_foogallery->datasource_name = foogallery_default_datasource();
		}

		//check if we have any items
		if ( ! $current_foogallery->has_items() ) {
			//no attachments!
			do_action( "foogallery_template_no_attachments-($current_foogallery_template)", $current_foogallery );
			do_action( "foogallery_template_no_attachments", $current_foogallery );
		} else {

			//create locator instance
			$loader = $this->create_locator_instance();

			if ( false !== ( $template_location = $loader->locate_file( "gallery-{$current_foogallery_template}.php" ) ) ) {

				//we have found a template!
				ob_start();
				do_action( 'foogallery_located_template', $current_foogallery );
				do_action( "foogallery_located_template-{$current_foogallery_template}", $current_foogallery );

				$template_object = foogallery_get_gallery_template( $current_foogallery_template );
				if ( isset( $template_object ) && is_array( $template_object ) && array_key_exists( 'enqueue_core', $template_object ) && $template_object['enqueue_core'] ) {
					//enqueue core files
					foogallery_enqueue_core_gallery_template_style();
					foogallery_enqueue_core_gallery_template_script();
				} else {
					//try to include some JS, but allow template to opt-out based on some condition
					if ( false !== apply_filters( "foogallery_template_load_js-{$current_foogallery_template}", true, $current_foogallery ) ) {
						if ( false !== ( $js_location = $loader->locate_file( "gallery-{$current_foogallery_template}.js" ) ) ) {
							$js_deps = apply_filters( "foogallery_template_js_deps-{$current_foogallery_template}", array(), $current_foogallery );
							$js_ver = apply_filters( "foogallery_template_js_ver-{$current_foogallery_template}", FOOGALLERY_VERSION, $current_foogallery );
							wp_enqueue_script( "foogallery-template-{$current_foogallery_template}", $js_location['url'], $js_deps, $js_ver );
							do_action( 'foogallery_template_enqueue_script', $current_foogallery_template, $js_location['url'] );
						}
					}

					//try to include some CSS, but allow template to opt-out based on some condition
					if ( false !== apply_filters( "foogallery_template_load_css-{$current_foogallery_template}", true, $current_foogallery ) ) {
						if ( false !== ( $css_location = $loader->locate_file( "gallery-{$current_foogallery_template}.css" ) ) ) {
							$css_deps = apply_filters( "foogallery_template_css_deps-{$current_foogallery_template}", array(), $current_foogallery );
							$css_ver = apply_filters( "foogallery_template_css_ver-{$current_foogallery_template}", FOOGALLERY_VERSION, $current_foogallery );
							foogallery_enqueue_style( "foogallery-template-{$current_foogallery_template}", $css_location['url'], $css_deps, $css_ver );
						}
					}
				}

				//finally include the actual php template!
				if ( $template_location ) {
					do_action( 'foogallery_loaded_template_before', $current_foogallery );
					$this->add_style_block( $current_foogallery, $current_foogallery_template );
					$this->load_gallery_template( $current_foogallery, $template_location['path'] );
					do_action( 'foogallery_loaded_template_after', $current_foogallery );

					//cater for lightbox extensions needing to add styles and javascript
					$lightbox = foogallery_gallery_template_setting_lightbox();
					if ( !empty( $lightbox ) ) {
						do_action( "foogallery_template_lightbox-{$lightbox}", $current_foogallery );
					}

					//we have loaded all files, now let extensions do some stuff
					do_action( "foogallery_loaded_template", $current_foogallery );
					do_action( "foogallery_loaded_template-($current_foogallery_template)", $current_foogallery );

					$rendered_output = ob_get_clean();
					$rendered_output = apply_filters( 'foogallery_rendered_gallery_output', $rendered_output, $current_foogallery, $current_foogallery_template );
					echo $rendered_output; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Complete rendered gallery HTML.
				}
			} else {
				//we could not find a template!
				esc_html_e( 'No gallery layout found!', 'foogallery' );
			}
		}

		if ( apply_filters( 'foogallery_render_template_clear_globals', true ) ) {
			//cleanup globals in case there are multiple galleries on a page
			$current_foogallery           = null;
			$current_foogallery_arguments = null;
			$current_foogallery_template  = null;
		}
	}

	/**
	 * Replaces the first occurrence of a string
	 *
	 * @param $search
	 * @param $replace
	 * @param $subject
	 *
	 * @return string|string[]
	 */
	function str_replace_first($search, $replace, $subject) {
		$pos = strpos($subject, $search);
		if ($pos !== false) {
			return substr_replace($subject, $replace, $pos, strlen($search));
		}
		return $subject;
	}

	/***
	 * Loads a gallery template location and wraps the calls so that it can be intercepted
	 *
	 * @param FooGallery $gallery
	 * @param string $template_location
	 */
	function load_gallery_template($gallery, $template_location) {

		$override_load_template = apply_filters( 'foogallery_load_gallery_template', false, $gallery, $template_location );

		if ( $override_load_template ) {
			//if we have overridden the loading of the template, then we can exit without doing anything further
			return;
		}

		//if we get to this point, then we need to load the template as per normal
		load_template( $template_location, false );
	}

    /**
     * Creates a locator instance used for including template files
     *
     *
     */
    public function create_locator_instance() {
        $instance_name = FOOGALLERY_SLUG . '_gallery_templates';
        $loader        = new Foo_Plugin_File_Locator_v1( $instance_name, FOOGALLERY_FILE, 'templates', FOOGALLERY_SLUG );

        //allow extensions to very easily add pickup locations for their files
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- create_locator_instance() builds instance_name from FOOGALLERY_SLUG before appending the hook suffix.
        $this->add_extension_pickup_locations( $loader, apply_filters( $instance_name . '_files', array() ) );

        return $loader;
    }

	/**
	 * Add pickup locations to the loader to make it easier for extensions
	 *
	 * @param $loader Foo_Plugin_File_Locator_v1
	 * @param $extension_files array
	 */
	function add_extension_pickup_locations( $loader, $extension_files ) {
		if ( count( $extension_files ) > 0 ) {
			$position = 120;
			foreach ( $extension_files as $file ) {

				//add pickup location for php template
				$loader->add_location( $position, array(
					'path' => trailingslashit( plugin_dir_path( $file ) ),
					'url'  => trailingslashit( plugin_dir_url( $file ) )
				) );

				$position++;

				//add pickup location for extensions js folder
				$loader->add_location( $position, array(
					'path' => trailingslashit( plugin_dir_path( $file ) . 'js' ),
					'url'  => trailingslashit( plugin_dir_url( $file ) . 'js' )
				) );

				$position++;

				//add pickup location for extension css folder
				$loader->add_location( $position, array(
					'path' => trailingslashit( plugin_dir_path( $file ) . 'css' ),
					'url'  => trailingslashit( plugin_dir_url( $file ) . 'css' )
				) );

				$position++;

			}
		}
	}

	/**
	 * Supply missing dimensions from saved settings and layout defaults for template callbacks.
	 *
	 * @param array      $args    Filtered render arguments.
	 * @param FooGallery $gallery Gallery being rendered.
	 * @return array
	 */
	private function complete_thumbnail_dimension_args( $args, $gallery ) {
		if ( 'masonry' === $gallery->gallery_template ) {
			$width = $args['thumbnail_size']['width'] ?? $args['thumbnail_dimensions']['width'] ?? null;
			if ( null !== $width && ! array_key_exists( 'thumbnail_width', $args ) ) {
				$args['thumbnail_width'] = $width;
			}
			unset( $args['thumbnail_size'], $args['thumbnail_dimensions'] );
			return $args;
		}

		$defaults = null;
		$keys     = array(
			'thumbnail_dimensions' => 'thumbnail_size',
			'thumbnail_size'       => 'thumbnail_dimensions',
		);
		foreach ( $keys as $key => $alias ) {
			if ( ! isset( $args[ $key ] ) ) {
				continue;
			}

			$dimensions = $args[ $key ];
			if ( ! isset( $dimensions['width'], $dimensions['height'], $dimensions['crop'] ) ) {
				$template_key = $gallery->gallery_template . '_' . $key;
				$alias_key    = $gallery->gallery_template . '_' . $alias;
				$defaults     = $defaults ?? foogallery_build_default_settings_for_gallery_template( $gallery->gallery_template );

				$dimensions += $gallery->get_meta( $template_key, array() ) + $gallery->get_meta( $alias_key, array() );
				$dimensions += foogallery_sanitize_thumbnail_dimensions( $defaults[ $template_key ] ?? null );
				$dimensions += foogallery_sanitize_thumbnail_dimensions( $defaults[ $alias_key ] ?? null );
			}

			$dimensions += array(
				'width'  => 0,
				'height' => 0,
				'crop'   => '0',
			);

			$dimensions['crop'] = $dimensions['crop'] ? '1' : '0';
			$args[ $key ]       = $dimensions;
		}

		return $args;
	}

	/**
	 * Resolve the effective WordPress visibility of IDs supplied for this render.
	 *
	 * @param mixed $attachment_ids Attachment IDs from a render override.
	 * @return int[]
	 */
	private function get_viewable_attachment_ids( $attachment_ids ) {
		$attachment_ids = foogallery_normalize_attachment_ids( $attachment_ids );
		if ( ! $attachment_ids ) {
			return array();
		}

		$attachments = get_posts(
			array(
				'post_type'              => 'attachment',
				'post_status'            => array_values( get_post_stati() ),
				'post__in'               => $attachment_ids,
				'posts_per_page'         => count( $attachment_ids ),
				'orderby'                => 'none',
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);

		$viewable_ids = array();
		foreach ( $attachments as $attachment ) {
			if ( ! $attachment instanceof WP_Post || 'attachment' !== $attachment->post_type ) {
				continue;
			}

			if (
				is_post_status_viewable( get_post_status( $attachment ) ) ||
				( $this->authorized_preview_gallery && current_user_can( 'read_post', $attachment->ID ) )
			) {
				$viewable_ids[] = (int) $attachment->ID;
			}
		}

		return array_values( array_intersect( $attachment_ids, $viewable_ids ) );
	}

	/**
	 * load the gallery based on either the id or slug, passed in via arguments
	 *
	 * @param $args array       Arguments passed in from the shortcode
	 *
	 * @return bool|FooGallery  The gallery object we want to render
	 */
	function find_gallery( $args ) {

		$id = intval( $this->get_arg( $args, 'id' ), 0 );
		$gallery = $this->get_arg( $args, 'gallery', 0 );

		if ( $id > 0 ) {
			//load gallery by ID
			if (
				$this->authorized_preview_gallery instanceof FooGallery &&
				(int) $this->authorized_preview_gallery->ID === $id
			) {
				return $this->authorized_preview_gallery;
			}
			return FooGallery::get_by_id( $id );
		}

		//take into account the cases where id is passed in via the 'gallery' attribute
		if ( intval( $gallery ) > 0 ) {
			//we have an id, so load
			return FooGallery::get_by_id( intval( $gallery ) );
		} else if ( !empty( $gallery ) ) {
			//we are dealing with a slug
			return FooGallery::get_by_slug( $gallery );
		}

		//if we get here then we have no id or gallery attribute, so try to build a dynamic gallery

		//we can only build up a dynamic gallery if attachment_ids are passed in
		$attachment_ids = $this->get_arg( $args, 'attachment_ids', false );

		if ( is_array( $attachment_ids ) || $attachment_ids ) {
			$template = $this->get_arg( $args, 'template', foogallery_default_gallery_template() );

			if ( ! is_array( $attachment_ids ) ) {
				$attachment_ids = foogallery_normalize_attachment_ids( $attachment_ids );
			}
			return FooGallery::dynamic( $template, $attachment_ids );
		}

		//allow for other forms of dynamic galleries (e.g. for other datasources)
		return apply_filters('foogallery_build_dynamic_gallery', false, $args);
	}

	/**
	 * Check stored gallery visibility for ordinary rendering or a bound preview.
	 *
	 * Dynamic galleries have no stored post and remain renderable. Stored posts must
	 * have a publicly viewable status unless this exact object was loaded for an
	 * authenticated preview and the current user can read it.
	 *
	 * @param mixed $gallery Candidate gallery.
	 * @return bool
	 */
	private function is_gallery_renderable_in_context( $gallery ) {
		if ( ! ( $gallery instanceof FooGallery ) ) {
			return false;
		}

		$post = $gallery->_post ?? null;
		if ( null === $post ) {
			return 0 === (int) $gallery->ID;
		}
		if (
			! ( $post instanceof WP_Post ) ||
			(int) $post->ID !== (int) $gallery->ID ||
			FOOGALLERY_CPT_GALLERY !== $post->post_type ||
			'trash' === $post->post_status
		) {
			return false;
		}
		if ( is_post_status_viewable( $post->post_status ) ) {
			return true;
		}
		return $gallery === $this->authorized_preview_gallery && current_user_can( 'read_post', (int) $post->ID );
	}

	/**
	 * Helper to get an argument value from an array arguments
	 *
	 * @param $args    Array    the array of arguments to search
	 * @param $key     string   the key of the argument you are looking for
	 * @param $default string   a default value if the argument is not found
	 *
	 * @return string
	 */
	function get_arg( $args, $key, $default = '' ) {
		if ( empty($args) || ! array_key_exists( $key, $args ) ) {
			return $default;
		}

		return $args[ $key ];
	}

	/**
	 * Add a style block just before the gallery based on the template
	 *
	 * @param $gallery FooGallery
	 * @param $template string
	 */
	function add_style_block( $gallery, $template ) {
		$css = array();
		$css = apply_filters( "foogallery_template_style_block-{$template}", $css, $gallery );
		$css = apply_filters( 'foogallery_template_style_block', $css, $gallery, $template );

		if ( !empty( $css ) ) {
			// @formatter:off
			?>
<style type="text/css">
<?php echo implode( "\n", $css ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
</style>
			<?php
			// @formatter:on
		}
	}
}
