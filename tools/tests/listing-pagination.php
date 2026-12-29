<?php
/** Verify archive pagination and category descriptions without a WordPress database. */
define( 'ABSPATH', __DIR__ );
function gj_is_nepali() { return $GLOBALS['ne'] ?? false; }
function esc_attr( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES ); }
function esc_html( $value ) { return esc_attr( $value ); }
function esc_url( $value ) { return esc_attr( $value ); }
function get_pagenum_link( $page, $escape ) { return 'https://example.test/ne/explore/?from=Lalitpur&category=Kids&q=park&gj_page=2'; }
function remove_query_arg( $key, $url ) { return preg_replace( '/&' . preg_quote( $key, '/' ) . '=[^&]+/', '', $url ); }
function add_query_arg( $key, $value, $url ) { return $url . '&' . $key . '=' . $value; }
function is_tag() { return false; }
function is_category() { return $GLOBALS['category'] ?? false; }
function is_tax( $terms ) { return $GLOBALS['taxonomy'] ?? false; }
function term_description() { return $GLOBALS['description'] ?? ''; }
function wp_strip_all_tags( $html ) { return strip_tags( $html ); }
function wp_kses_post( $html ) { return strip_tags( $html, '<p><strong><a>' ); }
require __DIR__ . '/../../wordpress/ghumnajaun/includes/templates.php';
function check( $condition, $message ) {
    if ( ! $condition ) { fwrite( STDERR, "FAIL $message\n" ); exit( 1 ); }
    echo "PASS $message\n";
}
function output( $callback ) { ob_start(); $callback(); return ob_get_clean(); }
$items = range( 1, 29 );
$first = gj_listing_page( $items, 1 );
$second = gj_listing_page( $items, 2 );
$last = gj_listing_page( $items, 99 );
check( $first['items'] === range( 1, 12 ) && $second['items'] === range( 13, 24 ) && $last['items'] === range( 25, 29 ), 'Archive pages preserve order without duplicating or dropping entries' );
check( $last['current'] === 3 && $first['total'] === 29 && $first['pages'] === 3, 'Page bounds and full result count remain valid' );
check( gj_listing_page( array(), 8 ) === array( 'items' => array(), 'current' => 1, 'pages' => 1, 'total' => 0 ), 'Empty listing has no phantom pages' );
$nav = output( fn () => gj_listing_pagination( $second, 'gj-list' ) );
check( str_contains( $nav, 'aria-current="page">2' ) && str_contains( $nav, 'data-listing-next rel="next"' ) && str_contains( $nav, 'from=Lalitpur&amp;category=Kids&amp;q=park&amp;gj_page=3' ), 'Pagination has native links, current number and preserved search, category and origin' );
check( ! str_contains( output( fn () => gj_listing_pagination( $last, 'gj-list' ) ), 'data-listing-next' ), 'Last page stops infinite scroll' );
check( output( fn () => gj_listing_pagination( gj_listing_page( range( 1, 12 ), 1 ), 'gj-list' ) ) === '', 'One-page categories need no pagination' );
$GLOBALS['ne'] = true;
check( str_contains( output( fn () => gj_listing_pagination( $second, 'gj-blog-posts' ) ), 'पछिल्लो' ), 'Nepali pagination is localized' );
foreach ( array( ' [&hellip;]', ' […]', ' [...]', ' [&#8230;]', ' [&#x2026;]' ) as $marker ) {
    check( gj_article_card_excerpt( 'Read more about the valley' . $marker ) === 'Read more about the valley', 'Remove automatic excerpt marker: ' . $marker );
}
check( gj_article_card_excerpt( 'Keep this […] passage.' ) === 'Keep this […] passage.' && gj_article_card_excerpt( 'An authored ellipsis…' ) === 'An authored ellipsis…', 'Authored excerpt text remains untouched' );
$GLOBALS['taxonomy'] = true;
$GLOBALS['description'] = '<p>Discover family picnic spots.</p>';
check( str_contains( output( 'gj_archive_description' ), '<p>Discover family picnic spots.</p>' ), 'Taxonomy archive displays editable native term description' );
$GLOBALS['taxonomy'] = false;
$GLOBALS['category'] = true;
check( str_contains( output( 'gj_archive_description' ), 'archive-description' ), 'Blog category displays editable term description' );
$GLOBALS['description'] = '<p> </p>';
check( output( 'gj_archive_description' ) === '', 'Empty term descriptions are hidden' );
