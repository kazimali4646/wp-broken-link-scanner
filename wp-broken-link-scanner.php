<?php
/**
 * Plugin Name:       WP Broken Link Scanner
 * Description:       Scans your published posts and pages for dead links in small background batches.
 * Version:           1.1.1
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Kazim Ali
 * License:           GPL-2.0-or-later
 * Text Domain:       wp-broken-link-scanner
 */

defined( 'ABSPATH' ) || exit;

define( 'WPBLS_VERSION', '1.1.1' );
define( 'WPBLS_RESULTS', 'wpbls_results' );
define( 'WPBLS_QUEUE', 'wpbls_queue' );
define( 'WPBLS_HOOK', 'wpbls_run_batch' );

require_once __DIR__ . '/includes/class-scanner.php';

if ( is_admin() ) {
	require_once __DIR__ . '/includes/admin-page.php';
}

add_action( WPBLS_HOOK, array( 'WPBLS_Scanner', 'run_batch' ) );

// Weekly automatic rescan.
add_filter( 'cron_schedules', function ( $schedules ) {
	$schedules['wpbls_weekly'] = array(
		'interval' => WEEK_IN_SECONDS,
		'display'  => __( 'Once weekly', 'wp-broken-link-scanner' ),
	);
	return $schedules;
} );

add_action( 'wpbls_weekly_scan', array( 'WPBLS_Scanner', 'start' ) );

register_activation_hook( __FILE__, function () {
	if ( ! wp_next_scheduled( 'wpbls_weekly_scan' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'wpbls_weekly', 'wpbls_weekly_scan' );
	}
} );

register_deactivation_hook( __FILE__, function () {
	wp_clear_scheduled_hook( 'wpbls_weekly_scan' );
	wp_clear_scheduled_hook( WPBLS_HOOK );
} );
