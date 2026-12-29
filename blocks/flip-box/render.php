<?php
/**
 * Server render for kheroa-core/flip-box: the first inner block is the front,
 * the second the back.
 *
 * @package KheroaCore
 * @since 0.1.0
 *
 * @var array<string,mixed> $attributes Block attributes.
 * @var string              $content    Inner blocks.
 */

defined( 'ABSPATH' ) || exit;

$kheroa_core_dir = in_array( $attributes['direction'], array( 'left', 'right', 'up', 'down' ), true ) ? $attributes['direction'] : 'right';
printf(
	'<div %1$s tabindex="0">%2$s</div>',
	get_block_wrapper_attributes(
		array(
			'class' => 'is-flip-' . $kheroa_core_dir,
			'style' => Kheroa_Core_Render::style( array( 'min-height' => Kheroa_Core_Render::length( (string) $attributes['minHeight'] ) ) ),
		)
	), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by WordPress.
	$content // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered blocks.
);
