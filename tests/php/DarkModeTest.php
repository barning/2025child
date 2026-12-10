<?php
/**
 * Dark mode tests.
 *
 * @package TwentyTwentyFiveChild
 */

use PHPUnit\Framework\TestCase;

if ( ! class_exists( 'WP_Block_Template' ) ) {
	// phpcs:ignore Generic.Files.OneObjectStructurePerFile.MultipleFound
	class WP_Block_Template {
		public string $type = 'wp_template';
		public string $area = '';
	}
}

if ( ! function_exists( 'get_block_wrapper_attributes' ) ) {
	function get_block_wrapper_attributes( array $extra = array() ): string {
		unset( $extra );
		return 'class="wp-block-child-color-scheme-toggle"';
	}
}

final class DarkModeTest extends TestCase {
	private static function template_part( string $area ): WP_Block_Template {
		$template       = new WP_Block_Template();
		$template->type = 'wp_template_part';
		$template->area = $area;
		return $template;
	}

	public function test_toggle_follows_navigation_in_header_part(): void {
		self::assertSame(
			array( 'child/color-scheme-toggle' ),
			child_dark_mode_hook_toggle( array(), 'after', 'core/navigation', self::template_part( 'header' ) )
		);
	}

	public function test_toggle_follows_navigation_in_header_pattern(): void {
		$pattern = array(
			'slug'       => 'twentytwentyfive/header',
			'categories' => array( 'header' ),
			'blockTypes' => array( 'core/template-part/header' ),
		);

		self::assertSame(
			array( 'child/color-scheme-toggle' ),
			child_dark_mode_hook_toggle( array(), 'after', 'core/navigation', $pattern )
		);
	}

	public function test_toggle_skips_footer_and_other_positions(): void {
		self::assertSame( array(), child_dark_mode_hook_toggle( array(), 'after', 'core/navigation', self::template_part( 'footer' ) ) );
		self::assertSame( array(), child_dark_mode_hook_toggle( array(), 'after', 'core/navigation', array( 'categories' => array( 'footer' ) ) ) );
		self::assertSame( array(), child_dark_mode_hook_toggle( array(), 'before', 'core/navigation', self::template_part( 'header' ) ) );
		self::assertSame( array(), child_dark_mode_hook_toggle( array(), 'after', 'core/site-title', self::template_part( 'header' ) ) );
		self::assertSame( array(), child_dark_mode_hook_toggle( array(), 'after', 'core/navigation', null ) );
	}

	public function test_toggle_markup_starts_hidden_with_accessible_label(): void {
		$render = require dirname( __DIR__, 2 ) . '/blocks/color-scheme-toggle/render.php';
		$html   = $render( array() );

		self::assertStringContainsString( 'aria-pressed="false"', $html );
		self::assertStringContainsString( ' hidden>', $html );
		self::assertStringContainsString( '<span class="screen-reader-text">Dunkles Design</span>', $html );
	}

	public function test_head_script_uses_storage_key(): void {
		self::assertStringContainsString( '"child-color-scheme"', child_dark_mode_head_script() );
		self::assertStringContainsString( 'window', child_dark_mode_head_script() );
	}
}
