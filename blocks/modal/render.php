<?php
/**
 * Server render for kheroa-core/modal: a native dialog opened by any link to
 * "#name" on the page (see view.js).
 *
 * @package KheroaCore
 * @since 0.1.0
 *
 * @var array<string,mixed> $attributes Block attributes.
 * @var string              $content    Inner blocks.
 */

defined( 'ABSPATH' ) || exit;

$kheroa_core_name  = sanitize_html_class( (string) $attributes['name'] );
$kheroa_core_title = (string) $attributes['title'];
$kheroa_core_head  = '<header class="kheroa-modal__header">'
	. ( '' !== $kheroa_core_title ? '<h2 class="kheroa-modal__title" id="' . esc_attr( $kheroa_core_name ) . '-title">' . esc_html( $kheroa_core_title ) . '</h2>' : '' )
	. '<form method="dialog"><button class="kheroa-modal__close" aria-label="' . esc_attr__( 'Close', 'kheroa-core' ) . '">&times;</button></form></header>';
printf(
	'<dialog %1$s>%2$s<div class="kheroa-modal__body">%3$s</div></dialog>',
	get_block_wrapper_attributes( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by WordPress.
		array_filter(
			array(
				'id'              => $kheroa_core_name,
				'class'           => 'large' === $attributes['size'] ? 'is-large' : 'is-small',
				'aria-labelledby' => '' !== $kheroa_core_title ? $kheroa_core_name . '-title' : '',
			)
		)
	),
	$kheroa_core_head, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
	$content // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered blocks.
);
