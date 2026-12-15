<?php
/**
 * Delete the plugin's options, flash messages and cron on every site.
 *
 * @package HupunaLiveChat
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Clean one site.
 *
 * @return void
 */
function hplc_uninstall_site() {
	delete_option( 'hplc_settings' );
	delete_option( 'hplc_connection' );
	delete_option( 'hplc_content' );
	delete_option( 'hplc_cache_version' );
	delete_option( 'hplc_home_check' );
	wp_clear_scheduled_hook( 'hplc_heartbeat' );
	global $wpdb;
	// Flash messages are per-user transients: hplc_flash_<user id>.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( '_transient_hplc_' ) . '%', $wpdb->esc_like( '_transient_timeout_hplc_' ) . '%' ) );
}

if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $hplc_site_id ) {
		switch_to_blog( (int) $hplc_site_id );
		hplc_uninstall_site();
		restore_current_blog();
	}
} else {
	hplc_uninstall_site();
}
