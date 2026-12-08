<?php
/**
 * Internet Time block tests.
 *
 * @package TwentyTwentyFiveChild
 */

use PHPUnit\Framework\TestCase;

if ( ! function_exists( 'get_block_wrapper_attributes' ) ) {
	function get_block_wrapper_attributes( array $extra = array() ): string {
		$html = 'class="wp-block-child-internet-time"';
		foreach ( $extra as $name => $value ) {
			$html .= sprintf( ' %s="%s"', $name, esc_attr( (string) $value ) );
		}

		return $html;
	}
}

final class InternetTimeTest extends TestCase {
	private static $render;

	public static function setUpBeforeClass(): void {
		self::$render = require dirname( __DIR__, 2 ) . '/blocks/internet-time/render.php';
	}

	protected function setUp(): void {
		$GLOBALS['child_test_is_feed'] = false;
		$GLOBALS['child_test_posts']   = array();
	}

	public function test_formats_beats_in_biel_mean_time(): void {
		self::assertSame( '@000', child_internet_time_format( gmmktime( 23, 0, 0, 12, 7, 2026 ) ) );
		self::assertSame( '@041.66', child_internet_time_format( gmmktime( 0, 0, 0, 12, 8, 2026 ), true ) );
		self::assertSame( '@541', child_internet_time_format( gmmktime( 12, 0, 0, 12, 8, 2026 ) ) );
		self::assertSame( '@999.98', child_internet_time_format( gmmktime( 22, 59, 59, 12, 8, 2026 ), true ) );
		self::assertSame( '@500', child_internet_time_format( gmmktime( 11, 0, 0, 7, 1, 2026 ) ) );
		self::assertSame( '@020', child_internet_time_format( -1800 ) );
	}

	public function test_post_mode_renders_publish_time_from_block_context(): void {
		$GLOBALS['child_test_posts'][7] = new WP_Post(
			array(
				'ID'          => 7,
				'post_date'   => '2026-12-08 12:00:00',
				'post_status' => 'publish',
			)
		);

		$block = (object) array( 'context' => array( 'postId' => 7 ) );
		$html  = ( self::$render )( array( 'label' => 'Gepostet um' ), '', $block );

		self::assertStringContainsString( 'data-mode="post"', $html );
		self::assertStringContainsString( '>@541</time>', $html );
		self::assertStringContainsString( 'datetime="2026-12-08T12:00:00+00:00"', $html );
		self::assertStringContainsString( '<span class="child-internet-time__label">Gepostet um</span>', $html );
		self::assertStringNotContainsString( 'role="timer"', $html );
	}

	public function test_post_mode_without_post_renders_nothing(): void {
		$GLOBALS['child_test_post_id'] = 0;
		self::assertSame( '', ( self::$render )( array(), '', (object) array( 'context' => array() ) ) );
	}

	public function test_live_mode_renders_timer_and_is_hidden_in_feeds(): void {
		$html = ( self::$render )( array( 'mode' => 'live', 'showCentibeats' => true ), '', null );

		self::assertStringContainsString( 'data-mode="live"', $html );
		self::assertStringContainsString( 'data-centibeats="1"', $html );
		self::assertStringContainsString( 'role="timer"', $html );
		self::assertMatchesRegularExpression( '/>@\d{3}\.\d{2}<\/time>/', $html );

		$GLOBALS['child_test_is_feed'] = true;
		self::assertSame( '', ( self::$render )( array( 'mode' => 'live' ), '', null ) );
	}
}
