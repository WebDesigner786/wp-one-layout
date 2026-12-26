<?php
/**
 * Call-to-action bar, identical on every page.
 *
 * @package Thornlake
 */

defined( 'ABSPATH' ) || exit;
?>
<aside class="cta" aria-labelledby="cta-title">
	<div class="wrap cta__inner">
		<div>
			<h2 id="cta-title"><?php esc_html_e( 'Planning something outside?', 'thornlake' ); ?></h2>
			<p><?php esc_html_e( 'Tell us about your yard. We reply with questions first and a written quote second.', 'thornlake' ); ?></p>
		</div>
		<p class="cta__actions">
			<a class="button button--light" href="<?php echo esc_url( home_url( '/contact/#quote-form' ) ); ?>"><?php esc_html_e( 'Request a quote', 'thornlake' ); ?></a>
			<a class="button button--outline" href="<?php echo esc_url( thornlake_tel_url() ); ?>"><?php echo esc_html( sprintf( /* translators: %s: phone number. */ __( 'Call %s', 'thornlake' ), thornlake_business( 'phone' ) ) ); ?></a>
		</p>
	</div>
</aside>
