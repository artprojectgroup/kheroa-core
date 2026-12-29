<?php
/**
 * Server render for kheroa-core/scroll-progress.
 *
 * @package KheroaCore
 * @since 0.1.0
 *
 * @var array<string,mixed> $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

$kheroa_core_pos = in_array( $attributes['position'], array( 'top', 'bottom' ), true ) ? $attributes['position'] : 'flow';
printf(
	'<div %1$s aria-hidden="true"><span></span></div>',
	get_block_wrapper_attributes( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by WordPress.
		array(
			'class' => 'is-' . $kheroa_core_pos,
			'style' => Kheroa_Core_Render::style(
				array(
					'--kheroa-sp-height' => Kheroa_Core_Render::length( (string) $attributes['height'] ),
					'--kheroa-sp-fill'   => Kheroa_Core_Render::color( (string) $attributes['progressColor'] ),
					'--kheroa-sp-track'  => Kheroa_Core_Render::color( (string) $attributes['trackColor'] ),
				)
			),
		)
	)
);
