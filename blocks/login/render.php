<?php
/**
 * Server render for kheroa-core/login: WordPress' own login, registration and
 * lost-password forms (they post to wp-login.php).
 *
 * @package KheroaCore
 * @since 0.1.0
 *
 * @var array<string,mixed> $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

$kheroa_core_redirect = '' !== $attributes['redirect'] ? esc_url_raw( (string) $attributes['redirect'] ) : '';
if ( is_user_logged_in() ) {
	$kheroa_core_user = wp_get_current_user();
	/* translators: %s: user display name. */
	$kheroa_core_html = '<p>' . esc_html( sprintf( __( 'Logged in as %s.', 'kheroa-core' ), $kheroa_core_user->display_name ) ) . ' <a href="' . esc_url( wp_logout_url( '' !== $kheroa_core_redirect ? $kheroa_core_redirect : get_permalink() ) ) . '">' . esc_html__( 'Log out', 'kheroa-core' ) . '</a></p>';
} elseif ( 'register' === $attributes['form'] ) {
	if ( ! get_option( 'users_can_register' ) ) {
		$kheroa_core_html = '<p>' . esc_html__( 'User registration is currently not allowed.', 'kheroa-core' ) . '</p>';
	} else {
		$kheroa_core_uid  = wp_unique_id( 'kheroa-reg-' );
		$kheroa_core_html = '<form method="post" action="' . esc_url( wp_registration_url() ) . '">'
			. '<p><label for="' . $kheroa_core_uid . '-user">' . esc_html__( 'Username', 'kheroa-core' ) . '</label><input id="' . $kheroa_core_uid . '-user" type="text" name="user_login" autocomplete="username" required></p>'
			. '<p><label for="' . $kheroa_core_uid . '-mail">' . esc_html__( 'Email', 'kheroa-core' ) . '</label><input id="' . $kheroa_core_uid . '-mail" type="email" name="user_email" autocomplete="email" required></p>'
			. ( '' !== $kheroa_core_redirect ? '<input type="hidden" name="redirect_to" value="' . esc_url( $kheroa_core_redirect ) . '">' : '' )
			. '<p><button type="submit" class="wp-element-button">' . esc_html__( 'Register', 'kheroa-core' ) . '</button></p></form>';
	}
} elseif ( 'lostpassword' === $attributes['form'] ) {
	$kheroa_core_uid  = wp_unique_id( 'kheroa-lost-' );
	$kheroa_core_html = '<form method="post" action="' . esc_url( wp_lostpassword_url() ) . '">'
		. '<p><label for="' . $kheroa_core_uid . '-user">' . esc_html__( 'Username or email address', 'kheroa-core' ) . '</label><input id="' . $kheroa_core_uid . '-user" type="text" name="user_login" autocomplete="username" required></p>'
		. ( '' !== $kheroa_core_redirect ? '<input type="hidden" name="redirect_to" value="' . esc_url( $kheroa_core_redirect ) . '">' : '' )
		. '<p><button type="submit" class="wp-element-button">' . esc_html__( 'Get new password', 'kheroa-core' ) . '</button></p></form>';
} else {
	$kheroa_core_html = str_replace(
		'class="button button-primary"',
		'class="button button-primary wp-element-button"',
		wp_login_form(
			array(
				'echo'     => false,
				'redirect' => '' !== $kheroa_core_redirect ? $kheroa_core_redirect : (string) get_permalink(),
				'form_id'  => wp_unique_id( 'kheroa-login-' ),
			)
		)
	);
}
printf(
	'<div %1$s>%2$s</div>',
	get_block_wrapper_attributes(), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by WordPress.
	$kheroa_core_html // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above or by wp_login_form().
);
