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
function get_post_field( $key, $id ) { return 'post_password' === $key ? ( ( $GLOBALS['fixture_protected'] ?? false ) ? 'secret' : '' ) : 'Fixture destination'; }
function get_the_title() { return 'Fixture destination'; }
function the_title() { echo get_the_title(); }
function get_the_content() { return 'Destination introduction.'; }
function has_post_thumbnail( ...$args ) { return false; }
function wp_attachment_is_image( $id ) { return $id > 0; }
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
function esc_attr__( $value, ...$args ) { return esc_attr( $value ); }
function admin_url( $path ) { return 'https://example.test/wp-admin/' . $path; }
function home_url( $path = '/' ) { return 'https://example.test' . $path; }
function is_singular( $type = '' ) { return $type === '' || $type === ( $GLOBALS['fixture_type'] ?? 'destination' ); }
function get_post_status( $id ) { return $GLOBALS['fixture_status'] ?? 'publish'; }
function post_password_required( $id ) { return $GLOBALS['fixture_protected'] ?? false; }
function is_preview() { return $GLOBALS['fixture_preview'] ?? false; }
function current_user_can( $cap, ...$args ) { return $GLOBALS['fixture_edit_permission'] ?? false; }
function gj_external_seo() { return $GLOBALS['fixture_external_seo'] ?? false; }
function get_permalink( $id ) { return 'https://example.test/destination/fixture/'; }
function get_bloginfo( $key ) { return $GLOBALS['fixture_language'] ?? 'en-US'; }
function wp_json_encode( $value, $flags = 0 ) { return json_encode( $value, $flags | JSON_THROW_ON_ERROR ); }
function wp_get_attachment_image( $id, ...$args ) {
 if ( ! $id || in_array( $id, $GLOBALS['withheld_photos'] ?? array(), true ) ) { return ''; }
 $attributes = '';
 foreach ( $args[2] ?? array() as $name => $value ) { $attributes .= ' ' . $name . '="' . esc_attr( $value ) . '"'; }
 return '<img src="fixture-' . $id . '.jpg" alt="Fixture"' . $attributes . '>';
}
function get_post_meta( $id, $key = '', $single = false ) { return ''; }
function get_post_type( $id ) { return 'destination'; }
function absint( $id ) { return abs( (int) $id ); }
function get_posts( $args ) { return array(); }
function wp_get_attachment_caption( $id ) { return ''; }
function wp_get_original_image_url( $id ) { return 'https://example.test/image-' . $id . '.jpg'; }
function get_the_terms( $id, $taxonomy ) { return false; }
function is_wp_error( $value ) { return false; }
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
require $theme . '/includes/faqs.php';
require $theme . '/includes/destination-sections.php';
require $theme . '/includes/destination-feedback.php';
require $theme . '/includes/businesses.php';
foreach ( $hooks['acf/init'] as $callback ) { $callback(); }
$schema = array();
function collect_fields( $fields ) {
	foreach ( $fields as $field ) {
		$GLOBALS['schema'][$field['name']] = $field;
		collect_fields( $field['sub_fields'] ?? array() );
	}
}
foreach ( $groups as $group ) { collect_fields( $group['fields'] ); }
$blog_group = array_values( array_filter( $groups, fn ( $group ) => $group['key'] === 'group_gj_blog_faq' ) )[0];
check( $blog_group['location'][0][0]['value'] === 'post' && $blog_group['show_in_rest'], 'Blog FAQs use the classic post editor and ACF REST' );
foreach ( array( 'blog_faq_heading', 'blog_faq_question', 'blog_faq_answer' ) as $name ) {
	check( isset( $schema[$name] ) && ! isset( $schema[$name . '_ne'] ), 'Independent translated blog field: ' . $name );
}
foreach ( array( 'activities_heading', 'activities_intro', 'activity_title', 'activity_description', 'faq_heading', 'faq_question', 'faq_answer', 'quick_info_heading', 'quick_info_label', 'quick_info_value', 'quick_info_note', 'best_time_heading', 'best_time_content', 'travel_tips_heading', 'travel_tips_content', 'important_notice_heading', 'important_notice_content', 'nearby_description' ) as $name ) {
	check( isset( $schema[$name], $schema[$name . '_ne'] ), 'English/Nepali fields: ' . $name );
}
check( $schema['section_activities']['label'] === 'Places to visit', 'Original editor section is named Places to visit' );
check( $schema['section_text_activities']['label'] === 'Things to do', 'New editor section is named Things to do' );
check( $schema['quick_info_value']['type'] === 'text', 'Visitor values and units use one short input' );
check( $schema['hero_slides']['type'] === 'repeater' && $schema['hero_slide_image']['type'] === 'image' && $schema['hero_slide_caption']['type'] === 'text' && $schema['hero_slide_caption_ne']['type'] === 'text', 'Hero repeater pairs Media Library images with short English/Nepali captions' );
check( $schema['hero_image']['key'] === 'field_gj_hero_image', 'Existing hero image field key is preserved' );
foreach ( array( 'activities_intro', 'activity_description', 'activities_intro_ne', 'activity_description_ne' ) as $name ) {
	check( $schema[$name]['type'] === 'wysiwyg' && $schema[$name]['media_upload'] === 1, 'Existing editor supports inline media: ' . $name );
}
check( ! isset( $schema['activity_image'] ), 'Things to do needs no separate image field' );
foreach ( array( 'facilities', 'facilities_ne', 'bus', 'bus_ne', 'car', 'car_ne', 'transport_intro', 'transport_intro_ne', 'motorcycle', 'motorcycle_ne', 'transport_tips', 'transport_tips_ne' ) as $name ) {
 check( $schema[$name]['type'] === 'wysiwyg' && $schema[$name]['media_upload'] === 1, 'Travel field uses the classic rich editor: ' . $name );
}
foreach ( array( 'motorcycle_heading', 'motorcycle_heading_ne', 'transport_tips_heading', 'transport_tips_heading_ne' ) as $name ) {
 check( $schema[$name]['type'] === 'text', 'Optional travel heading is editable: ' . $name );
}
check( $schema['transport_first']['choices']['motorcycle'] === 'By motorcycle' && $schema['transport_first']['default_value'] === 'bus', 'Motorcycle is selectable without changing the default order' );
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
check( str_contains( $html, 'id="gj-feedback"' ) && str_contains( $html, 'name="destination_id" value="42"' ), 'Public destination displays feedback disclosure with the correct ID' );
preg_match_all( '~<script type="application/ld\+json">(.*?)</script>~s', $html, $json_scripts );
$faq_schemas = array_values( array_filter( array_map( fn ( $json ) => json_decode( $json, true, 512, JSON_THROW_ON_ERROR ), $json_scripts[1] ), fn ( $schema ) => ( $schema['@type'] ?? '' ) === 'FAQPage' ) );
check( count( $faq_schemas ) === 1, 'Exactly one FAQPage accompanies the visible FAQs' );
check( $faq_schemas[0]['mainEntity'][0]['name'] === 'What should I bring?' && count( $faq_schemas[0]['mainEntity'] ) === 1, 'Schema includes only the complete visible question' );
preg_match( '~<div class="faq-answer">(.*?)</div>~s', $html, $visible_answer );
check( $faq_schemas[0]['mainEntity'][0]['acceptedAnswer']['text'] === $visible_answer[1], 'Schema answer exactly matches the rendered answer' );
check( ! str_contains( $html, 'Incomplete row' ) && ! str_contains( $html, 'Incomplete FAQ' ), 'Incomplete rows stay hidden' );
check( strpos( $html, 'Destination introduction.' ) < strpos( $html, 'gj-visitor-information-title' ), 'Quick information follows introduction' );
check( str_contains( $html, 'href="#gj-faq"' ), 'FAQs appear in section navigation' );
check( strpos( $html, 'id="gj-experiences"' ) < strpos( $html, 'id="gj-history"' ), 'Things to do precedes History' );
$saved_fields = $fields;
$fields['dining_stays'] = array(
	array( 'venue_kind' => 'meal', 'venue_stage' => '', 'venue_title' => 'General dining advice', 'venue_description' => 'Local food options.', 'venue_url' => '', 'venue_links' => array() ),
	array( 'venue_kind' => 'meal', 'venue_stage' => '', 'venue_title' => 'General cafe advice', 'venue_description' => 'Options for a break.', 'venue_url' => '', 'venue_links' => array() ),
	array( 'venue_kind' => 'meal', 'venue_stage' => '', 'venue_title' => 'General picnic advice', 'venue_description' => 'Plan a picnic.', 'venue_url' => '', 'venue_links' => array() ),
	array( 'venue_kind' => 'stay', 'venue_title' => 'Plan a 2-Day, 1-Night Trip', 'venue_description' => 'Stay overnight.', 'venue_url' => '', 'venue_links' => array() ),
	array( 'venue_kind' => 'stay', 'venue_title' => 'Existing linked stay', 'venue_description' => 'Accommodation advice.', 'venue_url' => 'https://example.test/stay', 'venue_links' => array() ),
);
ob_start(); get_template_part( 'template-parts/destination/eat-and-stay' ); $dining_html = ob_get_clean();
check( substr_count( $dining_html, 'class="trip-card"' ) === 3 && strpos( $dining_html, 'General picnic advice' ) < strpos( $dining_html, 'Stay nearby' ), 'Three saved general information cards precede the stay section' );
check( str_contains( $dining_html, 'class="trip-stay-editorial"' ) && ! str_contains( $dining_html, 'href=""' ) && str_contains( $dining_html, 'href="https://example.test/stay"' ), 'Editorial stays have no empty website link; valid existing website links remain' );
ob_start(); get_template_part( 'template-parts/destination/eat-and-stay', null, array( 'business_groups' => array( 'free' => array( (object) array( 'ID' => 99, 'post_title' => 'Local business fixture' ) ), 'featured' => array() ) ) ); $directory_html = ob_get_clean();
check( strpos( $directory_html, 'Stay nearby' ) < strpos( $directory_html, 'Local businesses' ) && strpos( $directory_html, 'Local businesses' ) < strpos( $directory_html, 'Feature your business' ) && str_contains( $directory_html, 'trip-business-list-row' ), 'General dining, stay information and free listings render before the listing request form' );
$fields = $saved_fields;
$text_section = explode( '</section>', explode( 'id="gj-experiences"', $html )[1] )[0];
check( ! str_contains( $text_section, '<img' ), 'Existing plain-text activities render without added images' );
// Images and formatted subheadings belong inside the existing editor content.
$fields['activities_intro'] = '<p>Choose an activity.</p><img src="intro.jpg" alt="Activity zones" width="1200" height="800">';
$fields['activities'][0]['activity_description'] = '<h4>Post Office</h4><p>Prepare a letter.</p><img src="post-office.jpg" alt="Post office activity" width="1200" height="800">';
$loop = false;
ob_start();
require $theme . '/single-destination.php';
$editor_html = ob_get_clean();
check( str_contains( $editor_html, '<h4>Post Office</h4>' ) && str_contains( $editor_html, '<img src="post-office.jpg"' ), 'Description renders formatted content and inline images' );
check( str_contains( $editor_html, '<img src="intro.jpg"' ), 'Introduction renders inline media' );
check( str_contains( $editor_html, 'class="wp-content"' ), 'Editor content uses responsive image styles' );
$fields = array();
$loop = false;
ob_start();
require $theme . '/single-destination.php';
$html = ob_get_clean();
foreach ( array( 'FAQPage', 'id="gj-experiences"', 'href="#gj-experiences"', 'gj-visitor-information-title', 'id="gj-faq"', 'href="#gj-faq"', 'gj-best-time', 'gj-travel-tips', 'gj-important-notice', 'id="gj-visit"', 'href="#gj-visit"', 'id="gj-getting"', 'href="#gj-getting"', 'id="gj-day"', 'href="#gj-day"', 'gj-related-title' ) as $text ) {
	check( ! str_contains( $html, $text ), 'Empty section stays hidden: ' . $text );
}

