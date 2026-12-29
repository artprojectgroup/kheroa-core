<?php
/**
 * Server render for kheroa-core/icon.
 *
 * @package KheroaCore
 * @since 0.1.0
 *
 * @var array<string,mixed> $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

if ( empty( $attributes['paths'] ) ) {
	return;
}

$kheroa_core_size    = preg_match( '/^\d*\.?\d+(px|em|rem)$/', (string) $attributes['size'] ) ? (string) $attributes['size'] : '1.5em';
$kheroa_core_classes = array();
if ( ! empty( $attributes['circle'] ) ) {
	$kheroa_core_classes[] = 'is-style-circle';
}
if ( in_array( $attributes['justification'], array( 'left', 'center', 'right' ), true ) ) {
	$kheroa_core_classes[] = 'is-justified-' . $attributes['justification'];
}
$kheroa_core_wrapper = get_block_wrapper_attributes(
	array(
		'class' => implode( ' ', $kheroa_core_classes ),
		'style' => '--kheroa-core-icon-size:' . $kheroa_core_size,
	)
);
$kheroa_core_label   = (string) $attributes['label'];
$kheroa_core_svg     = Kheroa_Core_Icons::svg( $attributes, '' === $attributes['url'] ? $kheroa_core_label : '' );

if ( '' !== $attributes['url'] ) {
	$kheroa_core_target = '_blank' === $attributes['linkTarget'] ? ' target="_blank" rel="noreferrer noopener"' : '';
	$kheroa_core_name   = '' !== $kheroa_core_label ? $kheroa_core_label : (string) $attributes['name'];
	$kheroa_core_svg    = '<a href="' . esc_url( (string) $attributes['url'] ) . '"' . $kheroa_core_target . ' aria-label="' . esc_attr( $kheroa_core_name ) . '">' . $kheroa_core_svg . '</a>';
}

printf( '<div %1$s>%2$s</div>', $kheroa_core_wrapper, $kheroa_core_svg ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Wrapper and SVG are escaped when built.
