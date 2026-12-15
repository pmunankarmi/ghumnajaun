<?php
/** Reproduce native get_page_by_path SQL with Polylang's unpadded clauses. */
error_reporting( E_ALL );
set_error_handler( static function ( $level, $message ) { throw new RuntimeException( $message ); } );
define( 'ABSPATH', __DIR__ . '/' );
define( 'POLYLANG_VERSION', '3.7' );
$wp_version = '7.2';
$wpdb = (object) array( 'posts' => 'wpkk_posts' );
$language = 'en';
$admin = false;
$disabled = false;
function add_filter( ...$args ) {}
function add_action( ...$args ) {}
function apply_filters( $hook, $value, ...$args ) { return $hook === 'polylang_slug_disable' ? $GLOBALS['disabled'] : $value; }
function is_admin() { return $GLOBALS['admin']; }
function is_feed() { return false; }
function pll_current_language() { return $GLOBALS['language']; }
function PLL() { return $GLOBALS['pll']; }
$pll = (object) array( 'options' => array( 'force_lang' => 1 ), 'model' => (object) array( 'post' => new class {
 public $padding = '';
 public function join_clause() { return $this->padding . 'INNER JOIN wpkk_term_relationships AS pll_tr ON pll_tr.object_id = wpkk_posts.ID' . $this->padding; }
 public function where_clause( $lang ) { return $this->padding . 'AND pll_tr.term_taxonomy_id IN ( ' . ( $lang === 'ne' ? 48 : 47 ) . ' )' . $this->padding; }
} ) );
require dirname( __DIR__, 2 ) . '/wordpress/ghumnajaun/includes/polylang-slug.php';
function check_sql( $condition, $message ) { if ( ! $condition ) { throw new RuntimeException( $message ); } echo 'PASS ' . $message . PHP_EOL; }
$base = "SELECT ID, post_name, post_parent, post_type FROM wpkk_posts WHERE post_name IN ('picnic-spots-near-kathmandu') AND post_type IN ('page','attachment')";
foreach ( array( 'en', 'ne' ) as $language ) {
 foreach ( array( '', ' ' ) as $padding ) {
  $pll->model->post->padding = $padding;
  foreach ( array( '', ' ORDER BY ID DESC', ' ORDER BY ID DESC LIMIT 1', ' LIMIT 1' ) as $tail ) {
   $result = polylang_slug_filter_queries( $base . $tail );
   $expected = "SELECT ID, post_name, post_parent, post_type FROM wpkk_posts INNER JOIN wpkk_term_relationships AS pll_tr ON pll_tr.object_id = wpkk_posts.ID WHERE post_name IN ('picnic-spots-near-kathmandu') AND post_type IN ('page','attachment') AND pll_tr.term_taxonomy_id IN ( " . ( $language === 'ne' ? 48 : 47 ) . ' )' . $tail;
   check_sql( $result === $expected, $language . ' lookup separates JOIN/WHERE and preserves original predicate and ordering: ' . $tail );
  }
 }
}
check_sql( polylang_slug_filter_queries( "SELECT * FROM wpkk_posts WHERE ID = 1" ) === "SELECT * FROM wpkk_posts WHERE ID = 1", 'Unrelated SQL stays unchanged' );
$admin = true;
check_sql( polylang_slug_filter_queries( $base ) === $base, 'Admin lookups stay unchanged' );
$admin = false; $disabled = true;
check_sql( polylang_slug_filter_queries( $base ) === $base, 'Explicitly disabled integration stays unchanged' );
