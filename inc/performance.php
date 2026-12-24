<?php
/**
 * Performance Optimizations
 * Removes unnecessary WordPress bloat.
 */

if (!defined('ABSPATH')) {
    exit;
}

// 1. Disable Emojis (JS/CSS)
if (!function_exists('mobilenews_disable_emojis')) {
    function mobilenews_disable_emojis()
    {
        remove_action('wp_head', 'print_emoji_detection_script', 7);
        remove_action('admin_print_scripts', 'print_emoji_detection_script');
        remove_action('wp_print_styles', 'print_emoji_styles');
        remove_action('admin_print_styles', 'print_emoji_styles');
        remove_filter('the_content_feed', 'wp_staticize_emoji');
        remove_filter('comment_text_rss', 'wp_staticize_emoji');
        remove_filter('wp_mail', 'wp_staticize_emoji_for_email');
        add_filter('tiny_mce_plugins', 'mobilenews_disable_emojis_tinymce');
        add_filter('wp_resource_hints', 'mobilenews_disable_emojis_remove_dns_prefetch', 10, 2);
    }
    add_action('init', 'mobilenews_disable_emojis');
}

if (!function_exists('mobilenews_disable_emojis_tinymce')) {
    function mobilenews_disable_emojis_tinymce($plugins)
    {
        if (is_array($plugins)) {
            return array_diff($plugins, array('wpemoji'));
        } else {
            return array();
        }
    }
}

if (!function_exists('mobilenews_disable_emojis_remove_dns_prefetch')) {
    function mobilenews_disable_emojis_remove_dns_prefetch($urls, $relation_type)
    {
        if ('dns-prefetch' == $relation_type) {
            $emoji_svg_url = 'https://s.w.org/images/core/emoji/2/svg/';
            $urls = array_diff($urls, array($emoji_svg_url));
        }
        return $urls;
    }
}

// 2. Clean up Head
if (!function_exists('mobilenews_cleanup_head')) {
    function mobilenews_cleanup_head()
    {
        // Remove WP Version
        remove_action('wp_head', 'wp_generator');

        // Remove RSD link
        remove_action('wp_head', 'rsd_link');

        // Remove WLW Manifest
        remove_action('wp_head', 'wlwmanifest_link');

        // Remove Shortlink
        remove_action('wp_head', 'wp_shortlink_wp_head');

        // Remove Feed Links (Optional - keeping simplified)
        // remove_action('wp_head', 'feed_links', 2);
        // remove_action('wp_head', 'feed_links_extra', 3);
    }
    add_action('after_setup_theme', 'mobilenews_cleanup_head');
}

// 3. Disable XML-RPC (Security & Performance)
add_filter('xmlrpc_enabled', '__return_false');

// 4. Shared homepage hero query (preload and hero-grid reuse one query).
if (!function_exists('mobilenews_get_homepage_hero_query')) {
    /**
     * Fetch (once per request) the posts used by the homepage Hero Grid.
     *
     * @return WP_Query
     */
    function mobilenews_get_homepage_hero_query()
    {
        static $query = null;
        if (null !== $query) {
            return $query;
        }

        $args = array(
            'posts_per_page' => 5,
            'ignore_sticky_posts' => 1,
            'no_found_rows' => true,
        );
        if (function_exists('mobilenews_get_option')) {
            $hero_cat = mobilenews_get_option('homepage_hero_category');
            if (!empty($hero_cat)) {
                $args['cat'] = absint($hero_cat);
            }
        }

        $query = new WP_Query($args);
        return $query;
    }
}

// 5. Preload the LCP image on single posts and the homepage hero.
if (!function_exists('mobilenews_preload_lcp_image')) {
    function mobilenews_preload_lcp_image()
    {
        $post_id = 0;
        $size = 'large';
        $sizes = '';

        if (is_singular() && has_post_thumbnail()) {
            $post_id = get_queried_object_id();
            $sizes = '(max-width: 1024px) 100vw, 900px';
        } elseif (is_front_page() && function_exists('mobilenews_get_option') && mobilenews_get_option('homepage_hero_enable', true)) {
            $hero_query = mobilenews_get_homepage_hero_query();
            if (!empty($hero_query->posts)) {
                $post_id = (int) $hero_query->posts[0]->ID;
                $sizes = '(max-width: 1024px) 100vw, 760px';
            }
        }

        if (!$post_id || !has_post_thumbnail($post_id)) {
            return;
        }

        $thumb_id = get_post_thumbnail_id($post_id);
        $src = wp_get_attachment_image_src($thumb_id, $size);
        if (!$src) {
            return;
        }

        $srcset = wp_get_attachment_image_srcset($thumb_id, $size);

        echo '<link rel="preload" as="image" href="' . esc_url($src[0]) . '"';
        if ($srcset) {
            echo ' imagesrcset="' . esc_attr($srcset) . '" imagesizes="' . esc_attr($sizes) . '"';
        }
        echo ' fetchpriority="high">' . "\n";
    }
    add_action('wp_head', 'mobilenews_preload_lcp_image', 2);
}

// 4. Remove jQuery Migrate (Optional - only if not needed by plugins)
// function mobilenews_remove_jquery_migrate($scripts) {
//     if (!is_admin() && isset($scripts->registered['jquery'])) {
//         $script = $scripts->registered['jquery'];
//         if ($script->deps) { // Check for dependencies
//             $script->deps = array_diff($script->deps, array('jquery-migrate'));
//         }
//     }
// }
// add_action('wp_default_scripts', 'mobilenews_remove_jquery_migrate');

/**
 * Invalidate the related-posts transient cache whenever a post is saved/updated.
 * Cache keys follow the pattern mobilenews_related_{post_id}_{count}.
 */
if (!function_exists('mobilenews_bust_related_cache')) {
    function mobilenews_bust_related_cache($post_id)
    {
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        // Bust both bottom-section and inline related caches.
        for ($i = 1; $i <= 12; $i++) {
            delete_transient('mobilenews_related_' . $post_id . '_' . $i);
            delete_transient('mobilenews_inline_related_' . $post_id . '_' . $i);
        }
    }
    add_action('save_post', 'mobilenews_bust_related_cache');
}
