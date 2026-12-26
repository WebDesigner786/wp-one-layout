<?php
/**
 * Page opening. This file prints the only h1 in the theme.
 *
 * Arguments: title (required), lede, eyebrow, art (illustration name), post_id (for a featured image),
 * actions (bool: show the quote and projects buttons).
 *
 * @package Thornlake
 */

defined( 'ABSPATH' ) || exit;

$thornlake_hero = wp_parse_args(
	$args,
	array(
		'title'   => '',
		'lede'    => '',
		'eyebrow' => '',
		'art'     => '',
		'post_id' => 0,
		'actions' => false,
	)
);
?>
<div class="hero<?php echo $thornlake_hero['art'] ? ' hero--picture' : ''; ?>">
	<div class="wrap hero__inner">
		<div class="hero__text">
			<?php if ( $thornlake_hero['eyebrow'] ) : ?>
				<p class="eyebrow"><?php echo esc_html( $thornlake_hero['eyebrow'] ); ?></p>
			<?php endif; ?>
			<h1><?php echo esc_html( $thornlake_hero['title'] ); ?></h1>
			<?php if ( $thornlake_hero['lede'] ) : ?>
				<p class="lede"><?php echo esc_html( $thornlake_hero['lede'] ); ?></p>
			<?php endif; ?>
			<?php if ( $thornlake_hero['actions'] ) : ?>
				<p class="hero__actions">
					<a class="button" href="<?php echo esc_url( home_url( '/contact/#quote-form' ) ); ?>"><?php esc_html_e( 'Get a written quote', 'thornlake' ); ?></a>
					<a class="button button--quiet" href="<?php echo esc_url( home_url( '/projects/' ) ); ?>"><?php esc_html_e( 'See example projects', 'thornlake' ); ?></a>
				</p>
			<?php endif; ?>
		</div>
		<?php if ( $thornlake_hero['art'] ) : ?>
			<div class="hero__picture">
				<?php thornlake_picture( $thornlake_hero['art'], $thornlake_hero['post_id'], true ); ?>
			</div>
		<?php endif; ?>
	</div>
</div>
