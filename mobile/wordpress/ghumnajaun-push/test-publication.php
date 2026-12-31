<?php
// Standalone local smoke test: php test-publication.php (no WordPress or network).
if ( PHP_SAPI !== 'cli' ) { exit; }
define( 'ABSPATH', __DIR__ );
define( 'GJ_PUSH_ENABLED', true );
define( 'GJ_FCM_CREDENTIALS_FILE', '/private/not-a-real-credential.json' );
$GLOBALS['options'] = array( 'gj_push_activation_time' => time() - 60 );
$GLOBALS['hooks'] = $GLOBALS['jobs'] = $GLOBALS['posts'] = $GLOBALS['requests'] = $GLOBALS['responses'] = array();
function register_activation_hook( $file, $cb ) {}
function add_action( $name, $cb, $priority = 10, $args = 1 ) { $GLOBALS['hooks'][ $name ] = $cb; }
function get_option( $key, $default = false ) { return $GLOBALS['options'][$key] ?? $default; }
function add_option( $key, $value, ...$args ) {
	if ( array_key_exists( $key, $GLOBALS['options'] ) ) { return false; }
	$GLOBALS['options'][$key] = $value; return true;
}
function update_option( $key, $value, ...$args ) { $GLOBALS['options'][$key] = $value; }
function delete_option( $key ) { unset( $GLOBALS['options'][$key] ); }
function wp_is_post_revision( $id ) { return false; }
function wp_is_post_autosave( $id ) { return false; }
function wp_cache_delete( $key, $group ) {}
class FakeWpdb {
	public $options = 'wp_options';
	function esc_like( $value ) { return $value; }
	function prepare( ...$args ) { return $args; }
	function get_col( $query ) { return array_values( array_filter( array_keys( $GLOBALS['options'] ), function ( $key ) { return preg_match( '/^gj_push_publication_[0-9]+_(en|ne)_job$/D', $key ); } ) ); }
}
$GLOBALS['wpdb'] = new FakeWpdb();
function pll_get_post_language( $id, $field ) { return in_array( $id, array( 2, 8, 11 ), true ) ? 'ne' : ( 9 === $id ? false : 'en' ); }
function pll_get_post( $id, $lang ) { return 1 === $id && 'ne' === $lang ? 11 : false; }
function get_post( $id ) { return $GLOBALS['posts'][$id] ?? null; }
function get_the_title( $post ) { return $post->post_title; }
function wp_strip_all_tags( $value ) { return strip_tags( $value ); }
function get_transient( $key ) { return 'fake-oauth-token-never-sent'; }
function delete_transient( $key ) {}
function wp_json_encode( $value ) { return json_encode( $value ); }
function is_wp_error( $value ) { return false; }
function wp_remote_post( $url, $args ) {
	$GLOBALS['requests'][] = json_decode( $args['body'], true );
	return array( 'code' => array_shift( $GLOBALS['responses'] ) ?? 200 );
}
function wp_remote_retrieve_response_code( $response ) { return $response['code']; }
function wp_remote_retrieve_header( $response, $name ) { return 0; }
function verify( $ok, $label ) { if ( ! $ok ) { throw new RuntimeException( $label ); } echo "PASS: $label\n"; }
function fixture( $id, $type = 'destination', $status = 'publish', $password = '', $age = 0, $title = 'Nagarkot &amp; hills' ) {
	return (object) array( 'ID' => $id, 'post_type' => $type, 'post_status' => $status,
		'post_password' => $password, 'post_date_gmt' => gmdate( 'Y-m-d H:i:s', time() - $age ),
		'post_title' => $title );
}
require __DIR__ . '/ghumnajaun-push.php';
$hook = $GLOBALS['hooks']['wp_after_insert_post'];
$worker = $GLOBALS['hooks'][GJ_PUSH_JOB];
$en = fixture( 1 ); $ne = fixture( 2, 'post' ); $english_blog = fixture( 10, 'post' );
$GLOBALS['posts'][1] = $en; $GLOBALS['posts'][10] = $english_blog;
$GLOBALS['posts'][11] = fixture( 11, 'destination', 'publish', '', 0, 'नगरकोट' );
$hook( 1, $en, false, null ); $hook( 1, $en, true, null );
$hook( 2, $ne, true, fixture( 2, 'post', 'future' ) );
$hook( 10, $english_blog, true, fixture( 10, 'post', 'future' ) );
$hook( 3, fixture( 3, 'post', 'draft' ), false, null );
$hook( 4, fixture( 4, 'page' ), false, null );
$hook( 5, fixture( 5, 'post', 'publish', 'password' ), false, null );
$hook( 6, fixture( 6, 'post', 'publish', '', 3600 ), false, null );
$hook( 7, fixture( 7 ), true, fixture( 7 ) );
$hook( 7, fixture( 7 ), true, fixture( 7, 'destination', 'draft' ) );
$hook( 8, fixture( 8 ), false, null );
$hook( 9, fixture( 9 ), false, null );
$hook( 11, $GLOBALS['posts'][11], false, null );
$job_keys = $GLOBALS['wpdb']->get_col( null );
verify( $job_keys === array( gj_push_job_key( 1, 'en' ), gj_push_job_key( 1, 'ne' ), gj_push_job_key( 10, 'en' ), gj_push_job_key( 10, 'ne' ) ), 'only first English destination and scheduled English blog publish; two distinct audiences' );
verify( get_option( gj_push_state_key( 2 ) ) === 'skipped_language' && get_option( gj_push_state_key( 8 ) ) === 'skipped_language' && get_option( gj_push_state_key( 11 ) ) === 'skipped_language', 'Nepali publication, including a linked translation, never queues a notification' );
verify( get_option( gj_push_state_key( 9 ) ) === 'skipped_language', 'unidentified language fails closed' );
verify( gj_push_payload( $ne ) === false && gj_push_payload( $ne, 'ne' ) === false, 'no payload can originate from a Nepali publication' );
verify( gj_push_payload( $en )['message']['topic'] === 'gj_updates_en', 'English audience topic' );
verify( gj_push_payload( $en, 'ne' )['message']['topic'] === 'gj_updates_ne', 'Nepali audience topic from English publication' );
verify( gj_push_payload( $en, 'ne' )['message']['data'] === array( 'kind' => 'destination', 'id' => '11', 'lang' => 'ne' ), 'opens existing published Nepali translation' );
verify( gj_push_payload( $en, 'ne' )['message']['notification']['body'] === 'नगरकोट', 'uses translated title' );
verify( gj_push_payload( $english_blog, 'ne' )['message']['data'] === array( 'kind' => 'article', 'id' => '10', 'lang' => 'ne' ), 'opens English article when no published Nepali translation exists' );
$GLOBALS['posts'][11]->post_status = 'draft';
verify( gj_push_payload( $en, 'ne' )['message']['data']['id'] === '1', 'never links to unpublished translations' );
$GLOBALS['posts'][11]->post_status = 'publish';
verify( gj_push_payload( $en )['message']['notification']['body'] === 'Nagarkot & hills', 'display-safe title' );
$GLOBALS['responses'] = array( 200, 503, 200 );
verify( gj_push_run_due_queue() === 0 && count( $GLOBALS['requests'] ) === 0, 'worker respects due timestamps and sends nothing early' );
gj_push_store_job( 1, 'en', 1, time() - 1 );
gj_push_store_job( 1, 'ne', 1, time() - 1 );
$worker( 1, 1, 'en' );
$worker( 1, 1, 'ne' );
verify( ! get_option( gj_push_job_key( 1, 'en' ) ) && 2 === get_option( gj_push_job_key( 1, 'ne' ) )['attempt'], 'only failed audience is retried' );
$worker( 1, 1, 'ne' );
$worker( 1, 2, 'ne' );
verify( count( $GLOBALS['requests'] ) === 2, 'stale attempts and early retries are ignored' );
gj_push_store_job( 1, 'ne', 2, time() - 1 );
$worker( 1, 1, 'en' );
$worker( 1, 2, 'ne' );
verify( count( $GLOBALS['requests'] ) === 3 && array_column( array_column( $GLOBALS['requests'], 'message' ), 'topic' ) === array( 'gj_updates_en', 'gj_updates_ne', 'gj_updates_ne' ), 'English delivery is never duplicated by Nepali retry' );
verify( get_option( gj_push_state_key( 1 ) ) === 'sent', 'parent status sent only when both audience sends succeed' );
$worker( 2, 1, 'ne' );
verify( count( $GLOBALS['requests'] ) === 3, 'Nepali post cannot be sent by direct worker execution' );

// Legacy queued entries have no durable job and must not be broadcast.
$GLOBALS['posts'][12] = fixture( 12, 'post' );
add_option( gj_push_state_key( 12 ), 'queued' );
add_option( gj_push_audience_key( 12, 'en' ), 'queued' );
$worker( 12, 1, 'en' );
verify( count( $GLOBALS['requests'] ) === 3, 'legacy queued records are not automatically sent' );
// Prove the server runner works without any WordPress cron event.
gj_push_store_job( 10, 'en', 1, time() - 1 );
gj_push_store_job( 10, 'ne', 1, time() - 1 );
verify( gj_push_run_due_queue() === 2 && get_option( gj_push_state_key( 10 ) ) === 'sent', 'durable worker sends both new English blog audiences without WP-Cron' );
verify( gj_push_run_due_queue() === 0 && count( $GLOBALS['requests'] ) === 5, 'worker rerun does not resend or send legacy posts' );
