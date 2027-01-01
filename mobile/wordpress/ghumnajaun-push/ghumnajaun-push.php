<?php
/**
 * Plugin Name: Ghumna Jaun App Notifications
 * Description: Sends Firebase updates to both language audiences only after a successful manual Facebook Page publication of an English destination or blog post.
 * Version: 0.5.0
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

function gj_push_source_language( $post ) {
	// This is a bilingual site. If Polylang cannot identify the language,
	// fail closed rather than accidentally notifying for a Nepali publication.
	return function_exists( 'pll_get_post_language' ) ? pll_get_post_language( $post->ID, 'slug' ) : false;
}

function gj_push_audience_key( $id, $audience ) {
	return gj_push_state_key( $id ) . '_' . $audience;
}

/**
 * Persistent per-audience outbox. The cPanel runner reads this directly,
 * independently of WP-Cron's transient one-off event list.
 */
function gj_push_job_key( $id, $audience ) {
	return gj_push_audience_key( $id, $audience ) . '_job';
}

function gj_push_store_job( $id, $audience, $attempt, $due ) {
	$job = array( 'attempt' => (int) $attempt, 'due' => (int) $due, 'source' => 'facebook' );
	$key = gj_push_job_key( $id, $audience );
	update_option( $key, $job, false );
	return $job === get_option( $key );
}

function gj_push_due_job( $id, $audience, $attempt ) {
	$job = get_option( gj_push_job_key( $id, $audience ) );
	return is_array( $job ) && 'facebook' === ( $job['source'] ?? '' )
		&& (bool) get_option( gj_push_state_key( $id ) . '_facebook_confirmed' )
		&& (int) $attempt >= 1 && (int) $attempt <= 4
		&& (int) ( $job['attempt'] ?? 0 ) === (int) $attempt
		&& (int) ( $job['due'] ?? 0 ) > 0 && (int) $job['due'] <= time();
}

function gj_push_finish( $id, $audience, $state ) {
	update_option( gj_push_audience_key( $id, $audience ), $state, false );
	// Delete only after a terminal state is durably written.
	if ( $state === get_option( gj_push_audience_key( $id, $audience ) ) ) {
		delete_option( gj_push_job_key( $id, $audience ) );
	}
	$en = get_option( gj_push_audience_key( $id, 'en' ) );
	$ne = get_option( gj_push_audience_key( $id, 'ne' ) );
	if ( 'sent' === $en && 'sent' === $ne ) {
		update_option( gj_push_state_key( $id ), 'sent', false );
	} elseif ( $en && $ne && 'queued' !== $en && 'queued' !== $ne ) {
		update_option( gj_push_state_key( $id ), 'completed_with_errors', false );
	}
}

/**
 * The theme's manual Facebook admin action records the Graph post ID first,
 * then writes _gj_facebook_status=shared only after a confirmed success.
 * Observe that final write, not WordPress publication or a share-button click.
 * The action-context check excludes imports, direct metadata edits and legacy
 * automatic sharing. Do not scan historic Facebook shares on installation.
 */
function gj_push_facebook_confirmed( $id ) {
	return 'shared' === get_post_meta( $id, '_gj_facebook_status', true )
		&& (bool) get_post_meta( $id, '_gj_facebook_post_id', true );
}

function gj_push_after_facebook_share( $meta_id, $id, $meta_key, $value ) {
	if ( '_gj_facebook_status' !== $meta_key || 'shared' !== $value
		|| ! doing_action( 'admin_post_gj_facebook_share' )
		|| ! gj_push_facebook_confirmed( $id ) || ! gj_push_enabled()
		|| ( defined( 'WP_IMPORTING' ) && WP_IMPORTING ) ) {
		return;
	}
	$post = get_post( $id );
	if ( ! $post || 'publish' !== $post->post_status || ! empty( $post->post_password )
		|| ! in_array( $post->post_type, array( 'destination', 'post' ), true )
		|| 'en' !== gj_push_source_language( $post ) ) {
		return;
	}
	$key = gj_push_state_key( $id );
	// A previous successful send (or uncertain/terminal delivery) must never
	// be repeated. Historical skipped markers alone do not imply delivery.
	if ( in_array( get_option( $key ), array( 'sent', 'completed_with_errors' ), true )
		|| ! add_option( $key . '_facebook_confirmed', (string) time(), '', false ) ) {
		return;
	}
	update_option( $key, 'queued', false );
	foreach ( array( 'en', 'ne' ) as $audience ) {
		$audience_key = gj_push_audience_key( $id, $audience );
		$state = get_option( $audience_key );
		// Preserve all terminal results and any uncertain in-progress send.
		if ( ( $state && 'queued' !== $state ) || get_option( $audience_key . '_lock' ) ) {
			continue;
		}
		update_option( $audience_key, 'queued', false );
		if ( ! gj_push_store_job( $id, $audience, 1, time() ) ) {
			gj_push_finish( $id, $audience, 'schedule_failed' );
		}
	}
	// The hosting provider may throttle scheduled jobs. Attempt the durable
	// first deliveries after the Facebook admin handler has finished (and
	// issued its redirect); leave failed/delayed jobs for the hosting worker.
	add_action( 'shutdown', function () use ( $id ) {
		foreach ( array( 'en', 'ne' ) as $audience ) {
			gj_push_process_job( $id, 1, $audience );
		}
	}, 20 );
}
add_action( 'added_post_meta', 'gj_push_after_facebook_share', 10, 4 );
add_action( 'updated_post_meta', 'gj_push_after_facebook_share', 10, 4 );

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

