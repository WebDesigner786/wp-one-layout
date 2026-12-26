<?php
/**
 * Quote requests without a plugin. Plain HTML form, handled on the server, no script needed.
 *
 * @package Thornlake
 */

defined( 'ABSPATH' ) || exit;

const THORNLAKE_RATE_LIMIT  = 5;
const THORNLAKE_RATE_WINDOW = 600; // Seconds.

/**
 * What the form is doing on this request. Filled by the handler, read by the template.
 *
 * @param array|null $set New state.
 * @return array{values:array<string,string>,errors:array<string,string>}
 */
function thornlake_form_state( $set = null ) {
	static $state = array(
		'values' => array(),
		'errors' => array(),
	);

	if ( null !== $set ) {
		$state = $set;
	}

	return $state;
}

/**
 * Sanitise the submitted fields.
 *
 * @param array $input Unslashed request data.
 * @return array<string,string>
 */
function thornlake_quote_values( array $input ) {
	$text = static function ( $key ) use ( $input ) {
		return isset( $input[ $key ] ) && is_string( $input[ $key ] ) ? $input[ $key ] : '';
	};

	return array(
		'name'    => sanitize_text_field( $text( 'tl_name' ) ),
		'email'   => sanitize_text_field( $text( 'tl_email' ) ),
		'phone'   => sanitize_text_field( $text( 'tl_phone' ) ),
		'town'    => sanitize_text_field( $text( 'tl_town' ) ),
		'service' => sanitize_key( $text( 'tl_service' ) ),
		'message' => sanitize_textarea_field( str_replace( "\r\n", "\n", $text( 'tl_message' ) ) ),
	);
}

/**
 * Server-side validation. The browser attributes are a convenience; this is the rule.
 *
 * @param array<string,string> $values Sanitised values.
 * @return array<string,string> Field => message. Empty when valid.
 */
function thornlake_quote_errors( array $values ) {
	$errors = array();

	if ( '' === $values['name'] || mb_strlen( $values['name'] ) > 80 ) {
		$errors['name'] = __( 'Enter your name (80 characters at most).', 'thornlake' );
	}
	if ( ! is_email( $values['email'] ) || mb_strlen( $values['email'] ) > 120 ) {
		$errors['email'] = __( 'Enter an email address like name@example.com.', 'thornlake' );
	}
	if ( '' !== $values['phone'] && ! preg_match( '/^[0-9+().\s-]{7,25}$/', $values['phone'] ) ) {
		$errors['phone'] = __( 'Enter a phone number using digits, or leave it empty.', 'thornlake' );
	}
	if ( mb_strlen( $values['town'] ) > 80 ) {
		$errors['town'] = __( 'The town name is too long.', 'thornlake' );
	}
	if ( ! array_key_exists( $values['service'], thornlake_services() ) ) {
		$errors['service'] = __( 'Choose what you would like built.', 'thornlake' );
	}
	if ( mb_strlen( $values['message'] ) < 10 || mb_strlen( $values['message'] ) > 2000 ) {
		$errors['message'] = __( 'Describe the job in 10 to 2000 characters.', 'thornlake' );
	}

	return $errors;
}

/**
 * Take one of this address's places for ten minutes. option_name is a unique key, so when
 * requests arrive together the database gives each place to only one of them.
 * Works on MySQL and on SQLite. Only a salted hash of the address is kept.
 *
 * @return string Name of the place taken, empty when all are in use.
 */
function thornlake_claim_slot() {
	global $wpdb;

	$ip     = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$prefix = 'thornlake_slot_' . substr( wp_hash( $ip ), 0, 20 ) . '_';

	// Places whose ten minutes are over become free again (for every address, so none pile up).
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s AND option_value < %d", $wpdb->esc_like( 'thornlake_slot_' ) . '%', time() ) );

	for ( $number = 1; $number <= THORNLAKE_RATE_LIMIT; $number++ ) {
		$taken = $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')", $prefix . $number, time() + THORNLAKE_RATE_WINDOW ) );
		if ( 1 === $taken ) {
			return $prefix . $number;
		}
	}

	return '';
}

/**
 * Keep the request in the database first, then try to email it. A mail failure loses nothing.
 *
 * @param array<string,string> $values Valid values.
 * @return bool False when the request could not be saved.
 */
function thornlake_save_quote( array $values ) {
	$services = thornlake_services();
	$body     = implode(
		"\n",
		array(
			'Name: ' . $values['name'],
			'Email: ' . $values['email'],
			'Phone: ' . $values['phone'],
			'Town: ' . $values['town'],
			'Service: ' . $services[ $values['service'] ],
			'',
			$values['message'],
		)
	);
	$title    = $values['name'] . ' - ' . $services[ $values['service'] ];

	$id = wp_insert_post(
		wp_slash(
			array(
				'post_type'    => 'thornlake_request',
				'post_status'  => 'private',
				'post_title'   => $title,
				'post_content' => $body,
				'meta_input'   => array( '_thornlake_email' => $values['email'] ),
			)
		),
		true
	);

	if ( is_wp_error( $id ) ) {
		return false;
	}

	$sent = wp_mail(
		get_option( 'admin_email' ),
		/* translators: %s: name and service. */
		sprintf( __( 'Quote request: %s', 'thornlake' ), $title ),
		$body,
		array( 'Reply-To: ' . $values['email'] )
	);
	update_post_meta( $id, '_thornlake_mail_sent', $sent ? 'yes' : 'no' );

	return true;
}

add_action(
	'template_redirect',
	function () {
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_key( $_SERVER['REQUEST_METHOD'] ) : '';
		if ( 'post' !== $method || ! isset( $_POST['thornlake_quote'] ) || ! is_page_template( 'templates/contact.php' ) ) {
			return;
		}

		$input  = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised in thornlake_quote_values().
		$values = thornlake_quote_values( $input );
		$refuse = static function ( $status, $message ) use ( $values ) {
			status_header( $status );
			thornlake_form_state(
				array(
					'values' => $values,
					'errors' => array( 'form' => $message ),
				)
			);
		};

		$nonce = isset( $input['tl_nonce'] ) && is_string( $input['tl_nonce'] ) ? sanitize_text_field( $input['tl_nonce'] ) : '';
		if ( ! wp_verify_nonce( $nonce, 'thornlake_quote' ) ) {
			$refuse( 403, __( 'This page had been open for too long. Your details are still here: please send again.', 'thornlake' ) );
			return;
		}

		if ( ! empty( $input['tl_website'] ) ) {
			$refuse( 400, __( 'We could not accept this form. Please call or email us instead.', 'thornlake' ) );
			return;
		}

		$errors = thornlake_quote_errors( $values );
		if ( $errors ) {
			thornlake_form_state(
				array(
					'values' => $values,
					'errors' => $errors,
				)
			);
			return;
		}

		$slot = thornlake_claim_slot();
		if ( '' === $slot ) {
			$refuse( 429, __( 'Several requests arrived from your connection. Please wait ten minutes or call us.', 'thornlake' ) );
			return;
		}

		if ( ! thornlake_save_quote( $values ) ) {
			global $wpdb;
			$wpdb->delete( $wpdb->options, array( 'option_name' => $slot ) ); // Nothing was saved: give the place back.
			$refuse( 500, __( 'Something went wrong on our side. Please call or email us instead.', 'thornlake' ) );
			return;
		}

		// Redirect after posting, so a refresh does not send the request twice.
		wp_safe_redirect( add_query_arg( 'sent', '1', get_permalink() ) . '#quote-form', 303 );
		exit;
	}
);
