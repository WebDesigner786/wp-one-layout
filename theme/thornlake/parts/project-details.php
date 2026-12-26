<?php
/**
 * Case study body: problem, what was built, and the facts.
 *
 * @package Thornlake
 */

defined( 'ABSPATH' ) || exit;

$thornlake_services = thornlake_services();
$thornlake_service  = thornlake_field( 'service' );
$thornlake_facts    = array_filter(
	array(
		__( 'Town', 'thornlake' )      => thornlake_field( 'town' ),
		__( 'Service', 'thornlake' )   => isset( $thornlake_services[ $thornlake_service ] ) ? $thornlake_services[ $thornlake_service ] : '',
		__( 'Materials', 'thornlake' ) => thornlake_field( 'materials' ),
	)
);
?>
<div class="band">
	<div class="wrap split">
		<div class="prose">
			<?php if ( thornlake_field( 'brief' ) ) : ?>
				<h2><?php esc_html_e( 'The problem', 'thornlake' ); ?></h2>
				<p><?php echo esc_html( thornlake_field( 'brief' ) ); ?></p>
			<?php endif; ?>
			<?php if ( thornlake_field( 'built' ) ) : ?>
				<h2><?php esc_html_e( 'What we built', 'thornlake' ); ?></h2>
				<p><?php echo esc_html( thornlake_field( 'built' ) ); ?></p>
			<?php endif; ?>
			<?php the_content(); ?>
		</div>
		<?php if ( $thornlake_facts ) : ?>
			<dl class="facts">
				<?php foreach ( $thornlake_facts as $thornlake_term => $thornlake_value ) : ?>
					<dt><?php echo esc_html( $thornlake_term ); ?></dt>
					<dd><?php echo esc_html( $thornlake_value ); ?></dd>
				<?php endforeach; ?>
			</dl>
		<?php endif; ?>
	</div>
</div>
