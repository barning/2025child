<?php
/**
 * Pixelfed feed data: fetch, normalize and measure feed images on the server.
 *
 * Pixelfed's Atom feed (`/users/<name>.atom`) only carries image URLs, never
 * their dimensions. Every Pixelfed post is also an ActivityPub Note, and its
 * attachments carry the original width and height. Asking the post URL for
 * `application/activity+json` therefore gives exact aspect ratios without
 * downloading a single image, and the answer is cached because a published
 * photo never changes size.
 *
 * @package TwentyTwentyFiveChild
 */

const CHILD_PIXELFED_MAX_ITEMS  = 18;
const CHILD_PIXELFED_FEED_TTL   = HOUR_IN_SECONDS;
const CHILD_PIXELFED_POST_TTL   = 30 * DAY_IN_SECONDS;
const CHILD_PIXELFED_CACHE_SLUG = 'pixelfed_feed_v2';

/**
 * Get normalized, measured items for a Pixelfed feed.
 *
 * @param string $feed_url Pixelfed Atom/RSS feed URL.
 * @return array<int, array{url: string, image: string, alt: string, title: string, width: int, height: int}>|WP_Error
 */
function child_pixelfed_get_items( string $feed_url ) {
	$cache_key = child_provider_cache_key( CHILD_PIXELFED_CACHE_SLUG, $feed_url );
	$cached    = get_transient( $cache_key );

	if ( is_array( $cached ) ) {
		return $cached;
	}

	if ( ! function_exists( 'fetch_feed' ) ) {
		require_once ABSPATH . WPINC . '/feed.php';
	}

	$feed = fetch_feed( $feed_url );
	if ( is_wp_error( $feed ) ) {
		return $feed;
	}

	$items = [];
	foreach ( $feed->get_items( 0, CHILD_PIXELFED_MAX_ITEMS ) as $feed_item ) {
		$item = child_pixelfed_normalize_feed_item( $feed_item );
		if ( null === $item ) {
			continue;
		}

		if ( ! $item['width'] || ! $item['height'] ) {
			[ $item['width'], $item['height'], $attachment_alt ] = child_pixelfed_lookup_dimensions( $item['url'], $item['image'], $feed_url );
			if ( '' === $item['alt'] ) {
				$item['alt'] = $attachment_alt;
			}
		}

		$items[] = $item;
	}

	child_provider_cache_set( CHILD_PIXELFED_CACHE_SLUG, $cache_key, $items, CHILD_PIXELFED_FEED_TTL );

	return $items;
}

/**
 * Turn one SimplePie item into the block's item shape.
 *
 * Reads, in order: an image enclosure, Media RSS tags, then the first <img> in
 * the content or description. Width and height stay 0 when the feed has none.
 *
 * @param object $feed_item SimplePie item.
 * @return array{url: string, image: string, alt: string, title: string, width: int, height: int}|null
 */
function child_pixelfed_normalize_feed_item( $feed_item ): ?array {
	$link   = (string) $feed_item->get_link();
	$image  = '';
	$width  = 0;
	$height = 0;
	$alt    = '';

	$enclosure = $feed_item->get_enclosure();
	if ( $enclosure && str_starts_with( (string) $enclosure->get_type(), 'image/' ) ) {
		$image  = (string) $enclosure->get_link();
		$width  = (int) $enclosure->get_width();
		$height = (int) $enclosure->get_height();
	}

	$media_namespace = defined( 'SIMPLEPIE_NAMESPACE_MEDIARSS' ) ? SIMPLEPIE_NAMESPACE_MEDIARSS : 'http://search.yahoo.com/mrss/';
	$media_tags      = array_merge(
		(array) $feed_item->get_item_tags( $media_namespace, 'content' ),
		(array) $feed_item->get_item_tags( $media_namespace, 'thumbnail' )
	);
	foreach ( $media_tags as $tag ) {
		$attrs  = $tag['attribs'][''] ?? [];
		$image  = $image ?: (string) ( $attrs['url'] ?? '' );
		$width  = $width ?: (int) ( $attrs['width'] ?? 0 );
		$height = $height ?: (int) ( $attrs['height'] ?? 0 );
	}

	foreach ( [ (string) $feed_item->get_content(), (string) $feed_item->get_description() ] as $html ) {
		$img = child_pixelfed_first_img( $html );
		if ( null === $img ) {
			continue;
		}
		if ( '' === $image ) {
			$image = $img['src'];
		}
		if ( $img['src'] === $image ) {
			$alt    = $alt ?: $img['alt'];
			$width  = $width ?: $img['width'];
			$height = $height ?: $img['height'];
		}
	}

	if ( '' === $image || '' === $link ) {
		return null;
	}

	return [
		'url'    => $link,
		'image'  => $image,
		'alt'    => $alt,
		'title'  => wp_strip_all_tags( (string) $feed_item->get_title() ),
		'width'  => max( 0, $width ),
		'height' => max( 0, $height ),
	];
}

