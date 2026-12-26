<?php
/**
 * Permanent redirects for addresses an older site used. See docs/redirects.md.
 *
 * @package Thornlake
 */

defined( 'ABSPATH' ) || exit;

/**
 * Old path (lower case, no slashes at the ends) => new path.
 *
 * @return array<string,string>
 */
function thornlake_redirect_map() {
	return apply_filters(
		'thornlake_redirect_map',
		array(
			'services/decking'  => '/decks/',
			'deck-builder.html' => '/decks/',
			'fencing-services'  => '/fences/',
			'interlocking'      => '/patios/',
			'service-areas'     => '/areas/',
			'gallery'           => '/projects/',
			'blog'              => '/advice/',
			'contact-us'        => '/contact/',
			'get-a-quote'       => '/contact/',
		)
	);
}

/**
 * The query string byte for byte, so campaign tracking and encoded addresses survive.
 * Anything that is not visible ASCII (spaces, line breaks, raw UTF-8) is percent-encoded,
 * so nothing can start a new header line.
 *
 * @return string Without the question mark.
 */
function thornlake_raw_query() {
	// REQUEST_URI is used because some servers rebuild QUERY_STRING.
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- encoded below.
	$uri   = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
	$start = strpos( $uri, '?' );

	if ( false === $start ) {
		return '';
	}

	return preg_replace_callback(
		'/[^\x21-\x7E]/',
		static function ( $found ) {
			return rawurlencode( $found[0] );
		},
		substr( $uri, $start + 1 )
	);
}

// Priority 1: before WordPress guesses a "close enough" address. Only 404s are redirected,
// so an entry here can never hide a page that really exists.
add_action(
	'template_redirect',
	function () {
		if ( ! is_404() ) {
			return;
		}

		$map  = thornlake_redirect_map();
		$path = thornlake_request_path();

		if ( ! isset( $map[ $path ] ) ) {
			return;
		}

		// The destination is checked first; a query string cannot change its host or path.
		$target = wp_validate_redirect( wp_sanitize_redirect( home_url( $map[ $path ] ) ), home_url( '/' ) );
		$query  = thornlake_raw_query();
		if ( '' !== $query ) {
			$target .= ( false === strpos( $target, '?' ) ? '?' : '&' ) . $query;
		}

		// header() and not wp_redirect(): that one deletes %0A and %0D from the address.
		header( 'X-Redirect-By: Thornlake' );
		header( 'Location: ' . $target, true, 301 );
		exit;
	},
	1
);
