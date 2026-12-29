<?php
/** Save-path regression: add/edit/remove FAQs and refresh both linked pages. */
error_reporting( E_ALL );
set_error_handler( function ( $severity, $message ) { throw new RuntimeException( $message ); } );
define( 'ABSPATH', __DIR__ . '/' );
$theme = dirname( __DIR__, 2 ) . '/wordpress/ghumnajaun';
$hooks = $meta = $purges = $cleaned = $purge_states = array();
$current_id = 42;
$language = 'en';
function add_action( $hook, $callback, $priority = 10, $accepted = 1 ) { $GLOBALS['hooks'][$hook][$priority][] = array( $callback, $accepted ); }
function add_filter( $hook, $callback, ...$args ) { $GLOBALS['filters'][$hook][] = $callback; }
function do_action( $hook, ...$args ) {
 if ( $hook === 'litespeed_purge_post' ) { $GLOBALS['purges'][] = $args[0]; $GLOBALS['purge_states'][$args[0]] = $GLOBALS['meta'][$args[0]] ?? array(); return; }
 $callbacks = $GLOBALS['hooks'][$hook] ?? array(); ksort( $callbacks );
 foreach ( $callbacks as $entries ) foreach ( $entries as [$callback, $accepted] ) $callback( ...array_slice( $args, 0, $accepted ) );
}
function wp_is_post_revision( $id ) { return in_array( (int) $id, array( 901, 902 ), true ); }
function wp_is_post_autosave( $id ) { return (int) $id === 902; }
function get_post_type( $id ) { return in_array( (int) $id, array( 99, 100 ), true ) ? 'post' : 'destination'; }
function pll_get_post_translations( $id ) { return get_post_type( $id ) === 'post' ? array( 'en' => 99, 'ne' => 100 ) : array( 'en' => 42, 'ne' => 84 ); }
function pll_current_language( $field = 'slug' ) { return $GLOBALS['language']; }
function get_post_meta( $id, $key = '', $single = false ) {
 $values = $GLOBALS['meta'][(int) $id] ?? array();
 if ( $key === '' ) return array_map( fn ( $value ) => array( $value ), $values );
 return $single ? ( $values[$key] ?? '' ) : ( isset( $values[$key] ) ? array( $values[$key] ) : array() );
}
function update_post_meta( $id, $key, $value ) { $GLOBALS['meta'][(int) $id][$key] = $value; }
function delete_post_meta( $id, $key ) { unset( $GLOBALS['meta'][(int) $id][$key] ); }
function clean_post_cache( $id ) { $GLOBALS['cleaned'][] = $id; }
function acf_get_store( $name ) { return new class { public function reset() {} }; }
function get_field( $key, $id ) {
 $values = $GLOBALS['meta'][$id] ?? array();
 if ( ! in_array( $key, array( 'faqs', 'blog_faqs' ), true ) ) return $values[$key] ?? false;
 $rows = array();
 for ( $i = 0; $i < (int) ( $values[$key] ?? 0 ); ++$i ) {
  $row = array();
  $names = $key === 'blog_faqs' ? array( 'blog_faq_question', 'blog_faq_answer' ) : array( 'faq_question', 'faq_answer', 'faq_question_ne', 'faq_answer_ne' );
  foreach ( $names as $name ) $row[$name] = $values[$key . '_' . $i . '_' . $name] ?? '';
  $rows[] = $row;
 }
 return $GLOBALS['language'] === 'ne' ? gj_localized_values( $rows ) : $rows;
}
function get_the_ID() { return $GLOBALS['current_id']; }
function wp_strip_all_tags( $value ) { return strip_tags( $value ); }
function wp_kses_post( $value ) { return $value; }
function wpautop( $value ) { return $value ? '<p>' . $value . '</p>' : ''; }
function esc_html( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); }
function __( $value, ...$args ) { return $value; }
function is_singular( $type ) { return $type === get_post_type( get_the_ID() ); }
function get_post_status( $id ) { return 'publish'; }
function post_password_required( $id ) { return $GLOBALS['protected'] ?? false; }
function is_preview() { return $GLOBALS['preview'] ?? false; }
function gj_external_seo() { return $GLOBALS['external_seo'] ?? false; }
function get_permalink( $id ) { return $id === 84 ? 'https://example.test/ne/destination/fixture/' : 'https://example.test/destination/fixture/'; }
function get_bloginfo( $key ) { return $GLOBALS['language'] === 'ne' ? 'ne-NP' : 'en-US'; }
function wp_json_encode( $value, $flags = 0 ) { return json_encode( $value, $flags | JSON_THROW_ON_ERROR ); }
require $theme . '/includes/languages.php';
require $theme . '/includes/faqs.php';
function check( $condition, $label ) { if ( ! $condition ) throw new RuntimeException( $label ); echo "PASS $label\n"; }
function write_faq_rows( $id, $rows ) {
 foreach ( array_keys( $GLOBALS['meta'][$id] ?? array() ) as $key ) if ( str_starts_with( $key, 'faqs_' ) || str_starts_with( $key, '_faqs_' ) ) unset( $GLOBALS['meta'][$id][$key] );
 update_post_meta( $id, '_faqs', 'field_gj_faqs' ); update_post_meta( $id, 'faqs', count( $rows ) );
 foreach ( $rows as $i => $row ) foreach ( $row as $name => $value ) {
  update_post_meta( $id, 'faqs_' . $i . '_' . $name, $value );
  update_post_meta( $id, '_faqs_' . $i . '_' . $name, 'field_gj_' . $name );
 }
}
function faq_html_for( $id, $lang ) {
 $GLOBALS['current_id'] = $id; $GLOBALS['language'] = $lang;
 $args = array( 'post_type' => get_post_type( $id ) );
 ob_start(); require $GLOBALS['theme'] . '/template-parts/destination/faq.php'; return ob_get_clean();
}
function schema_for( $id, $lang ) {
 $html = faq_html_for( $id, $lang );
 if ( ! preg_match( '~<script type="application/ld\\+json">(.*?)</script>~s', $html, $match ) ) return array();
 return json_decode( $match[1], true, 512, JSON_THROW_ON_ERROR )['mainEntity'];
}
function assert_both_purged() {
 $ids = array_unique( $GLOBALS['purges'] ); sort( $ids );
 check( $ids === array( 42, 84 ), 'Both language page caches are invalidated after the save' );
 $ids = array_unique( $GLOBALS['cleaned'] ); sort( $ids );
 check( $ids === array( 42, 84 ), 'Both language object caches are invalidated' );
 foreach ( array( 42, 84 ) as $id ) check( $GLOBALS['purge_states'][$id] === ( $GLOBALS['meta'][$id] ?? array() ), 'Purge runs after final bilingual values for ' . $id );
 $GLOBALS['purges'] = $GLOBALS['cleaned'] = $GLOBALS['purge_states'] = array();
}
$row = array( 'faq_question' => 'Where?', 'faq_answer' => 'At the temple.', 'faq_question_ne' => 'कहाँ?', 'faq_answer_ne' => 'मन्दिरमा।' );
write_faq_rows( 42, array( $row ) ); do_action( 'acf/save_post', 42 );
check( count( schema_for( 42, 'en' ) ) === 1 && count( schema_for( 84, 'ne' ) ) === 1, 'Adding a FAQ creates both language schemas automatically' ); assert_both_purged();
$row['faq_answer'] = 'Updated answer.'; $row['faq_answer_ne'] = 'संशोधित उत्तर।';
write_faq_rows( 42, array( $row ) ); do_action( 'acf/save_post', 42 );
check( str_contains( schema_for( 42, 'en' )[0]['acceptedAnswer']['text'], 'Updated answer.' ) && str_contains( schema_for( 84, 'ne' )[0]['acceptedAnswer']['text'], 'संशोधित उत्तर।' ), 'Editing English/Nepali answers replaces schema text' ); assert_both_purged();
write_faq_rows( 42, array( $row, $row ) ); do_action( 'acf/save_post', 42 );
check( count( schema_for( 84, 'ne' ) ) === 2, 'Adding another row updates the linked schema' ); assert_both_purged();
write_faq_rows( 42, array( $row ) ); do_action( 'acf/save_post', 42 );
check( count( schema_for( 84, 'ne' ) ) === 1 && ! isset( $meta[84]['faqs_1_faq_answer'] ), 'Removing a row deletes stale translated metadata and schema entries' ); assert_both_purged();
write_faq_rows( 42, array() ); do_action( 'acf/save_post', 42 );
check( schema_for( 42, 'en' ) === array() && schema_for( 84, 'ne' ) === array(), 'Removing the last FAQ removes both FAQPage schemas' ); assert_both_purged();
write_faq_rows( 84, array( $row ) ); do_action( 'acf/save_post', 84 );
check( schema_for( 42, 'en' )[0]['name'] === 'Where?', 'Saving from the Nepali editor synchronizes the English bundle' ); assert_both_purged();
$meta[42]['_history'] = 'field_gj_history'; $meta[42]['history'] = 'Keep English history.';
$meta[84]['_history'] = 'field_gj_history'; $meta[84]['history'] = 'Keep independent stored history.';
$row['faq_question'] = 'REST update?'; write_faq_rows( 84, array( $row ) );
$request = new class { public $acf = array( 'faqs' => array() ); public function get_param( $key ) { return $key === 'acf' ? $this->acf : null; } };
$request->acf = array( 'faqs' => array( $row ) );
do_action( 'rest_after_insert_destination', (object) array( 'ID' => 84 ), $request );
check( schema_for( 42, 'en' )[0]['name'] === 'REST update?' && $meta[42]['history'] === 'Keep English history.', 'REST FAQ edits synchronize only FAQ fields, preserving other guide content' ); assert_both_purged();
$request->acf = array( 'faqs' => array() );
write_faq_rows( 84, array() ); do_action( 'rest_after_insert_destination', (object) array( 'ID' => 84 ), $request );
check( schema_for( 42, 'en' ) === array() && schema_for( 84, 'ne' ) === array(), 'REST clearing the final row removes schema in both languages' ); assert_both_purged();
foreach ( array( 'option', 901, 902, 99 ) as $id ) gj_refresh_destination_faq_caches( $id );
check( $purges === array(), 'Options, revisions, autosaves and other post types are ignored' );