/**
 * Read src, alt, width and height of the first <img> in an HTML fragment.
 *
 * @param string $html HTML fragment.
 * @return array{src: string, alt: string, width: int, height: int}|null
 */
function child_pixelfed_first_img( string $html ): ?array {
	if ( '' === $html || ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
		return null;
	}

	$processor = new WP_HTML_Tag_Processor( $html );
	if ( ! $processor->next_tag( 'img' ) ) {
		return null;
	}

	$src = $processor->get_attribute( 'src' );
	if ( ! is_string( $src ) || '' === $src ) {
		return null;
	}

	$alt = $processor->get_attribute( 'alt' );

	return [
		'src'    => $src,
		'alt'    => is_string( $alt ) ? trim( $alt ) : '',
		'width'  => (int) $processor->get_attribute( 'width' ),
		'height' => (int) $processor->get_attribute( 'height' ),
	];
}

/**
 * Look up an image's original size from its post's ActivityPub Note.
 *
 * Only post URLs on the feed's own host are requested.
 *
 * @param string $post_url  Pixelfed post URL from the feed.
 * @param string $image_url Image URL from the feed.
 * @param string $feed_url  Feed URL, used to restrict the lookup host.
 * @return array{0: int, 1: int, 2: string} Width, height and attachment alt text; zeros when unknown.
 */
function child_pixelfed_lookup_dimensions( string $post_url, string $image_url, string $feed_url ): array {
	$post_host = wp_parse_url( $post_url, PHP_URL_HOST );
	if ( ! $post_host || wp_parse_url( $feed_url, PHP_URL_HOST ) !== $post_host ) {
		return [ 0, 0, '' ];
	}

	$note = child_provider_get_json(
		$post_url,
		[
			'timeout' => 4,
			'headers' => [ 'Accept' => 'application/activity+json' ],
		],
		'pixelfed_post',
		CHILD_PIXELFED_POST_TTL
	);

	if ( is_wp_error( $note ) ) {
		return [ 0, 0, '' ];
	}

	return child_pixelfed_attachment_dimensions( $note, $image_url );
}

/**
 * Pick the attachment that matches the feed image and return its size.
 *
 * @param array<string, mixed> $note      ActivityPub Note (or Create activity).
 * @param string               $image_url Image URL from the feed.
 * @return array{0: int, 1: int, 2: string} Width, height and alt text; zeros when unknown.
 */
function child_pixelfed_attachment_dimensions( array $note, string $image_url ): array {
	if ( isset( $note['object'] ) && is_array( $note['object'] ) ) {
		$note = $note['object'];
	}

	$attachments = array_values(
		array_filter(
			(array) ( $note['attachment'] ?? [] ),
			static fn( $attachment ): bool => is_array( $attachment )
				&& (int) ( $attachment['width'] ?? 0 ) > 0
				&& (int) ( $attachment['height'] ?? 0 ) > 0
		)
	);

	if ( ! $attachments ) {
		return [ 0, 0, '' ];
	}

	$match = $attachments[0];
	foreach ( $attachments as $attachment ) {
		$url = $attachment['url'] ?? '';
		if ( is_array( $url ) ) {
			$url = $url['href'] ?? '';
		}
		if ( $url === $image_url ) {
			$match = $attachment;
			break;
		}
	}

	return [
		(int) $match['width'],
		(int) $match['height'],
		is_string( $match['name'] ?? null ) ? trim( $match['name'] ) : '',
	];
}

/**
 * Map an image size to the grid tile shape.
 *
 * @param int $width  Image width.
 * @param int $height Image height.
 * @return string Ratio class; square when the size is unknown.
 */
function child_pixelfed_ratio_class( int $width, int $height ): string {
	if ( $width <= 0 || $height <= 0 ) {
		return 'is-ratio-square';
	}

	$ratio = $width / $height;
	if ( $ratio >= 1.2 ) {
		return 'is-ratio-landscape';
	}

	return $ratio <= 0.83 ? 'is-ratio-portrait' : 'is-ratio-square';
}
