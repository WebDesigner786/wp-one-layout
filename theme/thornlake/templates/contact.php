<?php
/**
 * Template Name: Contact with quote form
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
		'title' => wp_strip_all_tags( single_post_title( '', false ) ),
		'lede'  => has_excerpt() ? get_the_excerpt() : '',
	)
);
?>
<div class="band">
	<div class="wrap split">
		<div>
			<?php get_template_part( 'parts/quote-form' ); ?>
		</div>
		<div class="facts">
			<h2><?php esc_html_e( 'Rather talk?', 'thornlake' ); ?></h2>
			<p><a href="<?php echo esc_url( thornlake_tel_url() ); ?>"><?php echo esc_html( thornlake_business( 'phone' ) ); ?></a><br>
				<a href="<?php echo esc_url( 'mailto:' . thornlake_business( 'email' ) ); ?>"><?php echo esc_html( thornlake_business( 'email' ) ); ?></a></p>
			<div class="prose">
				<?php the_content(); ?>
			</div>
		</div>
	</div>
</div>
<?php
get_footer();
