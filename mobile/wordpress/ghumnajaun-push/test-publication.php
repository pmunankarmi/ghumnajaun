<?php
// Standalone local smoke test: php test-publication.php (no WordPress or network).
if ( PHP_SAPI !== 'cli' ) { exit; }
define( 'ABSPATH', __DIR__ );
define( 'GJ_PUSH_ENABLED', true );
define( 'GJ_FCM_CREDENTIALS_FILE', '/private/not-a-real-credential.json' );
$GLOBALS['options'] = array( 'gj_push_activation_time' => time() - 60 );
$GLOBALS['meta'] = array();
$GLOBALS['facebook_action'] = false;
$GLOBALS['hooks'] = $GLOBALS['jobs'] = $GLOBALS['posts'] = $GLOBALS['requests'] = $GLOBALS['responses'] = array();
function register_activation_hook( $file, $cb ) {}
function add_action( $name, $cb, $priority = 10, $args = 1 ) {
	if ( 'shutdown' === $name ) { $GLOBALS['shutdown'][] = $cb; return; }
	$GLOBALS['hooks'][ $name ] = $cb;
}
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
	function get_col( $query ) {
		if ( is_array( $query ) && strpos( $query[1], '_facebook_confirmed' ) !== false ) {
			return array_reverse( array_values( array_filter( array_keys( $GLOBALS['options'] ), function ( $key ) { return preg_match( '/^gj_push_publication_[0-9]+_facebook_confirmed$/D', $key ); } ) ) );
		}
		return array_values( array_filter( array_keys( $GLOBALS['options'] ), function ( $key ) { return preg_match( '/^gj_push_publication_[0-9]+_(en|ne)_job$/D', $key ); } ) );
	}
}
$GLOBALS['wpdb'] = new FakeWpdb();
function pll_get_post_language( $id, $field ) { return in_array( $id, array( 2, 8, 11 ), true ) ? 'ne' : ( 9 === $id ? false : 'en' ); }
function pll_get_post( $id, $lang ) { return 1 === $id && 'ne' === $lang ? 11 : false; }
function get_post_meta( $id, $key, $single ) { return $GLOBALS['meta'][$id][$key] ?? ''; }
function doing_action( $name ) { return 'admin_post_gj_facebook_share' === $name && $GLOBALS['facebook_action']; }
function facebook_status( $id, $status, $fbid = '', $manual = true, $hook = 'updated_post_meta' ) {
	$GLOBALS['meta'][$id] = array( '_gj_facebook_status' => $status, '_gj_facebook_post_id' => $fbid );
	$GLOBALS['facebook_action'] = $manual;
	$GLOBALS['hooks'][$hook]( 1, $id, '_gj_facebook_status', $status );
	$GLOBALS['facebook_action'] = false;
}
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
$worker = $GLOBALS['hooks'][GJ_PUSH_JOB];
$en = fixture( 1 ); $ne = fixture( 2, 'post' ); $english_blog = fixture( 10, 'post' );
$GLOBALS['posts'][1] = $en; $GLOBALS['posts'][2] = $ne; $GLOBALS['posts'][10] = $english_blog;
$GLOBALS['posts'][3] = fixture( 3, 'post', 'draft' );
$GLOBALS['posts'][4] = fixture( 4, 'page' );
$GLOBALS['posts'][5] = fixture( 5, 'post', 'publish', 'password' );
$GLOBALS['posts'][6] = fixture( 6, 'post', 'publish', '', 3600 );
$GLOBALS['posts'][7] = fixture( 7 );
$GLOBALS['posts'][9] = fixture( 9 );
$GLOBALS['posts'][11] = fixture( 11, 'destination', 'publish', '', 0, 'नगरकोट' );
verify( ! isset( $GLOBALS['hooks']['wp_after_insert_post'], $GLOBALS['hooks']['transition_post_status'] )
	&& ! isset( $GLOBALS['hooks']['wp_after_insert_post'] ) && ! isset( $GLOBALS['hooks']['transition_post_status'] )
	&& ! $GLOBALS['wpdb']->get_col( null ), 'WordPress publishing and editing never queue notifications' );
