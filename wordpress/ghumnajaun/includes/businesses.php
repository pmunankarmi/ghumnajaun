<?php
/** Reviewed local business listings shared by linked destination guides. @package Ghumnajaun */
defined( 'ABSPATH' ) || exit;

function gj_business_types() {
	return array(
		'restaurant' => __( 'Restaurant / Café', 'ghumnajaun' ),
		'hotel' => __( 'Hotel', 'ghumnajaun' ),
		'resort' => __( 'Resort', 'ghumnajaun' ),
		'homestay' => __( 'Homestay', 'ghumnajaun' ),
		'other' => __( 'Other business', 'ghumnajaun' ),
	);
}

add_action( 'init', function () {
	register_post_type( 'gj_business', array(
		'labels' => array( 'name' => 'Businesses', 'singular_name' => 'Business', 'add_new_item' => 'Add business', 'edit_item' => 'Edit business' ),
		'public' => false, 'publicly_queryable' => false, 'exclude_from_search' => true,
		'show_ui' => true, 'show_in_rest' => false, 'rewrite' => false, 'query_var' => false,
		'menu_icon' => 'dashicons-store', 'supports' => array( 'title', 'thumbnail' ),
		// Only administrators can approve and publish a listing.
		'capabilities' => array_fill_keys( array( 'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_private_posts', 'delete_published_posts', 'delete_others_posts', 'edit_private_posts', 'edit_published_posts', 'create_posts' ), 'manage_options' ),
		'map_meta_cap' => false,
	) );
} );
add_filter( 'pll_get_post_types', function ( $types ) { unset( $types['gj_business'] ); return $types; }, 100 );

add_action( 'acf/init', function () {
	$field = static function ( $name, $label, $type, $extra = array() ) {
		return array_merge( array( 'key' => 'field_gj_' . $name, 'name' => $name, 'label' => $label, 'type' => $type ), $extra );
	};
	acf_add_local_field_group( array(
		'key' => 'group_gj_business', 'title' => 'Business listing details',
		'fields' => array(
			$field( 'business_type', 'Business type', 'select', array( 'choices' => gj_business_types(), 'required' => 1 ) ),
			$field( 'business_destinations', 'Related destinations', 'relationship', array( 'post_type' => array( 'destination' ), 'return_format' => 'id', 'required' => 1, 'instructions' => 'Choose one or more guides. Linked English and Nepali guides automatically share the listing.' ) ),
			$field( 'business_name_ne', 'Business name (Nepali, optional)', 'text' ),
			$field( 'business_description', 'Short description', 'textarea', array( 'rows' => 4, 'required' => 1 ) ),
			$field( 'business_description_ne', 'Description (Nepali, optional)', 'textarea', array( 'rows' => 4 ) ),
			$field( 'business_location', 'Public business address', 'text' ),
			$field( 'business_phone', 'Public phone number', 'text' ),
			$field( 'business_whatsapp', 'Public WhatsApp number', 'text', array( 'instructions' => 'Include country code, e.g. +977. Verify public contact details before publishing.' ) ),
			$field( 'business_website', 'Website or Facebook page', 'url' ),
			$field( 'business_maps', 'Google Maps link', 'url' ),
			$field( 'business_featured', 'Featured listing', 'true_false', array( 'ui' => 1, 'default_value' => 0 ) ),
			$field( 'business_expiry', 'Featured until (optional)', 'date_picker', array( 'display_format' => 'd/m/Y', 'return_format' => 'Ymd', 'instructions' => 'After this date, the business returns to the free listings. Leave empty for no expiry.' ) ),
			$field( 'business_priority', 'Display priority', 'number', array( 'default_value' => 0, 'min' => 0, 'step' => 1, 'instructions' => 'Higher values show first within the same listing group.' ) ),
		),
		'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'gj_business' ) ) ),
	) );
} );

function gj_business_destination_ids( $ids ) {
	$result = array();
	foreach ( (array) $ids as $id ) {
		$id = absint( $id );
		if ( ! $id || get_post_type( $id ) !== 'destination' ) { continue; }
		$result[] = $id;
		if ( function_exists( 'pll_get_post_translations' ) ) {
			$result = array_merge( $result, array_map( 'absint', array_values( pll_get_post_translations( $id ) ) ) );
		}
	}
	return array_values( array_unique( array_filter( $result ) ) );
}

