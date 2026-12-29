<?php

/**
 * Small presentation helpers for native WordPress template parts.
 *
 * @package Ghumnajaun
 */
defined( 'ABSPATH' ) || exit;

function gj_card_image_sizes() {
	return '(max-width:575px) calc(100vw - 32px), (max-width:991px) calc(50vw - 32px), 360px';
}

/** Output the selected Media Library image, retaining its optimized variants. */
function gj_photo_image( $photo, $attributes = array() ) {
	if ( empty( $photo['src'] ) ) {
		return;
	}
	$attributes = array_merge( array(

		'src' => $photo['src'],

		'alt' => $photo['alt'] ?? '',

		'loading' => 'lazy',

		'decoding' => 'async',

		'width' => $photo['width'] ?? null,

		'height' => $photo['height'] ?? null,

		'srcset' => $photo['srcset'] ?? null,

		'sizes' => '100vw',

	), $attributes );
	echo '<img';

	foreach ( $attributes as $name => $value ) {
		if ( $value === null || $value === false || ! preg_match( '/^[a-z][a-z0-9-]*$/', $name ) ) {
			continue;
		}
		echo ' ' . esc_attr( $name ) . '="' . esc_attr( $value ) . '"';
	}
	echo '>';
}

function gj_family_destinations() {
	$query = array(
		'post_type' => 'destination',
		'post_status' => 'publish',
		'posts_per_page' => 3,
		'tax_query' => array( array( 'taxonomy' => 'outing', 'field' => 'slug', 'terms' => 'kids' ) )
	);

	if ( function_exists( 'pll_get_term' ) ) {
		$term = get_term_by( 'slug', 'kids', 'outing' );
		$translated = $term ? pll_get_term( $term->term_id ) : 0;

		if ( $translated ) {
			$query['tax_query'][0] = array( 'taxonomy' => 'outing', 'terms' => $translated );
		}
	}

	return array_map( fn ( $post ) => gj_canonical_title( $post->ID ), get_posts( $query ) );
}

function gj_query_text( $key ) {
	return isset( $_GET[$key] ) && is_string( $_GET[$key] ) ? sanitize_text_field( wp_unslash( $_GET[$key] ) ) : '';
}

/** Build the initial archive using the same content as the interactive filters. */
function gj_destination_listing( $data ) {
	$all_names = array_column( $data['places'], 0 );
	$names = $data['archivePlaces'] ?? $all_names;
	$city = $data['city'] ?? gj_query_text( 'city' );
	$category = $data['category'] ?? gj_query_text( 'category' );
	$search = mb_substr( gj_query_text( 'q' ), 0, 100 );

	if ( isset( $data['citySightseeing'][$city] ) ) {
		$names = $data['citySightseeing'][$city];
	} else {
		$city = '';
	}
	if ( ! in_array( $category, array( 'Family', 'Couple', 'Friends', 'Group', 'Honeysun', 'Honeymoon', 'Dharmik', 'Picnic Spot', 'Kids', 'Scenic dining' ), true ) ) {
		$category = '';
	}
	// Keep the previous browser result order and exclude entries without guide links.
	$names = array_values( array_filter( $all_names, static fn ( $name ) => in_array( $name, $names, true ) && ! empty( $data['urls'][$name] ) ) );

	if ( $category && $category !== 'All' ) {
		$allowed = array();

		foreach ( $data['places'] as $place ) {
			if ( in_array( $place[0], $names, true ) && ( $place[1] === $category || in_array( $category, explode( '|', $place[2] ), true ) ) ) {
				$allowed[] = $place[0];
			}
		}
		$names = $allowed;
	}

	if ( $search !== '' ) {
		$terms = preg_split( '/\s+/u', gj_normalize_search( $search ), -1, PREG_SPLIT_NO_EMPTY );
		$matches = array();

		foreach ( $data['places'] as $place ) {
			if ( ! in_array( $place[0], $names, true ) ) {
				continue;
			}
			$labels = array_merge( array( $place[0], $place[1] ), explode( '|', $place[2] ), $data['searchAliases'][$place[0]] ?? array() );

			foreach ( $data['citySightseeing'] as $city_name => $sights ) {
				if ( in_array( $place[0], $sights, true ) ) {
					$labels[] = $city_name;
				}
			}
			$index = gj_normalize_search( implode( ' ', array_merge( $labels, gj_is_nepali() ? array_map( 'gj_translate_label', $labels ) : array() ) ) );
			$found = ! empty( $terms );

			foreach ( $terms as $term ) {
				if ( mb_strpos( $index, $term ) === false ) {
					$found = false;
					break;
				}
			}

			if ( $found ) {
				$matches[] = $place[0];
			}
		}
		$names = $matches;
	}
	$origins = gj_starting_points();
	$starting_from = gj_query_text( 'from' );

	if ( ! isset( $origins[$starting_from] ) ) {
		$starting_from = 'Kathmandu Valley';
	}
	$distances = array();

	foreach ( $names as $name ) {
		$point = $data['placePoints'][$name] ?? null;

		if ( $category === 'Picnic Spot' ) {
			$point = $data['destinationGuides'][$name]['picnicPoint'] ?? $point;
		}
		$distances[$name] = gj_distance_km( $origins[$starting_from], $point );
	}

	if ( ! $city ) {
		usort( $names, fn ( $first, $second ) => $distances[$first] <=> $distances[$second] );
	}

	$title = $data['archiveTitle'] ?? $data['resultsTitle'] ?? __( 'Explore nearby', 'ghumnajaun' );

	if ( $search ) {
		$title = sprintf( __( 'Search results for “%s”', 'ghumnajaun' ), $search );
	}

	return array(
		'names' => $names,
		'distances' => $city ? null : $distances,
		'title' => $title,
		'origin' => $city ? __( 'Browse by city', 'ghumnajaun' ) : sprintf( __( 'From %s', 'ghumnajaun' ), gj_display_label( $starting_from ) )
	);
}

