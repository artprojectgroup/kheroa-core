<?php
/**
 * Server render for kheroa-core/before-after.
 *
 * @package KheroaCore
 * @since 0.1.0
 *
 * @var array<string,mixed> $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

$kheroa_core_img    = static function ( int $id, string $url, string $alt, string $class ): string {
	if ( $id && wp_attachment_is_image( $id ) ) {
		return wp_get_attachment_image(
			$id,
			'large',
			false,
			array(
				'class' => $class,
				'alt'   => $alt,
			)
		);
	}
	return '' !== $url ? '<img class="' . esc_attr( $class ) . '" src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '" loading="lazy" decoding="async">' : '';
};
$kheroa_core_before = $kheroa_core_img( (int) $attributes['beforeId'], (string) $attributes['beforeUrl'], (string) $attributes['beforeAlt'], 'kheroa-ba__before' );
$kheroa_core_after  = $kheroa_core_img( (int) $attributes['afterId'], (string) $attributes['afterUrl'], (string) $attributes['afterAlt'], 'kheroa-ba__after' );
if ( '' === $kheroa_core_before || '' === $kheroa_core_after ) {
	return;
}
$kheroa_core_offset   = max( 0, min( 100, (int) $attributes['offset'] ) );
$kheroa_core_vertical = 'vertical' === $attributes['orientation'];
$kheroa_core_switch   = 'switch' === $attributes['mode'];
$kheroa_core_labels   = '';
foreach ( array(
	'beforeLabel' => 'kheroa-ba__label--before',
	'afterLabel'  => 'kheroa-ba__label--after',
) as $kheroa_core_key => $kheroa_core_class ) {
	if ( '' !== $attributes[ $kheroa_core_key ] ) {
		$kheroa_core_labels .= '<span class="kheroa-ba__label ' . $kheroa_core_class . '">' . esc_html( $attributes[ $kheroa_core_key ] ) . '</span>';
	}
}
$kheroa_core_control = $kheroa_core_switch
	? '<button type="button" class="kheroa-ba__switch" aria-pressed="false">' . esc_html__( 'Show after', 'kheroa-core' ) . '</button>'
	: '<input class="kheroa-ba__range" type="range" min="0" max="100" value="' . $kheroa_core_offset . '" aria-label="' . esc_attr__( 'Before and after position', 'kheroa-core' ) . '"' . ( $kheroa_core_vertical ? ' aria-orientation="vertical"' : '' ) . '>';
printf(
	'<figure %1$s><div class="kheroa-ba__stage">%2$s%3$s%4$s</div>%5$s</figure>',
	get_block_wrapper_attributes(
		array(
			'class' => ( $kheroa_core_vertical ? 'is-vertical' : 'is-horizontal' ) . ( $kheroa_core_switch ? ' is-switch' : '' ),
			'style' => '--kheroa-ba:' . ( $kheroa_core_switch ? 0 : $kheroa_core_offset ) . '%',
		)
	), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by WordPress.
	$kheroa_core_before, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built with escaping.
	$kheroa_core_after, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built with escaping.
	$kheroa_core_labels, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
	$kheroa_core_control // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
);
