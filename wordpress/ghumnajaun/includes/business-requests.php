<?php
/** Private business listing requests, followed by explicit admin review and publishing. @package Ghumnajaun */
defined( 'ABSPATH' ) || exit;

add_action( 'wp_ajax_gj_business_nonce', 'gj_business_nonce' );
add_action( 'wp_ajax_nopriv_gj_business_nonce', 'gj_business_nonce' );
function gj_business_nonce() {
	nocache_headers();
	wp_send_json_success( array( 'nonce' => wp_create_nonce( 'gj_business_request' ) ) );
}
add_action( 'wp_ajax_gj_business_request', 'gj_send_business_request' );
add_action( 'wp_ajax_nopriv_gj_business_request', 'gj_send_business_request' );
function gj_send_business_request() {
	if ( ! check_ajax_referer( 'gj_business_request', 'gj_nonce', false ) ) { wp_send_json_error( array( 'code' => 'invalid' ), 403 ); }
	foreach ( array( 'destination_id', 'business_name', 'business_type', 'name', 'phone', 'email', 'url', 'location', 'body', 'website' ) as $key ) {
		if ( isset( $_POST[$key] ) && ! is_string( $_POST[$key] ) ) { wp_send_json_error( array( 'code' => 'invalid' ), 422 ); }
	}
	$id = absint( $_POST['destination_id'] ?? 0 );
	$post = get_post( $id );
	$business = sanitize_text_field( wp_unslash( $_POST['business_name'] ?? '' ) );
	$type = sanitize_key( wp_unslash( $_POST['business_type'] ?? '' ) );
	$name = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
	$phone = sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) );
	$raw_email = trim( wp_unslash( $_POST['email'] ?? '' ) );
	$email = sanitize_email( $raw_email );
	$raw_url = trim( wp_unslash( $_POST['url'] ?? '' ) );
	$url = gj_business_http_url( $raw_url );
	$location = sanitize_text_field( wp_unslash( $_POST['location'] ?? '' ) );
	$body = sanitize_textarea_field( wp_unslash( $_POST['body'] ?? '' ) );
	$types = gj_business_types();
	if ( ! $post || 'destination' !== $post->post_type || 'publish' !== $post->post_status || ! empty( $post->post_password )
		|| ! isset( $types[$type] ) || ! $business || mb_strlen( $business ) > 150 || ! $name || mb_strlen( $name ) > 100
		|| ! gj_business_phone( $phone ) || strlen( $phone ) > 40 || ! $location || mb_strlen( $location ) > 250
		|| ! $body || mb_strlen( $body ) > 3000 || ! empty( $_POST['website'] )
		|| strlen( $raw_email ) > 254 || ( '' !== $raw_email && ! is_email( $raw_email ) )
		|| strlen( $raw_url ) > 500 || ( '' !== $raw_url && ! $url ) ) {
		wp_send_json_error( array( 'code' => 'invalid' ), 422 );
	}
	$key = 'gj_contact_' . hash_hmac( 'sha256', $_SERVER['REMOTE_ADDR'] ?? '', wp_salt() );
	$count = (int) get_transient( $key );
	if ( $count >= 5 ) { wp_send_json_error( array( 'code' => 'limited' ), 429 ); }
	set_transient( $key, $count + 1, 15 * MINUTE_IN_SECONDS );
	$title = wp_strip_all_tags( get_the_title( $post ) );
	$destination_url = get_permalink( $post );
	$subject = 'Business listing request';
	$message = "Business: $business\nType: " . $types[$type] . "\nPhone / WhatsApp: $phone\nLocation: $location\nWebsite: $url\nDestination: $title\n$destination_url\n\n$body";
	$submission = gj_save_contact_submission( $name, $email, $subject, $message, array(
		'_gj_business_request_destination' => $id, '_gj_business_request_title' => $title, '_gj_business_request_url' => $destination_url,
		'_gj_business_request_name' => $business, '_gj_business_request_type' => $type, '_gj_business_request_phone' => $phone,
		'_gj_business_request_website' => $url, '_gj_business_request_location' => $location, '_gj_business_request_description' => $body,
	) );
	if ( is_wp_error( $submission ) || ! $submission ) { wp_send_json_error( array( 'code' => 'failed' ), 503 ); }
	gj_deliver_contact_submission( $submission, $name, $email, $subject, $message . "\n\nReview submission: " . admin_url( 'post.php?post=' . $submission . '&action=edit' ) );
	wp_send_json_success();
}

