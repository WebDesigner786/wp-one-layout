<?php
/**
 * Titles, descriptions and structured data. Yoast SEO, when active, takes precedence.
 *
 * @package Thornlake
 */

defined( 'ABSPATH' ) || exit;

/**
 * Is Yoast SEO running? It then owns the title, the description and the breadcrumb schema.
 *
 * @return bool
 */
function thornlake_yoast_active() {
	return defined( 'WPSEO_VERSION' );
}

/**
 * The description for the current page.
 *
 * @return string Plain text, at most about 160 characters.
 */
function thornlake_description() {
	$text = '';

	if ( is_singular() ) {
		$id   = get_queried_object_id();
		$text = (string) thornlake_field( 'description', $id );
		if ( '' === $text ) {
			$post = get_post( $id );
			$text = $post->post_excerpt ? $post->post_excerpt : strip_shortcodes( $post->post_content );
		}
	} elseif ( is_post_type_archive( 'thornlake_location' ) ) {
		$text = __( 'The towns where Thornlake Outdoor Works (a demo business) builds decks, fences and patios.', 'thornlake' );
	} elseif ( is_post_type_archive( 'thornlake_project' ) ) {
		$text = __( 'Example deck, fence and patio case studies from a demo contractor website.', 'thornlake' );
	} elseif ( is_home() ) {
		$text = __( 'Plain advice on planning a deck, fence or patio.', 'thornlake' );
	}

	if ( '' === trim( $text ) && ! is_404() ) {
		$text = get_bloginfo( 'description' );
	}

	$text = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $text ) ) );

	return wp_html_excerpt( $text, 157, '...' );
}

add_filter(
	'document_title_parts',
	function ( $parts ) {
		if ( thornlake_yoast_active() ) {
			return $parts;
		}
		if ( is_front_page() ) {
			$parts['title'] = __( 'Decks, fences and patios', 'thornlake' );
			unset( $parts['tagline'] );
			$parts['site'] = get_bloginfo( 'name' );
		} elseif ( is_singular( 'thornlake_location' ) ) {
			/* translators: %s: town name. */
			$parts['title'] = sprintf( __( 'Decks, fences and patios in %s', 'thornlake' ), single_post_title( '', false ) );
		}
		return $parts;
	}
);

add_action(
	'wp_head',
	function () {
		if ( thornlake_yoast_active() ) {
			return;
		}
		$description = thornlake_description();
		if ( '' !== $description ) {
			echo '<meta name="description" content="' . esc_attr( $description ) . '">' . "\n";
		}
	},
	2
);

/**
 * Print one JSON-LD block. The HEX flags stop a title such as "</script>" from closing the tag.
 *
 * @param array $data Schema.org data.
 */
function thornlake_json_ld( array $data ) {
	$json = wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
	if ( $json ) {
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON with HTML characters hex-encoded.
		echo '<script type="application/ld+json">' . $json . "</script>\n";
	}
}

add_action(
	'wp_head',
	function () {
		$areas = get_posts(
			array(
				'post_type'      => 'thornlake_location',
				'posts_per_page' => 50,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);

		thornlake_json_ld(
			array(
				'@context'   => 'https://schema.org',
				'@type'      => 'HomeAndConstructionBusiness', // A subtype of LocalBusiness.
				'@id'        => home_url( '/#business' ),
				'name'       => thornlake_business( 'name' ),
				'url'        => home_url( '/' ),
				'telephone'  => thornlake_business( 'phone' ),
				'email'      => thornlake_business( 'email' ),
				'image'      => get_template_directory_uri() . '/screenshot.png',
				'areaServed' => wp_list_pluck( $areas, 'post_title' ),
			)
		);

		$trail = thornlake_breadcrumbs();
		if ( ! $trail || is_404() || thornlake_yoast_active() ) {
			return;
		}

		$items = array();
		foreach ( $trail as $index => $crumb ) {
			$item = array(
				'@type'    => 'ListItem',
				'position' => $index + 1,
				'name'     => html_entity_decode( $crumb['name'], ENT_QUOTES, 'UTF-8' ),
			);
			if ( $crumb['url'] ) {
				$item['item'] = $crumb['url'];
			}
			$items[] = $item;
		}

		thornlake_json_ld(
			array(
				'@context'        => 'https://schema.org',
				'@type'           => 'BreadcrumbList',
				'itemListElement' => $items,
			)
		);
	},
	20
);
