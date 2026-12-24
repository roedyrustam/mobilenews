<?php
/**
 * Main Query Modifiers and Reading Time
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Handle Custom Query Vars for Sorting
 */
function mobilenews_add_query_vars($vars)
{
    $vars[] = 'sort';
    return $vars;
}
add_filter('query_vars', 'mobilenews_add_query_vars');

/**
 * Modify Main Query based on Sort parameter
 */
function mobilenews_pre_get_posts($query)
{
    if (is_admin() || !$query->is_main_query()) {
        return;
    }

    // Archive & search listing size configured in Theme Options.
    if (($query->is_archive() || $query->is_search()) && !$query->is_feed() && function_exists('mobilenews_get_option')) {
        $archive_per_page = absint(mobilenews_get_option('archive_posts_per_page', 0));
        if ($archive_per_page > 0) {
            $query->set('posts_per_page', $archive_per_page);
        }
    }

    if ($query->is_archive() || $query->is_home()) {
        $sort = get_query_var('sort');

        if ('oldest' === $sort) {
            $query->set('order', 'ASC');
            $query->set('orderby', 'date');
        } elseif ('popular' === $sort) {
            // Before any views are recorded, fall back to comment count.
            // Once views exist, mobilenews_popular_sort_clauses() orders by views.
            if (!function_exists('mobilenews_views_enabled') || !mobilenews_views_enabled()) {
                $query->set('orderby', 'comment_count');
            }
        } else {
            // Default to latest
            $query->set('order', 'DESC');
            $query->set('orderby', 'date');
        }
    }
}
add_action('pre_get_posts', 'mobilenews_pre_get_posts');

/**
 * Sort main archive/home queries by real article views for ?sort=popular
 * while keeping posts without views in the result set.
 */
function mobilenews_popular_sort_clauses($clauses, $query)
{
    if (is_admin() || !$query->is_main_query() || !($query->is_archive() || $query->is_home())) {
        return $clauses;
    }

    if ('popular' !== get_query_var('sort')) {
        return $clauses;
    }

    if (!function_exists('mobilenews_views_enabled') || !mobilenews_views_enabled()) {
        return $clauses;
    }

    global $wpdb;
    $clauses['join'] .= " LEFT JOIN {$wpdb->postmeta} AS mn_views ON ({$wpdb->posts}.ID = mn_views.post_id AND mn_views.meta_key = '_mobilenews_views')";
    $clauses['orderby'] = "CAST(COALESCE(mn_views.meta_value, 0) AS SIGNED) DESC, {$wpdb->posts}.post_date DESC";

    return $clauses;
}
add_filter('posts_clauses', 'mobilenews_popular_sort_clauses', 10, 2);

/**
 * Estimated Reading Time
 */
if (!function_exists('mobilenews_estimated_reading_time')) {
    function mobilenews_estimated_reading_time($post_id = 0)
    {
        $post_id  = $post_id ? (int) $post_id : (int) get_the_ID();
        $content  = get_post_field('post_content', $post_id);
        $plain    = wp_strip_all_tags(strip_shortcodes((string) $content));
        $words    = count(preg_split('/\s+/u', trim($plain), -1, PREG_SPLIT_NO_EMPTY));
        $minutes  = (int) ceil($words / 200);

        if ($minutes < 1) {
            return __('&lt; 1 menit baca', 'mobilenews');
        }

        /* translators: %d: reading time in minutes */
        return sprintf(_n('%d menit baca', '%d menit baca', $minutes, 'mobilenews'), $minutes);
    }
}
