<?php
/** Blog counts use only Jetpack's lifetime totals, independently of destination views. */
define( 'ABSPATH', __DIR__ . '/' );
define( 'MINUTE_IN_SECONDS', 60 );
$hooks = $transients = $calls = $routes = array();
$options = array(
 'gj_jetpack_lifetime_snapshot' => array( 20 => 500 ),
 'gj_blog_jetpack_lifetime_snapshot' => array( 1 => 80, 2 => 8, 3 => 45, 4 => 100, 5 => 90, 6 => 70, 7 => 25, 8 => 28, 9 => 16 ),
);
function add_action( $name, $callback, ...$args ) { $GLOBALS['hooks'][$name] = $callback; }
function do_action( $name, ...$args ) {}
function register_rest_route( $namespace, $name, $args ) { $GLOBALS['routes'][$name] = $args; }
function get_post_type( $id ) { return $id === 20 ? 'destination' : 'post'; }
function get_post_status( $id ) { return $id === 6 ? 'draft' : 'publish'; }
function get_post_field( $field, $id ) { return $id === 4 ? 'secret' : ''; }
function get_posts( $args ) { return array( 1, 2, 3, 4, 5, 6, 7, 8, 9, 20 ); }
function gj_links_language( $id ) { return in_array( $id, array( 3, 5 ), true ) ? 'ne' : 'en'; }
function get_the_title( $id ) { return 'Article ' . $id; }
function get_permalink( $id ) { return 'https://example.test/article-' . $id . '/'; }
function wp_strip_all_tags( $value ) { return strip_tags( $value ); }
function get_option( $name, $default = false ) { return $GLOBALS['options'][$name] ?? $default; }
function update_option( $name, $value, ...$args ) { $GLOBALS['options'][$name] = $value; }
function get_transient( $name ) { return $GLOBALS['transients'][$name] ?? false; }
function set_transient( $name, $value, $ttl ) { $GLOBALS['transients'][$name] = $value; }
function wp_next_scheduled( $hook ) { return false; }
function wp_schedule_single_event( $time, $hook ) { $GLOBALS['scheduled'][] = $hook; }
function gj_jetpack_destination_total( $id ) {
 $GLOBALS['calls'][] = $id;
 return array( 1 => 100, 2 => 0, 3 => 55, 5 => 90, 7 => false, 8 => 33, 9 => 18 )[$id] ?? false;
}
class WP_Error { public function __construct( public $code, public $message, public $data ) {} }
class WP_REST_Response {
 public $headers = array();
 public function __construct( public $data ) {}
 public function header( $name, $value ) { $this->headers[$name] = $value; }
}
function check( $condition, $label ) { if ( ! $condition ) throw new RuntimeException( $label ); echo "PASS $label\n"; }
require dirname( __DIR__, 2 ) . '/wordpress/ghumnajaun/includes/blog-popularity.php';
gj_refresh_jetpack_blog_counts();
check( $calls === array( 1, 2, 3, 5, 7 ), 'Blog background refresh is bounded and excludes drafts, destinations and protected posts' );
check( gj_blog_view_count( 1 ) === 100 && gj_blog_view_count( 2 ) === 0 && gj_blog_view_count( 7 ) === 25, 'Exact lifetime totals, recorded zero and outage retention' );
check( $options['gj_jetpack_lifetime_snapshot'] === array( 20 => 500 ), 'Destination snapshot is untouched' );
check( array_column( gj_blog_most_viewed( 1 ), 'id' ) === array( 8, 7, 9 ), 'Most viewed excludes current, private, zero and other-language posts' );
check( array_column( gj_blog_most_viewed( 3 ), 'id' ) === array( 5 ), 'Nepali ranking uses Nepali posts' );
$hooks['rest_api_init']();
$route = $routes['/blog-views/(?P<id>\d+)'];
check( $route['methods'] === 'GET', 'Article views endpoint is read-only' );
$response = $route['callback']( array( 'id' => 1 ) );
check( $response->data['count'] === 100 && array_column( $response->data['posts'], 'id' ) === array( 8, 7, 9 ) && $response->headers['Cache-Control'] === 'no-store, max-age=0', 'Cached pages receive fresh public counts and ordering' );
check( $route['callback']( array( 'id' => 4 ) ) instanceof WP_Error && count( $calls ) === 5, 'Protected article denied; reading totals makes no Jetpack calls' );
