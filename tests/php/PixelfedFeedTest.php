<?php
/**
 * Pixelfed feed helper tests.
 *
 * @package TwentyTwentyFiveChild
 */

use PHPUnit\Framework\TestCase;

final class PixelfedFeedTest extends TestCase {
	protected function setUp(): void {
		$GLOBALS['child_test_options']    = array();
		$GLOBALS['child_test_transients'] = array();
	}

	public function test_attachment_matching_the_feed_image_wins(): void {
		$note = array(
			'type'       => 'Note',
			'attachment' => array(
				array( 'url' => 'https://pix.example/a.jpg', 'width' => 1080, 'height' => 1350, 'name' => 'First' ),
				array( 'url' => 'https://pix.example/b.jpg', 'width' => 1600, 'height' => 900, 'name' => ' Second ' ),
			),
		);

		self::assertSame( array( 1600, 900, 'Second' ), child_pixelfed_attachment_dimensions( $note, 'https://pix.example/b.jpg' ) );
	}

	public function test_first_measured_attachment_is_the_fallback(): void {
		$note = array(
			'attachment' => array(
				array( 'url' => 'https://pix.example/a.jpg', 'width' => null, 'height' => null ),
				array( 'url' => 'https://pix.example/b.jpg', 'width' => 1080, 'height' => 1080 ),
			),
		);

		self::assertSame( array( 1080, 1080, '' ), child_pixelfed_attachment_dimensions( $note, 'https://pix.example/other.jpg' ) );
	}

	public function test_create_activity_is_unwrapped(): void {
		$activity = array(
			'type'   => 'Create',
			'object' => array(
				'attachment' => array(
					array( 'url' => array( 'href' => 'https://pix.example/a.jpg' ), 'width' => 3, 'height' => 4 ),
				),
			),
		);

		self::assertSame( array( 3, 4, '' ), child_pixelfed_attachment_dimensions( $activity, 'https://pix.example/a.jpg' ) );
	}

	public function test_note_without_sizes_reports_unknown(): void {
		self::assertSame( array( 0, 0, '' ), child_pixelfed_attachment_dimensions( array( 'attachment' => array() ), 'x' ) );
	}

	public function test_lookup_only_requests_posts_on_the_feed_host(): void {
		$GLOBALS['child_test_response'] = array(
			'response' => array( 'code' => 200 ),
			'body'     => '{"attachment":[{"url":"https://evil.example/a.jpg","width":10,"height":20}]}',
		);

		self::assertSame(
			array( 0, 0, '' ),
			child_pixelfed_lookup_dimensions( 'https://evil.example/p/x/1', 'https://evil.example/a.jpg', 'https://pix.example/users/x.atom' )
		);
		self::assertSame(
			array( 10, 20, '' ),
			child_pixelfed_lookup_dimensions( 'https://pix.example/p/x/1', 'https://evil.example/a.jpg', 'https://pix.example/users/x.atom' )
		);
	}

	public function test_ratio_classes(): void {
		self::assertSame( 'is-ratio-landscape', child_pixelfed_ratio_class( 1600, 900 ) );
		self::assertSame( 'is-ratio-portrait', child_pixelfed_ratio_class( 1080, 1350 ) );
		self::assertSame( 'is-ratio-square', child_pixelfed_ratio_class( 1080, 1080 ) );
		self::assertSame( 'is-ratio-square', child_pixelfed_ratio_class( 0, 0 ) );
	}
}
