<?php
/**
 * Plugin Name: Ghumna Jaun App Notifications
 * Description: Queues Firebase Cloud Messaging updates for newly published destinations and blog posts.
 * Version: 0.1.0
 * Requires PHP: 7.4
 */
defined( 'ABSPATH' ) || exit;

const GJ_PUSH_PROJECT = 'ghumna-jaun';
const GJ_PUSH_JOB = 'gj_push_send_publication';

register_activation_hook( __FILE__, function () {
	if ( ! get_option( 'gj_push_activation_time' ) ) {
		add_option( 'gj_push_activation_time', time(), '', false );
	}
} );

function gj_push_enabled() {
	return defined( 'GJ_PUSH_ENABLED' ) && true === GJ_PUSH_ENABLED
		&& defined( 'GJ_FCM_CREDENTIALS_FILE' ) && is_string( GJ_FCM_CREDENTIALS_FILE );
}

function gj_push_state_key( $id ) {
	return 'gj_push_publication_' . (int) $id;
}

/**
 * WP posts and translations each have distinct IDs. Do not send on editing,
 * drafts, private posts, password-protected posts or old publication dates.
 */
add_action( 'wp_after_insert_post', function ( $id, $post, $update, $before ) {
	if ( 'publish' !== $post->post_status || ! in_array( $post->post_type, array( 'destination', 'post' ), true )
		|| wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) || '' !== $post->post_password ) {
		return;
	}
	$key = gj_push_state_key( $id );
	// A previously published item remains marked, including edits while disabled.
	if ( $before && 'publish' === $before->post_status ) {
		add_option( $key, 'previously_published', '', false );
		return;
	}
	$published = strtotime( $post->post_date_gmt . ' UTC' );
	$cutoff = (int) get_option( 'gj_push_activation_time', PHP_INT_MAX );
	if ( ! $published || $published < $cutoff || ! gj_push_enabled()
		|| ( defined( 'WP_IMPORTING' ) && WP_IMPORTING ) ) {
		add_option( $key, 'skipped', '', false );
		return;
	}
	// add_option uses the unique option_name index to avoid duplicate enqueue.
	if ( ! add_option( $key, 'queued', '', false ) ) {
		return;
	}
	if ( ! wp_schedule_single_event( time() + 20, GJ_PUSH_JOB, array( (int) $id, 1 ) ) ) {
		update_option( $key, 'schedule_failed', false );
	}
}, 20, 4 );

function gj_push_base64url( $str ) {
	return rtrim( strtr( base64_encode( $str ), '+/', '-_' ), '=' );
}

/**
 * The JSON is a dedicated sender service account, NOT google-services.json.
 * Fail closed if the credential file could be publicly served.
 */
function gj_push_access_token() {
	$cached = get_transient( 'gj_push_oauth_token' );
	if ( is_string( $cached ) && '' !== $cached ) {
		return $cached;
	}
	$file = realpath( GJ_FCM_CREDENTIALS_FILE );
	$root = realpath( ABSPATH );
	$docroot = ! empty( $_SERVER['DOCUMENT_ROOT'] ) ? realpath( $_SERVER['DOCUMENT_ROOT'] ) : false;
	if ( ! $file || ! is_file( $file ) || ! is_readable( $file ) || ! $root
		|| 0 === strpos( $file, trailingslashit( $root ) )
		|| ( $docroot && 0 === strpos( $file, trailingslashit( $docroot ) ) ) ) {
		return new WP_Error( 'gj_push_credentials', 'Push credential file is unavailable or inside the web root.' );
	}
	$account = json_decode( file_get_contents( $file ), true );
	if ( ! is_array( $account ) || ( $account['type'] ?? '' ) !== 'service_account'
		|| ( $account['project_id'] ?? '' ) !== GJ_PUSH_PROJECT
		|| empty( $account['client_email'] ) || empty( $account['private_key'] ) ) {
		return new WP_Error( 'gj_push_credentials', 'Incorrect Firebase sender credential.' );
	}
	$now = time();
	$assertion = gj_push_base64url( wp_json_encode( array( 'alg' => 'RS256', 'typ' => 'JWT' ) ) ) . '.'
		. gj_push_base64url( wp_json_encode( array(
			'iss' => $account['client_email'],
			'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
			'aud' => 'https://oauth2.googleapis.com/token',
			'iat' => $now,
			'exp' => $now + 3600,
		) ) );
	if ( ! function_exists( 'openssl_sign' ) || ! openssl_sign( $assertion, $signature, $account['private_key'], OPENSSL_ALGO_SHA256 ) ) {
		return new WP_Error( 'gj_push_sign', 'Could not sign the messaging access assertion.' );
	}
	unset( $account );
	$response = wp_remote_post( 'https://oauth2.googleapis.com/token', array(
		'timeout' => 15, 'redirection' => 0, 'sslverify' => true,
		'body' => array(
			'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
			'assertion' => $assertion . '.' . gj_push_base64url( $signature ),
		),
	) );
	if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
		return new WP_Error( 'gj_push_oauth', 'Could not authenticate the Firebase messaging sender.' );
	}
	$body = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( empty( $body['access_token'] ) || ! is_string( $body['access_token'] ) ) {
		return new WP_Error( 'gj_push_oauth', 'Firebase returned no access token.' );
	}
	// Do not log / return the token through an endpoint. Cache only on this server.
	set_transient( 'gj_push_oauth_token', $body['access_token'], max( 60, min( 3300, (int) ( $body['expires_in'] ?? 3600 ) - 120 ) ) );
	return $body['access_token'];
}

