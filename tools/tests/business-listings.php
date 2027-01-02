<?php
/** Business requests stay private; listings use exact links, manual publishing and expiry. */
define( 'ABSPATH', __DIR__ );
define( 'MINUTE_IN_SECONDS', 60 );
$hooks = $groups = $meta = $emails = $transients = $records = $registered = array();
$nonce = $admin = true;
$posts = array(
	10 => (object) array( 'ID' => 10, 'post_type' => 'destination', 'post_status' => 'publish', 'post_title' => 'Dhulikhel', 'post_password' => '' ),
	11 => (object) array( 'ID' => 11, 'post_type' => 'destination', 'post_status' => 'publish', 'post_title' => 'Dhulikhel NE', 'post_password' => '' ),
	12 => (object) array( 'ID' => 12, 'post_type' => 'destination', 'post_status' => 'draft', 'post_title' => 'Draft guide', 'post_password' => '' ),
	13 => (object) array( 'ID' => 13, 'post_type' => 'destination', 'post_status' => 'publish', 'post_title' => 'Protected guide', 'post_password' => 'secret' ),
);
function add_action( $hook, $cb, ...$args ) { $GLOBALS['hooks'][$hook][] = $cb; }
function add_filter( ...$args ) {}
function remove_action( ...$args ) {}
function register_post_type( $type, $args ) { $GLOBALS['registered'][$type] = $args; }
function acf_add_local_field_group( $group ) { $GLOBALS['groups'][] = $group; }
function __( $s, ...$args ) { return $s; }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $s ) { return esc_html( $s ); }
function esc_url( $s ) { return esc_html( $s ); }
function esc_html_e( $s, ...$args ) { echo esc_html( $s ); }
function esc_html__( $s, ...$args ) { return esc_html( $s ); }
function esc_attr__( $s, ...$args ) { return esc_attr( $s ); }
function selected( $selected, $current, $echo = true ) { $result = $selected == $current ? ' selected="selected"' : ''; if ( $echo ) { echo $result; } return $result; }
function wp_parse_url( $s ) { return parse_url( $s ); }
function esc_url_raw( $s, ...$args ) { return $s; }
function absint( $n ) { return abs( (int) $n ); }
function get_post( $id ) { return $GLOBALS['posts'][$id] ?? null; }
function get_post_type( $id ) { return get_post( $id )->post_type ?? ''; }
function get_post_status( $id ) { return get_post( $id )->post_status ?? ''; }
function get_post_field( $field, $id ) { return get_post( $id )->$field ?? ''; }
function get_the_title( $p ) { return ( is_object( $p ) ? $p : get_post( $p ) )->post_title; }
function get_permalink( $p ) { return 'https://example.test/destination/' . $p->ID; }
function get_posts( $args ) {
	if ( 'destination' === $args['post_type'] ) { return array_filter( $GLOBALS['posts'], fn ( $p ) => 'destination' === $p->post_type && in_array( $p->post_status, $args['post_status'], true ) ); }
	check( $args['post_status'] === 'publish' && $args['post_type'] === 'gj_business', 'Only published businesses queried' );
	return array_filter( $GLOBALS['posts'], fn ( $p ) => 'gj_business' === $p->post_type );
}
function is_admin() { return $GLOBALS['admin_context'] ?? true; }
function is_preview() { return $GLOBALS['preview'] ?? false; }
function pll_get_post_translations( $id ) { return in_array( $id, array( 10, 11 ) ) ? array( 'en' => 10, 'ne' => 11 ) : array(); }
function gj_is_nepali() { return $GLOBALS['ne'] ?? false; }
function current_time( $format ) { return '20270102'; }
function get_post_meta( $id, $key, $single ) { return $GLOBALS['meta'][$id][$key] ?? ''; }
function update_post_meta( $id, $key, $value ) { $GLOBALS['meta'][$id][$key] = $value; }
function update_field( $field, $value, $id ) { update_post_meta( $id, substr( $field, 9 ), $value ); }
function wp_unslash( $s ) { return $s; }
function wp_slash( $s ) { return $s; }
function sanitize_text_field( $s ) { return trim( strip_tags( $s ) ); }
function sanitize_textarea_field( $s ) { return trim( strip_tags( $s ) ); }
function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_]/', '', strtolower( $s ) ); }
function sanitize_email( $s ) { return filter_var( $s, FILTER_VALIDATE_EMAIL ) ?: ''; }
function is_email( $s ) { return filter_var( $s, FILTER_VALIDATE_EMAIL ); }
function wp_strip_all_tags( $s ) { return strip_tags( $s ); }
function wp_salt() { return 'salt'; }
function get_transient( $key ) { return $GLOBALS['transients'][$key] ?? false; }
function set_transient( $key, $value, $ttl ) { $GLOBALS['transients'][$key] = $value; }
function check_ajax_referer( ...$args ) { return $GLOBALS['nonce']; }
function current_user_can( $cap ) { return $GLOBALS['admin']; }
function has_post_thumbnail( $id ) { return 20 === $id; }
function get_the_post_thumbnail( $id, ...$args ) { return '<img src="business.jpg" alt="Business">'; }
function admin_url( $path ) { return 'https://example.test/wp-admin/' . $path; }
function get_field( ...$args ) { return 'admin@example.test'; }
function wp_mail( ...$args ) { $GLOBALS['emails'][] = $args; return true; }
function wp_insert_post( $post, $error ) {
	$id = 100 + count( $GLOBALS['records'] ); $GLOBALS['records'][$id] = $post;
	$GLOBALS['posts'][$id] = (object) array_merge( $post, array( 'ID' => $id, 'post_password' => '' ) );
	$GLOBALS['meta'][$id] = $post['meta_input'] ?? array();
	return $id;
}
class WP_Error { public function __construct( public $code, public $message ) {} }
function is_wp_error( $v ) { return $v instanceof WP_Error; }
class Result extends Exception { public function __construct( public $success, public $status, public $data ) {} }
function wp_send_json_error( $data, $status ) { throw new Result( false, $status, $data ); }
function wp_send_json_success( $data = null ) { throw new Result( true, 200, $data ); }
function check( $condition, $label ) { if ( ! $condition ) throw new RuntimeException( $label ); echo "PASS $label\n"; }
$theme = dirname( __DIR__, 2 ) . '/wordpress/ghumnajaun';
require $theme . '/includes/contact.php';
require $theme . '/includes/businesses.php';
require $theme . '/includes/business-requests.php';
foreach ( $hooks['init'] as $callback ) { $callback(); }
foreach ( $hooks['acf/init'] as $callback ) { $callback(); }
check( $registered['gj_business']['show_ui'] && ! $registered['gj_business']['publicly_queryable'] && ! $registered['gj_business']['show_in_rest'] && $registered['gj_business']['capabilities']['publish_posts'] === 'manage_options', 'Business records admin-only with no public endpoint' );
$fields = array_column( $groups[0]['fields'], null, 'name' );
check( $fields['business_destinations']['type'] === 'relationship' && $fields['business_featured']['default_value'] === 0 && $fields['business_expiry']['type'] === 'date_picker', 'Editable ACF relationship, free default and featuring expiry' );
function request( $overrides = array() ) {
	$_POST = array_merge( array( 'destination_id' => '10', 'business_name' => 'Test hotel', 'business_type' => 'hotel', 'name' => 'Owner', 'phone' => '+977 9800000000', 'email' => 'owner@example.test', 'url' => 'https://example.test/hotel', 'location' => 'Dhulikhel', 'body' => 'A verified business request.' ), $overrides );
	try { gj_send_business_request(); } catch ( Result $r ) { return $r; } throw new RuntimeException( 'No JSON response' );
}
$nonce = false; check( request()->status === 403, 'Business request requires nonce' ); $nonce = true;
foreach ( array( array('destination_id'=>'12'), array('destination_id'=>'13'), array('business_type'=>'bad'), array('phone'=>'bad'), array('url'=>'javascript:alert(1)'), array('url'=>'https://u@example.test'), array('email'=>'bad'), array('website'=>'spam'), array('business_name'=>array('bad')), array('body'=>'') ) as $invalid ) {
	check( request( $invalid )->status === 422, 'Invalid request rejected' );
}
check( request()->success && count( $records ) === 1 && $records[100]['post_type'] === 'gj_submission' && $records[100]['post_status'] === 'private', 'Valid request creates only a private contact submission' );
check( gj_contact_submission_topic( 100 ) === 'Business listing request' && $meta[100]['_gj_mail_status'] === 'sent' && str_contains( $emails[0][2], 'Review submission:' ), 'Topic and admin mail notification recorded with review link' );
$admin = false; check( is_wp_error( gj_business_create_draft( 100 ) ), 'Non-admin cannot create listing draft' ); $admin = true;
$id = gj_business_create_draft( 100 );
check( $id === 101 && $records[101]['post_status'] === 'draft' && $meta[101]['business_featured'] === 0 && $meta[101]['business_destinations'] === array('10') && ! isset( $meta[101]['business_phone'], $meta[101]['_gj_sender_email'] ), 'Admin creates free draft without copying private contact data' );
check( gj_business_create_draft( 100 ) === 101 && count( $records ) === 2 && gj_business_request_status( 100 ) === 'Draft / review', 'Repeated draft action reopens same listing' );
foreach ( array( 20, 21, 22, 23, 24, 25 ) as $n ) {
	$posts[$n] = (object) array( 'ID' => $n, 'post_type' => 'gj_business', 'post_status' => $n === 24 ? 'draft' : 'publish', 'post_title' => 'Business ' . $n, 'post_password' => $n === 25 ? 'protected' : '' );
	$meta[$n] = array( 'business_destinations' => array( $n === 23 ? '110' : '10' ), 'business_type' => 'hotel', 'business_description' => 'Description', 'business_featured' => 20 === $n || 22 === $n, 'business_expiry' => 22 === $n ? '20270101' : '', 'business_priority' => 21 === $n ? 10 : 0 );
}
$result = gj_destination_businesses( 11 );
check( array_column( $result['free'], 'ID' ) === array(21,22) && array_column( $result['featured'], 'ID' ) === array(20), 'Linked translations share exact approved businesses; expired returns to free, drafts/protected/unrelated omitted' );
$meta[21]['business_phone'] = '+977 9800000000'; $meta[21]['business_whatsapp'] = '+977 9800000000'; $meta[21]['business_website'] = 'https://example.test/private-free'; $meta[21]['business_maps'] = 'https://example.test/maps-free';
$meta[20]['business_phone'] = '+977 9810000000'; $meta[20]['business_whatsapp'] = '+977 9810000000'; $meta[20]['business_website'] = 'https://example.test/featured';
$args = array( 'groups' => $result ); ob_start(); require $theme . '/template-parts/destination/business-listings.php'; $html = ob_get_clean();
check( strpos( $html, 'Local businesses' ) < strpos( $html, 'Featured businesses' ) && str_contains( $html, 'business.jpg' ) && ! str_contains( $html, 'Business 24' ), 'Free listings precede featured cards and image without leaking drafts' );
$free_html = explode( 'trip-business-featured', $html )[0];
check( str_contains( $free_html, 'trip-business-list-row' ) && ! str_contains( $free_html, 'trip-business-card' ) && ! str_contains( $free_html, 'tel:' ) && ! str_contains( $free_html, 'private-free' ) && ! str_contains( $free_html, 'maps-free' ) && ! str_contains( $free_html, 'wa.me' ), 'Free listings are simple rows with no contact details or links' );
check( str_contains( $html, 'tel:+9779810000000' ) && str_contains( $html, 'https://wa.me/9779810000000' ) && str_contains( $html, 'https://example.test/featured' ), 'Featured cards retain approved contact links' );
check( gj_destination_businesses( 12 ) === array('free'=>array(),'featured'=>array()) && ! gj_business_section_available( 13 ), 'No business form or listing on draft or protected destination' );
$meta[21]['business_destinations'][] = '12';
$preview = true;
check( array_column( gj_destination_businesses( 12 )['free'], 'ID' ) === array( 21 ) && ! gj_business_section_available( 12 ), 'An authorized draft preview shows only approved linked listings, never the request form' );
check( ! gj_business_listings_available( 13 ) && ! gj_business_section_available( 13 ), 'Password-protected destination stays excluded in preview' );
$admin = false;
check( gj_destination_businesses( 12 ) === array( 'free' => array(), 'featured' => array() ) && ! gj_business_listings_available( 10 ), 'Unauthorized preview cannot display listings or the request form' );
$admin = true; $preview = false;
check( gj_destination_businesses( 12 ) === array( 'free' => array(), 'featured' => array() ), 'Draft business listings never appear outside the authorized preview' );

