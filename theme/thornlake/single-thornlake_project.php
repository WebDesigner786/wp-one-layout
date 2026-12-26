<?php
/**
 * One project case study.
 *
 * @package Thornlake
 */

defined( 'ABSPATH' ) || exit;

get_header();
the_post();

get_template_part(
	'parts/hero',
	null,
	array(
		'eyebrow' => __( 'Example case study', 'thornlake' ),
		'title'   => wp_strip_all_tags( single_post_title( '', false ) ),
		'lede'    => has_excerpt() ? get_the_excerpt() : '',
		'art'     => thornlake_field( 'art' ) ? thornlake_field( 'art' ) : 'yard',
		'post_id' => get_the_ID(),
	)
);

get_template_part( 'parts/project-details' );

get_footer();
