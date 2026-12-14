<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Runs when the plugin is deactivated. Data is kept; only the scheduled
 * cleanup job is removed. (Data removal is handled in uninstall.php.)
 */
class CCF_Deactivator {

	public static function deactivate() {
		$timestamp = wp_next_scheduled( 'ccf_daily_cleanup' );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, 'ccf_daily_cleanup' );
		}
		wp_clear_scheduled_hook( 'ccf_daily_cleanup' );
	}
}
