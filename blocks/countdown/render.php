<?php
/**
 * Server render for kheroa-core/countdown. The remaining time is printed by
 * the server and kept up to date by view.js.
 *
 * @package KheroaCore
 * @since 0.1.0
 *
 * @var array<string,mixed> $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

try {
	$kheroa_core_zone = 'user' === $attributes['timezone'] ? new DateTimeZone( 'UTC' ) : wp_timezone();
	$kheroa_core_end  = new DateTimeImmutable( (string) $attributes['end'], $kheroa_core_zone );
} catch ( Exception $e ) {
	return;
}
$kheroa_core_left = max( 0, $kheroa_core_end->getTimestamp() - time() );
if ( 0 === $kheroa_core_left && ! empty( $attributes['hideWhenEnded'] ) ) {
	return;
}
$kheroa_core_units = array(
	'weeks'   => array( 604800, __( 'Weeks', 'kheroa-core' ) ),
	'days'    => array( 86400, __( 'Days', 'kheroa-core' ) ),
	'hours'   => array( 3600, __( 'Hours', 'kheroa-core' ) ),
	'minutes' => array( 60, __( 'Minutes', 'kheroa-core' ) ),
	'seconds' => array( 1, __( 'Seconds', 'kheroa-core' ) ),
);
if ( empty( $attributes['showWeeks'] ) ) {
	unset( $kheroa_core_units['weeks'] );
}
// "user" keeps the wall-clock time without offset so the browser reads it as local time.
$kheroa_core_iso  = 'user' === $attributes['timezone'] ? $kheroa_core_end->format( 'Y-m-d\TH:i:s' ) : $kheroa_core_end->format( 'c' );
$kheroa_core_html = '';
$kheroa_core_rest = $kheroa_core_left;
foreach ( $kheroa_core_units as $kheroa_core_key => $kheroa_core_unit ) {
	$kheroa_core_value = intdiv( $kheroa_core_rest, $kheroa_core_unit[0] );
	$kheroa_core_rest -= $kheroa_core_value * $kheroa_core_unit[0];
	$kheroa_core_html .= sprintf( '<span class="kheroa-countdown__unit"><span class="kheroa-countdown__value" data-unit="%1$s">%2$s</span> <span class="kheroa-countdown__label">%3$s</span></span>', esc_attr( $kheroa_core_key ), esc_html( str_pad( (string) $kheroa_core_value, 2, '0', STR_PAD_LEFT ) ), esc_html( $kheroa_core_unit[1] ) );
}
$kheroa_core_head = '';
if ( '' !== $attributes['heading'] ) {
	$kheroa_core_head .= '<p class="kheroa-countdown__heading">' . esc_html( $attributes['heading'] ) . '</p>';
}
if ( '' !== $attributes['subheading'] ) {
	$kheroa_core_head .= '<p class="kheroa-countdown__subheading">' . esc_html( $attributes['subheading'] ) . '</p>';
}
$kheroa_core_class = in_array( $attributes['justify'], array( 'left', 'right', 'space-between' ), true ) ? array( 'class' => 'is-justified-' . $attributes['justify'] ) : array();
$kheroa_core_link  = '';
if ( '' !== $attributes['linkText'] && '' !== $attributes['linkUrl'] ) {
	$kheroa_core_link = '<a class="kheroa-countdown__link" href="' . esc_url( $attributes['linkUrl'] ) . '"' . ( '_blank' === $attributes['linkTarget'] ? ' target="_blank" rel="noopener"' : '' ) . '>' . esc_html( $attributes['linkText'] ) . '</a>';
}
printf(
	'<div %1$s>%2$s<p class="kheroa-countdown__timer" role="timer" aria-live="off">%3$s</p>%4$s</div>',
	get_block_wrapper_attributes(
		$kheroa_core_class + array(
			'data-end'  => $kheroa_core_iso,
			'data-hide' => empty( $attributes['hideWhenEnded'] ) ? '' : '1',
		)
	), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by WordPress.
	$kheroa_core_head, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
	$kheroa_core_html, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
	$kheroa_core_link // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
);
