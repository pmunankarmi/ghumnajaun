<?php
/** Shared tags: preview is read-only, apply is append-only and language-aware. */
define( 'ABSPATH', __DIR__ );
$hooks = $terms = $links = array();
$assigned = array( 1 => array( 99 ), 2 => array(), 3 => array(), 4 => array() );
$admin = true;
class WP_Error {
	public function __construct( public $code, public $message ) {}
}
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function add_action( $name, $callback ) { $GLOBALS['hooks'][$name] = $callback; }
function current_user_can( $cap, ...$args ) { return $GLOBALS['admin']; }
function sanitize_text_field( $value ) { return trim( strip_tags( $value ) ); }
function get_post( $id ) {
	return $id <= 4 ? (object) array( 'post_type' => $id <= 2 ? 'destination' : 'post', 'post_status' => $GLOBALS['draft'] ?? 'publish', 'post_title' => 'Fixture ' . $id ) : null;
}
function pll_get_post( $id, $lang ) { return $lang === 'ne' ? $id + 1 : $id - 1; }
function pll_get_post_language( $id, $field ) { return $id % 2 ? 'en' : 'ne'; }
function get_term_by( $field, $value, $tax ) {
	foreach ( $GLOBALS['terms'] as $term ) {
		if ( $term->$field === $value ) { return $term; }
	}
	return false;
}
function pll_get_term_language( $id, $field ) { return $GLOBALS['terms'][$id]->language ?? false; }
function pll_get_term_translations( $id ) { return $GLOBALS['links'][$id] ?? array(); }
function pll_save_term_translations( $ids ) {
	foreach ( $ids as $id ) { $GLOBALS['links'][$id] = $ids; }
}
function pll_set_term_language( $id, $lang ) { $GLOBALS['terms'][$id]->language = $lang; }
function wp_insert_term( $name, $tax, $args ) {
	if ( $tax !== 'post_tag' ) { throw new RuntimeException( 'Wrong taxonomy' ); }
	$id = count( $GLOBALS['terms'] ) + 10;
	$GLOBALS['terms'][$id] = (object) array( 'term_id' => $id, 'name' => $name, 'slug' => $args['slug'] );
	return array( 'term_id' => $id );
}
function wp_get_post_terms( $id, $tax, $args ) { return $GLOBALS['assigned'][$id]; }
function wp_set_post_terms( $id, $ids, $taxonomy, $append ) {
	if ( $taxonomy !== 'post_tag' || ! $append ) { throw new RuntimeException( 'Only append-only tags allowed' ); }
	$GLOBALS['assigned'][$id] = array_values( array_unique( array_merge( $GLOBALS['assigned'][$id], $ids ) ) );
	return $ids;
}
function check( $condition, $message ) {
	if ( ! $condition ) { throw new RuntimeException( $message ); }
	echo "PASS $message\n";
}
require __DIR__ . '/../../wordpress/ghumnajaun/includes/travel-tags.php';
$plan = array( 'topics' => array( array( 'nature-walks', 'Nature Walks', 'प्रकृतिमा पदयात्रा' ) ), 'pairs' => array( array( 'd', 1, 2, 0 ), array( 'p', 3, 4, 0 ) ) );
$raw = json_encode( $plan );
$preview = gj_travel_tags_validate( $raw );
check( is_array( $preview ) && count( $preview['items'] ) === 4 && empty( $terms ) && $assigned[1] === array( 99 ), 'Preview validates bilingual assignments without writing' );
$bad = $plan;
$bad['pairs'][0][2] = 4;
check( is_wp_error( gj_travel_tags_apply( json_encode( $bad ) ) ) && empty( $terms ), 'Reject mismatched translations before any writes' );
$draft = 'draft';
check( is_wp_error( gj_travel_tags_apply( $raw ) ) && empty( $terms ), 'Reject unpublished posts before writing' );
unset( $draft );
$admin = false;
check( is_wp_error( gj_travel_tags_apply( $raw ) ) && empty( $terms ), 'Require administrator permission' );
$admin = true;
$result = gj_travel_tags_apply( $raw );
check( is_array( $result ) && $result['verified'] === 4 && $result['created'] === 2, 'Apply verified bilingual tags for both content types' );
check( $assigned[1] === array( 99, 10 ) && $assigned[2] === array( 11 ) && $assigned[3] === array( 10 ) && $assigned[4] === array( 11 ), 'Preserve existing tags and select each language term' );
check( $links[10] === array( 'en' => 10, 'ne' => 11 ) && $links[11] === $links[10], 'Use linked Polylang term translations' );
$result = gj_travel_tags_apply( $raw );
check( $result['created'] === 0 && $result['verified'] === 4 && count( $terms ) === 2, 'Reapplying is idempotent' );
$links[10]['ne'] = 88;
check( is_wp_error( gj_travel_tags_validate( $raw ) ), 'Reject conflicts with existing term translations' );
function is_admin() { return false; }
$query = new class {
	public $args = array();
	public $main = true;
	public function is_main_query() { return $this->main; }
	public function is_tag() { return true; }
	public function set( $key, $value ) { $this->args[$key] = $value; }
};
$hooks['pre_get_posts']( $query );
check( $query->args['post_type'] === array( 'post', 'destination' ) && $query->args['posts_per_page'] === 12, 'Native main tag archive queries both content types with pagination' );
$query->main = false;
$query->args = array();
$hooks['pre_get_posts']( $query );
check( ! $query->args, 'Secondary queries are unchanged' );
$theme = __DIR__ . '/../../wordpress/ghumnajaun/';
check( str_contains( file_get_contents( $theme . 'includes/setup.php' ), "register_taxonomy_for_object_type( 'post_tag', 'destination' )" ), 'Native tag registration' );
check( str_contains( file_get_contents( $theme . 'includes/seo.php' ), "unset( \$taxonomies['post_tag'] )" ) && str_contains( file_get_contents( $theme . 'includes/seo.php' ), 'is_author() || is_tag()' ), 'Tag archives are noindexed and excluded from core sitemap' );
