<?php
/**
 * AJAX Live Search endpoint for Mobile News WordPress theme.
 *
 * @package MobileNews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handle live search AJAX requests for both logged-in and guest visitors.
 */
function mobilenews_ajax_live_search() {
	check_ajax_referer( 'mobilenews_search_nonce', 'nonce' );

	$query = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
	if ( function_exists( 'mb_strlen' ) ? mb_strlen( $query ) < 2 : strlen( $query ) < 2 ) {
		wp_send_json_success( array( 'items' => array(), 'total' => 0 ) );
	}

	$search_query = new WP_Query(
		array(
			'post_type'      => array( 'post', 'mn_video' ),
			'post_status'    => 'publish',
			'posts_per_page' => 6,
			's'              => $query,
			'no_found_rows'  => false,
		)
	);

	$items = array();
	if ( $search_query->have_posts() ) {
		while ( $search_query->have_posts() ) {
			$search_query->the_post();
			$cat = mobilenews_primary_category( get_the_ID() );
			$items[] = array(
				'title'    => wp_strip_all_tags( get_the_title() ),
				'url'      => esc_url_raw( get_permalink() ),
				'date'     => get_the_date(),
				'category' => $cat ? $cat->name : ( 'mn_video' === get_post_type() ? 'Video' : 'Berita' ),
				'thumb'    => esc_url_raw( mobilenews_post_thumb_url( get_the_ID(), 'mobilenews-thumb' ) ),
			);
		}
	}
	$total = (int) $search_query->found_posts;
	wp_reset_postdata();

	wp_send_json_success(
		array(
			'items' => $items,
			'total' => $total,
		)
	);
}
add_action( 'wp_ajax_mobilenews_live_search', 'mobilenews_ajax_live_search' );
add_action( 'wp_ajax_nopriv_mobilenews_live_search', 'mobilenews_ajax_live_search' );
