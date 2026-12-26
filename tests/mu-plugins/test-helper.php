<?php
/**
 * TEST ONLY. Mounted by the smoke test, never part of the theme. Records mail and PHP
 * errors, and lets the test read what the quote form stored.
 *
 * @package Thornlake_Tests
 */

defined( 'ABSPATH' ) || exit;

// Lets one request pretend Yoast is active, to prove the theme steps aside.
if ( isset( $_GET['tl_fake_yoast'] ) ) {
	define( 'WPSEO_VERSION', '0.0-test' );
}

set_error_handler( // phpcs:ignore
	function ( $number, $message, $file, $line ) {
		if ( false !== strpos( $file, '/themes/thornlake/' ) ) {
			$errors   = get_option( 'tl_test_errors', array() );
			$errors[] = "$message in $file:$line";
			update_option( 'tl_test_errors', $errors );
		}
		return false;
	}
);

add_filter(
	'pre_wp_mail',
	function ( $result, $mail ) {
		if ( isset( $_GET['tl_mail_fails'] ) ) {
			return false;
		}
		$sent   = get_option( 'tl_test_mail', array() );
		$sent[] = $mail;
		update_option( 'tl_test_mail', $sent );
		return true;
	},
	10,
	2
);

add_action(
	'rest_api_init',
	function () {
		$route = function ( $path, $method, $callback ) {
			register_rest_route(
				'tl-test/v1',
				$path,
				array(
					'methods'             => $method,
					'callback'            => $callback,
					'permission_callback' => '__return_true',
				)
			);
		};

		$requests = function () {
			return get_posts(
				array(
					'post_type'      => 'thornlake_request',
					'post_status'    => 'any',
					'posts_per_page' => 100,
				)
			);
		};

		$route(
			'/state',
			'GET',
			function () use ( $requests ) {
				return array(
					'requests' => array_map(
						function ( $post ) {
							return array(
								'id'      => $post->ID,
								'status'  => $post->post_status,
								'title'   => $post->post_title,
								'content' => $post->post_content,
								'mail'    => get_post_meta( $post->ID, '_thornlake_mail_sent', true ),
							);
						},
						$requests()
					),
					'mail'     => get_option( 'tl_test_mail', array() ),
					'errors'   => get_option( 'tl_test_errors', array() ),
				);
			}
		);

		// Clears stored requests, captured mail and the rate limit.
		$route(
			'/reset',
			'POST',
			function () use ( $requests ) {
				global $wpdb;
				foreach ( $requests() as $post ) {
					wp_delete_post( $post->ID, true );
				}
				delete_option( 'tl_test_mail' );
				$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'thornlake_slot_%'" );
				$names = $wpdb->get_col( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE '_transient_thornlake_rate_%'" );
				foreach ( $names as $name ) {
					delete_transient( substr( $name, strlen( '_transient_' ) ) );
				}
				return true;
			}
		);

		// Pretends ten minutes have passed for every used place in the request limit.
		$route(
			'/expire-slots',
			'POST',
			function () {
				global $wpdb;
				$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value = %d WHERE option_name LIKE 'thornlake_slot_%%'", time() - 1 ) );
				return true;
			}
		);

		$route(
			'/link/(?P<id>\d+)',
			'GET',
			function ( $request ) {
				return get_permalink( (int) $request['id'] );
			}
		);

		// A town with hostile text, saved without WordPress's own filtering, to test output escaping.
		$route(
			'/hostile-town',
			'POST',
			function () {
				kses_remove_filters();
				$id = wp_insert_post(
					wp_slash(
						array(
							'post_type'    => 'thornlake_location',
							'post_status'  => 'publish',
							'post_name'    => 'hostile',
							'post_title'   => 'Bad </script><script>alert(1)</script> Town',
							'post_excerpt' => '"><img src=x onerror=alert(2)>',
							'post_content' => '<h1>A second top heading</h1><p>Body.</p>',
							'meta_input'   => array(
								'_thornlake_ground' => '<script>alert(3)</script>',
							),
						)
					)
				);
				return array(
					'id'  => $id,
					'url' => get_permalink( $id ),
				);
			}
		);

		$route(
			'/delete/(?P<id>\d+)',
			'POST',
			function ( $request ) {
				return (bool) wp_delete_post( (int) $request['id'], true );
			}
		);
	}
);
