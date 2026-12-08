<?php
/**
 * Swatch Internet Time helpers.
 *
 * Swatch Internet Time splits the day into 1000 .beats, counted in
 * Biel Mean Time (BMT = UTC+1, no daylight saving time).
 *
 * @package TwentyTwentyFiveChild
 */

/**
 * Format a Unix timestamp as Swatch Internet Time.
 *
 * @param int  $timestamp       Unix time in seconds.
 * @param bool $show_centibeats Append two decimal places.
 * @return string `@123` or `@123.45`.
 */
function child_internet_time_format( int $timestamp, bool $show_centibeats = false ): string {
	$seconds_of_day = ( ( ( $timestamp + HOUR_IN_SECONDS ) % DAY_IN_SECONDS ) + DAY_IN_SECONDS ) % DAY_IN_SECONDS;
	// One centibeat is 0.864 seconds.
	$centibeats = intdiv( $seconds_of_day * 1000, 864 );
	$beats      = sprintf( '@%03d', intdiv( $centibeats, 100 ) );

	return $show_centibeats ? sprintf( '%s.%02d', $beats, $centibeats % 100 ) : $beats;
}

/**
 * Publish time of a post as a GMT Unix timestamp.
 *
 * @param int $post_id Post ID.
 * @return int|null Null when the post has no usable publish date.
 */
function child_internet_time_get_post_timestamp( int $post_id ): ?int {
	if ( $post_id <= 0 ) {
		return null;
	}

	$timestamp = get_post_time( 'U', true, $post_id );

	return is_numeric( $timestamp ) ? (int) $timestamp : null;
}
