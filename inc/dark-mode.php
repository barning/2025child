<?php
/**
 * Dark mode: colour tokens, scheme switching, media dimming and the avatar video.
 *
 * The palette swap and media dimming are pure CSS (assets/css/dark-mode.css).
 * A small inline script in <head> applies a scheme the visitor picked with
 * the child/color-scheme-toggle block before the page paints, and exposes
 * window.childColorScheme for the toggle and the avatar video.
 *
 * @package TwentyTwentyFiveChild
 */

const CHILD_COLOR_SCHEME_STORAGE_KEY = 'child-color-scheme';

/**
 * Enqueue the dark mode stylesheet after the theme stylesheet.
 */
function child_dark_mode_enqueue_styles(): void {
	wp_enqueue_style(
		'child-dark-mode',
		get_stylesheet_directory_uri() . '/assets/css/dark-mode.css',
		[ 'child-style' ],
		CHILD_THEME_VERSION
	);
}
add_action( 'wp_enqueue_scripts', 'child_dark_mode_enqueue_styles' );

/**
 * Inline script that runs before first paint.
 *
 * A stored choice that equals the system setting is dropped, so the page
 * follows the system again (for example its automatic switch at night).
 *
 * @return string
 */
function child_dark_mode_head_script(): string {
	$key = wp_json_encode( CHILD_COLOR_SCHEME_STORAGE_KEY );

	return <<<JS
( function ( d, w ) {
	var key = {$key};
	var root = d.documentElement;
	var mq = w.matchMedia ? w.matchMedia( '(prefers-color-scheme: dark)' ) : null;
	var choice = null;
	try {
		choice = w.localStorage.getItem( key );
	} catch ( e ) {}
	if ( choice !== 'dark' && choice !== 'light' ) {
		choice = null;
	}
	var system = function () {
		return mq && mq.matches ? 'dark' : 'light';
	};
	var apply = function () {
		if ( choice ) {
			root.setAttribute( 'data-color-scheme', choice );
		} else {
			root.removeAttribute( 'data-color-scheme' );
		}
	};
	var api = {
		get: function () {
			return choice || system();
		},
		set: function ( scheme ) {
			choice = scheme === system() ? null : scheme;
			try {
				if ( choice ) {
					w.localStorage.setItem( key, choice );
				} else {
					w.localStorage.removeItem( key );
				}
			} catch ( e ) {}
			apply();
			root.dispatchEvent( new CustomEvent( 'childcolorscheme', { detail: { scheme: api.get() } } ) );
		}
	};
	w.childColorScheme = api;
	apply();
	if ( mq && mq.addEventListener ) {
		mq.addEventListener( 'change', function () {
			root.dispatchEvent( new CustomEvent( 'childcolorscheme', { detail: { scheme: api.get() } } ) );
		} );
	}
} )( document, window );
JS;
}

/**
 * Print the colour-scheme meta tag and the pre-paint script.
 */
function child_dark_mode_print_head(): void {
	echo '<meta name="color-scheme" content="light dark">' . "\n";
	wp_print_inline_script_tag( child_dark_mode_head_script(), [ 'id' => 'child-color-scheme' ] );
}
add_action( 'wp_head', 'child_dark_mode_print_head', 1 );

/**
 * Register the "Avatar" block style for the Video block.
 *
 * In dark mode it rounds and dims a video with a light background so it
 * does not glare. A dark variant video replaces it when one exists.
 */
function child_dark_mode_register_block_styles(): void {
	register_block_style(
		'core/video',
		[
			'name'  => 'avatar',
			'label' => __( 'Avatar', 'child' ),
		]
	);
}
add_action( 'init', 'child_dark_mode_register_block_styles' );

/**
 * Whether a block hooks context is the site header.
 *
 * That is a header template part (edited in the Site Editor or not) or a
 * header pattern, as Twenty Twenty-Five's header part only holds a pattern.
 *
 * @param WP_Block_Template|WP_Post|array<mixed>|null $context Block hooks context.
 * @return bool
 */
function child_dark_mode_is_header_context( $context ): bool {
	if ( $context instanceof WP_Block_Template ) {
		return 'wp_template_part' === $context->type && 'header' === $context->area;
	}

	if ( is_array( $context ) ) {
		$block_types = (array) ( $context['blockTypes'] ?? [] );
		$categories  = (array) ( $context['categories'] ?? [] );

		return in_array( 'core/template-part/header', $block_types, true )
			|| in_array( 'header', $categories, true );
	}

	return false;
}

