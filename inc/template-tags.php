<?php
/**
 * Custom template tags for this theme.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Display Breadcrumbs
 */
if (!function_exists('mobilenews_breadcrumbs')) {
    function mobilenews_breadcrumbs() {
        if (is_front_page()) {
            return;
        }

        echo '<nav aria-label="Breadcrumb" class="flex items-center gap-2 mb-6 text-sm overflow-hidden whitespace-nowrap overflow-ellipsis">';
        echo '<a class="text-primary font-medium hover:underline shrink-0" href="' . esc_url(home_url('/')) . '">Beranda</a>';
        echo '<span class="text-gray-400 material-symbols-outlined text-xs shrink-0">chevron_right</span>';

        if (is_single()) {
            $categories = get_the_category();
            if (!empty($categories)) {
                echo '<a class="text-primary font-medium hover:underline shrink-0" href="' . esc_url(get_category_link($categories[0]->term_id)) . '">' . esc_html($categories[0]->name) . '</a>';
                echo '<span class="text-gray-400 material-symbols-outlined text-xs shrink-0">chevron_right</span>';
            }
            echo '<span class="text-gray-500 dark:text-gray-400 truncate">' . esc_html(wp_strip_all_tags(get_the_title())) . '</span>';
        } elseif (is_page()) {
            echo '<span class="text-gray-500 dark:text-gray-400 truncate">' . esc_html(wp_strip_all_tags(get_the_title())) . '</span>';
        } elseif (is_category()) {
            echo '<span class="text-gray-500 dark:text-gray-400 truncate">' . esc_html(single_cat_title('', false)) . '</span>';
        } elseif (is_archive()) {
            echo '<span class="text-gray-500 dark:text-gray-400 truncate">' . esc_html(wp_strip_all_tags(get_the_archive_title())) . '</span>';
        } elseif (is_search()) {
            echo '<span class="text-gray-500 dark:text-gray-400 truncate">Pencarian: ' . esc_html(get_search_query()) . '</span>';
        }

        echo '</nav>';
    }
}

/**
 * Return the primary category term for a post (or null).
 */
if (!function_exists('mobilenews_get_primary_category')) {
    function mobilenews_get_primary_category($post_id = 0)
    {
        $post_id = $post_id ? (int) $post_id : (int) get_the_ID();
        if (!$post_id) {
            return null;
        }
        $categories = get_the_category($post_id);
        return !empty($categories) ? $categories[0] : null;
    }
}

/**
 * Build a semantic <time> element for a post.
 *
 * @param int    $post_id Post ID (0 = current post).
 * @param string $display 'human' (x lalu) or 'date' (formatted date).
 * @param string $class   Optional CSS class.
 * @return string Escaped HTML.
 */
if (!function_exists('mobilenews_get_time_html')) {
    function mobilenews_get_time_html($post_id = 0, $display = 'human', $class = '')
    {
        $post_id = $post_id ? (int) $post_id : (int) get_the_ID();
        if (!$post_id) {
            return '';
        }

        $iso = get_the_date('c', $post_id);
        if ('human' === $display) {
            /* translators: %s: human-readable time difference. */
            $label = sprintf(__('%s lalu', 'mobilenews'), human_time_diff(get_the_time('U', $post_id), current_time('timestamp')));
        } else {
            $label = get_the_date('', $post_id);
        }

        $attr = $class ? ' class="' . esc_attr($class) . '"' : '';
        return '<time datetime="' . esc_attr($iso) . '"' . $attr . '>' . esc_html($label) . '</time>';
    }
}

/**
 * Echo a semantic <time> element for the current post.
 */
if (!function_exists('mobilenews_the_time')) {
    function mobilenews_the_time($display = 'human', $class = '')
    {
        echo mobilenews_get_time_html(0, $display, $class); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in helper.
    }
}

/**
 * Output the newsletter nonce field without an id.
 * Multiple newsletter forms can appear on one page, so a fixed id would
 * produce duplicate HTML ids; the handler only reads the field by name.
 */
if (!function_exists('mobilenews_newsletter_nonce_field')) {
    function mobilenews_newsletter_nonce_field()
    {
        echo '<input type="hidden" name="mobilenews_newsletter_nonce" value="' . esc_attr(wp_create_nonce('mobilenews_newsletter')) . '">';
    }
}

/**
 * Whether social share buttons should be displayed on singular views.
 * Uses Theme Options (`single_show_share`) with legacy theme_mod fallback.
 */
if (!function_exists('mobilenews_show_social_share')) {
    function mobilenews_show_social_share()
    {
        $default = get_theme_mod('mobilenews_show_social_share_bottom', true) ? 1 : 0;
        return (bool) mobilenews_get_option('single_show_share', $default);
    }
}

/**
 * Resolved social share variant: compact (icon buttons) or full (labelled box).
 */
if (!function_exists('mobilenews_share_variant')) {
    function mobilenews_share_variant()
    {
        $variant = mobilenews_get_option('single_share_variant', 'compact');
        return in_array($variant, array('compact', 'full'), true) ? $variant : 'compact';
    }
}

/**
 * Resolved social share placement: top, bottom, or both.
 */
if (!function_exists('mobilenews_share_position')) {
    function mobilenews_share_position()
    {
        $position = mobilenews_get_option('single_share_position', 'top');
        return in_array($position, array('top', 'bottom', 'both'), true) ? $position : 'top';
    }
}

/**
 * Whether the view counter is enabled and should be shown in the single meta row.
 */
if (!function_exists('mobilenews_show_post_views')) {
    function mobilenews_show_post_views()
    {
        return (bool) mobilenews_get_option('enable_views', true)
            && (bool) mobilenews_get_option('single_show_views', false);
    }
}

/**
 * Check if YouTube Channel is Live
 * Uses YouTube Data API v3
 */
if (!function_exists('mobilenews_is_youtube_live')) {
    function mobilenews_is_youtube_live() {
        $api_key = mobilenews_get_option('youtube_api_key');
        $channel_id = mobilenews_get_option('youtube_channel_id');

        if (empty($api_key) || empty($channel_id)) {
            return false;
        }

        $transient_key = 'mobilenews_youtube_live_' . md5($channel_id);
        $is_live = get_transient($transient_key);

        if (false === $is_live) {
            $api_url = "https://www.googleapis.com/youtube/v3/search?part=snippet&channelId={$channel_id}&type=video&eventType=live&key={$api_key}";
            $response = wp_remote_get($api_url);

            if (is_wp_error($response)) {
                return false;
            }

            $body = wp_remote_retrieve_body($response);
            $data = json_decode($body, true);

            $is_live = (!empty($data['items'])) ? 'yes' : 'no';
            
            // Cache for 15 minutes to avoid API quota limits
            set_transient($transient_key, $is_live, 15 * MINUTE_IN_SECONDS);
        }

        return ($is_live === 'yes');
    }
}
