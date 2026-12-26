<?php
/**
 * Blog post.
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
		'eyebrow' => __( 'Advice', 'thornlake' ) . ' · ' . get_the_date(),
		'title'   => wp_strip_all_tags( single_post_title( '', false ) ),
		'lede'    => has_excerpt() ? get_the_excerpt() : '',
		'art'     => thornlake_field( 'art' ),
		'post_id' => get_the_ID(),
	)
);
?>
<article class="band">
	<div class="wrap prose">
		<?php
		the_content();
		wp_link_pages();
		?>
	</div>
</article>
<?php
get_footer();
