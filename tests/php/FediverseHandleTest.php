<?php
/**
 * Fediverse creator handle tests.
 *
 * @package TwentyTwentyFiveChild
 */

use PHPUnit\Framework\TestCase;

final class FediverseHandleTest extends TestCase {
	protected function setUp(): void {
		$GLOBALS['child_test_options']    = array();
		$GLOBALS['child_test_theme_mods'] = array();
	}

	public function test_normalization_adds_leading_at_and_rejects_invalid_values(): void {
		self::assertSame( '@niklas@mastodon.social', child_normalize_fediverse_handle( ' niklas@mastodon.social ' ) );
		self::assertSame( '@niklas@mastodon.social', child_normalize_fediverse_handle( '@niklas@mastodon.social' ) );
		self::assertSame( '', child_normalize_fediverse_handle( '@niklas' ) );
		self::assertSame( '', child_normalize_fediverse_handle( 'https://mastodon.social/@niklas' ) );
		self::assertSame( '', child_normalize_fediverse_handle( array() ) );
	}

	public function test_invalid_input_keeps_previous_value_and_empty_clears(): void {
		$GLOBALS['child_test_options'][ CHILD_FEDIVERSE_OPTION ] = '@old@example.org';

		self::assertSame( '@old@example.org', child_sanitize_fediverse_handle( 'not a handle' ) );
		self::assertSame( '', child_sanitize_fediverse_handle( '   ' ) );
		self::assertSame( '@new@example.org', child_sanitize_fediverse_handle( 'new@example.org' ) );
	}

	public function test_legacy_theme_mod_is_read_until_migrated_then_moved(): void {
		$GLOBALS['child_test_theme_mods'][ CHILD_FEDIVERSE_THEME_MOD ] = '@legacy@example.org';

		self::assertSame( '@legacy@example.org', child_get_fediverse_handle() );

		child_migrate_fediverse_theme_mod();

		self::assertSame( '@legacy@example.org', $GLOBALS['child_test_options'][ CHILD_FEDIVERSE_OPTION ] );
		self::assertArrayNotHasKey( CHILD_FEDIVERSE_THEME_MOD, $GLOBALS['child_test_theme_mods'] );
	}

	public function test_migration_does_not_overwrite_an_existing_option(): void {
		$GLOBALS['child_test_options'][ CHILD_FEDIVERSE_OPTION ]       = '';
		$GLOBALS['child_test_theme_mods'][ CHILD_FEDIVERSE_THEME_MOD ] = '@legacy@example.org';

		child_migrate_fediverse_theme_mod();

		self::assertSame( '', child_get_fediverse_handle() );
	}

	public function test_meta_tag_is_printed_only_when_configured(): void {
		ob_start();
		child_output_fediverse_meta_tag();
		self::assertSame( '', ob_get_clean() );

		$GLOBALS['child_test_options'][ CHILD_FEDIVERSE_OPTION ] = '@niklas@mastodon.social';

		ob_start();
		child_output_fediverse_meta_tag();
		self::assertSame( '<meta name="fediverse:creator" content="@niklas@mastodon.social" />' . "\n", ob_get_clean() );
	}
}
