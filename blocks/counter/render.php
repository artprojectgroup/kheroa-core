<?php
/**
 * Server render for kheroa-core/counter. The final value is printed; view.js
 * animates it when it scrolls into view.
 *
 * @package KheroaCore
 * @since 0.1.0
 *
 * @var array<string,mixed> $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

$kheroa_core_value  = (float) str_replace( ',', '.', (string) $attributes['value'] );
$kheroa_core_dec    = str_contains( (string) $attributes['value'], '.' ) ? strlen( substr( strrchr( (string) $attributes['value'], '.' ), 1 ) ) : 0;
$kheroa_core_shown  = number_format( $kheroa_core_value, $kheroa_core_dec, '.', (string) $attributes['delimiter'] );
$kheroa_core_unit   = '' !== $attributes['unit'] ? '<span class="kheroa-counter__unit">' . esc_html( $attributes['unit'] ) . '</span>' : '';
$kheroa_core_number = '<span class="kheroa-counter__value" data-to="' . esc_attr( (string) $kheroa_core_value ) . '" data-decimals="' . (int) $kheroa_core_dec . '" data-delimiter="' . esc_attr( $attributes['delimiter'] ) . '" data-down="' . ( 'down' === $attributes['direction'] ? '1' : '' ) . '">' . esc_html( $kheroa_core_shown ) . '</span>';
$kheroa_core_number = 'prefix' === $attributes['unitPosition'] ? $kheroa_core_unit . $kheroa_core_number : $kheroa_core_number . $kheroa_core_unit;
$kheroa_core_number = ( '' !== $attributes['prefix'] ? '<span class="kheroa-counter__unit kheroa-counter__prefix">' . esc_html( $attributes['prefix'] ) . '</span>' : '' ) . $kheroa_core_number;
$kheroa_core_label  = '' !== $attributes['label'] ? '<span class="kheroa-counter__label">' . wp_kses_post( $attributes['label'] ) . '</span>' : '';

if ( 'circle' === $attributes['shape'] ) {
	$kheroa_core_pct   = max( 0, min( 100, $kheroa_core_value ) );
	$kheroa_core_size  = max( 60, min( 600, (int) $attributes['size'] ) );
	$kheroa_core_style = Kheroa_Core_Render::style(
		array(
			'--kheroa-counter-size'   => $kheroa_core_size . 'px',
			'--kheroa-counter-pct'    => (string) $kheroa_core_pct,
			'--kheroa-counter-fill'   => Kheroa_Core_Render::color( (string) $attributes['filledColor'] ),
			'--kheroa-counter-unfill' => Kheroa_Core_Render::color( (string) $attributes['unfilledColor'] ),
		)
	);
	$kheroa_core_ring  = '<svg class="kheroa-counter__ring" viewBox="0 0 100 100" aria-hidden="true" focusable="false"><circle cx="50" cy="50" r="45" pathLength="100"/><circle class="kheroa-counter__fill" cx="50" cy="50" r="45" pathLength="100"/></svg>';
	printf(
		'<div %1$s>%2$s<span class="kheroa-counter__number">%3$s</span>%4$s</div>',
		get_block_wrapper_attributes(
			array(
				'class' => 'is-circle',
				'style' => $kheroa_core_style,
			)
		), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by WordPress.
		$kheroa_core_ring, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup.
		$kheroa_core_number, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
		$kheroa_core_label // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
	);
	return;
}
printf(
	'<div %1$s><span class="kheroa-counter__number">%2$s</span>%3$s</div>',
	get_block_wrapper_attributes(), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by WordPress.
	$kheroa_core_number, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
	$kheroa_core_label // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
);
