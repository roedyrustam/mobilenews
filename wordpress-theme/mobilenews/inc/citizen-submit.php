<?php
/**
 * Citizen Journalism front-end submission handler (saved safely as pending review).
 *
 * @package MobileNews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handle front-end news submission via admin-post.php.
 */
function mobilenews_handle_citizen_submit() {
	$redirect = wp_get_referer();
	if ( ! $redirect ) {
		$redirect = home_url( '/' );
	}
	$redirect = remove_query_arg( array( 'mn_submit' ), $redirect );

	if ( ! isset( $_POST['mobilenews_submit_nonce'] ) ) {
		wp_safe_redirect( add_query_arg( 'mn_submit', 'invalid', $redirect ) );
		exit;
	}

	$nonce = sanitize_text_field( wp_unslash( $_POST['mobilenews_submit_nonce'] ) );
	if ( ! wp_verify_nonce( $nonce, 'mobilenews_citizen_submit' ) ) {
		wp_safe_redirect( add_query_arg( 'mn_submit', 'invalid', $redirect ) );
		exit;
	}

	// Honeypot check against automated bots.
	$honeypot = isset( $_POST['website_url'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['website_url'] ) ) ) : '';
	if ( '' !== $honeypot ) {
		wp_safe_redirect( add_query_arg( 'mn_submit', 'success', $redirect ) );
		exit;
	}

	// Simple transient-based rate limit per client IP (max 3 submissions per 10 minutes).
	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
	$key = 'mn_sub_rl_' . md5( $ip );
	$hit = (int) get_transient( $key );
	if ( $hit >= 3 ) {
		wp_safe_redirect( add_query_arg( 'mn_submit', 'rate_limit', $redirect ) );
		exit;
	}

	$title    = isset( $_POST['news_title'] ) ? sanitize_text_field( wp_unslash( $_POST['news_title'] ) ) : '';
	$content  = isset( $_POST['news_content'] ) ? sanitize_textarea_field( wp_unslash( $_POST['news_content'] ) ) : '';
	$reporter = isset( $_POST['reporter_name'] ) ? sanitize_text_field( wp_unslash( $_POST['reporter_name'] ) ) : '';
	$email    = isset( $_POST['reporter_email'] ) ? sanitize_email( wp_unslash( $_POST['reporter_email'] ) ) : '';
	$location = isset( $_POST['news_location'] ) ? sanitize_text_field( wp_unslash( $_POST['news_location'] ) ) : '';
	$cat_id   = isset( $_POST['news_category'] ) ? absint( $_POST['news_category'] ) : 0;

	$title_len   = function_exists( 'mb_strlen' ) ? mb_strlen( $title ) : strlen( $title );
	$content_len = function_exists( 'mb_strlen' ) ? mb_strlen( $content ) : strlen( $content );

	if ( $title_len < 6 || $content_len < 40 || empty( $reporter ) || ! is_email( $email ) ) {
		wp_safe_redirect( add_query_arg( 'mn_submit', 'missing', $redirect ) );
		exit;
	}

	$post_content = wpautop( esc_html( $content ) );
	$post_data    = array(
		'post_type'    => 'post',
		'post_status'  => 'pending',
		'post_title'   => $title,
		'post_content' => $post_content,
		'post_excerpt' => wp_trim_words( $content, 24, '...' ),
		'post_category'=> $cat_id > 0 ? array( $cat_id ) : array(),
	);

	$post_id = wp_insert_post( $post_data, true );
	if ( is_wp_error( $post_id ) ) {
		wp_safe_redirect( add_query_arg( 'mn_submit', 'error', $redirect ) );
		exit;
	}

	update_post_meta( $post_id, '_mn_citizen_reporter', $reporter );
	update_post_meta( $post_id, '_mn_citizen_email', $email );
	if ( $location ) {
		update_post_meta( $post_id, '_mn_citizen_location', $location );
	}

	set_transient( $key, $hit + 1, 10 * MINUTE_IN_SECONDS );
	wp_safe_redirect( add_query_arg( 'mn_submit', 'success', $redirect ) );
	exit;
}
add_action( 'admin_post_mobilenews_citizen_submit', 'mobilenews_handle_citizen_submit' );
add_action( 'admin_post_nopriv_mobilenews_citizen_submit', 'mobilenews_handle_citizen_submit' );

/**
 * Show reporter metadata in WP Admin editor for citizen news submissions.
 */
function mobilenews_citizen_meta_box() {
	global $post;
	if ( ! $post || '' === (string) get_post_meta( $post->ID, '_mn_citizen_reporter', true ) ) {
		return;
	}
	add_meta_box(
		'mobilenews_citizen_info',
		esc_html__( 'Info Pengirim Berita Warga', 'mobilenews' ),
		'mobilenews_citizen_meta_box_cb',
		'post',
		'side',
		'high'
	);
}
add_action( 'add_meta_boxes', 'mobilenews_citizen_meta_box' );

/**
 * Render read-only citizen reporter details.
 *
 * @param WP_Post $post Post object.
 */
function mobilenews_citizen_meta_box_cb( $post ) {
	$reporter = (string) get_post_meta( $post->ID, '_mn_citizen_reporter', true );
	$email    = (string) get_post_meta( $post->ID, '_mn_citizen_email', true );
	$location = (string) get_post_meta( $post->ID, '_mn_citizen_location', true );
	echo '<p><strong>' . esc_html__( 'Nama:', 'mobilenews' ) . '</strong><br>' . esc_html( $reporter ) . '</p>';
	echo '<p><strong>' . esc_html__( 'Email:', 'mobilenews' ) . '</strong><br>' . esc_html( $email ) . '</p>';
	if ( $location ) {
		echo '<p><strong>' . esc_html__( 'Lokasi:', 'mobilenews' ) . '</strong><br>' . esc_html( $location ) . '</p>';
	}
}
