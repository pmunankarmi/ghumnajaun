<?php
/** Release regression: editable fields and populated/empty destination sections. */
error_reporting( E_ALL );
set_error_handler( function ( $severity, $message, $file, $line ) {
	throw new RuntimeException( "$message at $file:$line" );
} );
define( 'ABSPATH', __DIR__ . '/' );
$theme = dirname( __DIR__, 2 ) . '/wordpress/ghumnajaun';
$hooks = array();
$groups = array();
$fields = array();
$loop = false;
function add_action( $name, $callback, ...$args ) { $GLOBALS['hooks'][$name][] = $callback; }
function add_filter( ...$args ) {}
function acf_add_options_page( $args ) {}
function acf_add_local_field_group( $group ) { $GLOBALS['groups'][] = $group; }
function get_template_directory() { return $GLOBALS['theme']; }
function get_field( $key, ...$args ) { return $GLOBALS['fields'][$key] ?? false; }
function get_the_ID() { return 42; }
function get_post_field( $key, $id ) { return 'Fixture destination'; }
function get_the_title() { return 'Fixture destination'; }
function the_title() { echo get_the_title(); }
function get_the_content() { return 'Destination introduction.'; }
function has_post_thumbnail() { return false; }
function apply_filters( $name, $value, ...$args ) { return $value; }
function wp_strip_all_tags( $value ) { return strip_tags( $value ); }
function wp_kses_post( $value ) { return $value; }
function wpautop( $value ) { return $value ? '<p>' . $value . '</p>' : ''; }
function esc_html( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $value ) { return esc_html( $value ); }
function esc_url( $value ) { return esc_html( $value ); }
function __( $value, ...$args ) { return $value; }
function esc_html_e( $value, ...$args ) { echo esc_html( $value ); }
function esc_attr_e( $value, ...$args ) { echo esc_attr( $value ); }
function home_url( $path = '/' ) { return 'https://example.test' . $path; }
function get_header() {}
function get_footer() {}
function have_posts() { return ! $GLOBALS['loop']; }
function the_post() { $GLOBALS['loop'] = true; }
function gj_destination_view_count( $id ) { return 1234; }
function gj_destination_views_html( $count ) { return '<span class="destination-views">' . $count . ' views</span>'; }
function gj_related_destinations( $id ) { return array(); }
function gj_site_data() { return array( 'places' => array(), 'urls' => array() ); }
function gj_destination_reading_html( $id ) { return ''; }
function gj_card_image_sizes() { return '100vw'; }
function gj_photo_image( $photo, $args ) { echo '<img src="fixture.webp" alt="Fixture destination">'; }
function gj_transport_html( $text ) { return $text; }
function get_template_part( $slug, $name = null, $args = array() ) {
	$file = get_template_directory() . '/' . $slug . '.php';
	if ( ! is_file( $file ) ) { throw new RuntimeException( 'Missing template: ' . $slug ); }
	require $file;
}
function check( $condition, $message ) {
	if ( ! $condition ) { throw new RuntimeException( $message ); }
	echo "PASS $message\n";
}
require $theme . '/includes/languages.php';
require $theme . '/includes/fields.php';
foreach ( $hooks['acf/init'] as $callback ) { $callback(); }
$schema = array();
function collect_fields( $fields ) {
	foreach ( $fields as $field ) {
		$GLOBALS['schema'][$field['name']] = $field;
		collect_fields( $field['sub_fields'] ?? array() );
	}
}
foreach ( $groups as $group ) { collect_fields( $group['fields'] ); }
foreach ( array( 'activities_heading', 'activities_intro', 'activity_title', 'activity_description', 'faq_heading', 'faq_question', 'faq_answer', 'quick_info_heading', 'quick_info_label', 'quick_info_value', 'quick_info_note', 'best_time_heading', 'best_time_content', 'travel_tips_heading', 'travel_tips_content', 'important_notice_heading', 'important_notice_content', 'nearby_description' ) as $name ) {
	check( isset( $schema[$name], $schema[$name . '_ne'] ), 'English/Nepali fields: ' . $name );
}
check( $schema['section_activities']['label'] === 'Places to visit', 'Original editor section is named Places to visit' );
check( $schema['section_text_activities']['label'] === 'Things to do', 'New editor section is named Things to do' );
check( $schema['quick_info_value']['type'] === 'text', 'Visitor values and units use one short input' );
$fields = array(
	'activities_heading' => 'Things to Do in Panauti',
	'activities_intro' => 'Enjoy the town on foot.',
	'activities' => array( array( 'activity_title' => 'Enjoy a Heritage Walk', 'activity_description' => 'Explore historic streets.' ) ),
	'quick_info' => array( array( 'quick_info_label' => 'Duration', 'quick_info_value' => '45 minutes' ), array( 'quick_info_label' => '', 'quick_info_value' => 'Incomplete row' ) ),
	'quick_info_note' => 'Check the weather before leaving.',
	'faqs' => array( array( 'faq_question' => 'What should I bring?', 'faq_answer' => 'Bring water and a hat.' ), array( 'faq_question' => 'Incomplete FAQ', 'faq_answer' => '' ) ),
	'best_time_content' => 'Early morning is cooler.',
	'travel_tips_content' => 'Carry drinking water.',
	'important_notice_content' => 'The path can be slippery.',
	'history' => 'First paragraph.</p><p>Second paragraph with <a href="https://example.test/source">a source</a>.',
);
ob_start();
require $theme . '/single-destination.php';
$html = ob_get_clean();
foreach ( array( 'gj-experiences', 'Enjoy a Heritage Walk', 'gj-visitor-information-title', '45 minutes', 'gj-faq', 'What should I bring?', 'gj-best-time', 'gj-travel-tips', 'gj-important-notice', 'Second paragraph', 'destination-views' ) as $text ) {
	check( str_contains( $html, $text ), 'Populated destination renders: ' . $text );
}
check( ! str_contains( $html, 'Incomplete row' ) && ! str_contains( $html, 'Incomplete FAQ' ), 'Incomplete rows stay hidden' );
check( strpos( $html, 'Destination introduction.' ) < strpos( $html, 'gj-visitor-information-title' ), 'Quick information follows introduction' );
check( str_contains( $html, 'href="#gj-faq"' ), 'FAQs appear in section navigation' );
check( strpos( $html, 'id="gj-experiences"' ) < strpos( $html, 'id="gj-history"' ), 'Text-only activities precede History' );
$text_section = explode( '</section>', explode( 'id="gj-experiences"', $html )[1] )[0];
check( ! str_contains( $text_section, '<img' ), 'Text-only activities contain no image' );
$fields = array();
$loop = false;
ob_start();
require $theme . '/single-destination.php';
$html = ob_get_clean();
foreach ( array( 'id="gj-experiences"', 'href="#gj-experiences"', 'gj-visitor-information-title', 'id="gj-faq"', 'href="#gj-faq"', 'gj-best-time', 'gj-travel-tips', 'gj-important-notice' ) as $text ) {
	check( ! str_contains( $html, $text ), 'Empty section stays hidden: ' . $text );
}

// Exercise a real destination card, rather than checking a helper in isolation.
$args = array( 'names' => array( 'Fixture destination' ), 'data' => array( 'places' => array( array( 'Fixture destination', 'Temple', 'Family|Friends' ) ), 'urls' => array( 'Fixture destination' => '/destination/fixture/' ), 'photos' => array(), 'viewCounts' => array( 'Fixture destination' => 1234 ) ) );
ob_start();
require $theme . '/template-parts/cards/destinations.php';
$card = ob_get_clean();
preg_match( '~<span class="art">(.*?)</span>\s*<span class="info">~s', $card, $photo );
check( isset( $photo[1] ) && str_contains( $photo[1], 'destination-views' ), 'Card view counter is inside the photo' );
check( substr_count( $card, 'destination-views' ) === 1, 'Card view counter is not duplicated in the footer' );
