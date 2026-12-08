<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * FooGallery Justified gallery template
 */
global $current_foogallery;
global $current_foogallery_arguments;
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by WordPress load_template() via FooGallery_Template_Loader::load_gallery_template(); this variable is local to the rendering function, not a new global.
$lightbox = foogallery_gallery_template_setting_lightbox();
$foogallery_justified_classes = foogallery_build_class_attribute_safe( $current_foogallery, 'foogallery-lightbox-' . $lightbox );
$foogallery_justified_attributes = foogallery_build_container_attributes_safe( $current_foogallery, array( 'class' => $foogallery_justified_classes) );
?>
<div <?php echo $foogallery_justified_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php /* phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by WordPress load_template() via FooGallery_Template_Loader::load_gallery_template(); this variable is local to the rendering function, not a new global. */ foreach ( foogallery_current_gallery_attachments_for_rendering() as $attachment ) {
		echo foogallery_attachment_html( $attachment ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	} ?>
</div>
