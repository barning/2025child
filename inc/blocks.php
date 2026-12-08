<?php
/**
 * Dynamic block registration and shared style loading.
 *
 * @package TwentyTwentyFiveChild
 */

/**
 * Attach the child theme's render callback to one of its blocks.
 *
 * Each `blocks/<slug>/render.php` returns a callable. Block metadata cannot
 * reference a callable, so it is added while the block type registers.
 *
 * @param array<string, mixed> $args       Block type arguments.
 * @param string               $block_name Block name.
 * @return array<string, mixed>
 */
function child_add_dynamic_block_render_callback( array $args, string $block_name ): array {
	if ( ! str_starts_with( $block_name, 'child/' ) || isset( $args['render_callback'] ) ) {
		return $args;
	}

	$slug = substr( $block_name, strlen( 'child/' ) );
	if ( ! preg_match( '/^[a-z0-9-]+$/', $slug ) ) {
		return $args;
	}

	$render_file = get_stylesheet_directory() . '/blocks/' . $slug . '/render.php';
	if ( ! is_readable( $render_file ) ) {
		return $args;
	}

	$render_callback = require $render_file;
	if ( is_callable( $render_callback ) ) {
		$args['render_callback'] = $render_callback;
	}

	return $args;
}

/**
 * Register the child theme's blocks from the build manifest.
 *
 * `npm run build` writes `build/blocks-manifest.php`, so WordPress reads one
 * PHP array instead of parsing every block.json on each request. Block styles
 * and editor styles come from block.json (`style`, `editorStyle`), which
 * WordPress loads in the editor iframe and on the front end.
 */
function child_register_dynamic_blocks(): void {
	$build_dir = get_stylesheet_directory() . '/build';
	$manifest  = $build_dir . '/blocks-manifest.php';

	if ( ! is_readable( $manifest ) ) {
		return;
	}

	add_filter( 'register_block_type_args', 'child_add_dynamic_block_render_callback', 10, 2 );

	if ( function_exists( 'wp_register_block_types_from_metadata_collection' ) ) {
		wp_register_block_types_from_metadata_collection( $build_dir, $manifest );
	} else {
		// WordPress 6.7: register the collection, then each block from it.
		wp_register_block_metadata_collection( $build_dir, $manifest );

		$blocks = require $manifest;
		foreach ( array_keys( is_array( $blocks ) ? $blocks : [] ) as $slug ) {
			register_block_type_from_metadata( $build_dir . '/' . $slug );
		}
	}

	remove_filter( 'register_block_type_args', 'child_add_dynamic_block_render_callback', 10 );
}
add_action( 'init', 'child_register_dynamic_blocks' );

/**
 * Ensure theme styles are available in the editor for accurate previews.
 */
function child_setup_editor_styles(): void {
	add_theme_support( 'editor-styles' );
	add_editor_style( 'style.css' );
}
add_action( 'after_setup_theme', 'child_setup_editor_styles' );

/**
 * Localize data to a block's editor script handle (iframe-safe).
 *
 * @param string               $block_name  Full block name (e.g., child/media-recommendation).
 * @param string               $object_name JS global object name.
 * @param array<string, mixed> $data        Data to expose.
 */
function child_localize_block_editor_script( string $block_name, string $object_name, array $data ): void {
	if ( ! class_exists( 'WP_Block_Type_Registry' ) ) {
		return;
	}

	$registry   = WP_Block_Type_Registry::get_instance();
	$block_type = $registry->get_registered( $block_name );

	if ( ! $block_type || empty( $block_type->editor_script_handles ) ) {
		return;
	}

	foreach ( $block_type->editor_script_handles as $handle ) {
		wp_localize_script( $handle, $object_name, $data );
	}
}
