<?php
/** Regression: a new destination preview is absent from the public discovery index. */
define( 'ABSPATH', __DIR__ );
require dirname( __DIR__, 2 ) . '/wordpress/ghumnajaun/includes/site-data.php';
function check( $condition, $label ) {
	if ( ! $condition ) { throw new RuntimeException( $label ); }
	echo "PASS $label\n";
}
$data = array(
	'currentPlace' => 'Unpublished preview',
	'tripDetails' => array( 'Published guide' => array( 'photos' => array( 'extra' ), 'heroPhoto' => 'hero', 'activities' => array( array( 'Temple', '', '', 'activity' ) ) ) ),
	'destinationGalleries' => array( 'Published guide' => array( 'extra' ) ),
	'dayPlans' => array( 'Published guide' => array( 'day' ) ),
	'destinationGuides' => array( 'Published guide' => array( 'picnicPoint' => 'Park', 'privateDetails' => 'full' ) ),
	'places' => array( array( 'Published guide' ) ),
	'blogPosts' => array( array( 'slug' => 'article', 'photo' => 'blog', 'html' => '<p>Article</p>' ) ),
	'photos' => array_fill_keys( array( 'Published guide', 'blog', 'extra', 'hero', 'activity', 'unused' ), array( 'src' => 'image.jpg' ) ),
	'bannerPhotos' => array( 'Published guide' => 'banner' ),
);
$preview = gj_runtime_data_for_page( $data, false, false );
check( $preview['tripDetails'] instanceof stdClass && json_encode( $preview['tripDetails'] ) === '{}', 'New destination preview renders without missing map array access and preserves empty JSON object' );
check( $preview['destinationGalleries'] instanceof stdClass && $preview['dayPlans'] instanceof stdClass, 'New destination preview keeps empty gallery and day-plan maps' );
check( isset( $preview['photos']['Published guide'], $preview['photos']['blog'] ) && ! isset( $preview['photos']['extra'] ), 'Discovery photos remain available without unrelated destination detail' );
$data['currentPlace'] = 'Published guide';
$published = gj_runtime_data_for_page( $data, false, false );
check( isset( $published['tripDetails']['Published guide'], $published['photos']['extra'], $published['photos']['hero'], $published['photos']['activity'] ) && ! isset( $published['photos']['unused'] ), 'Published guide preserves full relevant photos and activity details' );
unset( $data['currentPlace'] );
$credits = gj_runtime_data_for_page( $data, true, false );
check( count( $credits['photos'] ) === count( $data['photos'] ) && $credits['bannerPhotos'] === $data['bannerPhotos'], 'Photo credits retain complete image library and banner photos' );
$data['currentPost'] = 'article';
$blog = gj_runtime_data_for_page( $data, false, false );
check( isset( $blog['blogPosts'][0]['html'] ), 'Current blog retains editorial body' );

// Query only published destinations for discovery; authorize a single draft
// separately in the current preview request.
$preview_request = false;
$can_edit = false;
$queried_id = 1171;
$queried_type = 'destination';
$queried_status = 'draft';
function get_posts( $args ) {
	check( $args['post_status'] === 'publish' && $args['post_type'] === 'destination', 'Discovery query requests only published destinations' );
	return array( (object) array( 'ID' => 1, 'post_status' => 'publish', 'post_type' => 'destination' ) );
}
function is_preview() { return $GLOBALS['preview_request']; }
function is_singular( $type ) { return $type === $GLOBALS['queried_type']; }
function get_queried_object_id() { return $GLOBALS['queried_id']; }
function current_user_can( $cap, $id ) { return $cap === 'edit_post' && $id === 1171 && $GLOBALS['can_edit']; }
function get_post_status( $id ) { return $GLOBALS['queried_status']; }
function get_post( $id ) { return (object) array( 'ID' => $id, 'post_status' => $GLOBALS['queried_status'], 'post_type' => $GLOBALS['queried_type'] ); }
check( count( gj_destination_runtime_posts() ) === 1, 'Public requests never include draft destinations' );
$preview_request = true;
check( count( gj_destination_runtime_posts() ) === 1, 'Unauthorized preview request cannot include a draft' );
$can_edit = true;
$preview_posts = gj_destination_runtime_posts();
check( count( $preview_posts ) === 2 && $preview_posts[1]->ID === 1171, 'Authorized preview includes exactly its current draft' );
$queried_type = 'post';
check( count( gj_destination_runtime_posts() ) === 1, 'A blog preview does not add unpublished destinations' );
$queried_type = 'destination';
$queried_status = 'publish';
check( count( gj_destination_runtime_posts() ) === 1, 'Published preview does not duplicate the destination' );
