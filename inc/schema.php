<?php
/**
 * Mobile News Schema.org Implementation
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Output Schema.org JSON-LD in wp_head (single source of truth).
 */
function mobilenews_output_schema()
{
    if (function_exists('mobilenews_seo_plugin_active') && mobilenews_seo_plugin_active()) {
        return;
    }

    if (is_singular('post')) {
        mobilenews_single_post_schema();
    }
    mobilenews_website_schema();
}
add_action('wp_head', 'mobilenews_output_schema');

/**
 * Resolve the publisher logo URL from theme options, custom logo or site icon.
 */
function mobilenews_get_publisher_logo_url()
{
    if (function_exists('mobilenews_get_option')) {
        $option_logo = mobilenews_get_option('default_og_image');
        if (!empty($option_logo)) {
            return $option_logo;
        }
    }

    $custom_logo_id = get_theme_mod('custom_logo');
    if ($custom_logo_id) {
        $custom_logo = wp_get_attachment_image_src($custom_logo_id, 'full');
        if ($custom_logo) {
            return $custom_logo[0];
        }
    }

    if (has_site_icon()) {
        return get_site_icon_url(512);
    }

    return '';
}

/**
 * Print a JSON-LD block safely.
 */
function mobilenews_print_json_ld($schema)
{
    echo '<script type="application/ld+json">' . wp_json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>' . "\n";
}

/**
 * NewsArticle Schema for Single Posts
 */
function mobilenews_single_post_schema()
{
    $post_id = get_queried_object_id();
    if (!$post_id) {
        return;
    }

    $image = get_the_post_thumbnail_url($post_id, 'full');
    $schema = array(
        '@context' => 'https://schema.org',
        '@type' => 'NewsArticle',
        'headline' => wp_strip_all_tags(get_the_title($post_id)),
        'datePublished' => get_the_date('c', $post_id),
        'dateModified' => get_the_modified_date('c', $post_id),
        'author' => array(
            array(
                '@type' => 'Person',
                'name' => get_the_author_meta('display_name', (int) get_post_field('post_author', $post_id)),
                'url' => get_author_posts_url((int) get_post_field('post_author', $post_id)),
            ),
        ),
        'publisher' => array(
            '@type' => 'Organization',
            'name' => get_bloginfo('name'),
        ),
        'description' => wp_strip_all_tags(get_the_excerpt($post_id)),
        'mainEntityOfPage' => array(
            '@type' => 'WebPage',
            '@id' => get_permalink($post_id),
        ),
    );

    if (!empty($image)) {
        $schema['image'] = array($image);
    }

    $logo_url = mobilenews_get_publisher_logo_url();
    if (!empty($logo_url)) {
        $schema['publisher']['logo'] = array(
            '@type' => 'ImageObject',
            'url' => $logo_url,
        );
    }

    mobilenews_print_json_ld($schema);
}

/**
 * WebSite and Organization Schema
 */
function mobilenews_website_schema()
{
    $website_schema = array(
        '@context' => 'https://schema.org',
        '@type' => 'WebSite',
        'name' => get_bloginfo('name'),
        'url' => home_url('/'),
        'potentialAction' => array(
            '@type' => 'SearchAction',
            'target' => home_url('/?s={search_term_string}'),
            'query-input' => 'required name=search_term_string',
        ),
    );

    mobilenews_print_json_ld($website_schema);

    if (is_singular('post') || is_category() || is_tag() || is_tax()) {
        mobilenews_breadcrumb_schema();
    }
}

/**
 * BreadcrumbList Schema
 */
function mobilenews_breadcrumb_schema()
{
    $items = array();
    $position = 1;

    // Home
    $items[] = array(
        '@type' => 'ListItem',
        'position' => $position++,
        'name' => 'Beranda',
        'item' => home_url('/'),
    );

    if (is_category() || is_tag() || is_tax()) {
        $term = get_queried_object();
        if ($term) {
            $term_link = get_term_link($term);
            if (!is_wp_error($term_link)) {
                $items[] = array(
                    '@type' => 'ListItem',
                    'position' => $position++,
                    'name' => wp_strip_all_tags($term->name),
                    'item' => $term_link,
                );
            }
        }
    } elseif (is_singular('post')) {
        $categories = get_the_category(get_queried_object_id());
        if (!empty($categories)) {
            $cat = $categories[0];
            $items[] = array(
                '@type' => 'ListItem',
                'position' => $position++,
                'name' => wp_strip_all_tags($cat->name),
                'item' => get_category_link($cat->term_id),
            );
        }
        $items[] = array(
            '@type' => 'ListItem',
            'position' => $position++,
            'name' => wp_strip_all_tags(get_the_title()),
            'item' => get_permalink(),
        );
    }

    mobilenews_print_json_ld(array(
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => $items,
    ));
}
