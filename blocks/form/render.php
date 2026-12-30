<?php
/**
 * Server render for kheroa-core/form.
 *
 * @package KheroaCore
 * @since 0.1.0
 *
 * @var array<string,mixed> $attributes Block attributes.
 * @var string              $content    Rendered fields and inner blocks.
 */

defined( 'ABSPATH' ) || exit;

$kheroa_core_id = (string) ( $attributes['formId'] ?? '' );
if ( ! Kheroa_Core_Forms::valid_id( $kheroa_core_id ) ) {
	return;
}

$kheroa_core_status   = Kheroa_Core_Forms::status( $kheroa_core_id );
$kheroa_core_messages = array(
	'sent'    => '' !== (string) ( $attributes['successMessage'] ?? '' ) ? (string) $attributes['successMessage'] : __( 'Thank you. Your message has been sent.', 'kheroa-core' ),
	'error'   => '' !== (string) ( $attributes['errorMessage'] ?? '' ) ? (string) $attributes['errorMessage'] : __( 'Your message could not be sent. Please try again later.', 'kheroa-core' ),
	'invalid' => __( 'Please check the required fields and try again.', 'kheroa-core' ),
);
$kheroa_core_keys     = Kheroa_Core_Forms::turnstile();
if ( '' !== $kheroa_core_keys['site'] && '' !== $kheroa_core_keys['secret'] ) {
	wp_enqueue_script( 'kheroa-core-turnstile', 'https://challenges.cloudflare.com/turnstile/v0/api.js', array(), null, array( 'strategy' => 'defer' ) ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Cloudflare serves the current version.
}
$kheroa_core_classes = array_filter(
	array(
		'kheroa-form',
		$kheroa_core_status ? 'is-status-' . $kheroa_core_status : '',
		in_array( $attributes['buttonAlign'] ?? '', array( 'center', 'right', 'full' ), true ) ? 'is-button-' . $attributes['buttonAlign'] : '',
		empty( $attributes['inline'] ) ? '' : 'is-inline',
	)
);
$kheroa_core_wrapper = get_block_wrapper_attributes(
	array(
		'id'      => 'kheroa-core-' . $kheroa_core_id,
		'class'   => implode( ' ', $kheroa_core_classes ),
		'action'  => esc_url( admin_url( 'admin-post.php' ) ),
		'method'  => 'post',
		'enctype' => 'multipart/form-data',
	)
);
?>
<form <?php echo $kheroa_core_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_block_wrapper_attributes(). ?>>
	<?php if ( $kheroa_core_status ) : ?>
		<p class="kheroa-notice wp-block-kheroa-core-form__notice is-<?php echo esc_attr( $kheroa_core_status ); ?>" role="<?php echo 'sent' === $kheroa_core_status ? 'status' : 'alert'; ?>" tabindex="-1"><?php echo esc_html( $kheroa_core_messages[ $kheroa_core_status ] ); ?></p>
	<?php endif; ?>
	<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered blocks. ?>
	<p class="wp-block-kheroa-core-form__trap" aria-hidden="true">
		<label for="<?php echo esc_attr( 'kheroa-core-' . $kheroa_core_id . '-trap' ); ?>"><?php esc_html_e( 'Leave this field empty', 'kheroa-core' ); ?></label>
		<input type="text" id="<?php echo esc_attr( 'kheroa-core-' . $kheroa_core_id . '-trap' ); ?>" name="<?php echo esc_attr( Kheroa_Core_Forms::HONEYPOT ); ?>" value="" tabindex="-1" autocomplete="off">
	</p>
	<?php if ( '' !== $kheroa_core_keys['site'] && '' !== $kheroa_core_keys['secret'] ) : ?>
		<div class="cf-turnstile" data-sitekey="<?php echo esc_attr( $kheroa_core_keys['site'] ); ?>" data-action="contact" data-theme="auto" data-language="auto"></div>
	<?php endif; ?>
	<input type="hidden" name="action" value="kheroa_core_form">
	<input type="hidden" name="kheroa_core_form" value="<?php echo esc_attr( $kheroa_core_id ); ?>">
	<input type="hidden" name="kheroa_core_post" value="<?php echo esc_attr( (string) get_the_ID() ); ?>">
	<input type="hidden" name="kheroa_core_ts" value="<?php echo esc_attr( Kheroa_Core_Forms::stamp( $kheroa_core_id, time() ) ); ?>">
	<div class="wp-block-buttons">
		<div class="wp-block-button">
			<button type="submit" class="wp-block-button__link wp-element-button"><?php echo esc_html( '' !== (string) ( $attributes['submitLabel'] ?? '' ) ? (string) $attributes['submitLabel'] : __( 'Send', 'kheroa-core' ) ); ?></button>
		</div>
	</div>
</form>
