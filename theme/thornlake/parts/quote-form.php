<?php
/**
 * The quote form, its error summary and its thank-you message.
 *
 * @package Thornlake
 */

defined( 'ABSPATH' ) || exit;

$thornlake_state  = thornlake_form_state();
$thornlake_errors = $thornlake_state['errors'];

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only chooses which message to show.
if ( isset( $_GET['sent'] ) && ! $thornlake_errors ) : ?>
	<div class="notice notice--ok" id="quote-form" role="status">
		<h2><?php esc_html_e( 'Thank you, your request is in.', 'thornlake' ); ?></h2>
		<p><?php esc_html_e( 'We will reply by email with a few questions about your yard.', 'thornlake' ); ?></p>
	</div>
	<?php
	return;
endif;

$thornlake_services = thornlake_services();
$thornlake_inputs   = array(
	'name'    => array( __( 'Your name', 'thornlake' ), 'text', 'name', true ),
	'email'   => array( __( 'Email', 'thornlake' ), 'email', 'email', true ),
	'phone'   => array( __( 'Phone (optional)', 'thornlake' ), 'tel', 'tel', false ),
	'town'    => array( __( 'Town (optional)', 'thornlake' ), 'text', 'address-level2', false ),
	'service' => array( __( 'What would you like built?', 'thornlake' ), 'select', '', true ),
	'message' => array( __( 'Tell us about the job', 'thornlake' ), 'textarea', '', true ),
);
?>
<form class="form" id="quote-form" method="post" action="<?php echo esc_url( get_permalink() . '#quote-form' ); ?>">
	<h2><?php esc_html_e( 'Request a written quote', 'thornlake' ); ?></h2>

	<?php if ( $thornlake_errors ) : ?>
		<div class="notice notice--error" role="alert" tabindex="-1">
			<p><strong><?php esc_html_e( 'Your request was not sent yet.', 'thornlake' ); ?></strong></p>
			<ul>
				<?php foreach ( $thornlake_errors as $thornlake_key => $thornlake_message ) : ?>
					<li>
						<?php if ( 'form' === $thornlake_key ) : ?>
							<?php echo esc_html( $thornlake_message ); ?>
						<?php else : ?>
							<a href="#<?php echo esc_attr( 'tl-' . $thornlake_key ); ?>"><?php echo esc_html( $thornlake_message ); ?></a>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>

	<?php foreach ( $thornlake_inputs as $thornlake_key => list( $thornlake_label, $thornlake_type, $thornlake_auto, $thornlake_required ) ) : ?>
		<?php
		$thornlake_id    = 'tl-' . $thornlake_key;
		$thornlake_value = isset( $thornlake_state['values'][ $thornlake_key ] ) ? $thornlake_state['values'][ $thornlake_key ] : '';
		$thornlake_error = isset( $thornlake_errors[ $thornlake_key ] ) ? $thornlake_errors[ $thornlake_key ] : '';
		$thornlake_attrs = ' id="' . esc_attr( $thornlake_id ) . '" name="' . esc_attr( 'tl_' . $thornlake_key ) . '"'
			. ( $thornlake_auto ? ' autocomplete="' . esc_attr( $thornlake_auto ) . '"' : '' )
			. ( $thornlake_required ? ' required' : '' )
			. ( $thornlake_error ? ' aria-invalid="true" aria-describedby="' . esc_attr( $thornlake_id . '-error' ) . '"' : '' );
		?>
		<p class="field field--<?php echo esc_attr( $thornlake_key ); ?>">
			<label for="<?php echo esc_attr( $thornlake_id ); ?>"><?php echo esc_html( $thornlake_label ); ?></label>
			<?php if ( $thornlake_error ) : ?>
				<span class="field__error" id="<?php echo esc_attr( $thornlake_id . '-error' ); ?>"><?php echo esc_html( $thornlake_error ); ?></span>
			<?php endif; ?>
			<?php if ( 'select' === $thornlake_type ) : ?>
				<select<?php echo $thornlake_attrs; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?>>
					<option value=""><?php esc_html_e( 'Choose one', 'thornlake' ); ?></option>
					<?php foreach ( $thornlake_services as $thornlake_slug => $thornlake_service ) : ?>
						<option value="<?php echo esc_attr( $thornlake_slug ); ?>"<?php selected( $thornlake_value, $thornlake_slug ); ?>><?php echo esc_html( $thornlake_service ); ?></option>
					<?php endforeach; ?>
				</select>
			<?php elseif ( 'textarea' === $thornlake_type ) : ?>
				<textarea rows="5" minlength="10" maxlength="2000"<?php echo $thornlake_attrs; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?>><?php echo esc_textarea( $thornlake_value ); ?></textarea>
			<?php else : ?>
				<input type="<?php echo esc_attr( $thornlake_type ); ?>" value="<?php echo esc_attr( $thornlake_value ); ?>"<?php echo $thornlake_attrs; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?>>
			<?php endif; ?>
		</p>
	<?php endforeach; ?>

	<p class="trap" aria-hidden="true">
		<label for="tl-website">Leave this empty</label>
		<input type="text" id="tl-website" name="tl_website" tabindex="-1" autocomplete="off">
	</p>

	<?php wp_nonce_field( 'thornlake_quote', 'tl_nonce' ); ?>
	<p class="form__send">
		<button class="button" type="submit" name="thornlake_quote" value="1"><?php esc_html_e( 'Send request', 'thornlake' ); ?></button>
	</p>
	<p class="form__privacy"><?php esc_html_e( 'We use these details only to answer your request.', 'thornlake' ); ?></p>
</form>
