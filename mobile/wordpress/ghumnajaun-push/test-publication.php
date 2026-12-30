<?php
// Standalone local smoke test: php test-publication.php (no WordPress or network).
if ( PHP_SAPI !== 'cli' ) { exit; }
define( 'ABSPATH', __DIR__ );
define( 'GJ_PUSH_ENABLED', true );
define( 'GJ_FCM_CREDENTIALS_FILE', '/private/not-a-real-credential.json' );
$GLOBALS['options'] = array( 'gj_push_activation_time' => time() - 60 );
$GLOBALS['hooks'] = $GLOBALS['jobs'] = array();
function register_activation_hook( $file, $cb ) {}
function add_action( $name, $cb, $priority = 10, $args = 1 ) { $GLOBALS['hooks'][ $name ] = $cb; }
function get_option( $key, $default = false ) { return $GLOBALS['options'][$key] ?? $default; }
function add_option( $key, $value, ...$args ) {
	if ( array_key_exists( $key, $GLOBALS['options'] ) ) { return false; }
	$GLOBALS['options'][$key] = $value; return true;
}
function update_option( $key, $value, ...$args ) { $GLOBALS['options'][$key] = $value; }
function wp_is_post_revision( $id ) { return false; }
function wp_is_post_autosave( $id ) { return false; }
function wp_schedule_single_event( $time, $name, $args ) { $GLOBALS['jobs'][] = $args; return true; }
function pll_get_post_language( $id, $field ) { return 2 === $id ? 'ne' : 'en'; }
function get_the_title( $post ) { return $post->post_title; }
function wp_strip_all_tags( $value ) { return strip_tags( $value ); }
function verify( $ok, $label ) { if ( ! $ok ) { throw new RuntimeException( $label ); } echo "PASS: $label\n"; }
function fixture( $id, $type = 'destination', $status = 'publish', $password = '', $age = 0 ) {
	return (object) array( 'ID' => $id, 'post_type' => $type, 'post_status' => $status,
		'post_password' => $password, 'post_date_gmt' => gmdate( 'Y-m-d H:i:s', time() - $age ),
		'post_title' => 'Nagarkot &amp; hills' );
}
require __DIR__ . '/ghumnajaun-push.php';
$hook = $GLOBALS['hooks']['wp_after_insert_post'];
$en = fixture( 1 ); $ne = fixture( 2, 'post' );
$hook( 1, $en, false, null ); $hook( 1, $en, true, null );
$hook( 2, $ne, true, fixture( 2, 'post', 'future' ) );
$hook( 3, fixture( 3, 'post', 'draft' ), false, null );
$hook( 4, fixture( 4, 'page' ), false, null );
$hook( 5, fixture( 5, 'post', 'publish', 'password' ), false, null );
$hook( 6, fixture( 6, 'post', 'publish', '', 3600 ), false, null );
$hook( 7, fixture( 7 ), true, fixture( 7 ) );
$hook( 7, fixture( 7 ), true, fixture( 7, 'destination', 'draft' ) );
verify( $GLOBALS['jobs'] === array( array( 1, 1 ), array( 2, 1 ) ), 'only new public destinations and scheduled blogs, once each' );
verify( gj_push_payload( $en )['message']['topic'] === 'gj_updates_en', 'English topic' );
verify( gj_push_payload( $ne )['message']['topic'] === 'gj_updates_ne', 'Nepali topic' );
verify( gj_push_payload( $ne )['message']['data'] === array( 'kind' => 'article', 'id' => '2', 'lang' => 'ne' ), 'typed article payload' );
verify( gj_push_payload( $en )['message']['notification']['body'] === 'Nagarkot & hills', 'display-safe title' );
