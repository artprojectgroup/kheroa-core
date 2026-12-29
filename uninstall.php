<?php
/**
 * Remove Kheroa Core data when the plugin is deleted.
 *
 * Deletes the settings (recipient, Turnstile keys) and the rate-limit
 * transients of the contact form on every site of a network. Form blocks
 * already saved in posts are content and are left as they are.
 *
 * Kept on purpose: the design of converted content (kheroa_core_imported and
 * _kheroa_core_page_css) and the view counters (_kheroa_core_views…). They are part of the
 * content, and nothing can rebuild them once the old page builder is gone.
 *
 * @package KheroaCore
 * @since 0.1.0
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Delete this plugin's data from the current site.
 *
 * @return void
 */
function kheroa_core_uninstall_site() {
	global $wpdb;
	delete_option( 'kheroa_core_settings' );
	// Rate-limit counters expire after ten minutes; with an external object cache they never reach the table.
	$like = $wpdb->esc_like( '_transient_kheroa_core_rate_' ) . '%';
	$tout = $wpdb->esc_like( '_transient_timeout_kheroa_core_rate_' ) . '%';
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off cleanup on uninstall; there is no API to delete transients by prefix.
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $like, $tout ) );
}

if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $kheroa_core_site ) {
		switch_to_blog( (int) $kheroa_core_site );
		kheroa_core_uninstall_site();
		restore_current_blog();
	}
} else {
	kheroa_core_uninstall_site();
}
