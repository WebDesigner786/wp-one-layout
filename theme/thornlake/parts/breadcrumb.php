<?php
/**
 * Breadcrumb trail.
 *
 * @package Thornlake
 */

defined( 'ABSPATH' ) || exit;

$thornlake_trail = thornlake_breadcrumbs();

if ( ! $thornlake_trail ) {
	return;
}
?>
<nav class="breadcrumb" aria-label="<?php esc_attr_e( 'Breadcrumb', 'thornlake' ); ?>">
	<ol class="wrap">
		<?php foreach ( $thornlake_trail as $thornlake_index => $thornlake_crumb ) : ?>
			<li>
				<?php if ( count( $thornlake_trail ) - 1 === $thornlake_index ) : ?>
					<span aria-current="page"><?php echo esc_html( $thornlake_crumb['name'] ); ?></span>
				<?php else : ?>
					<a href="<?php echo esc_url( $thornlake_crumb['url'] ); ?>"><?php echo esc_html( $thornlake_crumb['name'] ); ?></a>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ol>
</nav>
