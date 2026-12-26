<?php
/**
 * Ordinary page. Also the base for the service template.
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
		'title'   => wp_strip_all_tags( single_post_title( '', false ) ),
		'lede'    => has_excerpt() ? get_the_excerpt() : '',
		'art'     => thornlake_field( 'art' ),
		'post_id' => get_the_ID(),
	)
);
?>
<div class="band">
	<div class="wrap prose">
		<?php the_content(); ?>
	</div>
</div>
<?php
get_footer();
