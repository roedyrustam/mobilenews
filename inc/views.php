<?php
/**
 * Lightweight server-side article view counter + trending query helper.
 * Views are stored in post meta `_mobilenews_views` (no external service).
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Record a single view per visitor per post (6 hour window).
 */
function mobilenews_track_post_view()
{
    if (function_exists('mobilenews_get_option') && !mobilenews_get_option('enable_views', true)) {
        return;
    }

    if (!is_singular('post') || is_preview() || is_admin() || is_feed()) {
        return;
    }

    // Skip common bots/crawlers and social scrapers.
    $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? strtolower(sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT']))) : '';
    if ('' === $user_agent || preg_match('/bot|crawl|spider|slurp|facebookexternalhit|preview|monitor/i', $user_agent)) {
        return;
    }

    $post_id = get_queried_object_id();
    if (!$post_id) {
        return;
    }

    $ip = function_exists('mobilenews_get_client_ip') ? mobilenews_get_client_ip() : '';
    $throttle_key = 'mobilenews_view_' . $post_id . '_' . md5($ip . '|' . $user_agent);

    if (get_transient($throttle_key)) {
        return;
    }

    set_transient($throttle_key, 1, 6 * HOUR_IN_SECONDS);

    $views = (int) get_post_meta($post_id, '_mobilenews_views', true);
    update_post_meta($post_id, '_mobilenews_views', $views + 1);

    // Remember that view tracking is active so popular archives can switch to views.
    if (!get_option('mobilenews_views_enabled')) {
        update_option('mobilenews_views_enabled', 1, false);
    }
}
add_action('template_redirect', 'mobilenews_track_post_view');

/**
 * Get the view count for a post.
 */
function mobilenews_get_post_views($post_id = 0)
{
    $post_id = $post_id ? (int) $post_id : get_the_ID();
    if (!$post_id) {
        return 0;
    }
    return (int) get_post_meta($post_id, '_mobilenews_views', true);
}

/**
 * Whether any post has recorded views yet.
 */
function mobilenews_views_enabled()
{
    if (function_exists('mobilenews_get_option') && !mobilenews_get_option('enable_views', true)) {
        return false;
    }

    if (get_option('mobilenews_views_enabled', 0)) {
        return true;
    }

    // Backfill the flag if view meta already exists from before the flag was stored.
    $existing = get_posts(array(
        'post_type' => 'post',
        'post_status' => 'publish',
        'meta_key' => '_mobilenews_views',
        'posts_per_page' => 1,
        'fields' => 'ids',
        'no_found_rows' => true,
    ));
    if (!empty($existing)) {
        update_option('mobilenews_views_enabled', 1, false);
        return true;
    }

    return false;
}

/**
 * Trending query: viewed posts ordered by view count (highest first),
 * filled up with the newest posts that do not have views yet.
 * Returns a WP_Query ready for the standard loop.
 */
function mobilenews_trending_query($limit = 5)
{
    $limit = max(1, (int) $limit);

    // When view tracking is disabled, fall back to the newest published posts.
    if (function_exists('mobilenews_get_option') && !mobilenews_get_option('enable_views', true)) {
        return new WP_Query(apply_filters('mobilenews_trending_query_args', array(
            'post_type' => 'post',
            'post_status' => 'publish',
            'posts_per_page' => $limit,
            'ignore_sticky_posts' => 1,
            'no_found_rows' => true,
            'orderby' => 'date',
            'order' => 'DESC',
        )));
    }

    $viewed_args = apply_filters('mobilenews_trending_query_args', array(
        'post_type' => 'post',
        'post_status' => 'publish',
        'posts_per_page' => $limit,
        'ignore_sticky_posts' => 1,
        'no_found_rows' => true,
        'meta_key' => '_mobilenews_views',
        'orderby' => array(
            'meta_value_num' => 'DESC',
            'date' => 'DESC',
        ),
    ));

    $query = new WP_Query($viewed_args);

    if ($query->post_count < $limit) {
        $exclude_ids = wp_list_pluck($query->posts, 'ID');
        $fill_args = array(
            'post_type' => 'post',
            'post_status' => 'publish',
            'posts_per_page' => $limit - $query->post_count,
            'ignore_sticky_posts' => 1,
            'no_found_rows' => true,
            'orderby' => 'date',
            'order' => 'DESC',
        );
        if (!empty($exclude_ids)) {
            $fill_args['post__not_in'] = $exclude_ids;
        }

        $fill = new WP_Query($fill_args);
        if (!empty($fill->posts)) {
            $query->posts = array_merge($query->posts, $fill->posts);
            $query->post_count = count($query->posts);
            $query->found_posts = $query->post_count;
            $query->max_num_pages = 1;
        }
    }

    return $query;
}