// Empty Places to visit must not survive through gallery or reference fallbacks.
$fields = array( 'gallery' => array( 12, 13 ), 'feature_image' => 13, 'guide_links' => array( array( 'guide_link_label' => 'Retained reference', 'guide_link_url' => 'https://example.test/reference' ) ), 'stops' => array( array( 'stop_title' => '  ', 'stop_description' => '' ) ) );
$loop = false;
ob_start();
require $theme . '/single-destination.php';
$empty_places = ob_get_clean();
check( ! str_contains( $empty_places, 'id="gj-things"' ) && ! str_contains( $empty_places, 'href="#gj-things"' ), 'Removed place rows hide section and navigation despite gallery and references' );
ob_start();
get_template_part( 'template-parts/destination/things-to-do' );
check( ob_get_clean() === '', 'Places template independently suppresses an empty section' );
$fields['stops'] = array( array( 'stop_title' => 'A real place', 'stop_description' => 'A saved place description.' ) );
$loop = false;
ob_start();
require $theme . '/single-destination.php';
$populated_places = ob_get_clean();
check( str_contains( $populated_places, 'id="gj-things"' ) && str_contains( $populated_places, 'href="#gj-things"' ) && str_contains( $populated_places, 'A real place' ), 'Populated Places to visit retains section, navigation and content' );
check( str_contains( $populated_places, 'data-trip-feature-photo-link href="https://example.test/image-13.jpg"' ) && str_contains( $populated_places, 'data-trip-photo="media-13"' ), 'The feature photo links to its original image and carries its attachment key' );
$withheld_photos = array( 13 );
ob_start(); get_template_part( 'template-parts/destination/things-to-do' ); $withheld_feature = ob_get_clean();
check( ! str_contains( $withheld_feature, 'data-trip-feature-photo-link' ) && ! str_contains( $withheld_feature, 'https://example.test/image-13.jpg' ), 'Withheld feature photos never expose an original-image link' );
$withheld_photos = array();

