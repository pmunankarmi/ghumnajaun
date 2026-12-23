<?php
/** Shared content checks for destination sections and their navigation. @package Ghumnajaun */
defined( 'ABSPATH' ) || exit;

function gj_destination_has_content( $value ) {
 $value = (string) $value;
 $text = html_entity_decode( wp_strip_all_tags( $value ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
 return preg_replace( '/[\s\x{00a0}]+/u', '', $text ) !== '' || preg_match( '/<(?:img|video|audio|iframe)\b/i', $value ) === 1;
}

function gj_destination_content_rows( $rows, $keys ) {
 return array_values( array_filter( is_array( $rows ) ? $rows : array(), static function ( $row ) use ( $keys ) {
  foreach ( $keys as $key ) {
   if ( gj_destination_has_content( $row[$key] ?? '' ) ) { return true; }
  }
  return false;
 } ) );
}

function gj_destination_sections( $id ) {
 $notes = get_field( 'visit_notes', $id, false );
 if ( gj_is_nepali() ) { $notes = get_field( 'visit_notes_ne', $id, false ) ?: $notes; }
 $venues = gj_destination_content_rows( get_field( 'dining_stays', $id ), array( 'venue_title', 'venue_description' ) );
 $plan = gj_destination_content_rows( get_field( 'day_plan', $id ), array( 'stage_title', 'stage_description' ) );
 $nearby = gj_destination_content_rows( get_field( 'nearby_stops', $id ), array( 'nearby_label' ) );
 $nearby_note = get_field( 'nearby_note', $id );
 return array(
  'visit' => gj_destination_has_content( $notes ) || gj_destination_has_content( get_field( 'facilities', $id ) ),
  'getting' => gj_destination_has_content( get_field( 'transport_intro', $id ) ) || gj_destination_has_content( get_field( 'bus', $id ) ) || gj_destination_has_content( get_field( 'car', $id ) ) || gj_destination_has_content( get_field( 'transport_pin_query', $id ) ),
  'eat' => gj_destination_has_content( get_field( 'meal_note', $id ) ) || ! empty( $venues ),
  'day' => ! empty( $plan ) || ! empty( $nearby ) || gj_destination_has_content( $nearby_note ),
  'nearby' => ! empty( $nearby ) || gj_destination_has_content( $nearby_note ) || ( ! empty( $plan ) && ! empty( get_field( 'related', $id ) ) ),
  'visit_notes' => $notes,
  'venues' => $venues,
  'plan' => $plan,
  'nearby_stops' => $nearby,
 );
}
