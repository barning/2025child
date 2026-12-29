<?php
/**
 * Videogame cover helpers.
 *
 * @package TwentyTwentyFiveChild
 */

/**
 * Correct the size and format of IGDB covers.
 *
 * IGDB returns covers as 90px square thumbnails, but the covers themselves are
 * portrait. Blocks saved before this was handled stored that thumbnail as
 * "landscape", so the cover is corrected on output too. Other URLs are unchanged.
 *
 * Keep in sync with normalizeGameCover() in blocks/videogame-recommendation/utils.js.
 *
 * @param string $url    Cover URL.
 * @param string $format Saved cover format.
 * @return array{url: string, format: string}
 */
function child_normalize_videogame_cover( string $url, string $format ): array {
	$large_url = preg_replace(
		'~^(?:https?:)?//images\.igdb\.com/igdb/image/upload/t_(?:thumb|cover_small|cover_big)(?:_2x)?/~i',
		'https://images.igdb.com/igdb/image/upload/t_cover_big_2x/',
		$url,
		1,
		$count
	);

	if ( is_string( $large_url ) && $count > 0 ) {
		return [
			'url'    => $large_url,
			'format' => 'portrait',
		];
	}

	return [
		'url'    => $url,
		'format' => 'portrait' === $format ? 'portrait' : 'landscape',
	];
}
