<?php
/** Jetpack is the sole source; public reads and legacy POSTs never record views. */
namespace Automattic\Jetpack\Connection {
 class Client {
  public static $calls = array();
  public static function remote_request( $args ) {
   self::$calls[] = $args;
   parse_str( parse_url( $args['url'], PHP_URL_QUERY ), $query );
   if ( ($GLOBALS['mode'] ?? '') === 'error' ) { return array( 'code' => 503, 'body' => '' ); }
   if ( ($GLOBALS['mode'] ?? '') === 'malformed' ) { return array( 'code' => 200, 'body' => 'Error: unavailable' ); }
   $body = "post_id,post_title,views\n29,Science,26\n58,Translation,3\n20,Draft,99\n30,Post,100\n40,Protected,60\n42,Guide,1\n";
   if ( ($GLOBALS['mode'] ?? '') === 'empty' ) { $body = "post_id,post_title,views\n"; }
   if ( ($GLOBALS['mode'] ?? '') === 'cap' ) {
    $body = "post_id,post_title,views\n";
    if ( isset($query['post_id']) ) { $body .= $query['post_id'] . ",Omitted guide,7\n"; }
    else { for ($i=1000;$i<1500;++$i) { $body .= "$i,Other post,1\n"; } }
   }
   return array( 'code' => 200, 'body' => $body );
  }
 }
}
namespace {
 define( 'ABSPATH', __DIR__ . '/' );
 define( 'MINUTE_IN_SECONDS', 60 );
 $mode = $argv[1] ?? '';
 $hooks = $routes = $transients = array();
 $options = array( 'gj_jetpack_destination_views_last_good' => array( 29 => 24 ) );
 if ( $mode === 'cache' ) { $transients['gj_jetpack_destination_views'] = array( 29 => 26 ); }
 class Jetpack_Options { public static function get_option( $name ) { return 259147541; } }
 class WP_REST_Response {
  public $headers = array();
  public function __construct( public $data, public $status = 200 ) {}
  public function header( $key, $value ) { $this->headers[$key] = $value; }
 }
 function add_action( $name, $callback, ...$args ) { $GLOBALS['hooks'][$name] = $callback; }
 function do_action( $name, ...$args ) { $GLOBALS['actions'][] = $name; }
 function register_rest_route( $namespace, $name, $args ) { $GLOBALS['routes'][$name] = $args; }
 function get_post_status( $id ) { return $id === 20 ? 'draft' : 'publish'; }
 function get_post_type( $id ) { return $id === 30 ? 'post' : 'destination'; }
 function post_password_required( $id ) { return $id === 40; }
 function gj_canonical_title( $id ) { return 'Guide ' . ($id === 58 ? 29 : $id); }
 function pll_get_post( $id, $lang ) { return in_array($id,array(29,58),true) ? ($lang === 'ne' ? 58 : 29) : $id; }
 function get_posts( $args ) { return array( 29, 58, 20, 30, 40, 42 ); }
 function get_transient( $name ) { return $GLOBALS['transients'][$name] ?? false; }
 function set_transient( $name, $value, $ttl ) { $GLOBALS['transients'][$name] = $value; }
 function get_option( $name, $default = false ) { return $GLOBALS['options'][$name] ?? $default; }
 function update_option( $name, $value, ...$args ) { $GLOBALS['options'][$name] = $value; }
 function add_query_arg( $args, $url ) { return $url . '?' . http_build_query( $args ); }
 function is_wp_error( $response ) { return false; }
 function wp_remote_retrieve_response_code( $response ) { return $response['code']; }
 function wp_remote_retrieve_body( $response ) { return $response['body']; }
 function __( $text, ...$args ) { return $text; }
 function number_format_i18n( $count ) { return number_format( $count ); }
 function esc_html( $value ) { return htmlspecialchars( $value, ENT_QUOTES, 'UTF-8' ); }
 function esc_attr( $value ) { return esc_html( $value ); }
 function check( $condition, $message ) {
  if ( ! $condition ) { throw new \RuntimeException( $message ); }
  echo "PASS $message\n";
 }
 require dirname( __DIR__, 2 ) . '/wordpress/ghumnajaun/includes/popularity.php';
 $hooks['rest_api_init']();
 $response = $routes['/destination-views']['callback'](array('lang'=>'en'));
 $counts = (array) $response->data['counts'];
 if ( in_array($mode, array('error','malformed'),true) ) {
  check($counts === array('Guide 29'=>24), 'Outage retains verified Jetpack snapshot and never substitutes custom counts');
 } elseif ($mode === 'empty') {
  check($counts['Guide 29'] === 0, 'Valid empty Jetpack report resets stale totals to zero');
 } elseif ($mode === 'cap') {
  check($counts['Guide 29'] === 7, 'Guides omitted by Jetpack bulk cap get individual all-time reads');
 } else {
  check( $counts['Guide 29'] === 26, 'Public total matches the Jetpack all-time total, not the old theme counter' );
  check( !isset($counts['Guide 20']) && !isset($counts['Guide 30']) && !isset($counts['Guide 40']), 'Unavailable content is not exposed' );
  check( gj_destination_view_count( 58 ) === 26, 'Both languages share the English guide’s Jetpack total without adding Nepali views' );

 }
 check(gj_most_visited_destinations(array('viewCounts'=>array('Low'=>1,'High'=>26,'Zero'=>0,'Missing'=>99),'urls'=>array('Low'=>'/low','High'=>'/high','Zero'=>'/zero')),2) === array('High','Low'), 'Homepage ranks available guides by Jetpack total and excludes zeros');
 check( $response->headers['Cache-Control'] === 'no-store, max-age=0', 'Browser cache cannot freeze totals' );
 check( in_array('litespeed_control_set_nocache', $GLOBALS['actions'], true) && $response->headers['X-LiteSpeed-Cache-Control'] === 'no-cache', 'LiteSpeed is explicitly told not to cache totals' );
 $calls = \Automattic\Jetpack\Connection\Client::$calls;
 check( count($calls) === ($mode === 'cache' ? 0 : ($mode === 'cap' ? 7 : 1)), 'One shared snapshot avoids per-card API calls; cached snapshots require no remote reads' );
 foreach ($calls as $call) {
  parse_str(parse_url($call['url'],PHP_URL_QUERY),$query);
  check($query['days'] === '-1' && $call['method'] === 'GET' && $call['user_id'] === 0 && $call['timeout'] === 8, 'Authenticated, bounded all-time read uses the existing blog connection');
 }
 $before = $options;
 check( $routes['/destination-visit']['callback']()->status === 204 && $options === $before, 'Old cached POSTs are harmless and never increment saved counters' );
 check( !isset($hooks['wp_enqueue_scripts']), 'Independent visit recorder is no longer enqueued' );
 check( !str_contains(gj_destination_views_html(1,'Guide'), ' hidden') && str_contains(gj_destination_views_html(0,'Guide'),' hidden'), 'First view is visible and zero remains hidden' );
 check(str_contains(gj_destination_views_html(1,'A "quoted" guide'),'&quot;quoted&quot;'), 'Destination attributes remain escaped');
}