// Jump KTM: retain directions while empty planning/dining/day sections stay hidden.
$fields = array( 'visit_notes' => '<p>&nbsp;</p>', 'meal_note' => '  ', 'day_plan' => array( array( 'stage_title' => '', 'stage_description' => '' ) ), 'related' => array( 29 ), 'bus' => 'Take the bus to Jhamsikhel.' );
$loop = false;
ob_start(); require $theme . '/single-destination.php'; $jump = ob_get_clean();
foreach ( array( 'gj-visit', 'gj-day' ) as $id ) { check( ! str_contains( $jump, 'id="' . $id . '"' ) && ! str_contains( $jump, 'href="#' . $id . '"' ), 'Jump-style empty section and navigation hidden: ' . $id ); }
check( str_contains( $jump, 'id="gj-eat"' ) && str_contains( $jump, 'href="#gj-eat"' ) && str_contains( $jump, 'Feature your business' ) && ! str_contains( $jump, 'Local businesses' ) && ! str_contains( $jump, 'Featured businesses' ), 'Business form and navigation are available even without dining content; empty listing groups are hidden' );
check( str_contains( $jump, 'id="gj-getting"' ) && str_contains( $jump, 'href="#gj-getting"' ) && str_contains( $jump, 'Take the bus' ) && ! str_contains( $jump, '>By car<' ), 'Populated bus directions stay visible without an empty car subsection' );
check( gj_destination_has_content( '<img src="photo.jpg" alt="Photo">' ), 'Image-only editor content remains visible' );
$fields = array( 'visit_notes_ne' => 'भ्रमणअघि जानकारी लिनुहोस्।', 'facilities' => 'Seating is available.', 'meal_note' => 'Lunch nearby.', 'day_plan' => array( array( 'stage_title' => 'Morning', 'stage_description' => 'Visit the centre.' ) ) );
$loop = false;
ob_start(); require $theme . '/single-destination.php'; $populated = ob_get_clean();
foreach ( array( 'gj-visit', 'gj-eat', 'gj-day' ) as $id ) { check( str_contains( $populated, 'id="' . $id . '"' ) && str_contains( $populated, 'href="#' . $id . '"' ), 'Populated section and navigation retained: ' . $id ); }
check( ! str_contains( $populated, '>Nearby stops<' ) && ! str_contains( $populated, '>Before you go<' ), 'Empty nested cards stay hidden' );
$fields = array( 'visit_heading' => 'Plan your Dhulikhel visit', 'visit_notes' => '<p>Start with <a href="https://example.test/destination/dhulikhel/">the destination guide</a>.</p><p>Allow time for a walk.</p>' );
ob_start(); require $theme . '/template-parts/destination/plan-your-visit.php'; $visit_html = ob_get_clean();
check( str_contains( $visit_html, 'Plan your Dhulikhel visit' ) && str_contains( $visit_html, 'trip-visit-notes wp-content' ), 'Visit planning retains the custom heading and styles editor content' );
check( ! str_contains( $visit_html, 'Before you go' ) && str_contains( $visit_html, '<a href="https://example.test/destination/dhulikhel/">the destination guide</a>' ) && str_contains( $visit_html, '<p>Allow time for a walk.</p>' ), 'No automatic Before you go heading; saved paragraphs and links remain' );
$fields['visit_notes'] = '<h3>Before you go</h3><p>My own saved advice.</p>';
ob_start(); require $theme . '/template-parts/destination/plan-your-visit.php'; $authored_visit_html = ob_get_clean();
check( substr_count( $authored_visit_html, 'Before you go' ) === 1 && str_contains( $authored_visit_html, 'My own saved advice.' ), 'An explicitly authored heading is retained rather than removing stored content' );
$fields = array( 'facilities' => '<p><strong>Accessible entrance</strong></p><ul><li>Seating available.</li></ul><p><a href="https://example.test/access/">Access details</a></p>' );
ob_start(); require $theme . '/template-parts/destination/plan-your-visit.php'; $facilities_html = ob_get_clean();
check( str_contains( $facilities_html, '<strong>Accessible entrance</strong>' ) && str_contains( $facilities_html, '<ul><li>Seating available.</li></ul>' ) && str_contains( $facilities_html, '<a href="https://example.test/access/">Access details</a>' ), 'Facilities editor formatting renders as paragraphs, lists and links' );
$fields = array( 'transport_heading' => 'Getting to the Four Binayak Temples', 'transport_intro' => '<p><strong>Hire a taxi for the day.</strong></p>', 'transport_first' => 'car', 'car_heading' => 'By Taxi or Private Vehicle', 'bus_heading' => 'By Public Bus', 'car' => '<p>Surya → Jal → Ashok → Chandra.</p>', 'bus' => '<ul><li><strong>Surya Binayak:</strong> Allow time to walk.</li></ul>' );
ob_start(); require $theme . '/template-parts/destination/plan-your-visit.php'; $transport_html = ob_get_clean();
check( str_contains( $transport_html, '<strong>Hire a taxi for the day.</strong>' ) && str_contains( $transport_html, '<ul><li><strong>Surya Binayak:</strong> Allow time to walk.</li></ul>' ), 'Transport introduction and editor markup render without escaping' );
check( strpos( $transport_html, 'Hire a taxi' ) < strpos( $transport_html, 'By Taxi or Private Vehicle' ) && strpos( $transport_html, 'By Taxi or Private Vehicle' ) < strpos( $transport_html, 'By Public Bus' ), 'Editable transport introduction and mode order match the supplied copy' );
$fields = array( 'transport_intro' => 'Plan the whole circuit.' );
check( gj_destination_sections( 42 )['getting'], 'An introduction-only transport section stays visible' );