function gj_push_payload( $post, $audience = 'en' ) {
	if ( 'en' !== gj_push_source_language( $post ) || ! in_array( $audience, array( 'en', 'ne' ), true ) ) {
		return false;
	}
	$kind = 'destination' === $post->post_type ? 'destination' : 'article';
	$target = $post;
	if ( 'ne' === $audience && function_exists( 'pll_get_post' ) ) {
		$translated_id = pll_get_post( $post->ID, 'ne' );
		$translated = $translated_id ? get_post( $translated_id ) : null;
		if ( $translated && 'publish' === $translated->post_status
			&& $post->post_type === $translated->post_type && '' === $translated->post_password
			&& 'ne' === gj_push_source_language( $translated ) ) {
			$target = $translated;
		}
	}
	$title = html_entity_decode( wp_strip_all_tags( get_the_title( $target ) ), ENT_QUOTES, 'UTF-8' );
	$heading = 'ne' === $audience
		? ( 'destination' === $kind ? 'नयाँ गन्तव्य' : 'नयाँ यात्रा लेख' )
		: ( 'destination' === $kind ? 'New destination' : 'New travel article' );
	return array( 'message' => array(
		'topic' => 'gj_updates_' . $audience,
		'notification' => array( 'title' => $heading, 'body' => $title ),
		// The language describes the subscribing audience. When no published
		// Nepali translation exists yet, its users can still open the English ID.
		'data' => array( 'kind' => $kind, 'id' => (string) $target->ID, 'lang' => $audience, 'notification_id' => (string) $post->ID ),
		'android' => array( 'priority' => 'high', 'ttl' => '86400s',
			'notification' => array( 'tag' => 'gj_' . $post->ID, 'sound' => 'default' ) ),
	) );
}

/**
 * Public update inbox: only confirmed English Facebook publication events.
 * The unique durable event marker is shared with the push outbox, not a
 * device's delivery receipt. Do not expose credentials, options or FCM
 * delivery details. Earlier v0.4 markers have no exact timestamp.
 */
function gj_push_notification_feed( $language ) {
	global $wpdb;
	if ( ! in_array( $language, array( 'en', 'ne' ), true ) ) {
		return array();
	}
	$pattern = $wpdb->esc_like( 'gj_push_publication_' ) . '%' . $wpdb->esc_like( '_facebook_confirmed' );
	$keys = $wpdb->get_col( $wpdb->prepare(
		"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s ORDER BY option_id DESC LIMIT %d",
		$pattern, 100
	) );
	$items = array();
	foreach ( (array) $keys as $key ) {
		if ( ! preg_match( '/^gj_push_publication_([0-9]+)_facebook_confirmed$/D', $key, $match ) ) {
			continue;
		}
		$id = (int) $match[1];
		$post = get_post( $id );
		if ( ! $post || 'publish' !== $post->post_status || ! empty( $post->post_password )
			|| ! in_array( $post->post_type, array( 'destination', 'post' ), true )
			|| ! gj_push_facebook_confirmed( $id ) ) {
			continue;
		}
		$payload = gj_push_payload( $post, $language );
		if ( ! $payload ) {
			continue;
		}
		$message = $payload['message'];
		$at = (int) get_option( $key );
		$items[] = array(
			'notification_id' => $id,
			'id' => (int) $message['data']['id'],
			'kind' => $message['data']['kind'],
			'lang' => $language,
			'title' => $message['notification']['body'],
			'published_at' => $at > 1 ? $at : null,
		);
		if ( count( $items ) >= 50 ) {
			break;
		}
	}
	return $items;
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'ghumnajaun/v1', '/notifications', array(
		'methods' => 'GET',
		'permission_callback' => '__return_true',
		'args' => array( 'lang' => array(
			'default' => 'en',
			'validate_callback' => function ( $value ) { return in_array( $value, array( 'en', 'ne' ), true ); },
		) ),
		'callback' => function ( $request ) {
			$response = rest_ensure_response( gj_push_notification_feed( $request->get_param( 'lang' ) ) );
			$response->header( 'Cache-Control', 'no-store, max-age=0' );
			return $response;
		},
	) );
} );

