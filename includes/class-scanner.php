<?php
/**
 * Link extraction and checking.
 */

defined( 'ABSPATH' ) || exit;

class WPBLS_Scanner {

	const BATCH = 5; // posts per cron run

	/**
	 * Queue every published post and page, then kick off the first batch.
	 */
	public static function start() {
		$ids = get_posts( array(
			'post_type'      => apply_filters( 'wpbls_post_types', array( 'post', 'page' ) ),
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
		) );
		update_option( WPBLS_QUEUE, $ids, false );
		update_option( WPBLS_RESULTS, array(), false );
		update_option( 'wpbls_started', time(), false );
		wp_schedule_single_event( time(), WPBLS_HOOK );
	}

	public static function run_batch() {
		$queue   = (array) get_option( WPBLS_QUEUE, array() );
		$results = (array) get_option( WPBLS_RESULTS, array() );
		$cache   = array();

		foreach ( array_splice( $queue, 0, self::BATCH ) as $post_id ) {
			foreach ( self::links_in( get_post_field( 'post_content', $post_id ) ) as $url ) {
				if ( ! isset( $cache[ $url ] ) ) {
					$cache[ $url ] = self::check( $url );
				}
				$status = $cache[ $url ];
				if ( self::is_broken( $status ) ) {
					$results[] = array(
						'post_id' => (int) $post_id,
						'url'     => $url,
						'status'  => $status,
					);
				}
			}
		}

		update_option( WPBLS_QUEUE, $queue, false );
		update_option( WPBLS_RESULTS, $results, false );

		if ( $queue ) {
			wp_schedule_single_event( time() + 30, WPBLS_HOOK );
		} else {
			update_option( 'wpbls_finished', time(), false );
		}
	}

	/**
	 * All http(s) links in a chunk of HTML.
	 */
	public static function links_in( $html ) {
		if ( ! preg_match_all( '/<a\s[^>]*href=["\']([^"\'#]+)["\']/i', (string) $html, $m ) ) {
			return array();
		}
		$links = array();
		foreach ( $m[1] as $href ) {
			$href = trim( html_entity_decode( $href ) );
			if ( 0 === strpos( $href, '/' ) && 0 !== strpos( $href, '//' ) ) {
				$href = home_url( $href );
			}
			if ( preg_match( '#^https?://#i', $href ) ) {
				$links[] = esc_url_raw( $href );
			}
		}
		return array_unique( $links );
	}

	/**
	 * HTTP status code, or 0 when the request failed (DNS, timeout…).
	 * Tries HEAD first and falls back to GET, since some servers reject HEAD.
	 */
	public static function check( $url ) {
		$args = array(
			'timeout'     => 10,
			'redirection' => 5,
			'user-agent'  => 'WP Broken Link Scanner/' . WPBLS_VERSION . '; ' . home_url(),
		);
		$res = wp_remote_head( $url, $args );
		if ( is_wp_error( $res ) || in_array( wp_remote_retrieve_response_code( $res ), array( 403, 405, 501 ), true ) ) {
			$args['limit_response_size'] = 1024;
			$res = wp_remote_get( $url, $args );
		}
		return is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_response_code( $res );
	}

	public static function is_broken( $status ) {
		// 429 means rate-limited, not dead.
		return 0 === $status || ( $status >= 400 && 429 !== $status );
	}
}
