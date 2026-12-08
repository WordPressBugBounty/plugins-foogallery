<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * FooGallery Admin Columns class
 */

if ( ! class_exists( 'FooGallery_Admin_Columns' ) ) {

	class FooGallery_Admin_Columns {

		private $include_clipboard_script = false;
		private $_foogallery = false;

		/**
		 * Request-local list usage results, keyed by gallery ID.
		 *
		 * @var array|null
		 */
		private $list_usages;

		/**
		 * List and posts generation associated with the usage results.
		 *
		 * @var array|null
		 */
		private $usage_context;

		public function __construct() {
			add_filter( 'manage_edit-' . FOOGALLERY_CPT_GALLERY . '_columns', array( $this, 'gallery_custom_columns' ) );
			add_action( 'manage_posts_custom_column', array( $this, 'gallery_custom_column_content' ) );
			add_action( 'admin_footer', array( $this, 'include_clipboard_script' ) );
			add_filter( 'the_posts', array( $this, 'prime_list_preview_options' ), 99, 2 );
		}

		/**
		 * Prime previews for the current page before the list table loads each gallery.
		 *
		 * @param WP_Post[] $posts Posts returned by the query.
		 * @param WP_Query  $query WordPress query.
		 * @return WP_Post[]
		 */
		public function prime_list_preview_options( $posts, $query ) {
			if ( ! $query->is_main_query() || FOOGALLERY_CPT_GALLERY !== $query->get( 'post_type' ) ) {
				return $posts;
			}

			$screen = get_current_screen();
			if ( $screen && 'edit' === $screen->base && FOOGALLERY_CPT_GALLERY === $screen->post_type ) {
				FooGallery_Previews::prime_gallery_preview_options( $posts, true );
			}

			return $posts;
		}

		public function gallery_custom_columns( $columns ) {
			return array_slice( $columns, 0, 1, true ) +
					array( 'icon' => '' ) +
					array_slice( $columns, 1, null, true ) +
					array(
						FOOGALLERY_CPT_GALLERY . '_template' => __( 'Layout', 'foogallery' ),
						FOOGALLERY_CPT_GALLERY . '_count' => __( 'Media', 'foogallery' ),
						FOOGALLERY_CPT_GALLERY . '_shortcode' => __( 'Shortcode', 'foogallery' ),
						FOOGALLERY_CPT_GALLERY . '_usage' => __( 'Usage', 'foogallery' ),
					);
		}

		private function get_local_gallery( $post ) {
			if ( false === $this->_foogallery ) {
				$this->_foogallery = FooGallery::get( $post );
			} else if ( $this->_foogallery->ID !== $post->ID) {
				$this->_foogallery = FooGallery::get( $post );
			}

			return $this->_foogallery;
		}

		/**
		 * Run the normal usage query, reusing batched results when its SQL matches.
		 *
		 * @param FooGallery $gallery Gallery for the current row.
		 * @return WP_Post[]
		 */
		private function get_list_usages( $gallery ) {
			global $wp_query;

			$screen = get_current_screen();
			// Let persistent caches serve the native queries without an extra SQL read.
			if ( wp_using_ext_object_cache() || ! $screen || 'edit' !== $screen->base || FOOGALLERY_CPT_GALLERY !== $screen->post_type ) {
				return $gallery->find_usages();
			}
			if ( ! $wp_query instanceof WP_Query || ! $wp_query->is_main_query() || FOOGALLERY_CPT_GALLERY !== $wp_query->get( 'post_type' ) || empty( $wp_query->posts ) ) {
				return $gallery->find_usages();
			}

			$gallery_ids = wp_list_pluck( $wp_query->posts, 'ID' );
			if ( count( $gallery_ids ) < 2 || ! in_array( $gallery->ID, $gallery_ids, true ) ) {
				return $gallery->find_usages();
			}

			$usage_query = null;
			$bind_query  = static function ( $query ) use ( $gallery, &$usage_query ) {
				$meta = $query->query['meta_query'][0] ?? array();
				if ( null === $usage_query && FOOGALLERY_META_POST_USAGE === ( $meta['key'] ?? null ) && ( $meta['value'] ?? null ) === $gallery->ID ) {
					$usage_query = $query;
				}
			};
			$use_batch   = function ( $posts, $query ) use ( $gallery, $gallery_ids, $wp_query, &$usage_query ) {
				if ( null === $posts && $usage_query === $query ) {
					return $this->find_batched_usages( $gallery->ID, $gallery_ids, $wp_query, $query );
				}
				return $posts;
			};

			// Keep the original scalar query visible to integrations, including short-circuit filters.
			add_action( 'parse_query', $bind_query, PHP_INT_MIN );
			add_filter( 'posts_pre_query', $use_batch, PHP_INT_MAX, 2 );
			try {
				return $gallery->find_usages();
			} finally {
				remove_action( 'parse_query', $bind_query, PHP_INT_MIN );
				remove_filter( 'posts_pre_query', $use_batch, PHP_INT_MAX );
			}
		}

		/**
		 * Batch only the stock, unpaginated usage query. Custom SQL uses WP_Query as usual.
		 *
		 * @param int      $gallery_id  Gallery for the current row.
		 * @param int[]    $gallery_ids Gallery IDs on this page.
		 * @param WP_Query $list_query  Main gallery list query.
		 * @param WP_Query $usage_query Native per-gallery usage query.
		 * @return WP_Post[]|null Null lets WordPress run the original usage query.
		 */
		private function find_batched_usages( $gallery_id, $gallery_ids, $list_query, $usage_query ) {
			global $wpdb;

			if ( ! $usage_query->get( 'suppress_filters' ) || ! $usage_query->get( 'cache_results' ) || ! $usage_query->get( 'update_post_meta_cache' ) || ! $usage_query->get( 'update_post_term_cache' ) || has_filter( 'split_the_query' ) || has_filter( 'posts_request_ids' ) ) {
				return null;
			}

			$types = $usage_query->get( 'post_type' );
			if ( ! is_array( $types ) || ! $types || ! is_string( $usage_query->request ) ) {
				return null;
			}
			// Compare only with the stock request, leaving query and meta customizations to WP_Query.
			sort( $types );
			$posts     = $wpdb->posts;
			$meta      = $wpdb->postmeta;
			$type_list = implode( ', ', array_fill( 0, count( $types ), '%s' ) );
			$type_test = count( $types ) > 1 ? "IN ({$type_list})" : '= %s';
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Match core's unquoted table name and prepare every post type placeholder below.
			$criteria = $wpdb->prepare( "AND {$posts}.post_type {$type_test} AND (({$posts}.post_status = 'publish' OR {$posts}.post_status = 'draft'))", $types );
			$join     = "INNER JOIN {$meta} ON ( {$posts}.ID = {$meta}.post_id )";
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Match core's unquoted table name. Both values use placeholders.
			$condition = $wpdb->prepare( "{$meta}.meta_key = %s AND {$meta}.meta_value IN (%s)", FOOGALLERY_META_POST_USAGE, $gallery_id );
			$order     = "ORDER BY {$posts}.post_type DESC";
			$expected  = "SELECT {$posts}.* FROM {$posts} {$join} WHERE 1=1 AND ( ( {$condition} ) ) {$criteria} GROUP BY {$posts}.ID {$order}";
			$request   = preg_replace( '/\s+/', ' ', trim( $usage_query->request ) );
			if ( $expected !== $request ) {
				return null;
			}

			$generation = wp_cache_get_last_changed( 'posts' );
			$context    = array( $list_query, $gallery_ids, get_current_blog_id(), $generation, $criteria );
			if ( $context !== $this->usage_context ) {
				$this->list_usages   = $this->load_usage_batch( $gallery_ids, $join, $criteria, $order );
				$this->usage_context = $context;
			}

			return wp_cache_get_last_changed( 'posts' ) === $generation ? ( $this->list_usages[ $gallery_id ] ?? null ) : null;
		}

		/**
		 * Read the usage pairs for the current page, grouped to remove duplicate metadata.
		 *
		 * @param int[]  $gallery_ids Gallery IDs on this page.
		 * @param string $join        Post meta join from the stock usage query.
		 * @param string $criteria    Prepared type and status criteria from the stock usage query.
		 * @param string $order       Original post type sorting.
		 * @return array|null Null on database failure.
		 */
		private function load_usage_batch( $gallery_ids, $join, $criteria, $order ) {
			global $wpdb;

			$posts = $wpdb->posts;
			$meta  = $wpdb->postmeta;
			$cases = implode( ' ', array_fill( 0, count( $gallery_ids ), 'WHEN %s THEN %d' ) );
			$in    = implode( ', ', array_fill( 0, count( $gallery_ids ), '%s' ) );
			$args  = array();
			foreach ( $gallery_ids as $id ) {
				$args[] = $id;
				$args[] = $id;
			}
			$args[] = FOOGALLERY_META_POST_USAGE;
			$args   = array_merge( $args, $gallery_ids );

			// Using SQL equality for both selection and attribution honors the post meta collation.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Core table names and matched query clauses, with prepared values and request-local results.
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT {$posts}.ID AS post_id, CASE {$meta}.meta_value {$cases} END AS gallery_id FROM {$posts} {$join} WHERE {$meta}.meta_key = %s AND {$meta}.meta_value IN ({$in}) {$criteria} GROUP BY {$posts}.ID, {$posts}.post_type, gallery_id {$order}", $args ) );
			if ( $wpdb->last_error || ! is_array( $rows ) ) {
				return null;
			}

			_prime_post_caches( wp_list_pluck( $rows, 'post_id' ) );
			$usages = array_fill_keys( $gallery_ids, array() );
			foreach ( $rows as $row ) {
				$post = get_post( (int) $row->post_id );
				if ( ! $post || ! isset( $usages[ $row->gallery_id ] ) ) {
					return null;
				}
				$usages[ $row->gallery_id ][] = $post;
			}
			return $usages;
		}

		public function gallery_custom_column_content( $column ) {
			global $post;

			switch ( $column ) {
				case FOOGALLERY_CPT_GALLERY . '_template':
					$gallery = $this->get_local_gallery( $post );
					echo esc_html( $gallery->gallery_template_name() );
					break;
				case FOOGALLERY_CPT_GALLERY . '_count':
					$gallery = $this->get_local_gallery( $post );
					echo esc_html( $gallery->image_count() );
					break;
				case FOOGALLERY_CPT_GALLERY . '_shortcode':
					$gallery = $this->get_local_gallery( $post );
					$shortcode = $gallery->shortcode();

					$copy_label = __( 'Copy shortcode', 'foogallery' );

					echo '<div class="foogallery-shortcode-wrapper">';
					echo '<input type="text" readonly="readonly" value="' . esc_attr( $shortcode ) . '" class="foogallery-shortcode foogallery-shortcode-input" />';
					echo '<button type="button" class="button button-small foogallery-shortcode-button" data-shortcode="' . esc_attr( $shortcode ) . '" aria-label="' . esc_attr( $copy_label ) . '">';
					echo foogallery_admin_icon( 'dashicons-clipboard' );
					echo '<span class="screen-reader-text">' . esc_html( $copy_label ) . '</span>';
					echo '</button>';
					echo '</div>';

					$this->include_clipboard_script = true;

					break;
				case 'icon':
					$gallery = $this->get_local_gallery( $post );
					$html_img = foogallery_find_featured_attachment_thumbnail_html( $gallery, array(
						'width' => 60,
						'height' => 60,
						'force_use_original_thumb' => true
					) );
					if ( $html_img ) {
						echo $html_img; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					}
					break;
				case FOOGALLERY_CPT_GALLERY . '_usage':
					$gallery = $this->get_local_gallery( $post );
					$posts = $this->get_list_usages( $gallery );
					if ( $posts && count( $posts ) > 0 ) {
						echo '<ul class="ul-disc">';
						foreach ( $posts as $usage_post ) {
							echo edit_post_link( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							esc_html( $usage_post->post_title ), '<li>', '</li>', $usage_post->ID );
						}
						echo '</ul>';
					} else {
						esc_html_e( 'Not used!', 'foogallery' );
					}
					break;
			}
		}

		public function include_clipboard_script() {
			if ( $this->include_clipboard_script ) { ?>
				<style>
					.foogallery-shortcode-wrapper {
						display: flex;
						align-items: center;
						gap: 6px;
					}

					.foogallery-shortcode-input {
						max-width: 100%;
					}

					.foogallery-shortcode-button {
						display: none !important;
						align-items: center;
						justify-content: center;
						width: 20px;
						height: 25px;
						min-width: 30px;
						padding: 0 !important;
						background: #f8fbff;
						border: 1px solid #aaa !important;
						color: #aaa !important;
						box-shadow: none;
						transition: background-color 0.2s ease, color 0.2s ease, border-color 0.2s ease;
						cursor: pointer;
					}

					.foogallery-shortcode-button .dashicons {
						font-size: 16px;
						line-height: 1;
						width: 16px;
						height: 16px;
						pointer-events: none;
					}

					.foogallery-shortcode-message {
						margin: 6px 0 0;
					}

					@media screen and (max-width: 960px) {
						.foogallery-shortcode-button {
							display: inline-flex !important;	
						}

						.column-foogallery_shortcode .foogallery-shortcode-wrapper {
							
						}

						.column-foogallery_shortcode .foogallery-shortcode-input {
							position: absolute;
							width: 1px;
							height: 1px;
							padding: 0;
							margin: -1px;
							border: 0;
							clip: rect(0, 0, 0, 0);
							clip-path: inset(50%);
							overflow: hidden;
						}
					}
				</style>
				<script>
					jQuery(function($) {
						var copiedMessage = '<?php echo esc_js( __( 'Shortcode copied to clipboard :)', 'foogallery' ) ); ?>';
						var messageTimeout;

						function showCopyMessage($trigger) {
							if (messageTimeout) {
								clearTimeout(messageTimeout);
							}

							$('.foogallery-shortcode-message').remove();

							var $wrapper = $trigger.closest('.foogallery-shortcode-wrapper');
							var $message = $('<p class="foogallery-shortcode-message"></p>').text(copiedMessage);

							if ($wrapper.length) {
								$wrapper.after($message);
							} else {
								$trigger.after($message);
							}

							messageTimeout = setTimeout(function () {
								$message.fadeOut(200, function () {
									$(this).remove();
								});
							}, 2500);
						}

						function copyShortcode(shortcode, onSuccess) {
							if (navigator.clipboard && navigator.clipboard.writeText) {
								navigator.clipboard.writeText(shortcode).then(onSuccess).catch(fallbackCopy);
							} else {
								fallbackCopy();
							}

							function fallbackCopy() {
								var $temp = $('<textarea class="foogallery-shortcode-hidden"></textarea>');
								$temp.val(shortcode)
									.attr('readonly', 'readonly')
									.css({ position: 'absolute', left: '-9999px', top: '0' });
								$('body').append($temp);
								$temp[0].select();

								try {
									if (document.execCommand('copy')) {
										onSuccess();
									}
								} catch (err) {
									console.log('Oops, unable to copy!');
								}

								$temp.remove();
							}
						}

						$('.foogallery-shortcode-input').on('click', function () {
							var $input = $(this);
							$input[0].select();
							copyShortcode($input.val(), function () {
								showCopyMessage($input);
							});
						});

						$('.foogallery-shortcode-button').on('click', function () {
							var $button = $(this);
							copyShortcode($button.data('shortcode'), function () {
								showCopyMessage($button);
							});
						});
					});
				</script>
				<?php
			}
		}
	}
}
