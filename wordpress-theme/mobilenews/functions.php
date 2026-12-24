<?php
/**
 * Mobile News WordPress Theme bootstrap.
 *
 * @package MobileNews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MOBILENEWS_VERSION', '2.17.0' );
define( 'MOBILENEWS_DIR', get_template_directory() );
define( 'MOBILENEWS_URI', get_template_directory_uri() );

require_once MOBILENEWS_DIR . '/inc/template-tags.php';
require_once MOBILENEWS_DIR . '/inc/customizer.php';
require_once MOBILENEWS_DIR . '/inc/schema-seo.php';
require_once MOBILENEWS_DIR . '/inc/video-cpt.php';
require_once MOBILENEWS_DIR . '/inc/ajax-search.php';
require_once MOBILENEWS_DIR . '/inc/citizen-submit.php';
require_once MOBILENEWS_DIR . '/inc/ads.php';

/**
 * Configure theme defaults and register support for WordPress features.
 */
function mobilenews_setup() {
	global $content_width;
	if ( ! isset( $content_width ) ) {
		$content_width = 740;
	}
	load_theme_textdomain( 'mobilenews', MOBILENEWS_DIR . '/languages' );

	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support(
		'html5',
		array(
			'search-form',
			'comment-form',
			'comment-list',
			'gallery',
			'caption',
			'style',
			'script',
		)
	);
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 72,
			'width'       => 240,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);

	set_post_thumbnail_size( 1200, 675, true );
	add_image_size( 'mobilenews-card', 640, 400, true );
	add_image_size( 'mobilenews-thumb', 240, 180, true );

	register_nav_menus(
		array(
			'primary' => esc_html__( 'Navigasi Utama', 'mobilenews' ),
			'footer'  => esc_html__( 'Menu Footer', 'mobilenews' ),
		)
	);
}
add_action( 'after_setup_theme', 'mobilenews_setup' );

/**
 * Register widget sidebar area.
 */
function mobilenews_widgets_init() {
	register_sidebar(
		array(
			'name'          => esc_html__( 'Sidebar Utama', 'mobilenews' ),
			'id'            => 'sidebar-1',
			'description'   => esc_html__( 'Widget untuk halaman beranda, artikel, dan arsip.', 'mobilenews' ),
			'before_widget' => '<section id="%1$s" class="mn-widget widget %2$s p-5 rounded-xl bg-white dark:bg-zinc-900 border border-stone-200 dark:border-zinc-800">',
			'after_widget'  => '</section>',
			'before_title'  => '<h3 class="font-heading text-base font-bold text-stone-950 dark:text-white pb-2.5 mb-3 border-b border-stone-900 dark:border-zinc-200">',
			'after_title'   => '</h3>',
		)
	);
}
add_action( 'widgets_init', 'mobilenews_widgets_init' );

/**
 * Enqueue theme stylesheets and scripts.
 */
function mobilenews_enqueue_assets() {
	wp_enqueue_style( 'mobilenews-fonts', MOBILENEWS_URI . '/assets/css/fonts.css', array(), MOBILENEWS_VERSION );
	wp_enqueue_style( 'mobilenews-icons', MOBILENEWS_URI . '/assets/css/icons.css', array(), MOBILENEWS_VERSION );
	wp_enqueue_style( 'mobilenews-tailwind', MOBILENEWS_URI . '/assets/css/tailwind.css', array( 'mobilenews-fonts' ), MOBILENEWS_VERSION );
	wp_enqueue_style( 'mobilenews-style', get_stylesheet_uri(), array( 'mobilenews-tailwind' ), MOBILENEWS_VERSION );

	if ( file_exists( MOBILENEWS_DIR . '/assets/css/main.css' ) ) {
		wp_enqueue_style( 'mobilenews-main', MOBILENEWS_URI . '/assets/css/main.css', array( 'mobilenews-style' ), MOBILENEWS_VERSION );
	}
	if ( file_exists( MOBILENEWS_DIR . '/assets/css/blocks.css' ) ) {
		wp_enqueue_style( 'mobilenews-blocks', MOBILENEWS_URI . '/assets/css/blocks.css', array( 'mobilenews-style' ), MOBILENEWS_VERSION );
	}

	wp_enqueue_style( 'mobilenews-wp', MOBILENEWS_URI . '/assets/css/wp-theme.css', array( 'mobilenews-style' ), MOBILENEWS_VERSION );

	$primary   = mobilenews_get_option( 'primary_color', '#168098' );
	$secondary = mobilenews_get_option( 'secondary_color', '#0f172a' );
	$h_font    = mobilenews_get_option( 'heading_font', 'Lora' );
	$b_font    = mobilenews_get_option( 'body_font', 'Plus Jakarta Sans' );
	$rgb       = mobilenews_hex_to_rgb( $primary );

	$inline_css = sprintf(
		':root{--color-primary:%1$s;--primary-color:%1$s;--color-primary-rgb:%2$s;--color-secondary:%3$s;--font-heading:"%4$s",Georgia,serif;--font-body:"%5$s",system-ui,-apple-system,sans-serif;}',
		esc_attr( $primary ),
		esc_attr( $rgb ),
		esc_attr( $secondary ),
		esc_attr( $h_font ),
		esc_attr( $b_font )
	);
	wp_add_inline_style( 'mobilenews-wp', $inline_css );

	wp_enqueue_script(
		'mobilenews-wp-js',
		MOBILENEWS_URI . '/assets/js/wp-theme.js',
		array(),
		MOBILENEWS_VERSION,
		true
	);

	wp_localize_script(
		'mobilenews-wp-js',
		'mobilenewsWP',
		array(
			'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
			'searchNonce' => wp_create_nonce( 'mobilenews_search_nonce' ),
			'homeUrl'     => home_url( '/' ),
		)
	);

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'mobilenews_enqueue_assets' );

/**
 * Clean excerpt length for news cards.
 *
 * @param int $length Default length.
 * @return int
 */
function mobilenews_excerpt_length( $length ) {
	if ( is_admin() ) {
		return $length;
	}
	return 22;
}
add_filter( 'excerpt_length', 'mobilenews_excerpt_length' );

/**
 * Excerpt ellipsis.
 *
 * @return string
 */
function mobilenews_excerpt_more() {
	return '&hellip;';
}
add_filter( 'excerpt_more', 'mobilenews_excerpt_more' );

/**
 * Add theme body classes.
 *
 * @param array $classes Existing body classes.
 * @return array
 */
function mobilenews_body_classes( $classes ) {
	$classes[] = 'antialiased';
	$classes[] = 'font-body';
	return $classes;
}
add_filter( 'body_class', 'mobilenews_body_classes' );
