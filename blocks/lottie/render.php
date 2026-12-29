<?php
/**
 * Server render for kheroa-core/lottie. view.js plays the JSON with the
 * bundled lottie-web (MIT).
 *
 * @package KheroaCore
 * @since 0.1.0
 *
 * @var array<string,mixed> $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

if ( '' === $attributes['src'] ) {
	return;
}
$kheroa_core_trigger = in_array( $attributes['trigger'], array( 'autoplay', 'viewport', 'hover', 'click', 'scroll' ), true ) ? $attributes['trigger'] : 'autoplay';
$kheroa_core_player  = '<div class="kheroa-lottie__player" role="img" aria-label="' . esc_attr__( 'Animation', 'kheroa-core' ) . '"></div>';
if ( '' !== $attributes['url'] ) {
	$kheroa_core_player = '<a href="' . esc_url( $attributes['url'] ) . '"' . ( '_blank' === $attributes['linkTarget'] ? ' target="_blank" rel="noopener"' : '' ) . '>' . $kheroa_core_player . '</a>';
}
printf(
	'<div %1$s>%2$s</div>',
	get_block_wrapper_attributes( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by WordPress.
		array(
			'data-src'     => esc_url_raw( (string) $attributes['src'] ),
			'data-loop'    => ! empty( $attributes['loop'] ) ? '1' : '',
			'data-trigger' => $kheroa_core_trigger,
			'data-speed'   => (string) max( 0.1, min( 5, (float) $attributes['speed'] ) ),
			'data-reverse' => ! empty( $attributes['reverse'] ) ? '1' : '',
			'style'        => Kheroa_Core_Render::style( array( 'max-width' => Kheroa_Core_Render::length( (string) $attributes['maxWidth'] ) ) ),
		)
	),
	$kheroa_core_player // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
);
