<?php
/** Destination feedback disclosure. @package Ghumnajaun */
defined( 'ABSPATH' ) || exit;
$feedback_id = get_the_ID();
if ( is_preview() || get_post_field( 'post_password', $feedback_id ) || 'publish' !== get_post_status( $feedback_id ) ) {
	return;
}
?>
<section id="gj-feedback" class="body trip-feedback container-xl" aria-labelledby="gj-feedback-title">
	<div class="trip-feedback-card">
		<h2 id="gj-feedback-title"><?php esc_html_e( 'Help us improve this guide', 'ghumnajaun' ); ?></h2>
		<p><?php esc_html_e( 'Found incorrect information or know something we should add? Share your local knowledge with us.', 'ghumnajaun' ); ?></p>
		<details>
			<summary class="primary"><?php esc_html_e( 'Suggest an update', 'ghumnajaun' ); ?></summary>
			<form class="contact-form trip-feedback-form" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" method="post"
				data-sending="<?php echo esc_attr__( 'Sending your suggestion…', 'ghumnajaun' ); ?>"
				data-success="<?php echo esc_attr__( 'Thank you! Your suggestion has been received.', 'ghumnajaun' ); ?>"
				data-invalid="<?php echo esc_attr__( 'Please check your feedback and try again.', 'ghumnajaun' ); ?>"
				data-limited="<?php echo esc_attr__( 'Please wait 15 minutes before trying again.', 'ghumnajaun' ); ?>"
				data-failed="<?php echo esc_attr__( 'Unable to confirm your submission. Please try again later or email hello@ghumnajaun.com.', 'ghumnajaun' ); ?>">
				<div>
					<label for="gj-feedback-topic"><?php esc_html_e( 'Feedback type', 'ghumnajaun' ); ?></label>
					<select id="gj-feedback-topic" name="topic" required>
						<?php foreach ( gj_feedback_topics() as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( __( $label, 'ghumnajaun' ) ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="trip-feedback-fields">
					<div>
						<label for="gj-feedback-name"><?php esc_html_e( 'Your name (optional)', 'ghumnajaun' ); ?></label>
						<input id="gj-feedback-name" name="name" autocomplete="name" maxlength="100">
					</div>
					<div>
						<label for="gj-feedback-email"><?php esc_html_e( 'Email (optional)', 'ghumnajaun' ); ?></label>
						<input id="gj-feedback-email" type="email" name="email" autocomplete="email" maxlength="254">
					</div>
				</div>
				<div>
					<label for="gj-feedback-body"><?php esc_html_e( 'Your suggestion', 'ghumnajaun' ); ?></label>
					<textarea id="gj-feedback-body" name="body" rows="4" maxlength="3000" required></textarea>
				</div>
				<div class="contact-honeypot" aria-hidden="true"><label for="gj-feedback-website">Website</label><input id="gj-feedback-website" name="website" tabindex="-1" autocomplete="off"></div>
				<input type="hidden" name="action" value="gj_destination_feedback">
				<input type="hidden" name="destination_id" value="<?php echo esc_attr( $feedback_id ); ?>">
				<p class="trip-feedback-note"><?php esc_html_e( 'Your feedback is private and reviewed before any guide is updated. Email is optional and only used to follow up.', 'ghumnajaun' ); ?></p>
				<button class="primary" type="submit" disabled><?php esc_html_e( 'Send suggestion', 'ghumnajaun' ); ?></button>
				<p role="status" class="contact-send-status" hidden></p>
				<noscript><p><?php esc_html_e( 'Please enable JavaScript to send this form, or', 'ghumnajaun' ); ?> <a href="mailto:hello@ghumnajaun.com">hello@ghumnajaun.com</a>.</p></noscript>
			</form>
		</details>
	</div>
</section>
