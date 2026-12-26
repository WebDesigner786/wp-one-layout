<?php
/**
 * A titled band of cards.
 *
 * Arguments: title, query (WP_Query arguments), link (URL), link_text, tinted (bool).
 *
 * @package Thornlake
 */

defined( 'ABSPATH' ) || exit;

$thornlake_grid = new WP_Query(
	array_merge(
		array(
			'post_status'         => 'publish',
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
		),
		$args['query']
	)
);

if ( ! $thornlake_grid->have_posts() ) {
	return;
}
?>
<section class="band<?php echo empty( $args['tinted'] ) ? '' : ' band--tinted'; ?>">
	<div class="wrap">
		<h2><?php echo esc_html( $args['title'] ); ?></h2>
		<ul class="cards">
			<?php
			while ( $thornlake_grid->have_posts() ) {
				$thornlake_grid->the_post();
				get_template_part( 'parts/card' );
			}
			wp_reset_postdata();
			?>
		</ul>
		<?php if ( ! empty( $args['link'] ) ) : ?>
			<p class="band__more"><a href="<?php echo esc_url( $args['link'] ); ?>"><?php echo esc_html( $args['link_text'] ); ?></a></p>
		<?php endif; ?>
	</div>
</section>
