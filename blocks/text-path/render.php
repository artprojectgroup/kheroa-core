<?php
/**
 * Server render for kheroa-core/text-path.
 *
 * @package KheroaCore
 * @since 0.1.0
 *
 * @var array<string,mixed> $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

if ( '' === trim( (string) $attributes['text'] ) ) {
	return;
}
list( $kheroa_core_box, $kheroa_core_d ) = Kheroa_Core_Render::text_path( (string) $attributes['path'] );
$kheroa_core_id                          = wp_unique_id( 'kheroa-tp-' );
$kheroa_core_text                        = '<text><textPath href="#' . esc_attr( $kheroa_core_id ) . '" startOffset="' . max( 0, min( 100, (float) $attributes['startOffset'] ) ) . '%">' . esc_html( $attributes['text'] ) . '</textPath></text>';
if ( '' !== $attributes['url'] ) {
	$kheroa_core_text = '<a href="' . esc_url( $attributes['url'] ) . '"' . ( '_blank' === $attributes['linkTarget'] ? ' target="_blank" rel="noopener"' : '' ) . '>' . $kheroa_core_text . '</a>';
}
printf(
	'<div %1$s><svg viewBox="%2$s" role="img" aria-label="%3$s"><path id="%4$s" d="%5$s" fill="none"/>%6$s</svg></div>',
	get_block_wrapper_attributes( array( 'class' => in_array( $attributes['path'], array( 'circle', 'oval', 'star', 'heart' ), true ) ? 'is-closed' : '' ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by WordPress.
	esc_attr( $kheroa_core_box ),
	esc_attr( $attributes['text'] ),
	esc_attr( $kheroa_core_id ),
	esc_attr( $kheroa_core_d ),
	$kheroa_core_text // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
);
