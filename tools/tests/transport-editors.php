<?php
/** Preserve existing directions while accepting rich transport-editor content. */
define( 'ABSPATH', __DIR__ . '/' );
function esc_html( $text ) { return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' ); }
function wpautop( $text ) { return $text; }
function wp_kses_post( $html ) { ++$GLOBALS['sanitized']; return $html; }
function check( $condition, $message ) { if ( ! $condition ) { throw new RuntimeException( $message ); } echo "PASS $message\n"; }
require dirname( __DIR__, 2 ) . '/wordpress/ghumnajaun/includes/site-data.php';
$plain = "Approximate bus time: 60–100 minutes.\n\nApproximate budget from central Kathmandu: NPR 50–80. Bus route from central Kathmandu: Ratna Park → Balkhu → Chobhar. Confirm the stop locally.";
$html = gj_transport_html( $plain );
check( str_contains($html, 'trip-transport-time') && str_contains($html, 'trip-transport-fare') && str_contains($html, 'trip-transport-route'), 'Existing time, fare and route formatting remains intact' );
check( str_contains($html, '60–100 minutes.') && str_contains($html, 'NPR 50–80.') && str_contains($html, 'Confirm the stop locally.'), 'Saved measurements, units and directions are preserved' );
$formatted = '<p>' . str_replace("\n\n", '</p><p>', $plain) . '</p>';
check( gj_transport_html( $formatted ) === $html, 'ACF paragraph formatting does not change legacy directions' );
$ne = "अनुमानित बस समय: ६०–१०० मिनेट।\n\nमध्य काठमाडौंबाट बसको रुट: रत्नपार्क → चोभार। स्टप स्थानीय रूपमा बुझ्नुहोस्।";
check( gj_transport_html('<p>' . str_replace("\n\n", '</p><p>', $ne) . '</p>') === gj_transport_html($ne), 'Nepali plain-text directions retain their existing presentation' );
$rich = '<p><strong>Travel by taxi.</strong></p><ul><li>Surya Binayak</li><li>Jal Binayak</li></ul><p><a href="https://example.test/route">Route details</a></p>';
$sanitized=0;
check( gj_transport_html($rich) === $rich && $sanitized === 1, 'Rich paragraphs, emphasis, links and lists use WordPress HTML sanitization' );
check( gj_transport_html('') === '', 'Empty transport fields remain empty' );
