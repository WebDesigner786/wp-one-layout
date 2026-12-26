<?php
/**
 * Page not found.
 *
 * @package Thornlake
 */

defined( 'ABSPATH' ) || exit;

get_header();

get_template_part(
	'parts/hero',
	null,
	array(
		'eyebrow' => __( 'Error 404', 'thornlake' ),
		'title'   => __( 'We could not find that page', 'thornlake' ),
		'lede'    => __( 'It may have moved. These are the places most people are looking for.', 'thornlake' ),
	)
);
?>
<div class="band">
	<div class="wrap">
		<ul class="chips">
			<?php foreach ( thornlake_nav_items() as $thornlake_item ) : ?>
				<li><a href="<?php echo esc_url( home_url( $thornlake_item['path'] ) ); ?>"><?php echo esc_html( $thornlake_item['label'] ); ?></a></li>
			<?php endforeach; ?>
		</ul>
	</div>
</div>
<?php
get_footer();
