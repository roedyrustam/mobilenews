<?php
/**
 * OpenGraph, canonical, theme-color, and Schema.org JSON-LD.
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
	$primary = mobilenews_get_option( 'primary_color', '#168098' );
	echo '<meta name="theme-color" content="' . esc_attr( $primary ) . '">' . "\n";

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
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$term = get_queried_object();
		if ( $term && isset( $term->name ) ) {
			$title = wp_strip_all_tags( $term->name ) . ' — ' . $site_name;
			$link  = get_term_link( $term );
			if ( ! is_wp_error( $link ) ) {
				$url = $link;
			}
		}
	} elseif ( is_post_type_archive( 'mn_video' ) ) {
		$title = __( 'Video Berita', 'mobilenews' ) . ' — ' . $site_name;
		$url   = (string) get_post_type_archive_link( 'mn_video' );
	}

	if ( ! is_404() && ! is_search() ) {
		echo '<link rel="canonical" href="' . esc_url( $url ) . '">' . "\n";
	}
	echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
	echo '<meta property="og:type" content="' . esc_attr( $og_type ) . '">' . "\n";
	echo '<meta property="og:site_name" content="' . esc_attr( $site_name ) . '">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
	echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
	echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
	echo '<meta property="og:image" content="' . esc_url( $image ) . '">' . "\n";
	echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
	echo '<meta name="twitter:title" content="' . esc_attr( $title ) . '">' . "\n";
	echo '<meta name="twitter:description" content="' . esc_attr( $desc ) . '">' . "\n";
	echo '<meta name="twitter:image" content="' . esc_url( $image ) . '">' . "\n";

	$json_flags = JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;

	if ( is_front_page() || is_home() ) {
		$schema = array(
			'@context'        => 'https://schema.org',
			'@type'           => 'WebSite',
			'name'            => $site_name,
			'url'             => home_url( '/' ),
			'potentialAction' => array(
				'@type'       => 'SearchAction',
				'target'      => home_url( '/?s={search_term_string}' ),
				'query-input' => 'required name=search_term_string',
			),
		);
		echo '<script type="application/ld+json">' . wp_json_encode( $schema, $json_flags ) . '</script>' . "\n";
	} elseif ( is_singular( 'post' ) ) {
		$post_id = get_queried_object_id();
		$schema  = array(
			'@context'         => 'https://schema.org',
			'@type'            => 'NewsArticle',
			'headline'         => $title,
			'description'      => $desc,
			'image'            => array( $image ),
			'mainEntityOfPage' => $url,
			'datePublished'    => get_the_date( 'c', $post_id ),
			'dateModified'     => get_the_modified_date( 'c', $post_id ),
			'author'           => array(
				'@type' => 'Person',
				'name'  => get_the_author_meta( 'display_name', (int) get_post_field( 'post_author', $post_id ) ),
			),
			'publisher'        => array(
				'@type' => 'Organization',
				'name'  => $site_name,
			),
		);
		echo '<script type="application/ld+json">' . wp_json_encode( $schema, $json_flags ) . '</script>' . "\n";
	} elseif ( is_singular( 'mn_video' ) ) {
		$post_id   = get_queried_object_id();
		$video_url = esc_url_raw( (string) get_post_meta( $post_id, '_mn_video_url', true ) );
		$schema    = array(
			'@context'     => 'https://schema.org',
			'@type'        => 'VideoObject',
			'name'         => $title,
			'description'  => $desc ? $desc : $title,
			'thumbnailUrl' => array( $image ),
			'uploadDate'   => get_the_date( 'c', $post_id ),
		);
		if ( $video_url ) {
			$schema['contentUrl'] = $video_url;
		}
		echo '<script type="application/ld+json">' . wp_json_encode( $schema, $json_flags ) . '</script>' . "\n";
	}
}
add_action( 'wp_head', 'mobilenews_output_seo_meta', 5 );
