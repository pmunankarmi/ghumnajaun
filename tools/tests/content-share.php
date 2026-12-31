<?php
/** Visitor sharing stays canonical, language-specific and limited to public content. */
define( 'ABSPATH', __DIR__ . '/' );
$root = dirname( __DIR__, 2 ) . '/wordpress/ghumnajaun';
$status = 'publish';
$preview = false;
$password = '';
$url = 'https://example.test/ne/destination/पाटन/?a=1&b=2';
$title = 'पाटन &amp; <b>यात्रा</b>';
function get_the_ID() { return 37; }
function get_post_status( $id ) { return $GLOBALS['status']; }
function is_preview() { return $GLOBALS['preview']; }
function get_post_field( $field, $id ) { return $GLOBALS['password']; }
function get_permalink( $id ) { return $GLOBALS['url']; }
function get_the_title( $id ) { return $GLOBALS['title']; }
function wp_strip_all_tags( $value ) { return strip_tags( $value ); }
function esc_attr( $value ) { return htmlspecialchars( $value, ENT_QUOTES, 'UTF-8' ); }
function esc_url( $value ) { return esc_attr( str_ireplace( array( '%0d', '%0a' ), '', $value ) ); }
function esc_html( $value ) { return esc_attr( $value ); }
function __( $value, $domain ) { return $value; }
function esc_html_e( $value, $domain ) { echo esc_html( $value ); }
function esc_attr_e( $value, $domain ) { echo esc_attr( $value ); }
function render_share() {
	$args = array( 'post_id' => 37 );
	ob_start();
	require $GLOBALS['root'] . '/template-parts/content-share.php';
	return ob_get_clean();
}
function check( $condition, $message ) {
	if ( ! $condition ) { fwrite( STDERR, "FAIL $message\n" ); exit( 1 ); }
	echo "PASS $message\n";
}
$html = render_share();
preg_match_all( '/href="([^"]+)"/', $html, $hrefs );
$links = array_map( 'html_entity_decode', $hrefs[1] );
parse_str( parse_url( $links[0], PHP_URL_QUERY ), $facebook );
parse_str( parse_url( $links[1], PHP_URL_QUERY ), $whatsapp );
parse_str( parse_url( $links[2], PHP_URL_QUERY ), $x );
check( count( $links ) === 3 && $facebook['u'] === $url && $x['url'] === $url, 'Facebook and X share the exact translated permalink' );
check( $whatsapp['text'] === 'पाटन & यात्रा ' . $url && $x['text'] === 'पाटन & यात्रा', 'Titles and URLs retain a separator after WordPress URL sanitization' );
check( substr_count( $html, 'rel="noopener noreferrer"' ) === 3 && ! str_contains( $html, '<script' ), 'External destinations use safe links rather than tracking embeds' );
check( str_contains( $html, 'data-share-copy hidden' ), 'Copy action remains hidden without JavaScript' );
check( substr_count( $html, 'class="content-share-button ' ) === 4 && substr_count( $html, '<svg aria-hidden="true"' ) === 4 && ! str_contains( $html, 'data-share-native' ) && ! str_contains( $html, 'content-share-label' ), 'Exactly four icon-only share controls, without visible labels or native share' );
foreach ( array( 'Facebook', 'WhatsApp', 'X', 'Copy link' ) as $label ) {
	check( str_contains( $html, 'aria-label="' . $label . '" title="' . $label . '"' ), 'Accessible icon: ' . $label );
}
$status = 'draft';
check( render_share() === '', 'Unpublished content cannot be shared' );
$status = 'publish';
$preview = true;
check( render_share() === '', 'Previews cannot be shared' );
$preview = false;
$password = 'secret';
check( render_share() === '', 'Password-protected content cannot be shared even when unlocked' );
$password = '';
foreach ( array( '/single.php', '/template-parts/destination/hero.php' ) as $file ) {
	check( str_contains( file_get_contents( $root . $file ), "get_template_part( 'template-parts/content-share'" ), "Shared template used by $file" );
}
