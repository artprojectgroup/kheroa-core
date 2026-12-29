<?php
/**
 * Server render for kheroa-core/tab.
 *
 * @package KheroaCore
 * @since 0.1.0
 *
 * @var array<string,mixed> $attributes Block attributes.
 * @var string              $content    Inner blocks.
 */

defined( 'ABSPATH' ) || exit;

printf(
	'<section %1$s><h3 class="kheroa-tab__title">%2$s</h3>%3$s</section>',
	get_block_wrapper_attributes(), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by WordPress.
	wp_kses_post( (string) $attributes['title'] ),
	$content // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered blocks.
);
