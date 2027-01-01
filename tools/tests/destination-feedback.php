<?php
/** Exercise validation, private storage, source attribution, and abuse controls. */
define( 'ABSPATH', __DIR__ );
define( 'MINUTE_IN_SECONDS', 60 );
$posts = array(
	10 => (object) array( 'ID' => 10, 'post_type' => 'destination', 'post_status' => 'publish', 'post_password' => '' ),
	11 => (object) array( 'ID' => 11, 'post_type' => 'post', 'post_status' => 'publish', 'post_password' => '' ),
	12 => (object) array( 'ID' => 12, 'post_type' => 'destination', 'post_status' => 'draft', 'post_password' => '' ),
);
$records = $emails = $transients = array();
$nonce = true;
$mail_result = false;
function add_action( ...$args ) {}
function add_filter( ...$args ) {}
function check_ajax_referer( ...$args ) { return $GLOBALS['nonce']; }
function absint( $value ) { return abs( (int) $value ); }
function get_post( $id ) { return $GLOBALS['posts'][$id] ?? null; }
function wp_unslash( $value ) { return $value; }
function sanitize_key( $value ) { return preg_replace( '/[^a-z0-9_]/', '', strtolower( $value ) ); }
function sanitize_text_field( $value ) { return trim( strip_tags( $value ) ); }
function sanitize_textarea_field( $value ) { return trim( strip_tags( $value ) ); }
function sanitize_email( $value ) { return filter_var( $value, FILTER_VALIDATE_EMAIL ) ?: ''; }
function is_email( $value ) { return filter_var( $value, FILTER_VALIDATE_EMAIL ); }
function wp_salt() { return 'test-salt'; }
function get_transient( $key ) { return $GLOBALS['transients'][$key] ?? false; }
function set_transient( $key, $value, $ttl ) { $GLOBALS['transients'][$key] = $value; }
function get_the_title( $post ) { return 'Local destination'; }
function wp_strip_all_tags( $value ) { return strip_tags( $value ); }
function get_permalink( $post ) { return 'https://example.test/ne/destination/10'; }
function pll_get_post_language( $id, $field ) { return 'ne'; }
function wp_slash( $value ) { return $value; }
function wp_insert_post( $value, $error ) { $GLOBALS['records'][] = $value; return 99; }
function is_wp_error( $value ) { return false; }
function remove_action( ...$args ) {}
function admin_url( $path ) { return 'https://example.test/wp-admin/' . $path; }
function get_field( ...$args ) { return 'editor@example.test'; }
function get_option( $key ) { return 'admin@example.test'; }
function wp_mail( ...$args ) {
	$GLOBALS['emails'][] = $args;
	if ( $GLOBALS['mail_result'] === 'exception' ) throw new RuntimeException( 'Mail transport failed' );
	return $GLOBALS['mail_result'];
}
function update_post_meta( $id, $key, $value ) { $GLOBALS['records'][count( $GLOBALS['records'] ) - 1]['meta_input'][$key] = $value; }
function get_post_meta( $id, $key, $single ) { return $GLOBALS['records'][count( $GLOBALS['records'] ) - 1]['meta_input'][$key] ?? ''; }
class Result extends Exception { public function __construct( public $success, public $data, public $status ) {} }
function wp_send_json_error( $data, $status ) { throw new Result( false, $data, $status ); }
function wp_send_json_success( $data = null ) { throw new Result( true, $data, 200 ); }
function check( $condition, $label ) { if ( ! $condition ) throw new RuntimeException( $label ); echo "PASS $label\n"; }
require dirname( __DIR__, 2 ) . '/wordpress/ghumnajaun/includes/contact.php';
require dirname( __DIR__, 2 ) . '/wordpress/ghumnajaun/includes/destination-feedback.php';
function submit( $overrides = array() ) {
	$_POST = array_merge( array( 'destination_id' => '10', 'topic' => 'incorrect', 'body' => 'Please correct the opening hours.' ), $overrides );
	try { gj_send_destination_feedback(); } catch ( Result $r ) { return $r; }
	throw new RuntimeException( 'No JSON response' );
}
$nonce = false;
check( submit()->status === 403, 'Nonce required' );
$nonce = true;
foreach ( array( array( 'destination_id'=>'11' ), array( 'destination_id'=>'12' ), array( 'topic'=>'unknown' ), array( 'body'=>'' ), array( 'email'=>'bad' ), array( 'website'=>'spam' ), array( 'name'=>array('bad') ) ) as $invalid ) {
	check( submit( $invalid )->status === 422, 'Invalid source, topic, optional email, message or spam rejected' );
}
check( submit()->success, 'Anonymous bilingual feedback accepted even if notification fails' );
$r = $records[0];
check( $r['post_type'] === 'gj_submission' && $r['post_status'] === 'private' && $r['meta_input']['_gj_feedback_destination'] === 10 && $r['meta_input']['_gj_feedback_language'] === 'ne' && $r['meta_input']['_gj_feedback_review'] === 'new', 'Private inbox stores trusted destination metadata and review status' );
check( $r['meta_input']['_gj_sender_email'] === '' && str_contains( $emails[0][2], 'https://example.test/ne/destination/10' ), 'Optional email and destination URL in notification' );
check( $r['meta_input']['_gj_feedback_topic'] === 'incorrect' && gj_contact_submission_topic( 99 ) === 'Incorrect information', 'Selected feedback type appears in the private inbox' );
check( $r['meta_input']['_gj_mail_status'] === 'failed', 'Failed mail remains visible in admin without rejecting the saved message' );
check( $emails[0][0] === 'editor@example.test' && $emails[0][1] === 'Ghumna Jaun: Destination feedback: Incorrect information' && str_contains( $emails[0][2], 'https://example.test/wp-admin/post.php?post=99&action=edit' ), 'Admin notification uses configured recipient, feedback topic and review link' );
$mail_result = true;
check( submit( array( 'topic' => 'missing' ) )->success && gj_contact_submission_topic( 99 ) === 'Missing information' && get_post_meta( 99, '_gj_mail_status', true ) === 'sent', 'Missing information topic stored and email accepted' );
$mail_result = 'exception';
check( submit( array( 'topic' => 'other' ) )->success && gj_contact_submission_topic( 99 ) === 'Other feedback' && get_post_meta( 99, '_gj_mail_status', true ) === 'failed', 'Mail transport exceptions do not cause duplicate-submission retries' );
$mail_result = true;
check( submit( array( 'topic' => 'activity' ) )->success && gj_contact_submission_topic( 99 ) === 'New attraction or activity', 'Other feedback types stored with their selected labels' );
submit();
check( submit()->status === 429 && count( $records ) === 5, 'Shared contact abuse limit prevents excess submissions' );
