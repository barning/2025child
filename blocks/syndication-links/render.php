<?php
/**
 * Render callback for the "Auch auf" block.
 *
 * Link logic lives in inc/syndication-links.php.
 *
 * @return callable
 */

return function ( array $attributes, string $content = '', $block = null ): string {
	unset( $content );

	$post_id = isset( $block->context['postId'] ) ? (int) $block->context['postId'] : (int) get_the_ID();
	$links   = $post_id > 0 ? child_syndication_links( $post_id ) : [];

	if ( [] === $links ) {
		return '';
	}

	$label = is_string( $attributes['label'] ?? null ) ? trim( wp_strip_all_tags( $attributes['label'] ) ) : '';
	$items = '';

	foreach ( $links as $link ) {
		$items .= sprintf(
			'<li><a class="u-syndication" rel="syndication" href="%s">%s</a></li>',
			esc_url( $link['url'] ),
			esc_html( $link['label'] )
		);
	}

	return sprintf(
		'<nav %s aria-label="%s">%s<ul class="child-syndication-links__list">%s</ul></nav>',
		get_block_wrapper_attributes(),
		esc_attr( '' !== $label ? $label : __( 'Auch auf', 'child' ) ),
		'' !== $label ? '<span class="child-syndication-links__label">' . esc_html( $label ) . '</span>' : '',
		$items
	);
};
