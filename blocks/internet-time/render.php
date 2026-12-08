<?php
/**
 * Render callback for the Internet Time block.
 *
 * Formatting lives in inc/internet-time.php.
 *
 * @return callable
 */

return function ( array $attributes, string $content = '', $block = null ): string {
	unset( $content );

	$show_centibeats = ! empty( $attributes['showCentibeats'] );
	$label           = is_string( $attributes['label'] ?? null ) ? trim( wp_strip_all_tags( $attributes['label'] ) ) : '';

	$post_id   = isset( $block->context['postId'] ) ? (int) $block->context['postId'] : (int) get_the_ID();
	$timestamp = child_internet_time_get_post_timestamp( $post_id );
	if ( null === $timestamp ) {
		return '';
	}

	$title = function_exists( 'wp_date' )
		? (string) wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $timestamp )
		: '';

	$value = child_internet_time_format( $timestamp, $show_centibeats );

	$label_html = '' !== $label
		? '<span class="child-internet-time__label">' . esc_html( $label ) . '</span>'
		: '';

	$time_attributes = sprintf(
		'class="child-internet-time__value" datetime="%s"',
		esc_attr( gmdate( 'c', $timestamp ) )
	);
	if ( '' !== $title ) {
		$time_attributes .= sprintf( ' title="%s"', esc_attr( $title ) );
	}

	return sprintf(
		'<div %1$s>%2$s<time %3$s>%4$s</time></div>',
		get_block_wrapper_attributes(),
		$label_html,
		$time_attributes,
		esc_html( $value )
	);
};
