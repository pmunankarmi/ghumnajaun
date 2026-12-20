<?php

/** Read-only Jetpack destination popularity. @package Ghumnajaun */
defined( 'ABSPATH' ) || exit;

const GJ_VIEW_COUNT_MINIMUM = 1;

/** Both linked languages display the English guide’s Jetpack total. */
function gj_visit_destination_id( $id ) {
	$english = function_exists( 'pll_get_post' ) ? pll_get_post( $id, 'en' ) : 0;
	return (int) ( $english ?: $id );
}

/** Read authenticated all-time Jetpack totals without loading tracking scripts. */
function gj_jetpack_view_rows( $post_id = 0 ) {
	if ( ! class_exists( '\Automattic\Jetpack\Connection\Client' ) || ! class_exists( 'Jetpack_Options' ) ) {
		return false;
	}
	$blog_id = (int) Jetpack_Options::get_option( 'id' );
	if ( ! $blog_id ) {
		return false;
	}
	$args = array( 'table' => 'postviews', 'days' => -1, 'limit' => -1, 'blog_id' => $blog_id );
	if ( $post_id ) {
		$args['post_id'] = $post_id;
	}
	$response = \Automattic\Jetpack\Connection\Client::remote_request( array(
		'url' => add_query_arg( $args, 'https://stats.wordpress.com/csv.php' ),
		'method' => 'GET',
		'timeout' => 8,
		'user_id' => 0, // Jetpack authenticates with the existing blog token, including signed-out reads.
	) );
	if ( is_wp_error( $response ) || wp_remote_retrieve_response_code( $response ) !== 200 ) {
		return false;
	}
	$stream = fopen( 'php://temp', 'r+' );
	fwrite( $stream, wp_remote_retrieve_body( $response ) );
	rewind( $stream );
	$labels = fgetcsv( $stream, 0, ',', '"', '' );
	$id_column = is_array( $labels ) ? array_search( 'post_id', $labels, true ) : false;
	$views_column = is_array( $labels ) ? array_search( 'views', $labels, true ) : false;
	if ( $id_column === false || $views_column === false ) {
		fclose( $stream );
		return false;
	}
	$rows = array();
	while ( ( $row = fgetcsv( $stream, 0, ',', '"', '' ) ) !== false ) {
		if ( $row === array( null ) ) {
			continue;
		}
		$id = $row[$id_column] ?? '';
		$count = $row[$views_column] ?? '';
		if ( ! ctype_digit( (string) $id ) || ! ctype_digit( (string) $count ) ) {
			fclose( $stream );
			return false;
		}
		$rows[(int) $id] = (int) $count;
	}
	fclose( $stream );
	return $rows;
}

/** Cache one Jetpack snapshot across cards, pages and public API requests. */
function gj_destination_view_counts() {
	static $counts;
	if ( $counts !== null ) {
		return $counts;
	}
	$counts = get_transient( 'gj_jetpack_destination_views' );
	if ( is_array( $counts ) ) {
		return $counts;
	}
	$counts = get_option( 'gj_jetpack_destination_views_last_good', array() );
	$counts = is_array( $counts ) ? $counts : array();
	$rows = gj_jetpack_view_rows();
	if ( $rows === false ) {
		// Retain only previously verified Jetpack totals during an outage.
		set_transient( 'gj_jetpack_destination_views', $counts, MINUTE_IN_SECONDS );
		return $counts;
	}
	$fresh = array();
	foreach ( get_posts( array( 'post_type' => 'destination', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'lang' => '', 'suppress_filters' => true ) ) as $id ) {
		// Jetpack caps the all-time bulk report at 500 rows. Read omitted guides individually.
		if ( count( $rows ) >= 500 && ! isset( $rows[$id] ) ) {
			$individual = gj_jetpack_view_rows( $id );
			if ( $individual === false ) {
				set_transient( 'gj_jetpack_destination_views', $counts, MINUTE_IN_SECONDS );
				return $counts;
			}
			$fresh[$id] = $individual[$id] ?? 0;
		} else {
			$fresh[$id] = $rows[$id] ?? 0;
		}
	}
	arsort( $fresh, SORT_NUMERIC );
	$counts = $fresh;
	update_option( 'gj_jetpack_destination_views_last_good', $counts, false );
	set_transient( 'gj_jetpack_destination_views', $counts, 5 * MINUTE_IN_SECONDS );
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