function gj_business_section_available( $id ) {
	return ! is_preview() && 'publish' === get_post_status( $id ) && ! get_post_field( 'post_password', $id );
}

/** Editors may review approved listings on a draft preview, but never submit requests there. */
function gj_business_listings_available( $id ) {
	return gj_business_section_available( $id ) || ( is_preview()
		&& 'destination' === get_post_type( $id )
		&& in_array( get_post_status( $id ), array( 'publish', 'draft', 'pending', 'future' ), true )
		&& ! get_post_field( 'post_password', $id )
		&& current_user_can( 'edit_post', $id ) );
}

function gj_business_is_featured( $id ) {
	$expiry = (string) get_post_meta( $id, 'business_expiry', true );
	return (bool) get_post_meta( $id, 'business_featured', true ) && ( '' === $expiry || ( preg_match( '/^\d{8}$/D', $expiry ) && $expiry >= current_time( 'Ymd' ) ) );
}

/** Match exact linked IDs, including translations, never titles or slug fragments. */
function gj_destination_businesses( $destination_id ) {
	$groups = array( 'free' => array(), 'featured' => array() );
	if ( ! gj_business_listings_available( $destination_id ) ) { return $groups; }
	$ids = gj_business_destination_ids( array( $destination_id ) );
	if ( ! $ids ) { return $groups; }
	$meta = array( 'relation' => 'OR' );
	foreach ( $ids as $id ) {
		$meta[] = array( 'key' => 'business_destinations', 'value' => '"' . $id . '"', 'compare' => 'LIKE' );
		$meta[] = array( 'key' => 'business_destinations', 'value' => 'i:' . $id . ';', 'compare' => 'LIKE' );
	}
	$posts = get_posts( array( 'post_type' => 'gj_business', 'post_status' => 'publish', 'posts_per_page' => -1, 'has_password' => false, 'meta_query' => $meta, 'suppress_filters' => true, 'lang' => '' ) );
	foreach ( $posts as $post ) {
		$linked = array_map( 'absint', (array) get_post_meta( $post->ID, 'business_destinations', true ) );
		if ( 'publish' !== $post->post_status || ! empty( $post->post_password ) || ! array_intersect( $ids, $linked ) ) { continue; }
		$groups[ gj_business_is_featured( $post->ID ) ? 'featured' : 'free' ][] = $post;
	}
	foreach ( $groups as &$group ) {
		usort( $group, static function ( $a, $b ) {
			return ( (int) get_post_meta( $b->ID, 'business_priority', true ) <=> (int) get_post_meta( $a->ID, 'business_priority', true ) ) ?: strcasecmp( $a->post_title, $b->post_title ) ?: ( $a->ID <=> $b->ID );
		} );
	}
	unset( $group );
	return $groups;
}

function gj_business_http_url( $url ) {
	$url = trim( (string) $url );
	$parts = wp_parse_url( $url );
	return is_array( $parts ) && in_array( strtolower( $parts['scheme'] ?? '' ), array( 'http', 'https' ), true ) && ! empty( $parts['host'] ) && ! isset( $parts['user'] ) && ! isset( $parts['pass'] ) ? esc_url_raw( $url, array( 'http', 'https' ) ) : '';
}

function gj_business_phone( $value ) {
	$value = trim( (string) $value );
	$digits = preg_replace( '/\D/', '', $value );
	if ( ! preg_match( '/^\+?[0-9(). -]+$/D', $value ) || strlen( $digits ) < 7 || strlen( $digits ) > 15 ) { return ''; }
	return ( str_starts_with( $value, '+' ) ? '+' : '' ) . $digits;
}

