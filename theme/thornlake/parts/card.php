<?php
/**
 * One card for the current post in the loop: services, towns, projects and articles share it.
 *
 * @package Thornlake
 */

defined( 'ABSPATH' ) || exit;

$thornlake_art = thornlake_field( 'art' );
?>
<li class="card">
	<div class="card__picture">
		<?php thornlake_picture( $thornlake_art, get_the_ID() ); ?>
	</div>
	<div class="card__body">
		<?php if ( 'thornlake_project' === get_post_type() && thornlake_field( 'town' ) ) : ?>
			<p class="eyebrow"><?php echo esc_html( thornlake_field( 'town' ) ); ?></p>
		<?php endif; ?>
		<h3 class="card__title"><a href="<?php the_permalink(); ?>"><?php echo esc_html( wp_strip_all_tags( get_the_title() ) ); ?></a></h3>
		<p><?php echo esc_html( wp_trim_words( get_the_excerpt(), 24 ) ); ?></p>
	</div>
</li>