facebook_status( 1, 'sending' );
facebook_status( 1, 'rejected' );
facebook_status( 1, 'uncertain' );
facebook_status( 1, 'shared' ); // No Facebook ID.
facebook_status( 1, 'shared', '123_456', false ); // No manual action.
verify( ! $GLOBALS['wpdb']->get_col( null ), 'click, failure, uncertain response, missing ID and metadata-only edits never queue' );
facebook_status( 2, 'shared', '123_2' );
facebook_status( 3, 'shared', '123_3' );
facebook_status( 4, 'shared', '123_4' );
facebook_status( 5, 'shared', '123_5' );
facebook_status( 9, 'shared', '123_9' );
facebook_status( 11, 'shared', '123_11' );
verify( ! $GLOBALS['wpdb']->get_col( null ), 'Nepali, drafts, pages, password-protected and unidentified-language content cannot queue' );
// A previously sent English item cannot be re-notified when posted to Facebook.
add_option( gj_push_state_key( 7 ), 'sent' );
facebook_status( 7, 'shared', '123_7' );
verify( ! $GLOBALS['wpdb']->get_col( null ), 'already notified content cannot be notified again' );
add_option( gj_push_state_key( 10 ), 'previously_published' );
facebook_status( 1, 'shared', '123_1', true, 'added_post_meta' );
facebook_status( 1, 'shared', '123_1' );
facebook_status( 10, 'shared', '123_10' );
$job_keys = $GLOBALS['wpdb']->get_col( null );
verify( $job_keys === array( gj_push_job_key( 1, 'en' ), gj_push_job_key( 1, 'ne' ), gj_push_job_key( 10, 'en' ), gj_push_job_key( 10, 'ne' ) ), 'confirmed English destination and blog shares each queue both audiences exactly once' );
verify( 'facebook' === get_option( gj_push_job_key( 1, 'en' ) )['source'], 'job records the new trigger' );
verify( gj_push_payload( $ne ) === false && gj_push_payload( $ne, 'ne' ) === false, 'no payload can originate from a Nepali publication' );
verify( gj_push_payload( $en )['message']['topic'] === 'gj_updates_en', 'English audience topic' );
verify( gj_push_payload( $en, 'ne' )['message']['topic'] === 'gj_updates_ne', 'Nepali audience topic from English publication' );
verify( gj_push_payload( $en, 'ne' )['message']['data'] === array( 'kind' => 'destination', 'id' => '11', 'lang' => 'ne', 'notification_id' => '1' ), 'opens existing published Nepali translation' );
verify( gj_push_payload( $en, 'ne' )['message']['notification']['body'] === 'नगरकोट', 'uses translated title' );
verify( gj_push_payload( $english_blog, 'ne' )['message']['data'] === array( 'kind' => 'article', 'id' => '10', 'lang' => 'ne', 'notification_id' => '10' ), 'opens English article when no published Nepali translation exists' );
$GLOBALS['posts'][11]->post_status = 'draft';
verify( gj_push_payload( $en, 'ne' )['message']['data']['id'] === '1', 'never links to unpublished translations' );
$GLOBALS['posts'][11]->post_status = 'publish';
verify( gj_push_payload( $en )['message']['notification']['body'] === 'Nagarkot & hills', 'display-safe title' );
$GLOBALS['responses'] = array( 200, 503, 200 );
verify( count( $GLOBALS['shutdown'] ) === 2 && gj_push_due_job( 1, 'en', 1 ) && ! $GLOBALS['requests'], 'first attempts are due immediately, but wait until the Facebook admin handler finishes' );
foreach ( array( 1, 10 ) as $id ) {
	foreach ( array( 'en', 'ne' ) as $audience ) {
		gj_push_store_job( $id, $audience, 1, time() + 20 );
	}
}
verify( gj_push_run_due_queue() === 0 && count( $GLOBALS['requests'] ) === 0, 'worker respects due timestamps and sends nothing early' );
gj_push_store_job( 1, 'en', 1, time() - 1 );
gj_push_store_job( 1, 'ne', 1, time() - 1 );
$GLOBALS['shutdown'][0]();
verify( ! get_option( gj_push_job_key( 1, 'en' ) ) && 2 === get_option( gj_push_job_key( 1, 'ne' ) )['attempt'], 'shutdown dispatches immediately; only failed audience is retried' );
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
// Legacy durable jobs must be ignored even for items with an old Facebook share.
$GLOBALS['posts'][13] = fixture( 13, 'post' );
facebook_status( 13, 'shared', '123_13', false );
add_option( gj_push_audience_key( 13, 'en' ), 'queued' );
add_option( gj_push_job_key( 13, 'en' ), array( 'attempt' => 1, 'due' => time() - 1 ) );
$worker( 13, 1, 'en' );
verify( count( $GLOBALS['requests'] ) === 3, 'legacy WordPress-only persistent job cannot send' );
verify( gj_push_run_due_queue() === 0 && ! get_option( gj_push_job_key( 13, 'en' ) ), 'worker retires legacy job without broadcasting' );
// Prove the server runner works without any WordPress cron event.
gj_push_store_job( 10, 'en', 1, time() - 1 );
gj_push_store_job( 10, 'ne', 1, time() - 1 );
verify( gj_push_run_due_queue() === 2 && get_option( gj_push_state_key( 10 ) ) === 'sent', 'durable worker sends both new English blog audiences without WP-Cron' );
verify( gj_push_run_due_queue() === 0 && count( $GLOBALS['requests'] ) === 5, 'worker rerun does not resend or send legacy posts' );

