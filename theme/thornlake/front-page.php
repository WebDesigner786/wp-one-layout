<?php
/**
 * Home page.
 *
 * @package Thornlake
 */

defined( 'ABSPATH' ) || exit;

// A site that has not chosen a static home page yet gets the ordinary list of posts.
if ( is_home() ) {
	require get_template_directory() . '/index.php';
	return;
}

get_header();
the_post();

get_template_part(
	'parts/hero',
	null,
	array(
		'eyebrow' => __( 'Outdoor contractor (demo)', 'thornlake' ),
		'title'   => get_the_title(),
		'lede'    => get_the_excerpt(),
		'art'     => thornlake_field( 'art' ) ? thornlake_field( 'art' ) : 'yard',
		'post_id' => get_the_ID(),
		'actions' => true,
	)
);

$thornlake_service_ids = array();
foreach ( array_keys( thornlake_services() ) as $thornlake_slug ) {
	$thornlake_page = get_page_by_path( $thornlake_slug );
	if ( $thornlake_page ) {
		$thornlake_service_ids[] = $thornlake_page->ID;
	}
}

if ( $thornlake_service_ids ) {
	get_template_part(
		'parts/grid',
		null,
		array(
			'title' => __( 'What we build', 'thornlake' ),
			'query' => array(
				'post_type' => 'page',
				'post__in'  => $thornlake_service_ids,
				'orderby'   => 'post__in',
			),
		)
	);
}
?>
<div class="band band--tinted">
	<div class="wrap prose">
		<?php the_content(); ?>
	</div>
</div>
<?php
get_template_part(
	'parts/grid',
	null,
	array(
		'title'     => __( 'Example projects', 'thornlake' ),
		'query'     => array(
			'post_type'      => 'thornlake_project',
			'posts_per_page' => 3,
		),
		'link'      => home_url( '/projects/' ),
		'link_text' => __( 'All projects', 'thornlake' ),
	)
);

$thornlake_towns = get_posts(
	array(
		'post_type'      => 'thornlake_location',
		'posts_per_page' => 48,
		'orderby'        => 'title',
		'order'          => 'ASC',
	)
);
?>
<?php if ( $thornlake_towns ) : ?>
	<section class="band band--tinted">
		<div class="wrap">
			<h2><?php esc_html_e( 'Towns we serve', 'thornlake' ); ?></h2>
			<ul class="chips">
				<?php foreach ( $thornlake_towns as $thornlake_town ) : ?>
					<li><a href="<?php echo esc_url( get_permalink( $thornlake_town ) ); ?>"><?php echo esc_html( wp_strip_all_tags( $thornlake_town->post_title ) ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>
<?php endif; ?>
<?php
get_footer();
