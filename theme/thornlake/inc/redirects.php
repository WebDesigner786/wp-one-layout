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

		$target = home_url( $map[ $path ] );
		$query  = isset( $_SERVER['QUERY_STRING'] ) ? sanitize_text_field( wp_unslash( $_SERVER['QUERY_STRING'] ) ) : '';
		if ( '' !== $query ) {
			$target .= '?' . $query; // Keeps campaign tracking parameters.
		}

		wp_safe_redirect( $target, 301, 'Thornlake' );
		exit;
	},
	1
);
