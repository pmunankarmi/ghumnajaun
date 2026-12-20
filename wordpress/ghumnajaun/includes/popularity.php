<?php

/** Read-only Jetpack destination popularity. @package Ghumnajaun */
defined( 'ABSPATH' ) || exit;

const GJ_VIEW_COUNT_MINIMUM = 1;

/** Both linked languages display the English guide’s Jetpack total. */
function gj_visit_destination_id( $id ) {
	$english = function_exists( 'pll_get_post' ) ? pll_get_post( $id, 'en' ) : 0;
	return (int) ( $english ?: $id );
}

/** Read the exact lifetime field used by Jetpack admin, using its existing blog token. */
function gj_jetpack_destination_total( $id ) {
	if ( ! class_exists( '\Automattic\Jetpack\Connection\Client' ) || ! class_exists( 'Jetpack_Options' ) ) {
		return false;
	}
	$blog_id = (int) Jetpack_Options::get_option( 'id' );
	if ( ! $blog_id ) {
		return false;
	}
	$response = \Automattic\Jetpack\Connection\Client::wpcom_json_api_request_as_blog(
		sprintf( '/sites/%d/stats/post/%d', $blog_id, $id ),
		'1.1',
		array( 'timeout' => 8 )
	);
	if ( is_wp_error( $response ) || wp_remote_retrieve_response_code( $response ) !== 200 ) {
		return false;
	}
	$payload = json_decode( wp_remote_retrieve_body( $response ), true );
	$total = $payload['views'] ?? null;
	// Missing totals are unavailable, never an implicit zero. Do not sum period rows.
	return ( is_int( $total ) && $total >= 0 ) || ( is_string( $total ) && ctype_digit( $total ) ) ? (int) $total : false;
}

/** Cache each verified lifetime total; failures retain the previous exact total. */
function gj_refresh_jetpack_destination_count( $id ) {
	$key = 'gj_jetpack_lifetime_' . (int) $id;
	$cached = get_transient( $key );
	if ( is_array( $cached ) ) {
		return $cached['count'];
	}
	$count = gj_jetpack_destination_total( $id );
	set_transient( $key, array( 'count' => $count ), ( $count === false ? 1 : 5 ) * MINUTE_IN_SECONDS );
	if ( $count !== false ) {
		$snapshot = get_option( 'gj_jetpack_lifetime_snapshot', array() );
		$snapshot = is_array( $snapshot ) ? $snapshot : array();
		$snapshot[$id] = $count;
		update_option( 'gj_jetpack_lifetime_snapshot', $snapshot, false );
	}
	return $count;
}

/** Refresh small batches in the background so archive renders never wait on every guide. */
function gj_refresh_jetpack_destination_counts() {
	$ids = array();
	foreach ( get_posts( array( 'post_type' => 'destination', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'lang' => '', 'suppress_filters' => true ) ) as $id ) {
		$id = gj_visit_destination_id( $id );
		if ( get_post_status( $id ) === 'publish' && get_post_type( $id ) === 'destination' && ! post_password_required( $id ) ) {
			$ids[$id] = $id;
		}
	}
	$processed = 0;
	$remaining = false;
	foreach ( $ids as $id ) {
		if ( get_transient( 'gj_jetpack_lifetime_' . $id ) !== false ) {
			continue;
		}
		if ( $processed >= 5 ) {
			$remaining = true;
			break;
		}
		gj_refresh_jetpack_destination_count( $id );
		++$processed;
	}
	if ( ! wp_next_scheduled( 'gj_refresh_jetpack_destination_counts' ) ) {
		wp_schedule_single_event( time() + ( $remaining ? 10 : 60 ), 'gj_refresh_jetpack_destination_counts' );
	}
}
add_action( 'gj_refresh_jetpack_destination_counts', 'gj_refresh_jetpack_destination_counts' );
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'gj_refresh_jetpack_destination_counts' ) ) {
		wp_schedule_single_event( time() + 1, 'gj_refresh_jetpack_destination_counts' );
	}
} );

/** Reuse one verified snapshot across all badges in the request. */
function gj_destination_view_counts() {
	static $counts;
	if ( $counts !== null ) {
		return $counts;
	}
	// A guide can refresh its own total immediately; other guides refresh in background.
	if ( is_singular( 'destination' ) && ! is_preview() && ! post_password_required() ) {
		$id = gj_visit_destination_id( get_queried_object_id() );
		if ( get_post_status( $id ) === 'publish' && ! post_password_required( $id ) ) {
			gj_refresh_jetpack_destination_count( $id );
		}
	}
	$counts = get_option( 'gj_jetpack_lifetime_snapshot', array() );
	$counts = is_array( $counts ) ? $counts : array();
	arsort( $counts, SORT_NUMERIC );
	return $counts;
}

/** Use the shared English guide’s all-time Jetpack total. */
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
	$counts = $data['viewCounts'] ?? array();
	arsort( $counts, SORT_NUMERIC );
	foreach ( $counts as $name => $count ) {
		if ( $count > 0 && isset( $data['urls'][$name] ) ) {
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
			do_action( 'litespeed_control_set_nocache', 'Live Jetpack view totals' );
			$counts = array();

			foreach ( gj_destination_view_counts() as $id => $count ) {
				if ( gj_visit_destination_id( $id ) !== (int) $id ) {
					continue;
				}
				if ( get_post_status( $id ) === 'publish' && get_post_type( $id ) === 'destination' && ! post_password_required( $id ) ) {
					$counts[gj_canonical_title( $id )] = gj_destination_view_count( $id );
				}
			}
			$response = new WP_REST_Response( array( 'counts' => (object) $counts ) );
			$response->header( 'Cache-Control', 'no-store, max-age=0' );
			$response->header( 'X-LiteSpeed-Cache-Control', 'no-cache' );

			return $response;
		},
	) );
	// Old cached pages may still POST here. Retire the recorder without changing saved totals.
	register_rest_route( 'ghumnajaun/v1', '/destination-visit', array(
		'methods' => 'POST',
		'permission_callback' => '__return_true',
		'callback' => function () { return new WP_REST_Response( null, 204 ); },
	) );
} );
