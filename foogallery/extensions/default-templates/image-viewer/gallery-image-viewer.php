<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * FooGallery Image Viewer gallery template
 * This is the template that is run when a FooGallery shortcode is rendered to the frontend
 */
//the current FooGallery that is currently being rendered to the frontend
global $current_foogallery;
//the current shortcode args
global $current_foogallery_arguments;

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by WordPress load_template() via FooGallery_Template_Loader::load_gallery_template(); this variable is local to the rendering function, not a new global.
$text_prev_default = foogallery_get_setting( 'language_imageviewer_prev_text',  __( 'Prev', 'foogallery' ) );
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by WordPress load_template() via FooGallery_Template_Loader::load_gallery_template(); this variable is local to the rendering function, not a new global.
$text_prev = foogallery_gallery_template_setting( 'text-prev', $text_prev_default ) ;

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by WordPress load_template() via FooGallery_Template_Loader::load_gallery_template(); this variable is local to the rendering function, not a new global.
$text_of_default = foogallery_get_setting( 'language_imageviewer_of_text', __( 'of', 'foogallery' ) );
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by WordPress load_template() via FooGallery_Template_Loader::load_gallery_template(); this variable is local to the rendering function, not a new global.
$text_of = foogallery_gallery_template_setting( 'text-of', $text_of_default );

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by WordPress load_template() via FooGallery_Template_Loader::load_gallery_template(); this variable is local to the rendering function, not a new global.
$text_next_default = foogallery_get_setting( 'language_imageviewer_next_text', __('Next', 'foogallery') );
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by WordPress load_template() via FooGallery_Template_Loader::load_gallery_template(); this variable is local to the rendering function, not a new global.
$text_next = foogallery_gallery_template_setting( 'text-next', $text_next_default );

//get which lightbox we want to use
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by WordPress load_template() via FooGallery_Template_Loader::load_gallery_template(); this variable is local to the rendering function, not a new global.
$lightbox = foogallery_gallery_template_setting_lightbox();
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by WordPress load_template() via FooGallery_Template_Loader::load_gallery_template(); this variable is local to the rendering function, not a new global.
$alignment = foogallery_gallery_template_setting( 'alignment', 'fg-center' );
$link = foogallery_gallery_template_setting( 'thumbnail_link', 'image' );
$foogallery_imageviewer_classes = foogallery_build_class_attribute_safe( $current_foogallery, 'foogallery-link-' . $link, 'foogallery-lightbox-' . $lightbox, $alignment );
$foogallery_imageviewer_attributes = foogallery_build_container_attributes_safe( $current_foogallery, array( 'class' => $foogallery_imageviewer_classes ) );
?><div <?php echo $foogallery_imageviewer_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<div class="fiv-inner">
		<div class="fiv-inner-container">
			<?php /* phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by WordPress load_template() via FooGallery_Template_Loader::load_gallery_template(); this variable is local to the rendering function, not a new global. */ foreach ( foogallery_current_gallery_attachments_for_rendering() as $attachment ) {
				echo foogallery_attachment_html( $attachment ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			} ?>
		</div>
		<div class="fiv-ctrls">
			<button type="button" class="fiv-prev" title="<?php echo esc_attr( $text_prev ); ?>"><span><?php echo esc_html( $text_prev ); ?></span></button>
			<label class="fiv-count"><span class="fiv-count-current">1</span><?php echo esc_html( $text_of ); ?><span class="fiv-count-total"><?php echo esc_html( $current_foogallery->attachment_count() ); ?></span></label>
			<button type="button" class="fiv-next" title="<?php echo esc_attr( $text_next ); ?>"><span><?php echo esc_html( $text_next ); ?></span></button>
		</div>
	</div>
</div>
