<?php

/** Read-only, language-specific Jetpack article totals. @package Ghumnajaun */
defined( 'ABSPATH' ) || exit;

function gj_blog_is_public( $id ) {
	return get_post_type( $id ) === 'post' && get_post_status( $id ) === 'publish' && (string) get_post_field( 'post_password', $id ) === '';
}

function gj_blog_view_snapshot() {
	$counts = get_option( 'gj_blog_jetpack_lifetime_snapshot', array() );
	return is_array( $counts ) ? $counts : array();
}

/** Keep blog snapshots separate from the protected destination totals. */
function gj_refresh_jetpack_blog_counts() {
	$counts = gj_blog_view_snapshot();
	$updated = false;
	$processed = 0;
	$remaining = false;
	$ids = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'lang' => '', 'suppress_filters' => true ) );
	foreach ( $ids as $id ) {
		if ( ! gj_blog_is_public( $id ) || get_transient( 'gj_blog_jetpack_lifetime_' . $id ) !== false ) {
			continue;
		}
		if ( $processed >= 5 ) {
			$remaining = true;
			break;
		}
		// The existing Jetpack helper reads the exact lifetime 'views' field for any post ID.
		$count = gj_jetpack_destination_total( $id );
		set_transient( 'gj_blog_jetpack_lifetime_' . $id, array( 'count' => $count ), ( $count === false ? 2 : 15 ) * MINUTE_IN_SECONDS );
		if ( $count !== false ) {
			$counts[$id] = $count;
			$updated = true;
		}
		++$processed;
	}
	if ( $updated ) {
		update_option( 'gj_blog_jetpack_lifetime_snapshot', $counts, false );
	}
	if ( ! wp_next_scheduled( 'gj_refresh_jetpack_blog_counts' ) ) {
		wp_schedule_single_event( time() + ( $remaining ? 15 : 120 ), 'gj_refresh_jetpack_blog_counts' );
	}
}
add_action( 'gj_refresh_jetpack_blog_counts', 'gj_refresh_jetpack_blog_counts' );
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'gj_refresh_jetpack_blog_counts' ) ) {
		wp_schedule_single_event( time() + 30, 'gj_refresh_jetpack_blog_counts' );
	}
} );

function gj_blog_view_count( $id ) {
	return gj_blog_is_public( $id ) ? max( 0, (int) ( gj_blog_view_snapshot()[$id] ?? 0 ) ) : 0;
}

function gj_blog_view_label( $count ) {
	return sprintf( $count === 1 ? __( '%s view', 'ghumnajaun' ) : __( '%s views', 'ghumnajaun' ), number_format_i18n( $count ) );
}

/** IDs and lifetime totals, ranked only among public posts in the article's language. */
function gj_blog_most_viewed( $current_id, $limit = 5 ) {
	$language = gj_links_language( $current_id );
	$counts = gj_blog_view_snapshot();
	arsort( $counts, SORT_NUMERIC );
	$posts = array();
	foreach ( $counts as $id => $count ) {
		$id = (int) $id;
		if ( (int) $current_id === $id || (int) $count < 1 || ! gj_blog_is_public( $id ) || gj_links_language( $id ) !== $language ) {
			continue;
		}
		$posts[] = array(
			'id' => $id,
			'title' => html_entity_decode( wp_strip_all_tags( get_the_title( $id ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
			'url' => get_permalink( $id ),
			'count' => (int) $count,
		);
		if ( count( $posts ) >= $limit ) {
			break;
		}
	}
	return $posts;
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'ghumnajaun/v1', '/blog-views/(?P<id>\d+)', array(
		'methods' => 'GET',
		'permission_callback' => '__return_true',
		'callback' => function ( $request ) {
			$id = (int) $request['id'];
			if ( ! gj_blog_is_public( $id ) ) {
				return new WP_Error( 'gj_blog_not_found', 'Article not found.', array( 'status' => 404 ) );
			}
			do_action( 'litespeed_control_set_nocache', 'Live Jetpack article view totals' );
			$response = new WP_REST_Response( array( 'count' => gj_blog_view_count( $id ), 'posts' => gj_blog_most_viewed( $id ) ) );
			$response->header( 'Cache-Control', 'no-store, max-age=0' );
			$response->header( 'X-LiteSpeed-Cache-Control', 'no-cache' );
			return $response;
		},
	) );
} );
