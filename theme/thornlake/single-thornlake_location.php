<?php
/**
 * One town. Everything on it comes from the "Add a town" form.
 *
 * @package Thornlake
 */

defined( 'ABSPATH' ) || exit;

get_header();
the_post();

$thornlake_town = wp_strip_all_tags( single_post_title( '', false ) );

get_template_part(
	'parts/hero',
	null,
	array(
		'eyebrow' => __( 'Areas we serve', 'thornlake' ),
		/* translators: %s: town name. */
		'title'   => sprintf( __( 'Decks, fences and patios in %s', 'thornlake' ), $thornlake_town ),
		'lede'    => has_excerpt() ? get_the_excerpt() : '',
		'art'     => thornlake_field( 'art' ) ? thornlake_field( 'art' ) : 'town',
		'post_id' => get_the_ID(),
		'actions' => true,
	)
);

get_template_part( 'parts/location-details', null, array( 'town' => $thornlake_town ) );

get_template_part(
	'parts/grid',
	null,
	array(
		/* translators: %s: town name. */
		'title'  => sprintf( __( 'Example projects in %s', 'thornlake' ), $thornlake_town ),
		'tinted' => true,
		'query'  => array(
			'post_type'      => 'thornlake_project',
			'posts_per_page' => 3,
			'meta_key'       => '_thornlake_town', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => $thornlake_town, // phpcs:ignore WordPress.DB.SlowDBQuery
		),
	)
);

get_footer();
