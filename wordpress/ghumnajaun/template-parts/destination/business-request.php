<?php
/** A request is private and never creates a live business. @package Ghumnajaun */
defined( 'ABSPATH' ) || exit;
$id = get_the_ID();
if ( ! gj_business_section_available( $id ) ) { return; }
?>
<div class="trip-feedback-card trip-business-request" aria-labelledby="gj-business-title">
	<h3 id="gj-business-title"><?php esc_html_e( 'Feature your business', 'ghumnajaun' ); ?></h3>
	<p><?php esc_html_e( 'Own a restaurant, café, hotel or resort nearby? Let travellers discover your business on Ghumna Jaun.', 'ghumnajaun' ); ?></p>
	<details>
		<summary class="primary"><?php esc_html_e( 'Request a listing', 'ghumnajaun' ); ?></summary>
		<form class="contact-form trip-feedback-form trip-business-form" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" method="post" data-nonce-action="gj_business_nonce"
			data-sending="<?php echo esc_attr__( 'Sending your listing request…', 'ghumnajaun' ); ?>"
			data-success="<?php echo esc_attr__( 'Thank you! Your listing request has been received.', 'ghumnajaun' ); ?>"
			data-invalid="<?php echo esc_attr__( 'Please check your business details and try again.', 'ghumnajaun' ); ?>"
			data-limited="<?php echo esc_attr__( 'Please wait 15 minutes before trying again.', 'ghumnajaun' ); ?>"
			data-failed="<?php echo esc_attr__( 'Unable to confirm your submission. Please try again later or email hello@ghumnajaun.com.', 'ghumnajaun' ); ?>">
			<div class="trip-feedback-fields">
				<div><label for="gj-business-name"><?php esc_html_e( 'Business name', 'ghumnajaun' ); ?> *</label><input id="gj-business-name" name="business_name" required maxlength="150" autocomplete="organization"></div>
				<div><label for="gj-business-type"><?php esc_html_e( 'Business type', 'ghumnajaun' ); ?> *</label><select id="gj-business-type" name="business_type" required><option value=""><?php esc_html_e( 'Select business type', 'ghumnajaun' ); ?></option>
					<?php foreach ( gj_business_types() as $key => $label ) : ?><option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></div>
				<div><label for="gj-business-person"><?php esc_html_e( 'Contact person', 'ghumnajaun' ); ?> *</label><input id="gj-business-person" name="name" autocomplete="name" required maxlength="100"></div>
				<div><label for="gj-business-phone"><?php esc_html_e( 'Phone / WhatsApp', 'ghumnajaun' ); ?> *</label><input id="gj-business-phone" type="tel" name="phone" autocomplete="tel" required maxlength="40"></div>
				<div><label for="gj-business-email"><?php esc_html_e( 'Email (optional)', 'ghumnajaun' ); ?></label><input id="gj-business-email" type="email" name="email" autocomplete="email" maxlength="254"></div>
				<div><label for="gj-business-url"><?php esc_html_e( 'Website / Facebook page (optional)', 'ghumnajaun' ); ?></label><input id="gj-business-url" type="url" name="url" autocomplete="url" maxlength="500" placeholder="https://"></div>
			</div>
			<div><label for="gj-business-location"><?php esc_html_e( 'Business location', 'ghumnajaun' ); ?> *</label><input id="gj-business-location" name="location" required maxlength="250"></div>
			<div><label for="gj-business-body"><?php esc_html_e( 'Tell us about your business', 'ghumnajaun' ); ?> *</label><textarea id="gj-business-body" name="body" rows="4" required maxlength="3000"></textarea></div>
			<div class="contact-honeypot" aria-hidden="true"><label for="gj-business-website">Website</label><input id="gj-business-website" name="website" tabindex="-1" autocomplete="off"></div>
			<input type="hidden" name="action" value="gj_business_request"><input type="hidden" name="destination_id" value="<?php echo esc_attr( $id ); ?>">
			<p class="trip-feedback-note"><?php esc_html_e( 'We review each request before featuring a business. Contact details are private until public business information has been verified and approved.', 'ghumnajaun' ); ?></p>
			<button class="primary" type="submit" disabled><?php esc_html_e( 'Submit listing request', 'ghumnajaun' ); ?></button>
			<p role="status" class="contact-send-status" hidden></p>
			<noscript><p><?php esc_html_e( 'Please enable JavaScript to send this form, or', 'ghumnajaun' ); ?> <a href="mailto:hello@ghumnajaun.com">hello@ghumnajaun.com</a>.</p></noscript>
		</form>
	</details>
</div>
