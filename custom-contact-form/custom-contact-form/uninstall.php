<?php
/**
 * Fired when the plugin is deleted from the Plugins screen.
 * Tables are only dropped if "Delete all data on uninstall" is enabled.
 */
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

$settings_table = $wpdb->prefix . 'ccf_settings';
$remove         = false;

if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $settings_table ) ) === $settings_table ) {
	$raw = $wpdb->get_var( "SELECT option_value FROM {$settings_table} WHERE option_key = 'general'" ); // phpcs:ignore
	if ( $raw ) {
		$general = maybe_unserialize( $raw );
		$remove  = is_array( $general ) && ! empty( $general['remove_data_on_uninstall'] );
	}
}

if ( $remove ) {
	foreach ( array( 'forms', 'templates', 'submissions', 'settings' ) as $name ) {
		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}ccf_{$name}" ); // phpcs:ignore
	}
	delete_option( 'ccf_db_version' );
	delete_option( 'ccf_seeded' );
}

wp_clear_scheduled_hook( 'ccf_daily_cleanup' );
