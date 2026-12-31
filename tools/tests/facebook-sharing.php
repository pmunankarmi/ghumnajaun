<?php
/** Mock Graph requests: manual English-only publishing, no uncertain retries. */
define( 'ABSPATH', __DIR__ );
define( 'GJ_FACEBOOK_PAGE_TOKEN', 'test-token' );
$fields = array( 'facebook_auto_share' => true, 'facebook_page_id' => '123', 'facebook_graph_version' => 'v24.0' );
$posts = $meta = $options = $calls = $hooks = array();
$response = array( 'code' => 200, 'body' => '{"id":"123_456"}' );
function add_action( $hook, $callback, ...$args ) { $GLOBALS['hooks'][$hook] = $callback; }
function get_field( $key, $where ) { return $GLOBALS['fields'][$key] ?? null; }
function get_post( $id ) { return $GLOBALS['posts'][$id] ?? null; }
function pll_get_post_language( $id, $field ) { return $GLOBALS['posts'][$id]->lang; }
function get_post_meta( $id, $key, $single ) { return $GLOBALS['meta'][$id][$key] ?? ''; }
function update_post_meta( $id, $key, $value ) { $GLOBALS['meta'][$id][$key] = $value; }
function add_post_meta( $id, $key, $value, $unique ) {
	if ( get_post_meta( $id, $key, true ) ) return false;
	update_post_meta( $id, $key, $value ); return true;
}
function add_option( $name, $value, ...$args ) {
	if ( isset( $GLOBALS['options'][$name] ) ) return false;
	$GLOBALS['options'][$name] = $value; return true;
}
function delete_option( $name ) { unset( $GLOBALS['options'][$name] ); }
function get_option( $name ) { return $GLOBALS['options'][$name] ?? false; }
function current_user_can( ...$args ) { return true; }
function esc_html( $text ) { return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $text ) { return esc_html( $text ); }
function esc_url( $text ) { return esc_html( $text ); }
function admin_url( $path ) { return 'https://example.test/wp-admin/' . $path; }
function wp_nonce_field( $action ) { echo '<input type="hidden" name="_wpnonce" value="' . esc_attr( $action ) . '">'; }
function wp_die( $message, $title, $args ) { throw new RuntimeException( (string) $args['response'] ); }
class WP_Error {}
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function get_permalink( $post ) { return 'https://example.test/post/' . $post->ID; }
function get_the_title( $post ) { return 'Guide &amp; travel'; }
function gj_seo_description( $id ) { return 'Explore the valley'; }
function wp_strip_all_tags( $text ) { return strip_tags( $text ); }
function wp_trim_words( $text, $length ) { return $text; }
function sanitize_text_field( $text ) { return strip_tags( $text ); }
function wp_remote_post( $url, $args ) { $GLOBALS['calls'][] = array( $url, $args ); return $GLOBALS['response']; }
function wp_remote_retrieve_response_code( $response ) { return $response['code']; }
function wp_remote_retrieve_body( $response ) { return $response['body']; }
function fixture( $id, $lang = 'en', $type = 'destination', $status = 'publish', $password = '' ) {
	return $GLOBALS['posts'][$id] = (object) array( 'ID' => $id, 'lang' => $lang, 'post_type' => $type, 'post_status' => $status, 'post_password' => $password );
}
function check( $condition, $label ) { if ( ! $condition ) throw new RuntimeException( $label ); echo "PASS $label\n"; }
require dirname( __DIR__, 2 ) . '/wordpress/ghumnajaun/includes/facebook-sharing.php';
$p = fixture( 1 );
check( ! isset( $hooks['transition_post_status'], $hooks['gj_facebook_publish'] ) && ! isset( $hooks['transition_post_status'] ) && ! isset( $hooks['gj_facebook_publish'] ) && $calls === array(), 'Publishing, editing and old scheduled events cannot trigger Facebook, even with legacy enable flag' );
ob_start(); gj_facebook_meta_box( $p ); $button = ob_get_clean();
$post = $p;
ob_start(); gj_facebook_publish_form(); $form = ob_get_clean();
check( str_contains( $button, 'Publish on Facebook' ) && str_contains( $button, 'form="gj-facebook-publish-form"' ) && str_contains( $form, 'method="post"' ) && str_contains( $form, 'gj_facebook_share_1' ), 'Manual button is linked to a separate nonce-protected POST form' );
$_SERVER['REQUEST_METHOD'] = 'GET';
try { gj_facebook_handle_manual(); throw new RuntimeException( 'GET must be refused' ); } catch ( RuntimeException $e ) { check( $e->getMessage() === '405', 'GET can never publish to Facebook' ); }
gj_facebook_publish( 1 ); gj_facebook_publish( 1 );
check( count( $calls ) === 1 && $meta[1]['_gj_facebook_post_id'] === '123_456', 'Accepted Graph post is recorded once' );
check( $calls[0][0] === 'https://graph.facebook.com/v24.0/123/feed' && $calls[0][1]['headers']['Authorization'] === 'Bearer test-token' && $calls[0][1]['body']['link'] === 'https://example.test/post/1', 'Credential sent only to the configured Graph endpoint with canonical link' );
fixture( 2, 'ne' ); fixture( 3, 'en', 'post', 'draft' ); fixture( 4, 'en', 'post', 'publish', 'secret' ); fixture( 5, 'en', 'page' ); fixture( 6, '' );
foreach ( range( 2, 6 ) as $id ) gj_facebook_publish( $id );
check( count( $calls ) === 1, 'Reject Nepali, missing language, drafts, protected and unrelated post types' );
$p = fixture( 7, 'en', 'post' );
check( gj_facebook_eligible( $p ), 'Saved public English blog posts support manual publishing' );
$response = new WP_Error();
gj_facebook_publish( 7 ); gj_facebook_publish( 7 );
check( count( $calls ) === 2 && $meta[7]['_gj_facebook_status'] === 'uncertain', 'Network failures are not blindly retried' );
fixture( 8 );
$response = array( 'code' => 400, 'body' => '{"error":{"code":190}}' );
gj_facebook_publish( 8 );
check( $meta[8]['_gj_facebook_status'] === 'rejected' && ! isset( $options['gj_facebook_claim_8'] ), 'Definitive rejection permits a deliberate manual retry' );
$response = array( 'code' => 200, 'body' => '{"id":"123_789"}' );
gj_facebook_publish( 8 );
check( $meta[8]['_gj_facebook_post_id'] === '123_789', 'Manual retry after a definite rejection can succeed' );
$fields['facebook_auto_share'] = false;
$p = fixture( 9 );
$fields['facebook_page_id'] = '';
gj_facebook_publish( 9 );
check( $meta[9]['_gj_facebook_status'] === 'not_configured' && count( $calls ) === 4, 'Missing Page settings do not publish' );
$fields['facebook_page_id'] = '123';
check( gj_facebook_configured( gj_facebook_settings() ), 'Manual publishing remains available regardless of retired auto-share option' );