/**
 * Insert the colour scheme toggle after the navigation in the header.
 *
 * Block hooks also reach a header the user edited in the Site Editor, and the
 * user can move or remove the toggle there. Footer navigations are left alone.
 *
 * @param string[]                                   $hooked_block_types Block types to insert.
 * @param string                                     $relative_position  before, after, first_child or last_child.
 * @param string|null                                $anchor_block_type  Anchor block type.
 * @param WP_Block_Template|WP_Post|array<mixed>|null $context            Template, template part or pattern.
 * @return string[]
 */
function child_dark_mode_hook_toggle( array $hooked_block_types, string $relative_position, ?string $anchor_block_type, $context ): array {
	if ( 'after' !== $relative_position || 'core/navigation' !== $anchor_block_type ) {
		return $hooked_block_types;
	}

	if ( ! child_dark_mode_is_header_context( $context ) ) {
		return $hooked_block_types;
	}

	/**
	 * Filters whether the colour scheme toggle is added to the header automatically.
	 *
	 * @param bool $enabled Default true.
	 */
	if ( ! apply_filters( 'child_dark_mode_auto_insert_toggle', true ) ) {
		return $hooked_block_types;
	}

	$hooked_block_types[] = 'child/color-scheme-toggle';
	return $hooked_block_types;
}
add_filter( 'hooked_block_types', 'child_dark_mode_hook_toggle', 10, 4 );

/**
 * Find the dark variant of a video attachment.
 *
 * Convention: upload the dark version with the same file name plus "-dark"
 * (avatar.mp4 → avatar-dark.mp4 or avatar-dark.webm), in any month.
 *
 * @param int $attachment_id Video attachment ID.
 * @return string Dark variant URL, or '' when there is none.
 */
function child_dark_mode_get_dark_video_url( int $attachment_id ): string {
	$cache_key = 'dark-video-' . $attachment_id;
	$cached    = wp_cache_get( $cache_key, 'child' );
	if ( is_string( $cached ) ) {
		return $cached;
	}

	$url  = '';
	$slug = $attachment_id > 0 ? (string) get_post_field( 'post_name', $attachment_id ) : '';

	if ( '' !== $slug ) {
		$dark = get_posts(
			[
				'post_type'              => 'attachment',
				'post_status'            => 'inherit',
				'post_mime_type'         => 'video',
				'name'                   => $slug . '-dark',
				'posts_per_page'         => 1,
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			]
		);

		if ( $dark ) {
			$url = (string) wp_get_attachment_url( (int) $dark[0] );
		}
	}

	/**
	 * Filters the dark variant URL of a video.
	 *
	 * @param string $url           Dark variant URL, '' for none.
	 * @param int    $attachment_id Video attachment ID.
	 */
	$url = (string) apply_filters( 'child_dark_mode_dark_video_url', $url, $attachment_id );

	wp_cache_set( $cache_key, $url, 'child', HOUR_IN_SECONDS );
	return $url;
}

/**
 * Give an Avatar-style video its dark variant.
 *
 * @param string               $block_content Rendered block.
 * @param array<string, mixed> $block         Parsed block.
 * @return string
 */
function child_dark_mode_render_avatar_video( string $block_content, array $block ): string {
	$class_name = (string) ( $block['attrs']['className'] ?? '' );
	if ( ! preg_match( '/(^|\s)is-style-avatar(\s|$)/', $class_name ) ) {
		return $block_content;
	}

	$processor = new WP_HTML_Tag_Processor( $block_content );
	if ( ! $processor->next_tag( 'video' ) ) {
		return $block_content;
	}

	$light_src     = (string) $processor->get_attribute( 'src' );
	$attachment_id = (int) ( $block['attrs']['id'] ?? 0 );
	if ( ! $attachment_id && '' !== $light_src ) {
		$attachment_id = attachment_url_to_postid( $light_src );
	}

	$dark_src = child_dark_mode_get_dark_video_url( $attachment_id );
	if ( '' === $dark_src || '' === $light_src ) {
		return $block_content;
	}

	$processor->set_attribute( 'data-light-src', $light_src );
	$processor->set_attribute( 'data-dark-src', $dark_src );

	wp_enqueue_script(
		'child-avatar-video',
		get_stylesheet_directory_uri() . '/assets/js/avatar-video.js',
		[],
		CHILD_THEME_VERSION,
		[
			'in_footer' => true,
			'strategy'  => 'defer',
		]
	);

	return $processor->get_updated_html();
}
add_filter( 'render_block_core/video', 'child_dark_mode_render_avatar_video', 10, 2 );
