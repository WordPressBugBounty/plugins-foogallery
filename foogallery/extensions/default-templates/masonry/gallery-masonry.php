<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * FooGallery masonry gallery template
 */
global $current_foogallery;
global $current_foogallery_arguments;

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by WordPress load_template() via FooGallery_Template_Loader::load_gallery_template(); this variable is local to the rendering function, not a new global.
$lightbox = foogallery_gallery_template_setting_lightbox();
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by WordPress load_template() via FooGallery_Template_Loader::load_gallery_template(); this variable is local to the rendering function, not a new global.
$alignment = foogallery_gallery_template_setting( 'alignment', 'fg-center' );
$foogallery_masonry_classes = foogallery_build_class_attribute_safe( $current_foogallery, 'foogallery-lightbox-' . $lightbox, $alignment );
$foogallery_masonry_attributes = foogallery_build_container_attributes_safe( $current_foogallery, array( 'class' => $foogallery_masonry_classes) );
?>
<div <?php echo $foogallery_masonry_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<div class="fg-column-width"></div>
	<div class="fg-gutter-width"></div>
	<?php /* phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by WordPress load_template() via FooGallery_Template_Loader::load_gallery_template(); this variable is local to the rendering function, not a new global. */ foreach ( foogallery_current_gallery_attachments_for_rendering() as $attachment ) {
		echo foogallery_attachment_html( $attachment ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	} ?>
</div>
