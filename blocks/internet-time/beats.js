/**
 * Swatch Internet Time helpers.
 *
 * A day has 1000 .beats, counted in Biel Mean Time (BMT = UTC+1, no DST).
 * One beat lasts 86.4 seconds, one centibeat 864 milliseconds.
 */

const DAY_MS = 86400000;
const BMT_OFFSET_MS = 3600000;

export const CENTIBEAT_MS = 864;
export const BEAT_MS = 86400;

/**
 * Centibeats (0–99999) elapsed in the BMT day for a timestamp.
 *
 * @param {number} timestampMs Unix time in milliseconds.
 * @return {number} Whole centibeats.
 */
export function toCentibeats( timestampMs ) {
	const msOfDay =
		( ( ( timestampMs + BMT_OFFSET_MS ) % DAY_MS ) + DAY_MS ) % DAY_MS;
	return Math.floor( msOfDay / CENTIBEAT_MS );
}

/**
 * Format a timestamp as `@123` or `@123.45`.
 *
 * @param {number}  timestampMs    Unix time in milliseconds.
 * @param {boolean} showCentibeats Append two decimal places.
 * @return {string} Formatted Internet Time.
 */
export function formatBeats( timestampMs, showCentibeats = false ) {
	const centibeats = toCentibeats( timestampMs );
	const beats = String( Math.floor( centibeats / 100 ) ).padStart( 3, '0' );

	if ( ! showCentibeats ) {
		return `@${ beats }`;
	}

	return `@${ beats }.${ String( centibeats % 100 ).padStart( 2, '0' ) }`;
}

/**
 * Milliseconds until the displayed value next changes.
 *
 * @param {number}  timestampMs    Unix time in milliseconds.
 * @param {boolean} showCentibeats Whether centibeats are shown.
 * @return {number} Delay in milliseconds (at least 1).
 */
export function msUntilNextTick( timestampMs, showCentibeats = false ) {
	const step = showCentibeats ? CENTIBEAT_MS : BEAT_MS;
	const msOfDay =
		( ( ( timestampMs + BMT_OFFSET_MS ) % DAY_MS ) + DAY_MS ) % DAY_MS;
	return Math.max( 1, step - ( msOfDay % step ) );
}