add_filter( 'manage_gj_business_posts_columns', function ( $columns ) {
	return array( 'cb' => $columns['cb'], 'title' => 'Business', 'gj_business_type' => 'Type', 'gj_business_destinations' => 'Destinations', 'gj_business_tier' => 'Listing', 'date' => 'Date' );
} );
add_action( 'manage_gj_business_posts_custom_column', function ( $column, $id ) {
	if ( 'gj_business_type' === $column ) { $types = gj_business_types(); echo esc_html( $types[get_post_meta( $id, 'business_type', true )] ?? '' ); }
	if ( 'gj_business_destinations' === $column ) {
		foreach ( (array) get_post_meta( $id, 'business_destinations', true ) as $destination ) {
			if ( get_post_type( $destination ) === 'destination' ) { echo esc_html( get_the_title( $destination ) ) . '<br>'; }
		}
	}
	if ( 'gj_business_tier' === $column ) {
		echo gj_business_is_featured( $id ) ? 'Featured' : 'Free';
		$expiry = get_post_meta( $id, 'business_expiry', true );
		if ( $expiry && get_post_meta( $id, 'business_featured', true ) ) { echo '<br>' . esc_html( (string) $expiry ); }
	}
}, 10, 2 );

/** One destination choice per linked language group, preferring the English guide. */
function gj_business_admin_destination_choices() {
	$destinations = get_posts( array(
		'post_type' => 'destination', 'post_status' => array( 'publish', 'draft', 'pending', 'future', 'private' ),
		'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC',
		'suppress_filters' => true, 'lang' => '', 'update_post_meta_cache' => false,
	) );
	$by_id = array();
	foreach ( $destinations as $destination ) { $by_id[ $destination->ID ] = $destination; }
	$choices = $seen = array();
	foreach ( $destinations as $destination ) {
		$id = (int) $destination->ID;
		if ( isset( $seen[ $id ] ) ) { continue; }
		$translations = function_exists( 'pll_get_post_translations' ) ? pll_get_post_translations( $id ) : array();
		$canonical = isset( $by_id[ $translations['en'] ?? 0 ] ) ? (int) $translations['en'] : $id;
		foreach ( gj_business_destination_ids( array( $id ) ) as $linked_id ) { $seen[ $linked_id ] = true; }
		$guide = $by_id[ $canonical ];
		$label = $guide->post_title ?: sprintf( __( 'Destination #%d', 'ghumnajaun' ), $canonical );
		if ( 'publish' !== $guide->post_status ) { $label .= ' (' . $guide->post_status . ')'; }
		$choices[ $canonical ] = $label;
	}
	natcasesort( $choices );
	return $choices;
}

function gj_business_admin_destination_filter_id() {
	$value = $_GET['gj_destination'] ?? '';
	if ( ! is_string( $value ) || ! preg_match( '/^[1-9][0-9]*$/D', $value ) ) { return 0; }
	$id = absint( $value );
	return 'destination' === get_post_type( $id ) ? $id : 0;
}

add_action( 'restrict_manage_posts', function ( $post_type, $which ) {
	if ( 'gj_business' !== $post_type || 'top' !== $which || ! current_user_can( 'manage_options' ) ) { return; }
	$selected_ids = gj_business_destination_ids( array( gj_business_admin_destination_filter_id() ) );
	echo '<label class="screen-reader-text" for="gj_destination">' . esc_html__( 'Filter by destination', 'ghumnajaun' ) . '</label>';
	echo '<select name="gj_destination" id="gj_destination"><option value="">' . esc_html__( 'All destinations', 'ghumnajaun' ) . '</option>';
	foreach ( gj_business_admin_destination_choices() as $id => $label ) {
		echo '<option value="' . esc_attr( $id ) . '"' . selected( in_array( $id, $selected_ids, true ), true, false ) . '>' . esc_html( $label ) . '</option>';
	}
	echo '</select>';
}, 10, 2 );

/** Match ACF's serialized numeric relationship values, never array indexes or partial IDs. */
function gj_business_admin_destination_meta_clause( $ids ) {
	$ids = array_filter( array_map( 'absint', (array) $ids ) );
	if ( ! $ids ) { return array(); }
	$alternatives = implode( '|', $ids );
	return array(
		'key' => 'business_destinations',
		'value' => '^a:[0-9]+:[{](i:[0-9]+;(s:[0-9]+:"[0-9]+";|i:[0-9]+;))*i:[0-9]+;(s:[0-9]+:"(' . $alternatives . ')";|i:(' . $alternatives . ');)',
		'compare' => 'REGEXP',
	);
}

