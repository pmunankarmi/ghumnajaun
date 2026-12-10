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

/** Purge the edited guide and linked translations after their final saved values. */
function gj_refresh_destination_faq_caches( $post_id ) {
	if ( ! is_numeric( $post_id ) || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || get_post_type( $post_id ) !== 'destination' ) {
		return;
	}
	$ids = array( (int) $post_id );

	if ( function_exists( 'pll_get_post_translations' ) ) {
		$ids = array_merge( $ids, array_values( pll_get_post_translations( (int) $post_id ) ) );
	}

	foreach ( array_unique( array_map( 'intval', $ids ) ) as $id ) {
		if ( $id && get_post_type( $id ) === 'destination' ) {
			clean_post_cache( $id );
			do_action( 'litespeed_purge_post', $id );
		}
	}

	if ( function_exists( 'acf_get_store' ) ) {
		acf_get_store( 'values' )->reset();
	}
}
// The existing bilingual bundle finishes synchronizing at priority 30.
add_action( 'acf/save_post', 'gj_refresh_destination_faq_caches', 40 );

/** ACF REST saves update fields directly, outside the classic editor save hook. */
add_action( 'rest_after_insert_destination', function ( $post, $request ) {
	$acf = $request->get_param( 'acf' );

	if ( is_array( $acf ) && ( array_key_exists( 'faqs', $acf ) || array_key_exists( 'faq_heading', $acf ) || array_key_exists( 'faq_heading_ne', $acf ) ) ) {
		// Synchronize just the FAQ bundle; preserve unrelated guide fields.
		gj_sync_bilingual_fields( $post->ID, array( 'faqs', 'faq_heading' ) );
	}
	gj_refresh_destination_faq_caches( $post->ID );
}, 99, 2 );
