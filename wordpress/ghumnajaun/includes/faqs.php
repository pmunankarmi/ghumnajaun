<?php

/** Shared visible FAQ rows for destination markup and structured data. @package Ghumnajaun */
defined( 'ABSPATH' ) || exit;

function gj_destination_faqs( $id ) {
	$faqs = array();

	foreach ( get_field( 'faqs', $id ) ?: array() as $faq ) {
		$question = trim( (string) ( $faq['faq_question'] ?? '' ) );
		$answer = wp_kses_post( wpautop( (string) ( $faq['faq_answer'] ?? '' ) ) );
		$text = html_entity_decode( wp_strip_all_tags( $answer ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );

		if ( $question === '' || preg_replace( '/[\s\x{00a0}]+/u', '', $text ) === '' ) {
			continue;
		}
		$faqs[] = array( 'faq_question' => $question, 'faq_answer' => $answer );
	}

	return $faqs;
}
