<?php
/**
 * Administrator-initiated, English-only publishing to the configured Facebook Page.
 *
 * @package Ghumnajaun
 */
defined( 'ABSPATH' ) || exit;

function gj_facebook_settings() {
	return array(
		'page' => function_exists( 'get_field' ) ? trim( (string) get_field( 'facebook_page_id', 'option' ) ) : '',
		'version' => function_exists( 'get_field' ) ? ( trim( (string) get_field( 'facebook_graph_version', 'option' ) ) ?: 'v24.0' ) : 'v24.0',
		// Never store or render the credential in ACF, source control, REST or HTML.
		'token' => defined( 'GJ_FACEBOOK_PAGE_TOKEN' ) ? trim( (string) GJ_FACEBOOK_PAGE_TOKEN ) : '',
	);
}

function gj_facebook_eligible( $post ) {
	return $post && in_array( $post->post_type, array( 'post', 'destination' ), true )
		&& 'publish' === $post->post_status && empty( $post->post_password )
		&& function_exists( 'pll_get_post_language' ) && 'en' === pll_get_post_language( $post->ID, 'slug' );
}

function gj_facebook_configured( $settings ) {
	return preg_match( '/^[0-9]+$/D', $settings['page'] )
		&& preg_match( '/^v[0-9]+\.[0-9]+$/D', $settings['version'] ) && '' !== $settings['token'];
}

// Deliberately register no publication-status or cron hook. Previously queued
// events are inert even if an old site's automatic-sharing option is still true.
function gj_facebook_publish( $post_id ) {
	$post_id = (int) $post_id;
	$post = get_post( $post_id );
	if ( ! gj_facebook_eligible( $post ) || get_post_meta( $post_id, '_gj_facebook_post_id', true ) ) {
		return;
	}
	$settings = gj_facebook_settings();
	if ( ! gj_facebook_configured( $settings ) ) {
		update_post_meta( $post_id, '_gj_facebook_status', 'not_configured' );
		return;
	}
	$link = get_permalink( $post );
	if ( ! $link ) {
		update_post_meta( $post_id, '_gj_facebook_status', 'not_configured' );
		return;
	}
	// add_option has a unique database key and protects against overlapping admin requests.
	// Keep the claim on success or an uncertain result; retrying blindly could duplicate a post.
	$claim = 'gj_facebook_claim_' . $post_id;
	if ( ! add_option( $claim, 1, '', false ) ) {
		return;
	}
	update_post_meta( $post_id, '_gj_facebook_status', 'sending' );
	$title = wp_strip_all_tags( get_the_title( $post ) );
	$summary = function_exists( 'gj_seo_description' ) ? gj_seo_description( $post_id ) : get_the_excerpt( $post );
	$message = html_entity_decode( $title, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$summary = trim( wp_strip_all_tags( (string) $summary ) );
	if ( $summary && $summary !== $title ) {
		$message .= "\n\n" . html_entity_decode( wp_trim_words( $summary, 55 ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}
	// Facebook builds the link preview from the site's existing Open Graph metadata.
	$response = wp_remote_post( 'https://graph.facebook.com/' . $settings['version'] . '/' . $settings['page'] . '/feed', array(
		'timeout' => 20,
		'redirection' => 0,
		'headers' => array( 'Authorization' => 'Bearer ' . $settings['token'] ),
		'body' => array( 'message' => $message, 'link' => $link ),
	) );
	if ( ! is_wp_error( $response ) ) {
		$code = wp_remote_retrieve_response_code( $response );
		$result = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( $code >= 200 && $code < 300 && ! empty( $result['id'] ) && is_string( $result['id'] ) ) {
			update_post_meta( $post_id, '_gj_facebook_post_id', sanitize_text_field( $result['id'] ) );
			update_post_meta( $post_id, '_gj_facebook_status', 'shared' );
			return;
		}
		// Only an explicit Graph rejection permits a deliberate manual retry.
		if ( $code >= 400 && $code < 500 && ! empty( $result['error']['code'] ) ) {
			update_post_meta( $post_id, '_gj_facebook_status', 'rejected' );
			delete_option( $claim );
			return;
		}
	}
	update_post_meta( $post_id, '_gj_facebook_status', 'uncertain' );
}

add_action( 'add_meta_boxes', function ( $type, $post ) {
	if ( ! current_user_can( 'manage_options' ) || ! gj_facebook_eligible( $post ) ) {
		return;
	}
	add_meta_box( 'gj-facebook-sharing', 'Facebook Page sharing', 'gj_facebook_meta_box', $type, 'side' );
}, 10, 2 );

function gj_facebook_meta_box( $post ) {
	$labels = array(
		'queued' => 'Automatic sharing has been stopped. Ready for manual publishing.',
		'queue_failed' => 'Ready for manual publishing.',
		'not_configured' => 'Facebook Page or credentials missing.',
		'sending' => 'Attempt started. Check Facebook before taking further action.',
		'shared' => 'Published on the Facebook Page.',
		'rejected' => 'Facebook rejected the post. Check credentials and try manually.',
		'uncertain' => 'Result not confirmed. Check Facebook; retrying is blocked to prevent duplicates.',
	);
	$status = get_post_meta( $post->ID, '_gj_facebook_status', true );
	echo '<p>' . esc_html( $labels[$status] ?? 'Not yet published on Facebook.' ) . '</p>';
	$shared_id = get_post_meta( $post->ID, '_gj_facebook_post_id', true );
	if ( $shared_id ) {
		echo '<p>' . esc_html( $shared_id ) . '</p>';
		return;
	}
	if ( ! gj_facebook_configured( gj_facebook_settings() ) ) {
		echo '<p>Configure the Page ID and server-side token first.</p>';
		return;
	}
	if ( get_option( 'gj_facebook_claim_' . $post->ID ) ) {
		return;
	}
	echo '<button type="submit" form="gj-facebook-publish-form" class="button button-primary">Publish on Facebook</button>';
	echo '<p class="description">Review and save your website post first. This button publishes the saved public English version on the Facebook Page. Website publishing and editing never share it automatically.</p>';
}

// Classic editor meta boxes live inside the post edit form. Render the action
// form outside that form so clicking the Facebook button never saves editor data.
add_action( 'admin_footer-post.php', 'gj_facebook_publish_form' );
function gj_facebook_publish_form() {
	global $post;
	if ( ! current_user_can( 'manage_options' ) || ! gj_facebook_eligible( $post ) || ! current_user_can( 'edit_post', $post->ID )
		|| ! gj_facebook_configured( gj_facebook_settings() ) || get_post_meta( $post->ID, '_gj_facebook_post_id', true ) || get_option( 'gj_facebook_claim_' . $post->ID ) ) {
		return;
	}
	echo '<form hidden id="gj-facebook-publish-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	echo '<input type="hidden" name="action" value="gj_facebook_share"><input type="hidden" name="post_id" value="' . esc_attr( $post->ID ) . '">';
	wp_nonce_field( 'gj_facebook_share_' . $post->ID );
	echo '</form>';
}

add_action( 'admin_post_gj_facebook_share', 'gj_facebook_handle_manual' );
function gj_facebook_handle_manual() {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
		wp_die( 'Method not allowed', '', array( 'response' => 405 ) );
	}
	$id = isset( $_POST['post_id'] ) && is_scalar( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
	if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'edit_post', $id ) ) {
		wp_die( 'Forbidden', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'gj_facebook_share_' . $id );
	gj_facebook_publish( $id );
	wp_safe_redirect( get_edit_post_link( $id, 'raw' ) ?: admin_url() );
	exit;
}
