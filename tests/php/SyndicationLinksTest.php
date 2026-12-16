<?php
/**
 * "Auch auf" syndication links.
 *
 * @package TwentyTwentyFiveChild
 */

use PHPUnit\Framework\TestCase;

if ( ! function_exists( 'get_block_wrapper_attributes' ) ) {
	function get_block_wrapper_attributes( array $extra = array() ): string {
		return 'class="wp-block-child-syndication-links"';
	}
}

if ( ! class_exists( 'WP_Block_Template' ) ) {
	class WP_Block_Template {
		public string $slug = '';
	}
}

final class SyndicationLinksTest extends TestCase {
	private static $render;

	public static function setUpBeforeClass(): void {
		self::$render = require dirname( __DIR__, 2 ) . '/blocks/syndication-links/render.php';
	}

	protected function setUp(): void {
		$GLOBALS['child_test_post_meta'] = array();
	}

	public function test_bsky_url_from_at_uri(): void {
		self::assertSame(
			'https://bsky.app/profile/did:plc:abc123/post/3lxyz',
			child_syndication_bsky_url( 'at://did:plc:abc123/app.bsky.feed.post/3lxyz' )
		);
		self::assertSame( '', child_syndication_bsky_url( 'at://did:plc:abc123/app.bsky.feed.like/3lxyz' ) );
	}

	public function test_labels_by_host(): void {
		self::assertSame( 'Threads', child_syndication_label( 'https://www.threads.net/@n/post/X' ) );
		self::assertSame( 'Threads', child_syndication_label( 'https://www.threads.com/@n/post/X' ) );
		self::assertSame( 'LinkedIn', child_syndication_label( 'https://www.linkedin.com/feed/update/urn:li:share:1/' ) );
		self::assertSame( 'mastodon.social', child_syndication_label( 'https://mastodon.social/@n/1' ) );
	}

	public function test_links_merge_meta_and_bluesky_sorted(): void {
		$GLOBALS['child_test_post_meta'][7] = array(
			'mf2_syndication'      => array( 'https://www.threads.net/@n/post/X', 'https://www.linkedin.com/feed/update/urn:li:share:1/', 'not a url' ),
			'_atmosphere_bsky_uri' => 'at://did:plc:abc/app.bsky.feed.post/3k',
			'_atmosphere_bsky_cid' => 'bafy',
		);

		$labels = array_column( child_syndication_links( 7 ), 'label' );

		self::assertSame( array( 'Bluesky', 'LinkedIn', 'Threads' ), $labels );
	}

	public function test_render_outputs_rel_syndication_links(): void {
		$GLOBALS['child_test_post_meta'][7] = array( 'mf2_syndication' => array( 'https://www.threads.net/@n/post/X' ) );

		$block = (object) array( 'context' => array( 'postId' => 7 ) );
		$html  = ( self::$render )( array( 'label' => 'Auch auf' ), '', $block );

		self::assertStringContainsString( '<a class="u-syndication" rel="syndication" href="https://www.threads.net/@n/post/X">Threads</a>', $html );
		self::assertStringContainsString( 'child-syndication-links__label">Auch auf</span>', $html );
	}

	public function test_hook_tolerates_template_level_positions(): void {
		$template       = new WP_Block_Template();
		$template->slug = 'single';

		self::assertSame( array(), child_syndication_links_hook( array(), 'before', null, $template ) );
		self::assertSame( array( 'child/syndication-links' ), child_syndication_links_hook( array(), 'after', 'core/post-content', $template ) );
	}

	public function test_render_is_empty_without_links(): void {
		$block = (object) array( 'context' => array( 'postId' => 8 ) );

		self::assertSame( '', ( self::$render )( array( 'label' => 'Auch auf' ), '', $block ) );
	}
}
