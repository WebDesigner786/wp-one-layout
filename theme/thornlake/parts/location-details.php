<?php
/**
 * Town facts from the form, plus the editor text.
 *
 * @package Thornlake
 */

defined( 'ABSPATH' ) || exit;

$thornlake_areas    = array_filter( array_map( 'trim', explode( ',', (string) thornlake_field( 'neighbourhoods' ) ) ) );
$thornlake_offered  = array_intersect_key( thornlake_services(), array_flip( (array) thornlake_field( 'services' ) ) );
$thornlake_ground   = thornlake_field( 'ground' );
$thornlake_visits   = thornlake_field( 'visits' );
?>
<div class="band">
	<div class="wrap split">
		<div class="prose">
			<?php if ( $thornlake_ground ) : ?>
				<h2><?php echo esc_html( sprintf( /* translators: %s: town name. */ __( 'Building in %s', 'thornlake' ), $args['town'] ) ); ?></h2>
				<p><?php echo esc_html( $thornlake_ground ); ?></p>
			<?php endif; ?>
			<?php the_content(); ?>
		</div>
		<div class="facts">
			<?php if ( $thornlake_offered ) : ?>
				<h2><?php esc_html_e( 'Available here', 'thornlake' ); ?></h2>
				<ul>
					<?php foreach ( $thornlake_offered as $thornlake_slug => $thornlake_label ) : ?>
						<li><a href="<?php echo esc_url( home_url( '/' . $thornlake_slug . '/' ) ); ?>"><?php echo esc_html( $thornlake_label ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php if ( $thornlake_areas ) : ?>
				<h2><?php esc_html_e( 'Neighbourhoods', 'thornlake' ); ?></h2>
				<p><?php echo esc_html( implode( ', ', $thornlake_areas ) ); ?></p>
			<?php endif; ?>
			<?php if ( $thornlake_visits ) : ?>
				<h2><?php esc_html_e( 'Site visits', 'thornlake' ); ?></h2>
				<p><?php echo esc_html( $thornlake_visits ); ?></p>
			<?php endif; ?>
		</div>
	</div>
</div>
