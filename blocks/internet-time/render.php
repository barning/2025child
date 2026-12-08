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

	$mode            = ( $attributes['mode'] ?? 'post' ) === 'live' ? 'live' : 'post';
	$show_centibeats = ! empty( $attributes['showCentibeats'] );
	$label           = is_string( $attributes['label'] ?? null ) ? trim( wp_strip_all_tags( $attributes['label'] ) ) : '';

	if ( 'live' === $mode ) {
		// A live clock means nothing in a feed reader.
		if ( function_exists( 'child_is_feed_render' ) && child_is_feed_render() ) {
			return '';
		}

		// Server value is the no-JS fallback; view.js takes over on load.
		$timestamp = time();
		$title     = '';
	} else {
		$post_id   = isset( $block->context['postId'] ) ? (int) $block->context['postId'] : (int) get_the_ID();
		$timestamp = child_internet_time_get_post_timestamp( $post_id );
		if ( null === $timestamp ) {
			return '';
		}

		$title = function_exists( 'wp_date' )
			? (string) wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $timestamp )
			: '';
	}

	$value = child_internet_time_format( $timestamp, $show_centibeats );

	$wrapper_extra = [ 'data-mode' => $mode ];
	if ( 'live' === $mode ) {
		$wrapper_extra['data-centibeats'] = $show_centibeats ? '1' : '0';
	}

	$label_html = '' !== $label
		? '<span class="child-internet-time__label">' . esc_html( $label ) . '</span>'
		: '';

	$time_attributes = sprintf(
		'class="child-internet-time__value" datetime="%s"',
		esc_attr( gmdate( 'c', $timestamp ) )
	);
	if ( 'live' === $mode ) {
		// role=timer has an implicit aria-live="off", so ticks are not announced.
		$time_attributes .= ' role="timer"';
	}
	if ( '' !== $title ) {
		$time_attributes .= sprintf( ' title="%s"', esc_attr( $title ) );
	}

	return sprintf(
		'<div %1$s>%2$s<time %3$s>%4$s</time></div>',
		get_block_wrapper_attributes( $wrapper_extra ),
		$label_html,
		$time_attributes,
		esc_html( $value )
	);
};
