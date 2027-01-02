<?php

/**
 * Private inbox for contact form submissions.
 *
 * @package Ghumnajaun
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {
	register_post_type( 'gj_submission', array(
		'labels' => array(
			'name' => 'Contact submissions',
			'singular_name' => 'Contact submission',
			'edit_item' => 'View contact submission',
			'search_items' => 'Search submissions',
			'not_found' => 'No contact submissions found.',
		),
		'public' => false,
		'publicly_queryable' => false,
		'exclude_from_search' => true,
		'show_ui' => true,
		'show_in_rest' => false,
		'rewrite' => false,
		'query_var' => false,
		'menu_icon' => 'dashicons-email-alt',
		'supports' => false,
		'capabilities' => array(
			'edit_post' => 'manage_options',
			'read_post' => 'manage_options',
			'delete_post' => 'manage_options',
			'edit_posts' => 'manage_options',
			'edit_others_posts' => 'manage_options',
			'publish_posts' => 'do_not_allow',
			'read_private_posts' => 'manage_options',
			'delete_posts' => 'manage_options',
			'delete_private_posts' => 'manage_options',
			'delete_published_posts' => 'manage_options',
			'delete_others_posts' => 'manage_options',
			'edit_private_posts' => 'manage_options',
			'edit_published_posts' => 'manage_options',
			'create_posts' => 'do_not_allow',
		),
		'map_meta_cap' => false,
	) );
} );

// These are private records, not translated editorial content.
add_filter( 'pll_get_post_types', function ( $types ) {
	unset( $types['gj_submission'] );

	return $types;
}, 100 );

function gj_save_contact_submission( $name, $email, $subject, $body, $source = array() ) {
	return wp_insert_post( wp_slash( array(
		'post_type' => 'gj_submission',
		'post_status' => 'private',
		'post_title' => $subject . ' — ' . $name,
		'post_content' => $body,
		'meta_input' => array_merge( array(
			'_gj_sender_name' => $name,
			'_gj_sender_email' => $email,
			'_gj_subject' => $subject,
			'_gj_mail_status' => 'pending',
		), $source ),
	) ), true );
}

add_filter( 'manage_gj_submission_posts_columns', function ( $columns ) {
	return array(
		'cb' => $columns['cb'],
		'title' => 'Submission',
		'gj_sender' => 'Sender',
		'gj_topic' => 'Topic',
		'gj_mail' => 'Email notification',
		'gj_review' => 'Destination / review',
		'date' => 'Received',
	);
} );
add_action( 'manage_gj_submission_posts_custom_column', function ( $column, $post_id ) {
	if ( 'gj_sender' === $column ) {
		echo esc_html( get_post_meta( $post_id, '_gj_sender_name', true ) ) . '<br>';
		echo esc_html( get_post_meta( $post_id, '_gj_sender_email', true ) );
	} elseif ( 'gj_topic' === $column ) {
		echo esc_html( gj_contact_submission_topic( $post_id ) );
	} elseif ( 'gj_mail' === $column ) {
		echo esc_html( gj_contact_mail_status( $post_id ) );
	} elseif ( 'gj_review' === $column && get_post_meta( $post_id, '_gj_business_request_destination', true ) ) {
		echo esc_html( get_post_meta( $post_id, '_gj_business_request_title', true ) ) . '<br>';
		echo esc_html( gj_business_request_status( $post_id ) );
	} elseif ( 'gj_review' === $column && get_post_meta( $post_id, '_gj_feedback_destination', true ) ) {
		echo esc_html( get_post_meta( $post_id, '_gj_feedback_title', true ) ) . '<br>';
		echo esc_html( ucfirst( get_post_meta( $post_id, '_gj_feedback_review', true ) ?: 'new' ) );
	}
}, 10, 2 );

function gj_contact_submission_topic( $post_id ) {
	$subject = get_post_meta( $post_id, '_gj_subject', true );
	if ( get_post_meta( $post_id, '_gj_feedback_destination', true ) && function_exists( 'gj_feedback_topics' ) ) {
		$topics = gj_feedback_topics();
		$topic = get_post_meta( $post_id, '_gj_feedback_topic', true );
		return $topics[$topic] ?? $subject;
	}
	return $subject;
}

function gj_contact_mail_status( $post_id ) {
	$labels = array( 'sent' => 'Accepted for delivery', 'failed' => 'Failed — message saved', 'pending' => 'Pending / not confirmed' );

	return $labels[get_post_meta( $post_id, '_gj_mail_status', true )] ?? $labels['pending'];
}

add_filter( 'post_row_actions', function ( $actions, $post ) {
	if ( 'gj_submission' === $post->post_type ) {
		unset( $actions['inline hide-if-no-js'], $actions['view'] );

		if ( isset( $actions['edit'] ) ) {
			$actions['edit'] = '<a href="' . esc_url( get_edit_post_link( $post->ID ) ) . '">View message</a>';
		}
	}

	return $actions;
}, 10, 2 );

add_action( 'add_meta_boxes_gj_submission', function ( $post ) {
	remove_meta_box( 'submitdiv', 'gj_submission', 'side' );
	add_meta_box( 'gj-submission-details', 'Contact submission', function ( $post ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$email = get_post_meta( $post->ID, '_gj_sender_email', true );
		echo '<p><strong>Received:</strong> ' . esc_html( get_the_date( 'F j, Y g:i a', $post ) ) . '</p>';
		echo '<p><strong>Name:</strong> ' . esc_html( get_post_meta( $post->ID, '_gj_sender_name', true ) ) . '</p>';
		echo '<p><strong>Email:</strong> <a href="' . esc_url( 'mailto:' . $email ) . '">' . esc_html( $email ) . '</a></p>';
		echo '<p><strong>Topic:</strong> ' . esc_html( gj_contact_submission_topic( $post->ID ) ) . '</p>';
		if ( get_post_meta( $post->ID, '_gj_feedback_destination', true ) ) {
			$source_url = get_post_meta( $post->ID, '_gj_feedback_url', true );
			echo '<p><strong>Destination:</strong> <a href="' . esc_url( $source_url ) . '">' . esc_html( get_post_meta( $post->ID, '_gj_feedback_title', true ) ) . '</a></p>';
			echo '<p><strong>Language:</strong> ' . esc_html( get_post_meta( $post->ID, '_gj_feedback_language', true ) ) . '</p>';
			echo '<p><strong>Review status:</strong> ' . esc_html( ucfirst( get_post_meta( $post->ID, '_gj_feedback_review', true ) ?: 'new' ) ) . '</p>';
			foreach ( array( 'reviewed', 'resolved' ) as $state ) {
				$url = wp_nonce_url( admin_url( 'admin-post.php?action=gj_feedback_review&id=' . $post->ID . '&state=' . $state ), 'gj_feedback_review_' . $post->ID . '_' . $state );
				echo '<a class="button" href="' . esc_url( $url ) . '">Mark ' . esc_html( $state ) . '</a> ';
			}
		}
		if ( function_exists( 'gj_business_request_admin_details' ) ) { gj_business_request_admin_details( $post->ID ); }
		echo '<p><strong>Email notification:</strong> ' . esc_html( gj_contact_mail_status( $post->ID ) ) . '</p><hr>';
		echo '<div style="white-space:pre-wrap;overflow-wrap:anywhere">' . esc_html( $post->post_content ) . '</div>';
	}, 'gj_submission', 'normal', 'high' );
} );

add_filter( 'bulk_actions-edit-gj_submission', function ( $actions ) {
	unset( $actions['edit'] );

	return $actions;
} );
add_filter( 'post_date_column_status', function ( $status, $post ) {
	return 'gj_submission' === $post->post_type ? 'Received' : $status;
}, 10, 2 );
