<?php
/**
 * Render Pixelfed Feed Block.
 *
 * Feed data and image sizes come from inc/pixelfed-feed.php, so every tile
 * gets its real width, height and shape on the first paint.
 *
 * @return callable
 */

return function ( $attributes ) {
	$feed_url      = isset( $attributes['feedUrl'] ) ? trim( (string) $attributes['feedUrl'] ) : '';
	$items_to_show = isset( $attributes['itemsToShow'] ) ? (int) $attributes['itemsToShow'] : 9;
	$items_to_show = max( 1, min( CHILD_PIXELFED_MAX_ITEMS, $items_to_show ) );
	$is_feed       = child_is_feed_render();
	$feed_fallback = static fn(): string => child_render_feed_post_link( __( 'Fotos auf der Website ansehen', 'child' ) );
	$message       = static fn( string $text ): string => sprintf( '<p %s>%s</p>', get_block_wrapper_attributes(), esc_html( $text ) );

	if ( '' === $feed_url || ! wp_http_validate_url( $feed_url ) ) {
		return $is_feed ? $feed_fallback() : '';
	}

	$items = child_pixelfed_get_items( $feed_url );
	if ( is_wp_error( $items ) ) {
		return $is_feed ? $feed_fallback() : $message( __( 'Der Pixelfed-Feed kann gerade nicht geladen werden.', 'child' ) );
	}

	$items = array_slice( $items, 0, $items_to_show );
	if ( ! $items ) {
		return $is_feed ? $feed_fallback() : $message( __( 'In diesem Pixelfed-Feed wurden keine Bilder gefunden.', 'child' ) );
	}

	if ( $is_feed ) {
		$item = $items[0];

		return child_render_feed_card(
			[
				'title'        => $item['title'] ?: __( 'Pixelfed-Foto', 'child' ),
				'url'          => $item['url'],
				'image'        => $item['image'],
				'image_alt'    => $item['alt'] ?: $item['title'],
				'image_width'  => $item['width'] ?: 1000,
				'image_height' => $item['height'] ?: 1000,
				'links'        => child_get_feed_post_url() ? [
					[
						'url'   => child_get_feed_post_url(),
						'label' => __( 'Beitrag auf der Website ansehen', 'child' ),
					],
				] : [],
			]
		);
	}

	$tiles = '';
	foreach ( $items as $index => $item ) {
		$classes = [ 'child-pixelfed-feed-item', child_pixelfed_ratio_class( $item['width'], $item['height'] ) ];
		if ( 0 === $index % 7 ) {
			$classes[] = 'is-featured-tile';
		}

		$size = $item['width'] && $item['height']
			? sprintf( ' width="%d" height="%d"', $item['width'], $item['height'] )
			: '';

		$tiles .= sprintf(
			'<a class="%1$s" href="%2$s" target="_blank" rel="noopener noreferrer"><img class="child-pixelfed-feed-item__image" src="%3$s" alt="%4$s"%5$s loading="lazy" decoding="async" /></a>',
			esc_attr( implode( ' ', $classes ) ),
			esc_url( $item['url'] ),
			esc_url( $item['image'] ),
			esc_attr( $item['alt'] ?: $item['title'] ),
			$size
		);
	}

	return sprintf(
		'<div %1$s><div class="child-pixelfed-feed-grid">%2$s</div></div>',
		get_block_wrapper_attributes(),
		$tiles
	);
};
