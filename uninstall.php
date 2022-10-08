<?php
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

foreach ( array( 'wpbls_results', 'wpbls_queue', 'wpbls_started', 'wpbls_finished' ) as $option ) {
	delete_option( $option );
}
