<?php
/**
 * Template Name: Service page
 *
 * @package Thornlake
 */

defined( 'ABSPATH' ) || exit;

get_header();
the_post();

$thornlake_service = get_post_field( 'post_name', get_the_ID() );

get_template_part(
	'parts/hero',
	null,
	array(
		'eyebrow' => __( 'Service', 'thornlake' ),
		'title'   => wp_strip_all_tags( single_post_title( '', false ) ),
		'lede'    => has_excerpt() ? get_the_excerpt() : '',
		'art'     => thornlake_field( 'art' ) ? thornlake_field( 'art' ) : 'yard',
		'post_id' => get_the_ID(),
		'actions' => true,
	)
);
?>
<div class="band">
	<div class="wrap prose">
		<?php the_content(); ?>
	</div>
</div>
<?php
get_template_part(
	'parts/grid',
	null,
	array(
		'title'  => __( 'Related example projects', 'thornlake' ),
		'tinted' => true,
		'query'  => array(
			'post_type'      => 'thornlake_project',
			'posts_per_page' => 3,
			'meta_key'       => '_thornlake_service', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => $thornlake_service, // phpcs:ignore WordPress.DB.SlowDBQuery
		),
	)
);

get_footer();