// Optional motorcycle and travel advice belong in Getting there, not visitor information.
$fields = array( 'motorcycle' => '<p>Ride via the main road. <a href="https://example.test/route">See route</a></p>' );
$loop = false;
ob_start(); require $theme . '/single-destination.php'; $motorcycle_html = ob_get_clean();
check( str_contains( $motorcycle_html, 'id="gj-getting"' ) && str_contains( $motorcycle_html, 'href="#gj-getting"' ) && str_contains( $motorcycle_html, '<h3>By motorcycle</h3>' ) && str_contains( $motorcycle_html, '<a href="https://example.test/route">See route</a>' ), 'Motorcycle-only directions render with a section, navigation and saved link' );
check( ! str_contains( $motorcycle_html, '>By bus<' ) && ! str_contains( $motorcycle_html, '>By car<' ) && ! str_contains( $motorcycle_html, 'class="trip-transport-tips"' ), 'Empty transport modes and tips are hidden' );
$fields = array( 'bus' => 'Bus directions.', 'car' => 'Car directions.', 'motorcycle' => 'Motorcycle directions.', 'motorcycle_heading' => 'By motorbike', 'transport_tips_heading' => 'Road advice', 'transport_tips' => '<ul><li>Check conditions.</li></ul><a href="https://example.test/advice">More advice</a>' );
foreach ( array( 'bus' => array( 'By bus', 'By car', 'By motorbike' ), 'car' => array( 'By car', 'By bus', 'By motorbike' ), 'motorcycle' => array( 'By motorbike', 'By bus', 'By car' ) ) as $first => $expected ) {
 $fields['transport_first'] = $first;
 ob_start(); require $theme . '/template-parts/destination/plan-your-visit.php'; $ordered_transport = ob_get_clean();
 $positions = array_map( fn ( $heading ) => strpos( $ordered_transport, '<h3>' . $heading . '</h3>' ), $expected );
 check( ! in_array( false, $positions, true ) && $positions[0] < $positions[1] && $positions[1] < $positions[2], 'Travel mode order and editable motorcycle heading: ' . $first );
 check( $positions[2] < strpos( $ordered_transport, '<h3>Road advice</h3>' ) && strpos( $ordered_transport, 'More advice' ) < strpos( $ordered_transport, 'data-trip-travel-links' ) && str_contains( $ordered_transport, '<ul><li>Check conditions.</li></ul>' ), 'Rich travel tips appear after directions and before petrol/charging links' );
}
$fields = array( 'transport_tips' => 'Check the route.', 'travel_tips_content' => 'Existing visitor advice.' );
$loop = false;
ob_start(); require $theme . '/single-destination.php'; $tips_only = ob_get_clean();
check( str_contains( $tips_only, 'id="gj-getting"' ) && str_contains( $tips_only, 'href="#gj-getting"' ) && str_contains( $tips_only, '<h3>Travel tips</h3>' ), 'Getting there remains visible with just travel tips' );
check( str_contains( $tips_only, 'id="gj-travel-tips"' ) && str_contains( $tips_only, 'Existing visitor advice.' ), 'Separate visitor information and travel tips remain intact' );
$fields = array( 'motorcycle_heading' => 'By motorbike', 'motorcycle' => '<p>&nbsp;</p>', 'transport_tips_heading' => 'Road advice', 'transport_tips' => ' ' );
check( ! gj_destination_sections( 42 )['getting'], 'Blank motorcycle and tips editors do not trigger Getting there, even with saved headings' );
$fields = gj_localized_values( array( 'motorcycle' => 'Motorcycle directions.', 'motorcycle_ne' => 'मुख्य सडकबाट जानुहोस्।', 'motorcycle_heading' => 'By motorcycle', 'motorcycle_heading_ne' => 'मोटरसाइकलबाट', 'transport_tips' => 'Road advice.', 'transport_tips_ne' => 'सडकको अवस्था बुझ्नुहोस्।', 'transport_tips_heading' => 'Travel tips', 'transport_tips_heading_ne' => 'यात्रा सुझावहरू' ) );
ob_start(); require $theme . '/template-parts/destination/plan-your-visit.php'; $localized_transport = ob_get_clean();
check( str_contains( $localized_transport, '<h3>मोटरसाइकलबाट</h3>' ) && str_contains( $localized_transport, 'मुख्य सडकबाट जानुहोस्।' ) && str_contains( $localized_transport, '<h3>यात्रा सुझावहरू</h3>' ) && str_contains( $localized_transport, 'सडकको अवस्था बुझ्नुहोस्।' ) && ! str_contains( $localized_transport, 'Motorcycle directions.' ), 'Nepali motorcycle and travel tips use the existing bilingual field workflow' );



