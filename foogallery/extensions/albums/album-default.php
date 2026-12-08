<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * FooGallery default responsive album template
 */
global $current_foogallery_album;
global $current_foogallery_album_arguments;
global $current_foogallery;
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by WordPress load_template() via FooGallery_Album_Template_Loader; this variable is local to the rendering function, not a new global.
$gallery = foogallery_album_get_current_gallery();
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by WordPress load_template() via FooGallery_Album_Template_Loader; this variable is local to the rendering function, not a new global.
$alignment = foogallery_album_template_setting( 'alignment', 'alignment-left' );
$foogallery = false;

if ( !empty( $gallery ) ) {
	$foogallery = FooGallery::get_by_slug( $gallery );

	//check to see if the gallery belongs to the album
	if ( $foogallery !== false && !$current_foogallery_album->includes_gallery( $foogallery->ID ) ) {
		$foogallery = false;
	}
}

if ( false !== $foogallery ) {
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by WordPress load_template() via FooGallery_Album_Template_Loader; this variable is local to the rendering function, not a new global.
	$album_url = esc_url( trailingslashit( foogallery_album_remove_gallery_from_link() ) );

    // Allow only safe heading tags (h1-h6), default to h2 if invalid
    // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by WordPress load_template() via FooGallery_Album_Template_Loader; this variable is local to the rendering function, not a new global.
    $allowed_headings = ['h2', 'h3', 'h4', 'h5', 'h6'];
    // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by WordPress load_template() via FooGallery_Album_Template_Loader; this variable is local to the rendering function, not a new global.
    $gallery_title_size = foogallery_album_template_setting('gallery_title_size', 'h2');
    // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by WordPress load_template() via FooGallery_Album_Template_Loader; this variable is local to the rendering function, not a new global.
    $gallery_title_size = in_array( $gallery_title_size, $allowed_headings ) ? $gallery_title_size : 'h2';

	echo '<div id="' . esc_attr( $current_foogallery_album->slug ) . '" class="foogallery-album-header">';
	echo '<p><a href="' . esc_url( $album_url ) . '">' . esc_html( foogallery_get_setting( 'language_back_to_album_text', __( '&laquo; back to album', 'foogallery' ) ) ) . '</a></p>';
	echo '<' . esc_html( $gallery_title_size ) . '>' . esc_html( $foogallery->name ) . '</' . esc_html( $gallery_title_size ) . '>';
	echo apply_filters('foogallery_album_default_gallery_content', '', $foogallery); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	echo '</div>';
	echo do_shortcode( foogallery_build_gallery_shortcode( $foogallery->ID ) );
} else {
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by WordPress load_template() via FooGallery_Album_Template_Loader; this variable is local to the rendering function, not a new global.
	$title_bg = foogallery_album_template_setting( 'title_bg', '#ffffff' );
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by WordPress load_template() via FooGallery_Album_Template_Loader; this variable is local to the rendering function, not a new global.
	$title_font_color = foogallery_album_template_setting( 'title_font_color', '#000000' );
	$foogallery_album_show_gallery_description_in_caption = 'on' === foogallery_album_template_setting( 'show_gallery_description_in_caption', '' );
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by WordPress load_template() via FooGallery_Album_Template_Loader; this variable is local to the rendering function, not a new global.
	$args = foogallery_album_template_setting( 'thumbnail_dimensions', array() );
	if ( !empty( $title_bg ) || !empty( $title_font_color ) ) {
		echo '<style type="text/css">';
		if ( !empty( $title_bg ) ) {
			echo '.foogallery-album-gallery-list .foogallery-pile h3, .foogallery-album-gallery-list .foogallery-pile .foogallery-pile-caption { background: ' . esc_attr( $title_bg ) . ' !important; }';
		}
		if ( !empty( $title_font_color ) ) {
			echo '.foogallery-album-gallery-list .foogallery-pile h3, .foogallery-album-gallery-list .foogallery-pile .foogallery-pile-caption { color: ' . esc_attr( $title_font_color ) . ' !important; }';
		}
		echo '</style>';
	}
?>
<div id="foogallery-album-<?php echo esc_attr( $current_foogallery_album->ID ); ?>">
	<ul class="foogallery-album-gallery-list <?php echo esc_attr( $alignment ); ?>">
		<?php
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by WordPress load_template() via FooGallery_Album_Template_Loader; this variable is local to the rendering function, not a new global.
		foreach ( $current_foogallery_album->galleries() as $gallery ) {
			$current_foogallery = $gallery;
			if (!empty($gallery->has_items())) {
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by WordPress load_template() via FooGallery_Album_Template_Loader; this variable is local to the rendering function, not a new global.
				$attachment = $gallery->featured_attachment();

				if ( false === $attachment ) continue;

				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by WordPress load_template() via FooGallery_Album_Template_Loader; this variable is local to the rendering function, not a new global.
				$img_html = $attachment->html_img( $args );
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by WordPress load_template() via FooGallery_Album_Template_Loader; this variable is local to the rendering function, not a new global.
				$images = $gallery->image_count();
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by WordPress load_template() via FooGallery_Album_Template_Loader; this variable is local to the rendering function, not a new global.
				$gallery_link = foogallery_album_build_gallery_link( $current_foogallery_album, $gallery );
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by WordPress load_template() via FooGallery_Album_Template_Loader; this variable is local to the rendering function, not a new global.
				$gallery_link_target = foogallery_album_build_gallery_link_target( $current_foogallery_album, $gallery );
				?>
				<li>
					<div class="foogallery-pile">
						<div class="foogallery-pile-inner">
							<?php
							$title = empty( $gallery->name ) ?
								/* translators: 1: Plugin name, 2: Gallery ID. */
								sprintf( __( '%1$s #%2$s', 'foogallery' ), foogallery_plugin_name(), $gallery->ID ) :
								$gallery->name;
							$foogallery_album_gallery_description = $foogallery_album_show_gallery_description_in_caption ? foogallery_album_gallery_description_html( $gallery ) : '';
							?>
							<a class="foogallery-pile-thumbnail" href="<?php echo esc_url( $gallery_link ); ?>" target="<?php echo esc_attr( $gallery_link_target ); ?>">
								<?php echo $img_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<?php if ( empty( $foogallery_album_gallery_description ) ) { ?>
									<h3><?php echo esc_html( $title ); ?>
										<span><?php echo esc_html( $images ); ?></span>
									</h3>
								<?php } ?>
							</a>
							<?php if ( ! empty( $foogallery_album_gallery_description ) ) { ?>
								<div class="foogallery-pile-caption">
									<h3>
										<a class="foogallery-pile-title-link" href="<?php echo esc_url( $gallery_link ); ?>" target="<?php echo esc_attr( $gallery_link_target ); ?>">
											<?php echo esc_html( $title ); ?>
											<span><?php echo esc_html( $images ); ?></span>
										</a>
									</h3>
									<div class="foogallery-pile-description"><?php echo $foogallery_album_gallery_description; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sanitized by foogallery_album_gallery_description_html(). ?></div>
								</div>
							<?php } ?>
						</div>
					</div>
				</li>
			<?php } ?>
		<?php } ?>
	</ul>
	<div style="clear: both;"></div>
</div>
<?php }
