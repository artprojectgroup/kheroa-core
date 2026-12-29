<?php
/**
 * Server render for kheroa-core/tabs. Without script every tab is shown with
 * its title; view.js builds the tab list.
 *
 * @package KheroaCore
 * @since 0.1.0
 *
 * @var array<string,mixed> $attributes Block attributes.
 * @var string              $content    Inner blocks.
 */

defined( 'ABSPATH' ) || exit;

printf(
	'<div %1$s>%2$s</div>',
	get_block_wrapper_attributes( array( 'class' => ! empty( $attributes['vertical'] ) ? 'is-vertical' : '' ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by WordPress.
	$content // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered blocks.
);
