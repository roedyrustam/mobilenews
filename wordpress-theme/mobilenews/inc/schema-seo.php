<?php
/**
 * Basic OpenGraph, meta description, and Schema.org JSON-LD.
 * Automatically skipped when a dedicated SEO plugin is active.
 *
 * @package MobileNews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Output meta tags and structured data in wp_head.
 */
function mobilenews_output_seo_meta() {
	if ( defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'SEOPRESS_VERSION' ) ) {
		return;
	}

	$site_name = get_bloginfo( 'name' );
	$desc      = get_bloginfo( 'description' );
	$url       = home_url( '/' );
	$title     = $site_name;
	$image     = mobilenews_fallback_thumb();
	$og_type   = 'website';

	if ( is_singular() ) {
		$post_id = get_queried_object_id();
		$title   = wp_strip_all_tags( get_the_title( $post_id ) );
		$desc    = wp_trim_words( wp_strip_all_tags( get_the_excerpt( $post_id ) ), 28, '...' );
		$url     = get_permalink( $post_id );
		$image   = mobilenews_post_thumb_url( $post_id, 'large' );
		$og_type = 'article';
	}

	echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
	echo '<meta property="og:type" content="' . esc_attr( $og_type ) . '">' . "\n";
	echo '<meta property="og:site_name" content="' . esc_attr( $site_name ) . '">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
	echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
	echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
	echo '<meta property="og:image" content="' . esc_url( $image ) . '">' . "\n";
	echo '<meta name="twitter:card" content="summary_large_image">' . "\n";

	if ( is_singular( 'post' ) ) {
		$post_id = get_queried_object_id();
		$schema  = array(
			'@context'      => 'https://schema.org',
			'@type'         => 'NewsArticle',
			'headline'      => $title,
			'description'   => $desc,
			'image'         => array( $image ),
			'datePublished' => get_the_date( 'c', $post_id ),
			'dateModified'  => get_the_modified_date( 'c', $post_id ),
			'author'        => array(
				'@type' => 'Person',
				'name'  => get_the_author_meta( 'display_name', (int) get_post_field( 'post_author', $post_id ) ),
			),
			'publisher'     => array(
				'@type' => 'Organization',
				'name'  => $site_name,
			),
		);
		echo '<script type="application/ld+json">' . wp_json_encode( $schema ) . '</script>' . "\n";
	}
}
add_action( 'wp_head', 'mobilenews_output_seo_meta', 5 );
