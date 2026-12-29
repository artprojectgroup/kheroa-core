<?php
/**
 * Server render for kheroa-core/progress.
 *
 * @package KheroaCore
 * @since 0.1.0
 *
 * @var array<string,mixed> $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

$kheroa_core_max   = (float) $attributes['max'] > 0 ? (float) $attributes['max'] : 100;
$kheroa_core_value = max( 0, min( $kheroa_core_max, (float) $attributes['value'] ) );
$kheroa_core_pct   = round( 100 * $kheroa_core_value / $kheroa_core_max, 2 );
$kheroa_core_label = (string) $attributes['label'];
$kheroa_core_shown = '%' === $attributes['unit'] ? $kheroa_core_pct . '%' : $kheroa_core_value . ( '' !== $attributes['unit'] ? ' ' . $attributes['unit'] : '' );
$kheroa_core_style = Kheroa_Core_Render::style(
	array(
		'--kheroa-progress'        => $kheroa_core_pct . '%',
		'--kheroa-progress-fill'   => Kheroa_Core_Render::color( (string) $attributes['filledColor'] ),
		'--kheroa-progress-unfill' => Kheroa_Core_Render::color( (string) $attributes['unfilledColor'] ),
	)
);
printf(
	'<div %1$s><p class="kheroa-progress__head"><span>%2$s</span>%3$s</p><div class="kheroa-progress__bar" role="progressbar" aria-valuemin="0" aria-valuemax="%4$s" aria-valuenow="%5$s" aria-label="%6$s"><span></span></div></div>',
	get_block_wrapper_attributes(
		array(
			'class' => ! empty( $attributes['striped'] ) ? 'is-striped' : '',
			'style' => $kheroa_core_style,
		)
	), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by WordPress.
	wp_kses_post( $kheroa_core_label ),
	! empty( $attributes['showValue'] ) ? '<span>' . esc_html( $kheroa_core_shown ) . '</span>' : '',
	esc_attr( (string) $kheroa_core_max ),
	esc_attr( (string) $kheroa_core_value ),
	esc_attr( wp_strip_all_tags( $kheroa_core_label ) )
);
