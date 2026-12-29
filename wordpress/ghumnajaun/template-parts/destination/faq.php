<?php
/** Shared destination and article questions, answers and schema. @package Ghumnajaun */
defined( 'ABSPATH' ) || exit;

$faq_type = ( $args['post_type'] ?? 'destination' ) === 'post' ? 'post' : 'destination';
$faq_heading = get_field( $faq_type === 'post' ? 'blog_faq_heading' : 'faq_heading', get_the_ID() ) ?: __( 'Frequently asked questions', 'ghumnajaun' );
$faqs = $args['faqs'] ?? ( $faq_type === 'post' ? gj_blog_faqs( get_the_ID() ) : gj_destination_faqs( get_the_ID() ) );

if ( ! $faqs || ( $faq_type === 'post' && post_password_required( get_the_ID() ) ) ) {
	return;
}
?>
<section aria-labelledby="gj-faq-title" id="gj-faq">
    <h2 id="gj-faq-title"><?php echo esc_html( $faq_heading ); ?></h2>
    <div class="faq-list">
        <?php foreach ( $faqs as $faq ) : ?>
        <details>
            <summary><?php echo esc_html( $faq['faq_question'] ); ?></summary>
            <div class="faq-answer"><?php echo $faq['faq_answer']; ?></div>
        </details>
        <?php endforeach; ?>
    </div>
</section>

<?php
// Emit only alongside this rendered FAQ section; never manufacture SEO-only rows.
if ( ! is_singular( $faq_type ) || get_post_status( get_the_ID() ) !== 'publish' || post_password_required( get_the_ID() ) || is_preview() || gj_external_seo() ) {
	return;
}
$faq_url = get_permalink( get_the_ID() );
$faq_schema = array(
	'@context' => 'https://schema.org',
	'@type' => 'FAQPage',
	'@id' => $faq_url . '#gj-faq',
	'url' => $faq_url,
	'inLanguage' => get_bloginfo( 'language' ),
	'mainEntity' => array_map( function ( $faq ) {
		return array(
			'@type' => 'Question',
			'name' => $faq['faq_question'],
			'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $faq['faq_answer'] ),
		);
	}, $faqs ),
);
echo '<script type="application/ld+json">' . wp_json_encode( $faq_schema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . '</script>';
