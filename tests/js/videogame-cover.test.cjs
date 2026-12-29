const assert = require( 'node:assert/strict' );
const path = require( 'node:path' );
const { pathToFileURL } = require( 'node:url' );
const test = require( 'node:test' );

const utils = import(
	pathToFileURL(
		path.resolve(
			__dirname,
			'../../blocks/videogame-recommendation/utils.js'
		)
	)
);

test( 'saved IGDB thumbnails become large portrait covers', async () => {
	const { normalizeGameCover } = await utils;

	assert.deepEqual(
		normalizeGameCover(
			'https://images.igdb.com/igdb/image/upload/t_thumb/co1abc.jpg',
			'landscape'
		),
		{
			url: 'https://images.igdb.com/igdb/image/upload/t_cover_big_2x/co1abc.jpg',
			format: 'portrait',
		}
	);
} );

test( 'other covers keep their URL and format', async () => {
	const { normalizeGameCover } = await utils;
	const url = 'https://media.rawg.io/media/games/a.jpg';

	assert.deepEqual( normalizeGameCover( url, 'landscape' ), {
		url,
		format: 'landscape',
	} );
	assert.deepEqual( normalizeGameCover( url, 'portrait' ), {
		url,
		format: 'portrait',
	} );
} );
