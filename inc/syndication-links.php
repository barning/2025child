<?php
/**
 * "Auch auf" links: where a post or note was syndicated (POSSE backlinks).
 *
 * Sources, all optional:
 * - mf2_syndication post meta (niklasbarning-posse plugin, Syndication Links plugin)
 * - ATmosphere's Bluesky record (at:// URI → bsky.app URL)
 *
 * Links carry rel="syndication" and class u-syndication (microformats2).
 *
 * @package TwentyTwentyFiveChild
 */

/**
 * Turn an at:// post URI into its bsky.app URL, or '' when it is no post.
 */
function child_syndication_bsky_url( string $at_uri ): string {
	if ( 1 !== preg_match( '#^at://([A-Za-z0-9:._-]+)/app\.bsky\.feed\.post/([A-Za-z0-9]+)$#', $at_uri, $matches ) ) {
		return '';
	}

	return 'https://bsky.app/profile/' . $matches[1] . '/post/' . $matches[2];
}

/**
 * Human label for a syndication URL.
 */
function child_syndication_label( string $url ): string {
	$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
	$host = (string) preg_replace( '/^www\./', '', $host );

	$labels = [
		'threads.net'   => 'Threads',
		'threads.com'   => 'Threads',
		'linkedin.com'  => 'LinkedIn',
		'instagram.com' => 'Instagram',
		'bsky.app'      => 'Bluesky',
	];

	return $labels[ $host ] ?? $host;
}

/**
 * Syndication links of a post, in a stable network order.
 *
 * @return array<int, array{url: string, label: string}>
 */
function child_syndication_links( int $post_id ): array {
	$urls = get_post_meta( $post_id, 'mf2_syndication', true );

	if ( is_string( $urls ) ) {
		$urls = preg_split( '/\s+/', $urls, -1, PREG_SPLIT_NO_EMPTY ) ?: [];
	}

	$urls = is_array( $urls ) ? array_map( 'strval', $urls ) : [];

	if ( function_exists( 'child_note_thread_get_atmosphere_records' ) ) {
		$records = child_note_thread_get_atmosphere_records( $post_id );
		// A threaded note links its own (last) record.
		$record = end( $records );
		$bsky   = is_array( $record ) ? child_syndication_bsky_url( $record['uri'] ) : '';

		if ( '' !== $bsky ) {
			$urls[] = $bsky;
		}
	}

	$links = [];

	foreach ( array_unique( array_filter( $urls ) ) as $url ) {
		if ( ! wp_http_validate_url( $url ) ) {
			continue;
		}

		$links[] = [
			'url'   => $url,
			'label' => child_syndication_label( $url ),
		];
	}

	usort( $links, static fn( $a, $b ) => strcasecmp( $a['label'], $b['label'] ) );

	/**
	 * Filters the syndication links shown for a post.
	 *
	 * @param array<int, array{url: string, label: string}> $links   Links.
	 * @param int                                           $post_id Post ID.
	 */
	return (array) apply_filters( 'child_syndication_links', $links, $post_id );
}

/**
 * Hook the block after the post content of single posts and notes.
 *
 * @param string[]                                    $hooked_blocks Hooked block types.
 * @param string                                      $position      Position.
 * @param string|null                                 $anchor_block  Anchor block type (null for template-level positions).
 * @param WP_Block_Template|WP_Post|array<mixed>|null $context       Template, part or pattern.
 * @return mixed
 */
function child_syndication_links_hook( $hooked_blocks, $position, $anchor_block, $context ) {
	if ( ! is_array( $hooked_blocks ) || 'after' !== $position || 'core/post-content' !== $anchor_block || ! $context instanceof WP_Block_Template ) {
		return $hooked_blocks;
	}

	if ( in_array( $context->slug, [ 'single', 'single-note' ], true ) ) {
		$hooked_blocks[] = 'child/syndication-links';
	}

	return $hooked_blocks;
}
add_filter( 'hooked_block_types', 'child_syndication_links_hook', 10, 4 );
