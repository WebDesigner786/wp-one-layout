<?php
/**
 * Helpers for the master layout: navigation, breadcrumb trail and pictures.
 *
 * @package Thornlake
 */

defined( 'ABSPATH' ) || exit;

/**
 * Main navigation. A filter keeps it editable without copying header.php.
 *
 * @return array<int,array{label:string,path:string}>
 */
function thornlake_nav_items() {
	return apply_filters(
		'thornlake_nav_items',
		array(
			array(
				'label' => __( 'Decks', 'thornlake' ),
				'path'  => '/decks/',
			),
			array(
				'label' => __( 'Fences', 'thornlake' ),
				'path'  => '/fences/',
			),
			array(
				'label' => __( 'Patios', 'thornlake' ),
				'path'  => '/patios/',
			),
			array(
				'label' => __( 'Projects', 'thornlake' ),
				'path'  => '/projects/',
			),
			array(
				'label' => __( 'Areas', 'thornlake' ),
				'path'  => '/areas/',
			),
			array(
				'label' => __( 'Advice', 'thornlake' ),
				'path'  => '/advice/',
			),
			array(
				'label' => __( 'Contact', 'thornlake' ),
				'path'  => '/contact/',
			),
		)
	);
}

/**
 * Names of the published towns as plain text, for the footer and JSON-LD.
 *
 * @return string[]
 */
function thornlake_town_names() {
	$towns = get_posts(
		array(
			'post_type'      => 'thornlake_location',
			'posts_per_page' => 50,
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);
	return array_map(
		static function ( $town ) {
			return html_entity_decode( wp_strip_all_tags( $town->post_title ), ENT_QUOTES, 'UTF-8' );
		},
		$towns
	);
}

/**
 * The request path relative to the WordPress home, with slashes trimmed and lower case.
 *
 * @return string
 */
function thornlake_request_path() {
	$uri       = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
	$path      = (string) wp_parse_url( $uri, PHP_URL_PATH );
	$home_path = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );

	if ( '' !== $home_path && 0 === strpos( $path, $home_path ) ) {
		$path = substr( $path, strlen( $home_path ) );
	}

	return strtolower( trim( $path, '/' ) );
}

/**
 * The breadcrumb trail for the current request. HTML and JSON-LD both use it, so they cannot disagree.
 *
 * @return array<int,array{name:string,url:string}>
 */
function thornlake_breadcrumbs() {
	if ( is_front_page() ) {
		return array();
	}

	$trail = array(
		array(
			'name' => __( 'Home', 'thornlake' ),
			'url'  => home_url( '/' ),
		),
	);

	$blog = array(
		'name' => __( 'Advice', 'thornlake' ),
		'url'  => home_url( '/advice/' ),
	);

	if ( is_home() ) {
		$trail[] = $blog;
	} elseif ( is_singular( array( 'thornlake_location', 'thornlake_project' ) ) ) {
		$type    = get_post_type_object( get_post_type() );
		$trail[] = array(
			'name' => $type->labels->name,
			'url'  => get_post_type_archive_link( $type->name ),
		);
		$trail[] = array(
			'name' => single_post_title( '', false ),
			'url'  => get_permalink(),
		);
	} elseif ( is_singular() ) {
		if ( is_singular( 'post' ) ) {
			$trail[] = $blog;
		}
		foreach ( array_reverse( get_post_ancestors( get_queried_object_id() ) ) as $ancestor ) {
			$trail[] = array(
				'name' => get_the_title( $ancestor ),
				'url'  => get_permalink( $ancestor ),
			);
		}
		$trail[] = array(
			'name' => single_post_title( '', false ),
			'url'  => get_permalink(),
		);
	} elseif ( is_404() ) {
		$trail[] = array(
			'name' => __( 'Page not found', 'thornlake' ),
			'url'  => '',
		);
	} elseif ( is_post_type_archive() ) {
		$trail[] = array(
			'name' => post_type_archive_title( '', false ),
			'url'  => get_post_type_archive_link( get_query_var( 'post_type' ) ),
		);
	} else {
		$trail[] = array(
			'name' => wp_strip_all_tags( is_search() ? __( 'Search', 'thornlake' ) : get_the_archive_title() ),
			'url'  => '',
		);
	}

	return $trail;
}

/**
 * Print a post's picture: its featured image, or one of the theme illustrations.
 * Both always carry width and height, so the page does not jump while loading.
 *
 * @param string $art      Illustration name to fall back on.
 * @param int    $post_id  Post whose featured image wins, 0 for none.
 * @param bool   $priority True for the picture at the top of the page.
 */
function thornlake_picture( $art, $post_id = 0, $priority = false ) {
	$loading = $priority
		? array(
			'loading'       => 'eager',
			'fetchpriority' => 'high',
		)
		: array( 'loading' => 'lazy' );

	if ( $post_id && has_post_thumbnail( $post_id ) ) {
		echo get_the_post_thumbnail( $post_id, 'large', $loading );
		return;
	}

	$art = array_key_exists( $art, thornlake_art_choices() ) ? $art : 'yard';

	printf(
		'<img src="%1$s" width="800" height="560" alt="" decoding="async" loading="%2$s"%3$s>',
		esc_url( get_template_directory_uri() . '/assets/art/' . $art . '.svg' ),
		esc_attr( $loading['loading'] ),
		$priority ? ' fetchpriority="high"' : ''
	);
}

// The hero owns the page's only h1: an h1 typed into the editor becomes an h2.
add_filter(
	'the_content',
	function ( $content ) {
		return preg_replace( '#<(/?)h1(?=[\s>/])#i', '<$1h2', $content );
	},
	20
);
