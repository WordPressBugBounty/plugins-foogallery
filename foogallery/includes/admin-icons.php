<?php
/**
 * Native admin icons with the existing Dashicons contract as a fallback.
 *
 * @package FooGallery
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resolve only WordPress's official, registered core-admin replacement.
 *
 * @param string $dashicon One legacy Dashicons name, not an HTML class list.
 * @return string Registered icon name, or the unchanged legacy name.
 */
function foogallery_admin_icon_name( $dashicon ) {
	if ( ! is_string( $dashicon ) || ! preg_match( '/^dashicons-[a-z0-9-]+$/D', $dashicon ) ) {
		return $dashicon;
	}
	if ( function_exists( 'wp_get_icon' ) && class_exists( 'WP_Icons_Registry' )
		&& method_exists( 'WP_Icons_Registry', 'get_instance' ) ) {
		$registry = WP_Icons_Registry::get_instance();
		if ( is_object( $registry ) && method_exists( $registry, 'get_admin_icon_name_for_dashicon' )
			&& method_exists( $registry, 'is_registered' ) ) {
			$name = $registry->get_admin_icon_name_for_dashicon( $dashicon );
			if ( is_string( $name ) && 0 === strpos( $name, 'core-admin/' ) && $registry->is_registered( $name ) ) {
				return $name;
			}
		}
	}
	return $dashicon;
}

/**
 * Render a decorative icon at a plugin-owned markup boundary.
 *
 * Keep legacy classes for extensions and existing sizing/color selectors. Never
 * interpret a dynamic class as HTML, an SVG path, or an arbitrary registry name.
 * The enclosing control must continue to provide its own accessible name.
 *
 * @param string $classes Existing icon classes (including extension classes).
 * @param string $tag     Legacy span/i wrapper.
 * @return string Escaped wrapper containing only native registry-rendered SVG.
 */
function foogallery_admin_icon( $classes, $tag = 'span' ) {
	$classes = is_string( $classes ) ? $classes : '';
	$tokens  = preg_split( '/\s+/', trim( $classes ), -1, PREG_SPLIT_NO_EMPTY );
	$icons   = array_values( preg_grep( '/^dashicons-[a-z0-9-]+$/D', $tokens ) );
	$svg     = '';
	if ( 1 === count( $icons ) ) {
		$name = foogallery_admin_icon_name( $icons[0] );
		if ( $name !== $icons[0] ) {
			$svg = wp_get_icon( $name, array( 'size' => 20 ) );
		}
	}
	if ( ! in_array( 'dashicons', $tokens, true ) ) {
		array_unshift( $tokens, 'dashicons' );
	}
	if ( '' !== $svg ) {
		$tokens[] = 'foogallery-native-icon';
	}
	$tag = in_array( $tag, array( 'span', 'i', 'div' ), true ) ? $tag : 'span';
	return '<' . $tag . ' class="' . esc_attr( implode( ' ', $tokens ) ) . '" aria-hidden="true">'
		. $svg . '</' . $tag . '>';
}

/** Enqueue the small, parent-owned render adapter before dynamic admin UI. */
function foogallery_admin_icon_assets() {
	wp_enqueue_style( 'foogallery-admin-icons', FOOGALLERY_URL . 'css/admin-icons.css', array(), FOOGALLERY_VERSION );
	wp_enqueue_script( 'foogallery-admin-icons', FOOGALLERY_URL . 'js/admin-icons.js', array(), FOOGALLERY_VERSION, false );
}

/** Native-only replacement beside a legacy pseudo-element (which stays as fallback). */
function foogallery_admin_icon_overlay( $classes ) {
	$html = foogallery_admin_icon( $classes );
	return false !== strpos( $html, '<svg' ) ? $html : '';
}

/**
 * Native server-rendered templates for the finite set of JS-created controls.
 * No class/setting value is ever interpreted as client-supplied SVG markup.
 */
function foogallery_admin_icon_templates() {
	$icons = array( 'edit', 'no-alt', 'star-filled', 'star-empty', 'yes-alt', 'format-gallery', 'format-image', 'block-default', 'editor-help', 'menu-alt2', 'plus-alt2', 'admin-generic', 'yes', 'no', 'trash' );
	foreach ( $icons as $icon ) {
		echo '<template id="foogallery-icon-dashicons-' . esc_attr( $icon ) . '">';
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped wrapper and native registry SVG.
		echo foogallery_admin_icon( 'dashicons-' . $icon );
		echo '</template>';
	}
}