function gj_business_request_status( $submission ) {
	$id = absint( get_post_meta( $submission, '_gj_business_request_listing', true ) );
	if ( $id && 'gj_business' === get_post_type( $id ) ) {
		return 'publish' === get_post_status( $id ) ? 'Published' : ( 'trash' === get_post_status( $id ) ? 'Trashed' : 'Draft / review' );
	}
	return 'New';
}

/** Only an administrator can create a draft. Private contact person/email are never copied. */
function gj_business_create_draft( $submission ) {
	if ( ! current_user_can( 'manage_options' ) || 'gj_submission' !== get_post_type( $submission ) || 'private' !== get_post_status( $submission ) || ! function_exists( 'update_field' ) ) {
		return new WP_Error( 'forbidden', 'Business request is unavailable.' );
	}
	$destination = absint( get_post_meta( $submission, '_gj_business_request_destination', true ) );
	if ( ! $destination || 'destination' !== get_post_type( $destination ) ) { return new WP_Error( 'invalid', 'Destination unavailable.' ); }
	$existing = absint( get_post_meta( $submission, '_gj_business_request_listing', true ) );
	if ( $existing && 'gj_business' === get_post_type( $existing ) ) { return $existing; }
	$id = wp_insert_post( wp_slash( array( 'post_type' => 'gj_business', 'post_status' => 'draft', 'post_title' => get_post_meta( $submission, '_gj_business_request_name', true ) ) ), true );
	if ( is_wp_error( $id ) || ! $id ) { return $id ?: new WP_Error( 'failed', 'Draft could not be created.' ); }
	$values = array(
		'business_type' => get_post_meta( $submission, '_gj_business_request_type', true ),
		'business_destinations' => array( (string) $destination ),
		'business_description' => get_post_meta( $submission, '_gj_business_request_description', true ),
		'business_location' => get_post_meta( $submission, '_gj_business_request_location', true ),
		'business_website' => get_post_meta( $submission, '_gj_business_request_website', true ),
		'business_featured' => 0,
	);
	foreach ( $values as $field => $value ) { update_field( 'field_gj_' . $field, $value, $id ); }
	// Verification is required before public phone/WhatsApp, maps URL and photo are added.
	update_post_meta( $submission, '_gj_business_request_listing', $id );
	return $id;
}
add_action( 'admin_post_gj_business_from_request', function () {
	$id = isset( $_GET['id'] ) && is_string( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Forbidden', '', array( 'response' => 403 ) ); }
	check_admin_referer( 'gj_business_from_request_' . $id );
	$business = gj_business_create_draft( $id );
	if ( is_wp_error( $business ) ) { wp_die( esc_html( $business->get_error_message() ) ); }
	wp_safe_redirect( get_edit_post_link( $business, 'raw' ) ?: admin_url( 'edit.php?post_type=gj_business' ) );
	exit;
} );

function gj_business_request_admin_details( $id ) {
	if ( ! current_user_can( 'manage_options' ) || ! get_post_meta( $id, '_gj_business_request_destination', true ) ) { return; }
	echo '<p><strong>Destination:</strong> <a href="' . esc_url( get_post_meta( $id, '_gj_business_request_url', true ) ) . '">' . esc_html( get_post_meta( $id, '_gj_business_request_title', true ) ) . '</a></p>';
	echo '<p><strong>Listing status:</strong> ' . esc_html( gj_business_request_status( $id ) ) . '</p>';
	$business = absint( get_post_meta( $id, '_gj_business_request_listing', true ) );
	if ( $business && 'gj_business' === get_post_type( $business ) ) {
		echo '<p><a class="button" href="' . esc_url( get_edit_post_link( $business ) ) . '">View business listing</a></p>';
	} else {
		$url = wp_nonce_url( admin_url( 'admin-post.php?action=gj_business_from_request&id=' . $id ), 'gj_business_from_request_' . $id );
		echo '<p><a class="button button-primary" href="' . esc_url( $url ) . '">Create business draft</a></p><p>Verify business information, public contact details and images before publishing.</p>';
	}
}
