<?php
/**
 * Tools → Broken Links.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
	add_management_page(
		__( 'Broken Links', 'wp-broken-link-scanner' ),
		__( 'Broken Links', 'wp-broken-link-scanner' ),
		'edit_others_posts',
		'wp-broken-links',
		'wpbls_render_page'
	);
} );

add_action( 'admin_post_wpbls_start', function () {
	if ( ! current_user_can( 'edit_others_posts' ) ) {
		wp_die( esc_html__( 'Not allowed.', 'wp-broken-link-scanner' ) );
	}
	check_admin_referer( 'wpbls_start' );
	WPBLS_Scanner::start();
	wp_safe_redirect( admin_url( 'tools.php?page=wp-broken-links&started=1' ) );
	exit;
} );

add_action( 'admin_post_wpbls_export', function () {
	if ( ! current_user_can( 'edit_others_posts' ) ) {
		wp_die( esc_html__( 'Not allowed.', 'wp-broken-link-scanner' ) );
	}
	check_admin_referer( 'wpbls_export' );
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=broken-links-' . gmdate( 'Y-m-d' ) . '.csv' );
	$out = fopen( 'php://output', 'w' );
	fputcsv( $out, array( 'Post', 'Post URL', 'Broken link', 'Status' ) );
	foreach ( (array) get_option( WPBLS_RESULTS, array() ) as $row ) {
		fputcsv( $out, array( get_the_title( $row['post_id'] ), get_permalink( $row['post_id'] ), $row['url'], $row['status'] ?: 'No response' ) );
	}
	fclose( $out );
	exit;
} );

function wpbls_render_page() {
	$results  = (array) get_option( WPBLS_RESULTS, array() );
	$queue    = (array) get_option( WPBLS_QUEUE, array() );
	$finished = (int) get_option( 'wpbls_finished', 0 );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Broken Links', 'wp-broken-link-scanner' ); ?></h1>

		<?php if ( $queue ) : ?>
			<div class="notice notice-info"><p>
				<?php
				/* translators: %d: posts left */
				printf( esc_html__( 'Scan in progress: %d posts left. Refresh to see updates.', 'wp-broken-link-scanner' ), count( $queue ) );
				?>
			</p></div>
		<?php elseif ( $finished ) : ?>
			<p>
				<?php
				/* translators: %s: time ago */
				printf( esc_html__( 'Last scan finished %s ago.', 'wp-broken-link-scanner' ), esc_html( human_time_diff( $finished ) ) );
				?>
			</p>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin-right:8px">
			<input type="hidden" name="action" value="wpbls_start">
			<?php wp_nonce_field( 'wpbls_start' ); ?>
			<?php submit_button( __( 'Scan now', 'wp-broken-link-scanner' ), 'primary', 'submit', false ); ?>
		</form>

		<?php if ( $results ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block">
				<input type="hidden" name="action" value="wpbls_export">
				<?php wp_nonce_field( 'wpbls_export' ); ?>
				<?php submit_button( __( 'Export CSV', 'wp-broken-link-scanner' ), 'secondary', 'submit', false ); ?>
			</form>
		<?php endif; ?>

		<table class="widefat striped" style="margin-top:16px">
			<thead><tr>
				<th><?php esc_html_e( 'Post', 'wp-broken-link-scanner' ); ?></th>
				<th><?php esc_html_e( 'Broken link', 'wp-broken-link-scanner' ); ?></th>
				<th><?php esc_html_e( 'Status', 'wp-broken-link-scanner' ); ?></th>
			</tr></thead>
			<tbody>
			<?php if ( ! $results ) : ?>
				<tr><td colspan="3"><?php esc_html_e( 'No broken links found.', 'wp-broken-link-scanner' ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $results as $row ) : ?>
				<tr>
					<td><a href="<?php echo esc_url( get_edit_post_link( $row['post_id'] ) ); ?>"><?php echo esc_html( get_the_title( $row['post_id'] ) ); ?></a></td>
					<td><a href="<?php echo esc_url( $row['url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $row['url'] ); ?></a></td>
					<td><?php echo $row['status'] ? (int) $row['status'] : esc_html__( 'No response', 'wp-broken-link-scanner' ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
}
