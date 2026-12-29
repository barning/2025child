<?php
/**
 * Render callback for the colour scheme toggle block.
 *
 * The button stays hidden until view.js runs, so visitors without
 * JavaScript never see a control that does nothing. They still get the
 * system colour scheme from CSS.
 *
 * @return callable
 */

return function ( array $attributes, string $content = '', $block = null ): string {
	unset( $attributes, $content, $block );

	if ( function_exists( 'child_is_feed_render' ) && child_is_feed_render() ) {
		return '';
	}

	$label = __( 'Dunkles Design', 'child' );

	$moon = '<svg class="child-color-scheme-toggle__icon child-color-scheme-toggle__icon--moon" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path d="M20.5 14.6A8.5 8.5 0 0 1 9.4 3.5a8.5 8.5 0 1 0 11.1 11.1Z" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round"/></svg>';
	$sun  = '<svg class="child-color-scheme-toggle__icon child-color-scheme-toggle__icon--sun" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="1.75"/><path d="M12 2.5v2M12 19.5v2M2.5 12h2M19.5 12h2M5.3 5.3l1.4 1.4M17.3 17.3l1.4 1.4M5.3 18.7l1.4-1.4M17.3 6.7l1.4-1.4" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"/></svg>';

	return sprintf(
		'<div %1$s><button type="button" class="child-color-scheme-toggle__button" aria-pressed="false" title="%2$s" hidden>%3$s%4$s<span class="screen-reader-text">%2$s</span></button></div>',
		get_block_wrapper_attributes(),
		esc_attr( $label ),
		$moon,
		$sun
	);
};