facebook_status( 10, 'shared', '123_10' );
verify( gj_push_run_due_queue() === 0 && count( $GLOBALS['requests'] ) === 5, 'repeat Facebook confirmation after delivery cannot resend' );
// Preserve one previous delivery while queuing the other, if it never sent.
$GLOBALS['posts'][14] = fixture( 14, 'post' );
add_option( gj_push_state_key( 14 ), 'queued' );
add_option( gj_push_audience_key( 14, 'en' ), 'sent' );
add_option( gj_push_audience_key( 14, 'ne' ), 'queued' );
facebook_status( 14, 'shared', '123_14' );
verify( ! get_option( gj_push_job_key( 14, 'en' ) ) && get_option( gj_push_job_key( 14, 'ne' ) ), 'previous language delivery is preserved, unfinished audience waits for Facebook' );
gj_push_store_job( 14, 'ne', 1, time() - 1 );
$GLOBALS['meta'][14]['_gj_facebook_status'] = 'uncertain';
verify( gj_push_run_due_queue() === 1 && get_option( gj_push_audience_key( 14, 'ne' ) ) === 'skipped' && count( $GLOBALS['requests'] ) === 5, 'worker rechecks Facebook confirmation before delivery' );

// The public inbox is independent of device receipts, read only, and contains
// only confirmed public updates from the existing Facebook event ledger.
$before = count( $GLOBALS['requests'] );
$feed = gj_push_notification_feed( 'en' );
verify( array_column( $feed, 'notification_id' ) === array( 10, 1 ), 'inbox is newest first and includes only confirmed Facebook publication events' );
verify( $feed[0]['published_at'] > 1 && array_keys( $feed[0] ) === array( 'notification_id', 'id', 'kind', 'lang', 'title', 'published_at' ), 'inbox exposes only public content fields and real event timestamps' );
$ne_feed = gj_push_notification_feed( 'ne' );
verify( $ne_feed[1]['notification_id'] === 1 && $ne_feed[1]['id'] === 11 && $ne_feed[1]['title'] === 'नगरकोट', 'inbox uses linked translation with the same canonical notification id' );
verify( $ne_feed[0]['id'] === 10 && $ne_feed[0]['lang'] === 'ne', 'inbox falls back to public English article when translation unavailable' );
update_option( gj_push_state_key( 1 ) . '_facebook_confirmed', '1' );
verify( gj_push_notification_feed( 'en' )[1]['published_at'] === null, 'legacy confirmations do not invent a publication time' );
$GLOBALS['posts'][10]->post_password = 'private';
verify( array_column( gj_push_notification_feed( 'en' ), 'id' ) === array( 1 ), 'password protected updates are removed from public inbox' );
verify( gj_push_notification_feed( 'xx' ) === array() && count( $GLOBALS['requests'] ) === $before, 'invalid language rejected and reading inbox never broadcasts' );