function write_blog_faq_rows( $id, $rows ) {
 foreach ( array_keys( $GLOBALS['meta'][$id] ?? array() ) as $key ) if ( gj_is_independent_blog_faq_meta( $key ) ) unset( $GLOBALS['meta'][$id][$key] );
 update_post_meta( $id, '_blog_faqs', 'field_gj_blog_faqs' ); update_post_meta( $id, 'blog_faqs', count( $rows ) );
 foreach ( $rows as $i => $row ) foreach ( $row as $name => $value ) {
  update_post_meta( $id, 'blog_faqs_' . $i . '_' . $name, $value );
  update_post_meta( $id, '_blog_faqs_' . $i . '_' . $name, 'field_gj_' . $name );
 }
}
$english = array( 'blog_faq_question' => 'Where to visit?', 'blog_faq_answer' => 'Visit the historic square.' );
$nepali = array( 'blog_faq_question' => 'कहाँ घुम्ने?', 'blog_faq_answer' => 'ऐतिहासिक चोक घुम्नुहोस्।' );
write_blog_faq_rows( 99, array( $english, array( 'blog_faq_question' => 'Incomplete', 'blog_faq_answer' => '<p>&nbsp;</p>' ) ) );
write_blog_faq_rows( 100, array( $nepali ) );
update_post_meta( 99, 'blog_faq_heading', 'Travel questions' );
update_post_meta( 99, '_blog_faq_heading', 'field_gj_blog_faq_heading' );
$before = $meta[100]; do_action( 'acf/save_post', 99 );
check( $meta[100] === $before && $purges === array( 99 ), 'Classic English blog FAQ save preserves the independent Nepali FAQ and purges only the edited article' );
$html = faq_html_for( 99, 'en' ); preg_match( '~<div class="faq-answer">(.*?)</div>~s', $html, $answer );
$schema = schema_for( 99, 'en' );
check( count( $schema ) === 1 && $schema[0]['name'] === $english['blog_faq_question'] && $schema[0]['acceptedAnswer']['text'] === $answer[1] && str_contains( $html, 'Travel questions' ) && ! str_contains( $html, 'Incomplete' ), 'Blog heading, visible complete rows and exact schema match' );
check( schema_for( 100, 'ne' )[0]['name'] === $nepali['blog_faq_question'], 'Nepali article renders its own FAQ' );
$copy = $filters['pll_copy_post_metas'][0]( array( 'blog_faqs', '_blog_faqs', 'blog_faqs_0_blog_faq_answer', 'other' ), true, 99 );
check( $copy === array( 'other' ), 'Polylang does not copy blog FAQ rows or headings' );
$external_seo = true; check( ! str_contains( faq_html_for( 99, 'en' ), 'FAQPage' ) && str_contains( faq_html_for( 99, 'en' ), '<details>' ), 'External SEO plugin suppresses duplicate FAQ schema, not visible FAQs' ); $external_seo = false;
$protected = true; check( faq_html_for( 99, 'en' ) === '', 'Password-protected blog FAQs stay private' ); $protected = false;
$preview = true; check( schema_for( 99, 'en' ) === array(), 'Preview does not produce public FAQ schema' ); $preview = false;
$purges = $cleaned = array();
write_blog_faq_rows( 100, array() );
$request->acf = array( 'blog_faqs' => array() ); do_action( 'rest_after_insert_post', (object) array( 'ID' => 100 ), $request );
check( faq_html_for( 100, 'ne' ) === '' && count( schema_for( 99, 'en' ) ) === 1 && $purges === array( 100 ), 'REST clearing the last Nepali FAQ hides its section and schema without changing English' );
