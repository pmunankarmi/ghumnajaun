<?php

/** Anonymous, consent-based destination popularity. @package Ghumnajaun */
defined( 'ABSPATH' ) || exit;

const GJ_VIEW_COUNT_MINIMUM = 1;

/** Linked translations contribute to the same all-time count. */
function gj_visit_destination_id( $id ) {
	$english = function_exists( 'pll_get_post' ) ? pll_get_post( $id, 'en' ) : 0;

	return (int) ( $english ?: $id );
}

/** Read all aggregate counters once per request, without one query per card. */
function gj_destination_view_counts() {
	global $wpdb;
	static $counts;

	if ( $counts !== null ) {
		return $counts;
	}
	$rows = $wpdb->get_results( $wpdb->prepare(
		"SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE %s ORDER BY CAST(option_value AS UNSIGNED) DESC, option_name ASC",
		$wpdb->esc_like( 'gj_destination_views_' ) . '%'
	) );
	$counts = array();

	foreach ( $rows ?: array() as $row ) {
		$id = (int) substr( $row->option_name, strlen( 'gj_destination_views_' ) );
		$counts[$id] = max( 0, (int) $row->option_value );
	}

	return $counts;
}

/** Read the same English/Nepali total used by homepage popularity. */
function gj_destination_view_count( $id ) {
	$counts = gj_destination_view_counts();

	return $counts[gj_visit_destination_id( $id )] ?? 0;
}

/** Show positive totals; keep zero-count placeholders hidden until refreshed. */
function gj_destination_views_html( $count, $name = '' ) {
	$count = max( 0, (int) $count );

	$label = sprintf( $count === 1 ? __( '%s view', 'ghumnajaun' ) : __( '%s views', 'ghumnajaun' ), number_format_i18n( $count ) );

	return '<span class="destination-views" data-destination-views="' . esc_attr( $name ) . '"' . ( $count < GJ_VIEW_COUNT_MINIMUM ? ' hidden' : '' ) . '><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true" focusable="false"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg><span>' . esc_html( $label ) . '</span></span>';
}

/** Rank only published guides that have a card in the current language. */
function gj_most_visited_destinations( $data, $limit = 6 ) {

	$names = array();

	foreach ( gj_destination_view_counts() as $id => $count ) {

		if ( $count < 1 || get_post_status( $id ) !== 'publish' || get_post_type( $id ) !== 'destination' ) {
			continue;
		}
		$name = gj_canonical_title( $id );

		if ( isset( $data['urls'][$name] ) && ! in_array( $name, $names, true ) ) {
			$names[] = $name;
		}

		if ( count( $names ) >= $limit ) {
			break;
		}
	}

	return $names;
}

add_action( 'rest_api_init', function () {
	// Public aggregate totals let cached pages refresh their badges independently.
	register_rest_route( 'ghumnajaun/v1', '/destination-views', array(
		'methods' => 'GET',
		'permission_callback' => '__return_true',
		'callback' => function () {
			$counts = array();

			foreach ( gj_destination_view_counts() as $id => $count ) {
				if ( get_post_status( $id ) === 'publish' && get_post_type( $id ) === 'destination' && ! post_password_required( $id ) ) {
					$counts[gj_canonical_title( $id )] = $count;
				}
			}
			$response = new WP_REST_Response( array( 'counts' => (object) $counts ) );
			$response->header( 'Cache-Control', 'no-store, max-age=0' );

			return $response;
		},
	) );
	register_rest_route( 'ghumnajaun/v1', '/destination-visit', array(
		'methods' => 'POST',
		'permission_callback' => function ( $request ) {
			$home = wp_parse_url( home_url() );
			$origin = $home['scheme'] . '://' . $home['host'] . ( isset( $home['port'] ) ? ':' . $home['port'] : '' );

			return ! is_user_logged_in() && $request->get_header( 'origin' ) === $origin;
		},
		'callback' => 'gj_record_destination_visit',
		'args' => array(
			'id' => array( 'required' => true, 'type' => 'integer', 'minimum' => 1 ),
			'consent' => array( 'required' => true, 'type' => 'boolean' ),
		),
	) );
} );

function gj_record_destination_visit( $request ) {
	global $wpdb;
	$id = (int) $request['id'];
	$agent = $request->get_header( 'user_agent' );

	if ( $request['consent'] !== true || ! $agent || preg_match( '/bot|crawl|spider|slurp|preview|headless|lighthouse|curl|wget/i', $agent ) ) {
		return new WP_REST_Response( null, 204 );
	}

	if ( get_post_status( $id ) !== 'publish' || get_post_type( $id ) !== 'destination' || post_password_required( $id ) ) {
		return new WP_Error( 'gj_invalid_destination', 'Destination unavailable.', array( 'status' => 404 ) );
	}
	$id = gj_visit_destination_id( $id );

	if ( get_post_status( $id ) !== 'publish' || get_post_type( $id ) !== 'destination' ) {
		return new WP_Error( 'gj_invalid_destination', 'Destination unavailable.', array( 'status' => 404 ) );
	}
	// The unique option name makes increments atomic, including the first visit.
	// No IP, cookie, visitor identifier or individual visit history is stored.
	$key = 'gj_destination_views_' . $id;
	$result = $wpdb->query( $wpdb->prepare(
		"INSERT INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, '1', 'no') ON DUPLICATE KEY UPDATE option_value = CAST(option_value AS UNSIGNED) + 1",
		$key
	) );

	if ( $result === false ) {
		return new WP_Error( 'gj_visit_failed', 'Could not record visit.', array( 'status' => 503 ) );
	}
	wp_cache_delete( $key, 'options' );

	return new WP_REST_Response( null, 204 );
}

add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_singular( 'destination' ) || is_preview() || is_user_logged_in() || post_password_required() ) {
		return;
	}
	$file = '/assets/destination-visits.js';
	wp_enqueue_script( 'gj-destination-visits', get_template_directory_uri() . $file, array( 'gj-runtime' ), hash_file( 'sha256', get_template_directory() . $file ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
	wp_add_inline_script( 'gj-destination-visits', 'window.GJ_VISIT=' . wp_json_encode( array(
		'id' => get_queried_object_id(),
		'canonicalId' => gj_visit_destination_id( get_queried_object_id() ),
		'endpoint' => rest_url( 'ghumnajaun/v1/destination-visit' ),
	) ) . ';', 'before' );
}, 20 );
