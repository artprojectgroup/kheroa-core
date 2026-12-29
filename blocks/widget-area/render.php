<?php
/**
 * Server render for kheroa-core/widget-area.
 *
 * @package KheroaCore
 * @since 0.1.0
 *
 * @var array<string,mixed> $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

$kheroa_core_sidebar = (string) $attributes['sidebar'];
if ( '' === $kheroa_core_sidebar || ! is_active_sidebar( $kheroa_core_sidebar ) ) {
	return;
}
ob_start();
dynamic_sidebar( $kheroa_core_sidebar );
printf(
	'<div %1$s>%2$s</div>',
	get_block_wrapper_attributes(), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by WordPress.
	ob_get_clean() // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Widget output.
);