$choices = gj_business_admin_destination_choices();
check( $choices === array( 10 => 'Dhulikhel', 12 => 'Draft guide (draft)', 13 => 'Protected guide' ), 'Admin filter includes drafts, sorts titles and avoids duplicate translated guides' );
$_GET['gj_destination'] = '11';
ob_start(); foreach ( $hooks['restrict_manage_posts'] as $callback ) { $callback( 'gj_business', 'top' ); } $dropdown = ob_get_clean();
check( str_contains( $dropdown, 'All destinations' ) && str_contains( $dropdown, 'value="10" selected="selected"' ) && ! str_contains( $dropdown, 'Dhulikhel NE' ), 'Admin dropdown recognizes either language and selects the canonical option' );
ob_start(); foreach ( $hooks['restrict_manage_posts'] as $callback ) { $callback( 'post', 'top' ); $callback( 'gj_business', 'bottom' ); } $dropdown_elsewhere = ob_get_clean();
check( '' === $dropdown_elsewhere, 'Admin dropdown is limited to the top of the Businesses list' );
$clause = gj_business_admin_destination_meta_clause( gj_business_destination_ids( array( 10 ) ) );
$matches = fn ( $values ) => preg_match( '~' . $clause['value'] . '~', serialize( $values ) ) === 1;
check( $matches( array( '10' ) ) && $matches( array( 88, 11 ) ) && $matches( array( '88', 10, '99' ) ) && $matches( array( 88, '11' ) ), 'Filter matches exact linked IDs with either string or integer ACF serialization' );
check( ! $matches( array( '110', '111' ) ) && ! $matches( array_fill( 0, 14, 99 ) ) && ! $matches( array( 99, 101, 111 ) ), 'Filter does not match partial IDs or numeric serialized array indexes' );
class Business_Admin_Query {
	public $vars; public $main;
	public function __construct( $vars, $main = true ) { $this->vars = $vars; $this->main = $main; }
	public function get( $key ) { return $this->vars[$key] ?? null; }
	public function set( $key, $value ) { $this->vars[$key] = $value; }
	public function is_main_query() { return $this->main; }
}
$pagenow = 'edit.php';
$existing = array( array( 'key' => 'business_featured', 'value' => '1' ) );
$query = new Business_Admin_Query( array( 'post_type' => 'gj_business', 'meta_query' => $existing, 's' => 'hotel', 'post_status' => 'draft' ) );
foreach ( $hooks['pre_get_posts'] as $callback ) { $callback( $query ); }
check( $query->get( 'meta_query' ) === array( 'relation' => 'AND', $existing, gj_business_admin_destination_meta_clause( array( 11, 10 ) ) ) && 'hotel' === $query->get( 's' ) && 'draft' === $query->get( 'post_status' ), 'Destination admin filter combines with existing status, search and meta constraints' );
foreach ( array( new Business_Admin_Query( array( 'post_type' => 'post' ) ), new Business_Admin_Query( array( 'post_type' => 'gj_business' ), false ) ) as $unrelated ) {
	foreach ( $hooks['pre_get_posts'] as $callback ) { $callback( $unrelated ); }
	check( null === $unrelated->get( 'meta_query' ), 'Unrelated and secondary queries remain unchanged' );
}
foreach ( array( '0', '10x', array( 10 ), '20' ) as $bad ) { $_GET['gj_destination'] = $bad; check( 0 === gj_business_admin_destination_filter_id(), 'Invalid destination filter is ignored' ); }
unset( $_GET['gj_destination'] );
for ( $i = 0; $i < 4; $i++ ) { request(); }
check( request()->status === 429, 'Requests share contact abuse limit' );
