<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * FooGallery All-In-One Stack Album template
 */
global $current_foogallery_album;
global $current_foogallery_album_arguments;
global $current_foogallery;


// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by WordPress load_template() via FooGallery_Album_Template_Loader; this variable is local to the rendering function, not a new global.
$args = foogallery_album_template_setting( 'thumbnail_dimensions', array() );
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by WordPress load_template() via FooGallery_Album_Template_Loader; this variable is local to the rendering function, not a new global.
$args['crop'] = true;
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by WordPress load_template() via FooGallery_Album_Template_Loader; this variable is local to the rendering function, not a new global.
$lightbox = foogallery_album_template_setting( 'lightbox', 'unknown' );
if ( $lightbox === 'foogallery' ) {
    // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by WordPress load_template() via FooGallery_Album_Template_Loader; this variable is local to the rendering function, not a new global.
    $lightbox = 'unknown';
}
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by WordPress load_template() via FooGallery_Album_Template_Loader; this variable is local to the rendering function, not a new global.
$random_angle = foogallery_album_template_setting( 'random_angle', 'false' );
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by WordPress load_template() via FooGallery_Album_Template_Loader; this variable is local to the rendering function, not a new global.
$gutter = foogallery_album_template_setting( 'gutter', '40' );
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by WordPress load_template() via FooGallery_Album_Template_Loader; this variable is local to the rendering function, not a new global.
$pile_angles = foogallery_album_template_setting( 'pile_angles', '2' );
$foogallery_album_caption_alignment = sanitize_key( foogallery_album_template_setting( 'caption_alignment', 'center' ) );
if ( ! in_array( $foogallery_album_caption_alignment, array( 'left', 'center', 'right' ), true ) ) {
	$foogallery_album_caption_alignment = 'center';
}
$foogallery_album_show_gallery_description_in_caption = 'on' === foogallery_album_template_setting( 'show_gallery_description_in_caption', '' );

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by WordPress load_template() via FooGallery_Album_Template_Loader; this variable is local to the rendering function, not a new global.
$data_options = array(
	'itemWidth' => intval( $args['width'] ),
	'itemHeight' => intval( $args['height'] ),
    'gutter' => intval( $gutter ),
    'angleStep' => intval( $pile_angles ),
    'randomAngle' => 'true' === $random_angle
);

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by WordPress load_template() via FooGallery_Album_Template_Loader; this variable is local to the rendering function, not a new global.
$data_options = foogallery_json_encode( $data_options );

if ( !function_exists( 'foogallery_album_all_in_one_stack_render_gallery_attachment2' ) ) {
	function foogallery_album_all_in_one_stack_render_gallery_attachment2( $gallery, $attachment, $args ) {
		echo '<li class="fg-pile-item">';
		$args['link_attributes']['class'] = apply_filters( 'foogallery_album_stack_link_class_name', 'fg-pile-item-thumb' );

		$anchor_html = foogallery_attachment_html_anchor_opening( $attachment, $args );
        $anchor_html = str_replace( 'fg-thumb', '', $anchor_html );
        echo $anchor_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		$image_html = foogallery_attachment_html_image( $attachment, $args );
		$image_html = str_replace( 'fg-image', 'fg-pile-item-image', $image_html );
		echo $image_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		$captions = foogallery_build_attachment_html_caption( $attachment, $args );
		if ( $captions !== false ) {
			echo '<span class="fg-pile-item-caption">';
			if ( array_key_exists( 'title', $captions ) ) {
				echo '<span class="fg-pile-item-title">' . $captions['title'] . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			if ( array_key_exists( 'desc', $captions ) ) {
				echo '<span class="fg-pile-item-desc">' . $captions['desc'] . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			echo '</span>';
		}

		echo '</a>';
		echo '</li>';
	}
}
?>
<div id="foogallery-album-<?php echo esc_attr( $current_foogallery_album->ID ); ?>" class="foogallery-container foogallery-stack-album" data-foogallery="<?php echo esc_attr( $data_options ); ?>">
    <div class="fg-header">
        <h2 class="fg-header-title"><?php echo esc_html( $current_foogallery_album->name ); ?></h2>
        <span class="fg-header-back">&larr;</span>
        <h3 class="fg-header-active"></h3>
    </div>
    <div class="fg-piles">
	    <?php
	    // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by WordPress load_template() via FooGallery_Album_Template_Loader; this variable is local to the rendering function, not a new global.
	    foreach ( $current_foogallery_album->galleries() as $gallery ) {
		    $foogallery_album_gallery_description = $foogallery_album_show_gallery_description_in_caption ? foogallery_album_gallery_description_html( $gallery ) : '';
		    ?><ul class="fg-pile <?php echo esc_attr( $lightbox ); ?>" data-title="<?php echo esc_attr( $gallery->name ); ?>" data-caption-alignment="<?php echo esc_attr( $foogallery_album_caption_alignment ); ?>"<?php echo ! empty( $foogallery_album_gallery_description ) ? ' data-description="' . esc_attr( $foogallery_album_gallery_description ) . '"' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attribute value escaped above. ?>><?php
		    $current_foogallery = $gallery;
		    // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by WordPress load_template() via FooGallery_Album_Template_Loader; this variable is local to the rendering function, not a new global.
		    $featured_attachment = $gallery->featured_attachment();
		    //render the featured attachment first
		    foogallery_album_all_in_one_stack_render_gallery_attachment2( $gallery, $featured_attachment, $args, $lightbox );

		    // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by WordPress load_template() via FooGallery_Album_Template_Loader; this variable is local to the rendering function, not a new global.
		    foreach ( $gallery->attachments() as $attachment ) {
			    if ( $featured_attachment->ID !== $attachment->ID ) {
				    //render all but the featured attachment
				    foogallery_album_all_in_one_stack_render_gallery_attachment2( $gallery, $attachment, $args, $lightbox );
			    }
		    }
            ?></ul><?php
	    }
	    ?>
    </div>
</div>
