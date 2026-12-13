<?php
/**
 * Plugin Name:       Breadcrumb Block
 * Description:       A simple breadcrumb trail block that supports JSON-LD structured data and is compatible with Woocommerce
 * Requires at least: 7.1
 * Requires PHP:      8.0
 * Version:           1.2.2
 * Author:            Phi Phan
 * Author URI:        https://boldblocks.net
 * Plugin URI:        https://boldblocks.net?utm_source=Breadcrumb+Block&utm_campaign=visit+site&utm_medium=link&utm_content=Plugin+URI
 * License:           GPL-2.0-or-later
 *
 * @package BoldBlocks
 * @copyright Copyright(c) 2022, Phi Phan
 */

namespace BreadcrumbBlock;

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * The gap values the block accepts: a CSS length only, never a free declaration.
 */
const BREADCRUMB_BLOCK_GAP_PATTERN = '/^(?:0|(?:\d+(?:\.\d+)?|\.\d+)(?:px|em|rem|%|vw|vh|vmin|vmax|ch|ex|pt|pc|cm|mm|in|svh|lvh|dvh))$/';

// Load required files.
require_once __DIR__ . '/includes/short-title.php';
require_once __DIR__ . '/includes/primary-term.php';
require_once __DIR__ . '/includes/settings.php';
require_once __DIR__ . '/includes/breadcrumbs.php';

/**
 * Registers the block using the metadata loaded from the `block.json` file.
 * Behind the scenes, it registers also all assets so they can be enqueued
 * through the block editor in the corresponding context.
 *
 * @see https://developer.wordpress.org/reference/functions/register_block_type/
 */
function breadcrumb_block_block_init() {
	register_block_type( __DIR__ . '/build', [ 'render_callback' => __NAMESPACE__ . '\\breadcrumb_block_render_block' ] );
}
add_action( 'init', __NAMESPACE__ . '\\breadcrumb_block_block_init' );
add_action( 'init', [ Short_Title::class, 'init' ] );
add_action( 'init', [ Primary_Term::class, 'init' ] );
add_action( 'init', [ Settings::class, 'init' ] );

/**
 * Sanitizes the `gap` block attribute for the inline style.
 *
 * The attribute is stored in post content, so only a CSS length is accepted.
 *
 * @param mixed $gap The raw gap attribute.
 * @return string The safe CSS length, or an empty string.
 */
function breadcrumb_block_sanitize_gap( $gap ): string {
	if ( ! is_string( $gap ) ) {
		return '';
	}

	// No trim: the value is interpolated verbatim, so only an exact CSS length
	// passes and anything padded is rejected.
	return preg_match( BREADCRUMB_BLOCK_GAP_PATTERN, $gap ) ? $gap : '';
}

/**
 * Gets the labels from the block attributes, migrating the legacy home text.
 *
 * @param array $attributes Block attributes.
 * @return array
 */
function breadcrumb_block_get_labels( array $attributes ): array {
	$labels = $attributes['labels'] ?? [];
	$labels = is_array( $labels ) ? $labels : [];

	if ( ! empty( $attributes['homeText'] ) && empty( $labels['home'] ) ) {
		$labels['home'] = $attributes['homeText'];
	}

	return $labels;
}

/**
 * Gets the wrapper classes for the block attributes.
 *
 * @param array $attributes Block attributes.
 * @return string[]
 */
function breadcrumb_block_get_classes( array $attributes ): array {
	$classes = [];

	if ( $attributes['hideHomePage'] ?? false ) {
		$classes[] = 'hide-home-page';
	}

	if ( $attributes['hideCurrentPage'] ?? false ) {
		$classes[] = 'hide-current-page';
	}

	return $classes;
}

/**
 * Renders the `boldblocks/breadcrumb-block` block on the server.
 *
 * @param  array     $attributes Block attributes.
 * @param  string    $content    Block default content.
 * @param  \WP_Block $block      Block instance.
 * @return string
 */
function breadcrumb_block_render_block( array $attributes, string $content, \WP_Block $block ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Signature required by register_block_type render callbacks.
	$labels = breadcrumb_block_get_labels( $attributes );

	$content = Breadcrumbs::get_instance()->get_breadcrumb_trail(
		[
			'separator' => is_string( $attributes['separator'] ?? null ) ? $attributes['separator'] : '',
			'labels'    => $labels,
		]
	);

	$gap = breadcrumb_block_sanitize_gap( $attributes['gap'] ?? '' );

	$wrapper_attributes = get_block_wrapper_attributes(
		array(
			'style' => '' !== $gap ? '--bb--crumb-gap:' . $gap . ';' : '',
			'class' => implode( ' ', breadcrumb_block_get_classes( $attributes ) ),
		)
	);

	return sprintf( '<div %1$s>%2$s</div>', $wrapper_attributes, $content );
}
