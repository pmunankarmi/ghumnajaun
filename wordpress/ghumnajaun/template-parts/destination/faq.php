<?php
/** Destination questions and answers. @package Ghumnajaun */
defined( 'ABSPATH' ) || exit;

$faq_heading = get_field( 'faq_heading', get_the_ID() ) ?: __( 'Frequently asked questions', 'ghumnajaun' );
$faqs = $args['faqs'] ?? array();

if ( ! $faqs ) {
	return;
}
?>
<section aria-labelledby="gj-faq-title" id="gj-faq">
    <h2 id="gj-faq-title"><?php echo esc_html( $faq_heading ); ?></h2>
    <div class="faq-list">
        <?php foreach ( $faqs as $faq ) : ?>
        <details>
            <summary><?php echo esc_html( $faq['faq_question'] ); ?></summary>
            <div class="faq-answer"><?php echo wp_kses_post( wpautop( $faq['faq_answer'] ) ); ?></div>
        </details>
        <?php endforeach; ?>
    </div>
</section>
