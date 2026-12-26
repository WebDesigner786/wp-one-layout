<?php
/**
 * Master layout, bottom half: call-to-action bar and footer.
 *
 * @package Thornlake
 */

defined( 'ABSPATH' ) || exit;
?>
</main>

<?php get_template_part( 'parts/cta' ); ?>

<footer class="site-footer">
	<div class="wrap site-footer__grid">
		<div>
			<p class="site-footer__name"><?php echo esc_html( thornlake_business( 'name' ) ); ?></p>
			<p><?php esc_html_e( 'Decks, fences and patios, planned properly and built to drain.', 'thornlake' ); ?></p>
		</div>
		<div>
			<p class="site-footer__title"><?php esc_html_e( 'Get in touch', 'thornlake' ); ?></p>
			<ul>
				<li><a href="<?php echo esc_url( thornlake_tel_url() ); ?>"><?php echo esc_html( thornlake_business( 'phone' ) ); ?></a></li>
				<li><a href="<?php echo esc_url( 'mailto:' . thornlake_business( 'email' ) ); ?>"><?php echo esc_html( thornlake_business( 'email' ) ); ?></a></li>
			</ul>
		</div>
		<div>
			<p class="site-footer__title"><?php esc_html_e( 'Where we work', 'thornlake' ); ?></p>
			<p><?php echo esc_html( thornlake_business( 'area' ) ); ?></p>
		</div>
		<p class="site-footer__demo"><?php esc_html_e( 'Demo website: Thornlake Outdoor Works is an invented business, and its towns, projects and contact details are examples only.', 'thornlake' ); ?></p>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