function gj_push_process_job( $id, $attempt, $audience = 'en' ) {
	if ( ! in_array( $audience, array( 'en', 'ne' ), true ) ) {
		return;
	}
	$key = gj_push_audience_key( $id, $audience );
	if ( 'queued' !== get_option( $key ) || ! gj_push_due_job( $id, $audience, $attempt ) ) {
		return;
	}
	$lock = $key . '_lock';
	// A fixed value prevents a concurrent duplicate INSERT from changing an
	// existing option and claiming the lock. Never expire uncertain sends.
	if ( ! add_option( $lock, '1', '', false ) ) {
		return;
	}
	try {
		// Another worker could have completed the job before we took the lock.
		wp_cache_delete( $key, 'options' );
		wp_cache_delete( gj_push_job_key( $id, $audience ), 'options' );
		if ( 'queued' !== get_option( $key ) || ! gj_push_due_job( $id, $audience, $attempt ) ) {
			return;
		}
		$post = get_post( $id );
		if ( ! gj_push_enabled() || ! gj_push_facebook_confirmed( $id ) || ! $post || 'publish' !== $post->post_status
			|| '' !== $post->post_password || ! in_array( $post->post_type, array( 'destination', 'post' ), true ) ) {
			gj_push_finish( $id, $audience, 'skipped' );
			return;
		}
		$payload = gj_push_payload( $post, $audience );
		if ( ! $payload ) {
			gj_push_finish( $id, $audience, 'unsupported_language' );
			return;
		}
		$token = gj_push_access_token();
		if ( is_wp_error( $token ) ) {
			gj_push_finish( $id, $audience, 'authentication_failed' );
			return;
		}
		$response = wp_remote_post( 'https://fcm.googleapis.com/v1/projects/' . GJ_PUSH_PROJECT . '/messages:send', array(
			'headers' => array( 'Authorization' => 'Bearer ' . $token, 'Content-Type' => 'application/json' ),
			'body' => wp_json_encode( $payload ), 'timeout' => 20, 'redirection' => 0, 'sslverify' => true,
		) );
		// An ambiguous network timeout might have delivered the alert. Do not
		// blindly retry it and risk a duplicate broadcast.
		if ( is_wp_error( $response ) ) {
			gj_push_finish( $id, $audience, 'unknown_delivery' );
			return;
		}
		$code = wp_remote_retrieve_response_code( $response );
		if ( 200 === $code ) {
			gj_push_finish( $id, $audience, 'sent' );
		} elseif ( in_array( $code, array( 429, 500, 503 ), true ) && $attempt < 4 ) {
			$delay = max( 60 * pow( 3, $attempt ), (int) wp_remote_retrieve_header( $response, 'retry-after' ) );
			if ( ! gj_push_store_job( $id, $audience, $attempt + 1, time() + $delay ) ) {
				gj_push_finish( $id, $audience, 'schedule_failed' );
			}
		} else {
			if ( 401 === $code ) {
				delete_transient( 'gj_push_oauth_token' );
			}
			gj_push_finish( $id, $audience, 'failed_http_' . (int) $code );
		}
	} catch ( Throwable $error ) {
		// A failure during/after the request is ambiguous; never auto-resend.
		gj_push_finish( $id, $audience, 'unknown_delivery' );
	} finally {
		delete_option( $lock );
	}
}

// The old hook can safely ignore legacy events without a Facebook-confirmed job.
add_action( GJ_PUSH_JOB, 'gj_push_process_job', 10, 3 );

/**
 * Called by the dedicated server cron via WP-CLI, not from a public endpoint.
 * Only explicit, durable job records are eligible. Legacy queued items are
 * not swept into the worker (avoids accidentally broadcasting old content).
 */
function gj_push_run_due_queue( $limit = 30 ) {
	global $wpdb;
	if ( ! gj_push_enabled() ) {
		return 0;
	}
	$pattern = $wpdb->esc_like( 'gj_push_publication_' ) . '%' . $wpdb->esc_like( '_job' );
	$keys = $wpdb->get_col( $wpdb->prepare(
		"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s ORDER BY option_id ASC LIMIT %d",
		$pattern,
		max( 1, min( 100, (int) $limit ) )
	) );
	if ( ! is_array( $keys ) ) {
		return 0;
	}
	update_option( 'gj_push_worker_heartbeat', time(), false );
	$processed = 0;
	foreach ( $keys as $key ) {
		if ( ! preg_match( '/^gj_push_publication_([0-9]+)_(en|ne)_job$/D', $key, $match ) ) {
			continue;
		}
		$job = get_option( $key );
		// Retire the obsolete WordPress-only jobs. Preserve delivery states
		// and locking information, and never turn them into Facebook jobs.
		if ( is_array( $job ) && 'facebook' !== ( $job['source'] ?? '' ) ) {
			$lock = gj_push_audience_key( (int) $match[1], $match[2] ) . '_lock';
			if ( add_option( $lock, '1', '', false ) ) {
				try {
					wp_cache_delete( $key, 'options' );
					$current = get_option( $key );
					if ( is_array( $current ) && 'facebook' !== ( $current['source'] ?? '' ) ) {
						delete_option( $key );
					}
				} finally {
					delete_option( $lock );
				}
			}
			continue;
		}
		if ( ! is_array( $job ) || ! gj_push_due_job( (int) $match[1], $match[2], (int) ( $job['attempt'] ?? 0 ) ) ) {
			continue;
		}
		gj_push_process_job( (int) $match[1], (int) $job['attempt'], $match[2] );
		++$processed;
	}
	return $processed;
}
