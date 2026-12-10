<?php
/** Public count reads exclude unavailable content and do not record visits. */
define( 'ABSPATH', __DIR__ . '/' );
$hooks = array();
$routes = array();
function add_action( $name, $callback, ...$args ) { $GLOBALS['hooks'][$name] = $callback; }
function register_rest_route( $namespace, $name, $args ) { $GLOBALS['routes'][$name] = $args; }
function get_post_status( $id ) { return $id === 20 ? 'draft' : 'publish'; }
function get_post_type( $id ) { return $id === 30 ? 'post' : 'destination'; }
function post_password_required( $id ) { return $id === 40; }
function gj_canonical_title( $id ) { return 'Guide ' . $id; }
function pll_get_post( $id, $lang ) { return $id === 84 ? 42 : 0; }
function __( $text, ...$args ) { return $text; }
function number_format_i18n( $count ) { return number_format( $count ); }
function esc_html( $value ) { return htmlspecialchars( $value, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $value ) { return esc_html( $value ); }
class WP_REST_Response {
 public $headers = array();
 public function __construct( public $data, public $status = 200 ) {}
 public function header( $key, $value ) { $this->headers[$key] = $value; }
}
class ViewCountDatabase {
 public $options = 'wp_options';
 public $reads = 0;
 public function prepare( $sql, $value ) { return $sql; }
 public function esc_like( $value ) { return $value; }
 public function get_results( $sql ) {
  ++$this->reads;
  return array_map( fn ( $id ) => (object) array( 'option_name' => 'gj_destination_views_' . $id, 'option_value' => $id === 42 ? '1' : '50' ), array( 20, 30, 40, 42 ) );
 }
}
$wpdb = new ViewCountDatabase();
require dirname( __DIR__, 2 ) . '/wordpress/ghumnajaun/includes/popularity.php';
$hooks['rest_api_init']();
$response = $routes['/destination-views']['callback']();
function check( $condition, $message ) {
 if ( ! $condition ) { throw new RuntimeException( $message ); }
 echo "PASS $message\n";
}
check( (array) $response->data['counts'] === array( 'Guide 42' => 1 ), 'Only published, unprotected destination totals are public' );
check( $response->headers['Cache-Control'] === 'no-store, max-age=0', 'Live totals cannot inherit the page cache' );
check( gj_destination_view_count( 84 ) === 1, 'Translations share the existing count' );
check( $wpdb->reads === 1, 'One aggregate query is reused across badges' );
check( ! str_contains( gj_destination_views_html( 1, 'Guide 42' ), ' hidden' ), 'First recorded view is visible' );
check( str_contains( gj_destination_views_html( 0, 'Guide 42' ), ' hidden' ), 'Zero-count placeholder remains hidden' );
check( str_contains( gj_destination_views_html( 1, 'A "quoted" guide' ), '&quot;quoted&quot;' ), 'Destination attribute is escaped' );