function gj_related_destinations( $id ) {
	$ids = ( get_field( 'related', $id ) ?: array() );

	if ( ! $ids ) {
		$ids = get_posts( array(
			'post_type' => 'destination',
			'post_status' => 'publish',
			'posts_per_page' => 3,
			'post__not_in' => array( $id ),
			'fields' => 'ids'
		) );
	}

	return array_map( 'gj_canonical_title', array_slice( $ids, 0, 3 ) );
}

/** Fixed starting-point coordinates are shared by server and browser filters. */
function gj_starting_points() {
	return array(
		'Kathmandu Valley' => array( 27.717, 85.324 ),
		'Kathmandu' => array( 27.717, 85.324 ),
		'Lalitpur' => array( 27.673, 85.325 ),
		'Bhaktapur' => array( 27.672, 85.429 )
	);
}
function gj_normalize_search( $text ) {
	if ( class_exists( 'Normalizer' ) ) {
		$text = Normalizer::normalize( $text, Normalizer::FORM_KC );
	}

	return trim( preg_replace( '/[^\p{L}\p{M}\p{N}]+/u', ' ', mb_strtolower( $text ) ) );
}
function gj_distance_km( $origin, $point ) {
	if ( ! $point ) {
		return INF;
	}
	$latitude = deg2rad( $point[0] - $origin[0] );
	$longitude = deg2rad( $point[1] - $origin[1] );
	$chord = sin( $latitude / 2 ) ** 2 + cos( deg2rad( $origin[0] ) ) * cos( deg2rad( $point[0] ) ) * sin( $longitude / 2 ) ** 2;

	return 6371 * 2 * asin( sqrt( min( 1, $chord ) ) );
}

/** Trim only WordPress's automatic bracketed excerpt marker, not authored text. */
function gj_article_card_excerpt( $excerpt ) {
	return preg_replace( '/\s*\[(?:&hellip;|&#8230;|&#x2026;|…|\.{3})\]\s*$/u', '', $excerpt );
}

/** Both archives use the same page size; preserve the full result count and filters. */
function gj_listing_page( $items, $requested = null ) {
	$size = 12;
	$total = count( $items );
	$pages = max( 1, (int) ceil( $total / $size ) );
	if ( $requested === null ) {
		$requested = gj_query_text( 'gj_page' ) ?: get_query_var( 'paged', 1 );
	}
	$current = max( 1, min( $pages, (int) $requested ) );
	return array(
		'items' => array_slice( $items, ( $current - 1 ) * $size, $size ),
		'current' => $current,
		'pages' => $pages,
		'total' => $total,
	);
}

/** Native links work without JavaScript and retain the current language and filters. */
function gj_listing_pagination( $page, $grid ) {
	if ( $page['pages'] < 2 ) {
		return;
	}
	$ne = gj_is_nepali();
	$base = remove_query_arg( 'gj_page', get_pagenum_link( 1, false ) );
	$url = static fn ( $number ) => $number === 1 ? $base : add_query_arg( 'gj_page', $number, $base );
	$current = $page['current'];
	$last = $page['pages'];
	$numbers = array_unique( array_merge( array( 1, $last ), range( max( 1, $current - 2 ), min( $last, $current + 2 ) ) ) );
	sort( $numbers );
	echo '<div data-listing-pagination="' . esc_attr( $grid ) . '" data-current-page="' . esc_attr( $current ) . '">';
	echo '<nav class="listing-pagination" aria-label="' . esc_attr( $ne ? 'पृष्ठहरू' : 'Pagination' ) . '">';
	if ( $current > 1 ) {
		echo '<a class="page-link" rel="prev" href="' . esc_url( $url( $current - 1 ) ) . '">' . esc_html( $ne ? '← अघिल्लो' : '← Previous' ) . '</a>';
	}
	$previous = 0;
	foreach ( $numbers as $number ) {
		if ( $previous && $number > $previous + 1 ) {
			echo '<span aria-hidden="true">…</span>';
		}
		if ( $number === $current ) {
			echo '<span class="page-link" aria-current="page">' . esc_html( $number ) . '</span>';
		} else {
			echo '<a class="page-link" href="' . esc_url( $url( $number ) ) . '">' . esc_html( $number ) . '</a>';
		}
		$previous = $number;
	}
	if ( $current < $last ) {
		echo '<a class="page-link" data-listing-next rel="next" href="' . esc_url( $url( $current + 1 ) ) . '">' . esc_html( $ne ? 'पछिल्लो →' : 'Next →' ) . '</a>';
	}
	echo '</nav><p class="listing-status" role="status" data-listing-status data-loading="' . esc_attr( $ne ? 'थप सामग्री लोड हुँदैछ…' : 'Loading more…' ) . '" data-error="' . esc_attr( $ne ? 'लोड भएन। अर्को पृष्ठ खोल्नुहोस्।' : 'Could not load more. Use the next page link.' ) . '" hidden></p></div>';
}

/** Use the editable, language-specific WordPress term description on real archives. */
function gj_archive_description() {
	if ( ! is_category() && ! is_tag() && ! is_tax( array( 'outing', 'place_city', 'place_type' ) ) ) {
		return;
	}
	$description = term_description();
	if ( trim( wp_strip_all_tags( $description ) ) !== '' ) {
		echo '<div class="archive-description">' . wp_kses_post( $description ) . '</div>';
	}
}
