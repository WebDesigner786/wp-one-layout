<?php
/**
 * Every list: advice posts, towns, projects, categories and search.
 *
 * @package Thornlake
 */

defined( 'ABSPATH' ) || exit;

get_header();

if ( is_home() ) {
	$thornlake_title = __( 'Advice', 'thornlake' );
	$thornlake_lede  = __( 'Plain notes on planning a deck, fence or patio.', 'thornlake' );
} elseif ( is_post_type_archive( 'thornlake_location' ) ) {
	$thornlake_title = __( 'Areas we serve', 'thornlake' );
	$thornlake_lede  = __( 'Ground, drainage and access differ from town to town. Pick yours.', 'thornlake' );
} elseif ( is_post_type_archive( 'thornlake_project' ) ) {
	$thornlake_title = __( 'Example projects', 'thornlake' );
	$thornlake_lede  = __( 'Invented case studies that show how a real one would read.', 'thornlake' );
} elseif ( is_search() ) {
	/* translators: %s: search words. */
	$thornlake_title = sprintf( __( 'Results for "%s"', 'thornlake' ), get_search_query( false ) );
	$thornlake_lede  = '';
} else {
	$thornlake_title = wp_strip_all_tags( get_the_archive_title() );
	$thornlake_lede  = wp_strip_all_tags( get_the_archive_description() );
}

get_template_part(
	'parts/hero',
	null,
	array(
		'title' => $thornlake_title,
		'lede'  => $thornlake_lede,
	)
);
?>
<div class="band">
	<div class="wrap">
		<?php if ( have_posts() ) : ?>
			<h2 class="screen-reader-text"><?php esc_html_e( 'List', 'thornlake' ); ?></h2>
			<ul class="cards">
				<?php
				while ( have_posts() ) {
					the_post();
					get_template_part( 'parts/card' );
				}
				?>
			</ul>
			<?php the_posts_pagination(); ?>
		<?php else : ?>
			<p><?php esc_html_e( 'Nothing here yet.', 'thornlake' ); ?></p>
		<?php endif; ?>
	</div>
</div>
<?php
get_footer();
