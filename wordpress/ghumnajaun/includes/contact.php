<?php

/**
 * Render, validate and process the contact form.
 *
 * @package Ghumnajaun
 */

defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/contact-submissions.php';
add_action( 'wp_ajax_gj_contact', 'gj_send_contact' );
add_action( 'wp_ajax_nopriv_gj_contact', 'gj_send_contact' );
function gj_send_contact() {
	if ( ! check_ajax_referer( 'gj_contact', 'gj_nonce', false ) ) {
		wp_send_json_error( array( 'message' => 'Please reload the page and try again.' ), 403 );
	}

	foreach ( array( 'name', 'email', 'subject', 'body', 'website' ) as $key ) {
		if ( isset( $_POST[$key] ) && ! is_string( $_POST[$key] ) ) {
			wp_send_json_error( array( 'message' => 'Invalid form fields.' ), 422 );
		}
	}

	$name = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
	$email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
	$subject = sanitize_text_field( wp_unslash( $_POST['subject'] ?? '' ) );
	$body = sanitize_textarea_field( wp_unslash( $_POST['body'] ?? '' ) );

	if ( ! empty( $_POST['website'] ) || ! $name || mb_strlen( $name ) > 100 || ! is_email( $email ) || ! $body || mb_strlen( $body ) > 3000 || ! in_array( $subject, array( 'Suggest a place', 'Update a guide', 'Listings and collaborations', 'General enquiry' ), true ) ) {
		wp_send_json_error( array( 'message' => 'Please check your name, email, topic and message.' ), 422 );
	}

	$key = 'gj_contact_' . hash_hmac( 'sha256', $_SERVER['REMOTE_ADDR'] ?? '', wp_salt() );
	$count = (int) get_transient( $key );

	if ( $count >= 5 ) {
		wp_send_json_error( array( 'message' => 'Please wait 15 minutes before trying again.' ), 429 );
	}

	set_transient( $key, $count + 1, 15 * MINUTE_IN_SECONDS );
	$submission_id = gj_save_contact_submission( $name, $email, $subject, $body );

	if ( is_wp_error( $submission_id ) ) {
		wp_send_json_error( array( 'message' => 'Unable to save your message. Please try again.' ), 503 );
	}

	gj_deliver_contact_submission( $submission_id, $name, $email, $subject, $body );
	wp_send_json_success( array( 'message' => 'Your message has been received. Thank you.' ) );
}

function gj_deliver_contact_submission( $submission_id, $name, $email, $subject, $body ) {
	// Use a domain sender and keep bounces at the existing monitored mailbox.
	// The host's MailChannels relay and domain DKIM remain responsible for delivery.
	$sender = 'noreply@ghumnajaun.com';
	$return_path = 'hello@ghumnajaun.com';
	$mailer_state = null;
	$configure_sender = static function ( $mailer ) use ( $sender, $return_path, &$mailer_state ) {
		$mailer_state = array( 'mailer' => $mailer, 'sender' => $mailer->Sender );
		$mailer->setFrom( $sender, 'Ghumna Jaun', false );
		$mailer->Sender = $return_path;
	};
	add_action( 'phpmailer_init', $configure_sender, PHP_INT_MAX );
	try {
		$sent = wp_mail(
			( ( function_exists( 'get_field' ) ? get_field( 'contact_recipient', 'option' ) : '' ) ?: get_option( 'admin_email' ) ),
			'Ghumna Jaun: ' . $subject,
			$name . "\n" . $email . "\n\n" . $body,
			array_merge( array( 'From: Ghumna Jaun <' . $sender . '>' ), $email ? array( 'Reply-To: ' . $email ) : array() )
		);
	} catch ( \Throwable $error ) {
		// The private submission is already saved; a mail transport failure must not
		// cause the visitor to retry and create a duplicate.
		$sent = false;
	} finally {
		remove_action( 'phpmailer_init', $configure_sender, PHP_INT_MAX );

		// WordPress reuses PHPMailer: do not leak the contact envelope into other mail.
		if ( $mailer_state ) {
			$mailer_state['mailer']->Sender = $mailer_state['sender'];
		}
	}

	update_post_meta( $submission_id, '_gj_mail_status', $sent ? 'sent' : 'failed' );
	return $sent;
}