function gj_push_payload( $post ) {
	$lang = function_exists( 'pll_get_post_language' ) ? pll_get_post_language( $post->ID, 'slug' ) : 'en';
	if ( ! in_array( $lang, array( 'en', 'ne' ), true ) ) {
		return false;
	}
	$kind = 'destination' === $post->post_type ? 'destination' : 'article';
	$title = html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES, 'UTF-8' );
	$heading = 'ne' === $lang
		? ( 'destination' === $kind ? 'नयाँ गन्तव्य' : 'नयाँ यात्रा लेख' )
		: ( 'destination' === $kind ? 'New destination' : 'New travel article' );
	return array( 'message' => array(
		'topic' => 'gj_updates_' . $lang,
		'notification' => array( 'title' => $heading, 'body' => $title ),
		'data' => array( 'kind' => $kind, 'id' => (string) $post->ID, 'lang' => $lang ),
		'android' => array( 'priority' => 'high', 'ttl' => '86400s',
			'notification' => array( 'tag' => 'gj_' . $post->ID, 'sound' => 'default' ) ),
	) );
}

add_action( GJ_PUSH_JOB, function ( $id, $attempt ) {
	$key = gj_push_state_key( $id );
	if ( 'queued' !== get_option( $key ) ) {
		return;
	}
	$lock = $key . '_lock';
	if ( ! add_option( $lock, time(), '', false ) ) {
		return;
	}
	try {
		$post = get_post( $id );
		if ( ! gj_push_enabled() || ! $post || 'publish' !== $post->post_status
			|| '' !== $post->post_password || ! in_array( $post->post_type, array( 'destination', 'post' ), true ) ) {
			update_option( $key, 'skipped', false );
			return;
		}
		$payload = gj_push_payload( $post );
		if ( ! $payload ) {
			update_option( $key, 'unsupported_language', false );
			return;
		}
		$token = gj_push_access_token();
		if ( is_wp_error( $token ) ) {
			update_option( $key, 'authentication_failed', false );
			return;
		}
		$response = wp_remote_post( 'https://fcm.googleapis.com/v1/projects/' . GJ_PUSH_PROJECT . '/messages:send', array(
			'headers' => array( 'Authorization' => 'Bearer ' . $token, 'Content-Type' => 'application/json' ),
			'body' => wp_json_encode( $payload ), 'timeout' => 20, 'redirection' => 0, 'sslverify' => true,
		) );
		// An ambiguous network timeout might have delivered the alert. Do not
		// blindly retry it and risk a duplicate broadcast.
		if ( is_wp_error( $response ) ) {
			update_option( $key, 'unknown_delivery', false );
			return;
		}
		$code = wp_remote_retrieve_response_code( $response );
		if ( 200 === $code ) {
			update_option( $key, 'sent', false );
		} elseif ( in_array( $code, array( 429, 500, 503 ), true ) && $attempt < 4 ) {
			$delay = max( 60 * pow( 3, $attempt ), (int) wp_remote_retrieve_header( $response, 'retry-after' ) );
			if ( ! wp_schedule_single_event( time() + $delay, GJ_PUSH_JOB, array( (int) $id, $attempt + 1 ) ) ) {
				update_option( $key, 'schedule_failed', false );
			}
		} else {
			if ( 401 === $code ) {
				delete_transient( 'gj_push_oauth_token' );
			}
			update_option( $key, 'failed_http_' . (int) $code, false );
		}
	} finally {
		delete_option( $lock );
	}
}, 10, 2 );
