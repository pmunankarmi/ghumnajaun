<?php
/**
 * Private editorial suggestions attached to the viewed destination.
 *
 * @package Ghumnajaun
 */
defined( 'ABSPATH' ) || exit;

function gj_feedback_topics() {
	return array(
		'incorrect' => 'Incorrect information',
		'missing' => 'Missing information',
		'activity' => 'New attraction or activity',
		'other' => 'Other feedback',
	);
}

add_action( 'wp_enqueue_scripts', function () {
	if ( is_singular( 'destination' ) ) {
		wp_enqueue_script( 'gj-destination-feedback', get_template_directory_uri() . '/assets/destination-feedback.js', array(), hash_file( 'sha256', get_template_directory() . '/assets/destination-feedback.js' ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}
} );

// Fresh nonce at submission time so cached guide HTML never expires the form.
add_action( 'wp_ajax_gj_feedback_nonce', 'gj_feedback_nonce' );
add_action( 'wp_ajax_nopriv_gj_feedback_nonce', 'gj_feedback_nonce' );
function gj_feedback_nonce() {
	nocache_headers();
	wp_send_json_success( array( 'nonce' => wp_create_nonce( 'gj_destination_feedback' ) ) );
}

add_action( 'wp_ajax_gj_destination_feedback', 'gj_send_destination_feedback' );
add_action( 'wp_ajax_nopriv_gj_destination_feedback', 'gj_send_destination_feedback' );
function gj_send_destination_feedback() {
	if ( ! check_ajax_referer( 'gj_destination_feedback', 'gj_nonce', false ) ) {
		wp_send_json_error( array( 'code' => 'invalid' ), 403 );
	}
	foreach ( array( 'destination_id', 'topic', 'name', 'email', 'body', 'website' ) as $key ) {
		if ( isset( $_POST[$key] ) && ! is_string( $_POST[$key] ) ) {
			wp_send_json_error( array( 'code' => 'invalid' ), 422 );
		}
	}
	$id = absint( $_POST['destination_id'] ?? 0 );
	$post = get_post( $id );
	$topic = sanitize_key( wp_unslash( $_POST['topic'] ?? '' ) );
	$name = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
	$raw_email = trim( wp_unslash( $_POST['email'] ?? '' ) );
	$email = sanitize_email( $raw_email );
	$body = sanitize_textarea_field( wp_unslash( $_POST['body'] ?? '' ) );
	$topics = gj_feedback_topics();
	if ( ! $post || 'destination' !== $post->post_type || 'publish' !== $post->post_status || ! empty( $post->post_password )
		|| ! isset( $topics[$topic] ) || ! empty( $_POST['website'] ) || ! $body || mb_strlen( $body ) > 3000
		|| mb_strlen( $name ) > 100 || strlen( $raw_email ) > 254 || ( '' !== $raw_email && ! is_email( $raw_email ) ) ) {
		wp_send_json_error( array( 'code' => 'invalid' ), 422 );
	}

	// Same short, salted IP rate limit as the contact form (no raw IP stored).
	$key = 'gj_contact_' . hash_hmac( 'sha256', $_SERVER['REMOTE_ADDR'] ?? '', wp_salt() );
	$count = (int) get_transient( $key );
	if ( $count >= 5 ) {
		wp_send_json_error( array( 'code' => 'limited' ), 429 );
	}
	set_transient( $key, $count + 1, 15 * MINUTE_IN_SECONDS );

	$title = wp_strip_all_tags( get_the_title( $post ) );
	$url = get_permalink( $post );
	$language = function_exists( 'pll_get_post_language' ) ? pll_get_post_language( $id, 'slug' ) : '';
	$subject = 'Destination feedback: ' . $topics[$topic];
	$name = $name ?: 'Anonymous';
	$submission = gj_save_contact_submission( $name, $email, $subject, $body, array(
		'_gj_feedback_destination' => $id,
		'_gj_feedback_topic' => $topic,
		'_gj_feedback_title' => $title,
		'_gj_feedback_url' => $url,
		'_gj_feedback_language' => $language,
		'_gj_feedback_review' => 'new',
	) );
	if ( is_wp_error( $submission ) || ! $submission ) {
		wp_send_json_error( array( 'code' => 'failed' ), 503 );
	}
	$admin_link = admin_url( 'post.php?post=' . $submission . '&action=edit' );
	gj_deliver_contact_submission( $submission, $name, $email, $subject, $title . "\n" . $url . "\n\n" . $body . "\n\nReview submission: " . $admin_link );
	wp_send_json_success();
}

add_action( 'admin_post_gj_feedback_review', function () {
	$id = isset( $_GET['id'] ) && is_scalar( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
	$state = isset( $_GET['state'] ) && is_string( $_GET['state'] ) ? sanitize_key( $_GET['state'] ) : '';
	if ( ! current_user_can( 'manage_options' ) || 'gj_submission' !== get_post_type( $id )
		|| ! get_post_meta( $id, '_gj_feedback_destination', true ) || ! in_array( $state, array( 'reviewed', 'resolved' ), true ) ) {
		wp_die( 'Forbidden', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'gj_feedback_review_' . $id . '_' . $state );
	update_post_meta( $id, '_gj_feedback_review', $state );
	wp_safe_redirect( get_edit_post_link( $id, 'raw' ) ?: admin_url() );
	exit;
} );