add_action( 'pre_get_posts', function ( $query ) {
	global $pagenow;
	if ( ! is_admin() || 'edit.php' !== $pagenow || ! $query->is_main_query() || 'gj_business' !== $query->get( 'post_type' ) || ! current_user_can( 'manage_options' ) ) { return; }
	$id = gj_business_admin_destination_filter_id();
	if ( ! $id ) { return; }
	$clause = gj_business_admin_destination_meta_clause( gj_business_destination_ids( array( $id ) ) );
	if ( ! $clause ) { return; }
	$existing = $query->get( 'meta_query' );
	$query->set( 'meta_query', empty( $existing ) ? array( $clause ) : array( 'relation' => 'AND', $existing, $clause ) );
} );

/** Invalidate old and new guide links after native/ACF updates, including removals. */
function gj_business_queue_cache_purge( $business_id ) {
	if ( get_post_type( $business_id ) !== 'gj_business' ) { return; }
	$GLOBALS['gj_business_purge_ids'] = array_merge( $GLOBALS['gj_business_purge_ids'] ?? array(), gj_business_destination_ids( get_post_meta( $business_id, 'business_destinations', true ) ) );
}
add_action( 'acf/save_post', function ( $id ) { if ( is_numeric( $id ) ) { gj_business_queue_cache_purge( $id ); } }, 5 );
add_action( 'acf/save_post', function ( $id ) {
	if ( is_numeric( $id ) && get_post_type( $id ) === 'gj_business' ) { gj_business_queue_cache_purge( $id ); gj_business_schedule_expiry( $id ); }
}, 40 );
add_action( 'save_post_gj_business', function ( $id ) { if ( ! wp_is_post_revision( $id ) && ! wp_is_post_autosave( $id ) ) { gj_business_queue_cache_purge( $id ); gj_business_schedule_expiry( $id ); } } );
add_action( 'before_delete_post', function ( $id ) {
	if ( get_post_type( $id ) === 'gj_business' ) { gj_business_queue_cache_purge( $id ); wp_clear_scheduled_hook( 'gj_business_expiry', array( (int) $id ) ); }
} );
foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ) as $hook ) {
	add_action( $hook, function ( $meta_id, $id, $key ) { if ( '_thumbnail_id' === $key ) { gj_business_queue_cache_purge( $id ); } }, 10, 3 );
}
add_action( 'shutdown', function () {
	foreach ( array_unique( $GLOBALS['gj_business_purge_ids'] ?? array() ) as $id ) {
		clean_post_cache( $id );
		do_action( 'litespeed_purge_post', $id );
	}
} );
function gj_business_schedule_expiry( $id ) {
	$id = (int) $id;
	wp_clear_scheduled_hook( 'gj_business_expiry', array( $id ) );
	$expiry = (string) get_post_meta( $id, 'business_expiry', true );
	if ( 'publish' !== get_post_status( $id ) || ! gj_business_is_featured( $id ) || ! preg_match( '/^\d{8}$/D', $expiry ) ) { return; }
	$date = DateTimeImmutable::createFromFormat( '!Ymd', $expiry, wp_timezone() );
	if ( $date && $date->format( 'Ymd' ) === $expiry ) {
		$timestamp = $date->modify( '+1 day' )->getTimestamp();
		if ( $timestamp > time() ) { wp_schedule_single_event( $timestamp, 'gj_business_expiry', array( $id ) ); }
	}
}
add_action( 'gj_business_expiry', 'gj_business_queue_cache_purge' );

add_action( 'wp_enqueue_scripts', function () {
	if ( is_singular( 'destination' ) ) {
		wp_enqueue_style( 'gj-businesses', get_template_directory_uri() . '/assets/businesses.css', array( 'gj-wordpress' ), hash_file( 'sha256', get_template_directory() . '/assets/businesses.css' ) );
	}
} );
