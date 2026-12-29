<?php
/**
 * Server render for kheroa-core/shape-divider.
 *
 * @package KheroaCore
 * @since 0.1.0
 *
 * @var array<string,mixed> $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

$kheroa_core_shape  = (string) $attributes['shape'];
$kheroa_core_repeat = max( 1, min( 10, (int) $attributes['repeat'] ) );
$kheroa_core_path   = Kheroa_Core_Render::divider_path( $kheroa_core_shape );
$kheroa_core_fill   = Kheroa_Core_Render::color( (string) $attributes['color'] );
$kheroa_core_paths  = '';
for ( $kheroa_core_i = 0; $kheroa_core_i < $kheroa_core_repeat; $kheroa_core_i++ ) {
	$kheroa_core_paths .= '<path transform="translate(' . ( 1000 * $kheroa_core_i ) . ' 0)" d="' . esc_attr( $kheroa_core_path ) . '"/>';
	if ( str_ends_with( $kheroa_core_shape, '_opacity' ) ) {
		$kheroa_core_paths .= '<path opacity=".4" transform="translate(' . ( 1000 * $kheroa_core_i + 60 ) . ' -15)" d="' . esc_attr( $kheroa_core_path ) . '"/>';
	}
}
$kheroa_core_classes = array( 'is-' . ( 'top' === $attributes['position'] ? 'top' : 'bottom' ) );
if ( ! empty( $attributes['flip'] ) ) {
	$kheroa_core_classes[] = 'is-flipped';
}
printf(
	'<div %1$s aria-hidden="true"><svg viewBox="0 0 %2$d 100" preserveAspectRatio="none" focusable="false">%3$s</svg></div>',
	get_block_wrapper_attributes( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by WordPress.
		array(
			'class' => implode( ' ', $kheroa_core_classes ),
			'style' => Kheroa_Core_Render::style(
				array(
					'--kheroa-divider-height' => Kheroa_Core_Render::length( (string) $attributes['height'] ),
					'color'                   => $kheroa_core_fill,
				)
			),
		)
	),
	(int) ( 1000 * $kheroa_core_repeat ),
	$kheroa_core_paths // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
);
