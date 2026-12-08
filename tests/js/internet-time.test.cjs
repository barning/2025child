const assert = require( 'node:assert/strict' );
const test = require( 'node:test' );

const loadBeats = () => import( '../../blocks/internet-time/beats.js' );

test( 'formats Swatch Internet Time in Biel Mean Time (UTC+1)', async () => {
	const { formatBeats } = await loadBeats();

	assert.equal( formatBeats( Date.UTC( 2026, 11, 7, 23, 0, 0 ) ), '@000' );
	assert.equal(
		formatBeats( Date.UTC( 2026, 11, 8, 0, 0, 0 ), true ),
		'@041.66'
	);
	assert.equal( formatBeats( Date.UTC( 2026, 11, 8, 12, 0, 0 ) ), '@541' );
	assert.equal(
		formatBeats( Date.UTC( 2026, 11, 8, 22, 59, 59, 999 ), true ),
		'@999.99'
	);
	assert.equal( formatBeats( Date.UTC( 1969, 11, 31, 23, 30, 0 ) ), '@020' );
} );

test( 'ignores daylight saving time and local timezones', async () => {
	const { formatBeats } = await loadBeats();

	// Summer in Central Europe: still UTC+1, not UTC+2.
	assert.equal( formatBeats( Date.UTC( 2026, 6, 1, 11, 0, 0 ) ), '@500' );
} );

test( 'schedules the next tick on the beat boundary', async () => {
	const { msUntilNextTick } = await loadBeats();
	const midnightBmt = Date.UTC( 2026, 11, 7, 23, 0, 0 );

	assert.equal( msUntilNextTick( midnightBmt ), 86400 );
	assert.equal( msUntilNextTick( midnightBmt + 400 ), 86000 );
	assert.equal( msUntilNextTick( midnightBmt + 400, true ), 464 );
} );
