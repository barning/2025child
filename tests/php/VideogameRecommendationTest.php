<?php
/**
 * Videogame recommendation presentation tests.
 *
 * @package TwentyTwentyFiveChild
 */

use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__, 2 ) . '/blocks/videogame-recommendation/utils.php';

final class VideogameRecommendationTest extends TestCase {
	public function test_platform_info_returns_shared_css_key(): void {
		self::assertSame(
			[ 'name' => 'PS5', 'color' => '#003087', 'key' => 'playstation5' ],
			child_get_platform_info( 'PlayStation 5' )
		);
	}

	public function test_unknown_platform_uses_default_css_key(): void {
		self::assertSame( 'default', child_get_platform_info( 'Dreamcast' )['key'] );
	}

	public function test_saved_igdb_thumbnail_becomes_large_portrait_cover(): void {
		$expected = [
			'url'    => 'https://images.igdb.com/igdb/image/upload/t_cover_big_2x/co1abc.jpg',
			'format' => 'portrait',
		];

		self::assertSame( $expected, child_normalize_videogame_cover( 'https://images.igdb.com/igdb/image/upload/t_thumb/co1abc.jpg', 'landscape' ) );
		self::assertSame( $expected, child_normalize_videogame_cover( '//images.igdb.com/igdb/image/upload/t_cover_big/co1abc.jpg', 'landscape' ) );
		self::assertSame( $expected, child_normalize_videogame_cover( $expected['url'], 'portrait' ) );
	}

	public function test_other_covers_keep_their_url_and_format(): void {
		foreach ( [ 'https://media.rawg.io/media/games/a.jpg', 'https://images.igdb.com/igdb/image/upload/t_screenshot_big/sc1.jpg' ] as $url ) {
			self::assertSame( [ 'url' => $url, 'format' => 'landscape' ], child_normalize_videogame_cover( $url, 'landscape' ) );
			self::assertSame( [ 'url' => $url, 'format' => 'portrait' ], child_normalize_videogame_cover( $url, 'portrait' ) );
		}
	}

	public function test_media_grid_uses_portrait_igdb_cover(): void {
		$item = child_normalize_media_cover_grid_videogame_block(
			[
				'gameTitle'   => 'Zelda',
				'coverUrl'    => 'https://images.igdb.com/igdb/image/upload/t_thumb/co1abc.jpg',
				'coverFormat' => 'landscape',
			]
		);

		self::assertSame( 'portrait', $item['coverFormat'] );
		self::assertStringContainsString( '/t_cover_big_2x/', $item['coverUrl'] );
	}
}
