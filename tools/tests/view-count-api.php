<?php
/** Jetpack is the sole source; public reads and legacy POSTs never record views. */
namespace Automattic\Jetpack\Connection {
 class Client {
  public static $calls = array();
  public static function wpcom_json_api_request_as_blog( $path, $version, $args ) {
   self::$calls[] = compact('path','version','args');
   $mode = $GLOBALS['mode'];
   if ($mode === 'error') { return array('code'=>503,'body'=>''); }
   if ($mode === 'malformed') { return array('code'=>200,'body'=>'{"data":[["2026-11-19",4]]}'); }
   preg_match('~/post/(\d+)~',$path,$match);
   $id = (int) $match[1];
   return array('code'=>200,'body'=>json_encode(array('views'=>$mode === 'empty' ? 0 : ($id===29 ? 26 : 1), 'data'=>array(array('2026-11-19',4)))));
  }
 }
}
namespace {
 define( 'ABSPATH', __DIR__ . '/' );
 define( 'MINUTE_IN_SECONDS', 60 );
 $mode = $argv[1] ?? '';
 $hooks = $routes = $transients = array();
 $options = array( 'gj_jetpack_lifetime_snapshot' => array( 29 => 24 ) );
 if ( $mode === 'cache' ) { $transients['gj_jetpack_lifetime_29'] = array('count'=>26); $options['gj_jetpack_lifetime_snapshot'] = array(29=>26); }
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
 function post_password_required( $id = 0 ) { return $id === 40; }
 function gj_canonical_title( $id ) { return 'Guide ' . ($id === 58 ? 29 : $id); }
 function pll_get_post( $id, $lang ) { return in_array($id,array(29,58),true) ? ($lang === 'ne' ? 58 : 29) : $id; }
 function get_posts( $args ) { return $GLOBALS['mode'] === 'background' ? array(29,58,42,43,44,45,46,47) : array( 29, 58, 20, 30, 40, 42 ); }
 function is_singular( $type ) { return $GLOBALS['mode'] !== 'background'; }
 function is_preview() { return false; }
 function get_queried_object_id() { return 29; }
 function wp_next_scheduled( $hook ) { return false; }
 function wp_schedule_single_event( $time, $hook ) { $GLOBALS['scheduled'][] = array($time,$hook); }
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
 if ($mode === 'background') { gj_refresh_jetpack_destination_counts(); }
 $response = $routes['/destination-views']['callback']();
 $counts = (array) $response->data['counts'];
 if ( in_array($mode, array('error','malformed'),true) ) {
  check($counts === array('Guide 29'=>24), 'Outage retains verified Jetpack snapshot and never substitutes custom counts');
 } elseif ($mode === 'empty') {
  check($counts['Guide 29'] === 0, 'Valid empty Jetpack report resets stale totals to zero');
 } elseif ($mode === 'background') {
  check($counts['Guide 29'] === 26 && count($calls = \Automattic\Jetpack\Connection\Client::$calls) === 5, 'Background refresh is bounded to five canonical guides per batch');
  check(count($scheduled) === 1, 'Remaining guides get a follow-up background refresh');
 } else {
  check( $counts['Guide 29'] === 26, 'Public total matches the Jetpack all-time total, not the old theme counter' );
  check( !isset($counts['Guide 20']) && !isset($counts['Guide 30']) && !isset($counts['Guide 40']), 'Unavailable content is not exposed' );
  check( gj_destination_view_count( 58 ) === 26, 'Both languages share the English guide’s Jetpack total without adding Nepali views' );

 }
 check(gj_most_visited_destinations(array('viewCounts'=>array('Low'=>1,'High'=>26,'Zero'=>0,'Missing'=>99),'urls'=>array('Low'=>'/low','High'=>'/high','Zero'=>'/zero')),2) === array('High','Low'), 'Homepage ranks available guides by Jetpack total and excludes zeros');
 check( $response->headers['Cache-Control'] === 'no-store, max-age=0', 'Browser cache cannot freeze totals' );
 check( in_array('litespeed_control_set_nocache', $GLOBALS['actions'], true) && $response->headers['X-LiteSpeed-Cache-Control'] === 'no-cache', 'LiteSpeed is explicitly told not to cache totals' );
 $calls = \Automattic\Jetpack\Connection\Client::$calls;
 check( count($calls) === ($mode === 'cache' ? 0 : ($mode === 'background' ? 5 : 1)), 'One shared snapshot avoids per-card API calls; cached snapshots require no remote reads' );
 foreach ($calls as $call) {
  check(str_starts_with($call['path'], '/sites/259147541/stats/post/') && $call['version'] === '1.1' && $call['args']['timeout'] === 8, 'Bounded authenticated read uses the same lifetime endpoint as Jetpack admin');
 }

 $before = $options;
 check( $routes['/destination-visit']['callback']()->status === 204 && $options === $before, 'Old cached POSTs are harmless and never increment saved counters' );
 check( !isset($hooks['wp_enqueue_scripts']), 'Independent visit recorder is no longer enqueued' );
 check( !str_contains(gj_destination_views_html(1,'Guide'), ' hidden') && str_contains(gj_destination_views_html(0,'Guide'),' hidden'), 'First view is visible and zero remains hidden' );
 check(str_contains(gj_destination_views_html(1,'A "quoted" guide'),'&quot;quoted&quot;'), 'Destination attributes remain escaped');
}