// Exercise a real destination card, rather than checking a helper in isolation.
$args = array( 'names' => array( 'Fixture destination' ), 'data' => array( 'places' => array( array( 'Fixture destination', 'Temple', 'Family|Friends' ) ), 'urls' => array( 'Fixture destination' => '/destination/fixture/' ), 'photos' => array(), 'viewCounts' => array( 'Fixture destination' => 1234 ) ) );
ob_start();
require $theme . '/template-parts/cards/destinations.php';
$card = ob_get_clean();
preg_match( '~<span class="art">(.*?)</span>\s*<span class="info">~s', $card, $photo );
check( isset( $photo[1] ) && str_contains( $photo[1], 'destination-views' ), 'Card view counter is inside the photo' );
check( substr_count( $card, 'destination-views' ) === 1, 'Card view counter is not duplicated in the footer' );

// Optional/blocked contexts must not output FAQPage; translations use the page's copy.
$fields = array( 'faqs' => array( array( 'faq_question' => '   ', 'faq_answer' => 'Answer' ), array( 'faq_question' => 'Empty answer', 'faq_answer' => '<p>&nbsp;</p>' ) ) );
check( gj_destination_faqs( 42 ) === array(), 'Whitespace-only answers and empty questions are excluded' );
$fields = array( 'faqs' => array( array( 'faq_question' => 'के ल्याउनुपर्छ?', 'faq_answer' => 'पानी ल्याउनुहोस्।' ) ) );
$fixture_language = 'ne-NP';
function render_fixture_faq() {
 ob_start();
 get_template_part( 'template-parts/destination/faq' );
 return ob_get_clean();
}
$translated = render_fixture_faq();
preg_match( '~<script type="application/ld\+json">(.*?)</script>~s', $translated, $json_script );
$translated_schema = json_decode( $json_script[1], true, 512, JSON_THROW_ON_ERROR );
check( $translated_schema['inLanguage'] === 'ne-NP' && $translated_schema['mainEntity'][0]['name'] === 'के ल्याउनुपर्छ?', 'FAQ schema uses the displayed language and translated copy' );
foreach ( array( 'fixture_protected', 'fixture_preview', 'fixture_external_seo' ) as $flag ) {
 $GLOBALS[$flag] = true;
 check( ! str_contains( render_fixture_faq(), 'FAQPage' ), 'No FAQ schema when ' . $flag );
 $GLOBALS[$flag] = false;
}
$fixture_status = 'draft';
check( ! str_contains( render_fixture_faq(), 'FAQPage' ), 'Unpublished destinations have no FAQ schema' );
$fixture_status = 'publish';
$fixture_type = 'post';
check( ! str_contains( render_fixture_faq(), 'FAQPage' ), 'Other post types have no destination FAQ schema' );
