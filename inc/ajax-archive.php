<?php
/**
 * AJAX Handler for Archive Filtering
 */

if (!defined('ABSPATH')) {
    exit;
}

function mobilenews_ajax_filter_archive()
{
    // 1. Verify Nonce
    check_ajax_referer('mobilenews_nonce', 'nonce');

    // 2. Get Params
    $cat_id = isset($_POST['category_id']) ? absint($_POST['category_id']) : 0;
    $tag_id = isset($_POST['tag_id']) ? sanitize_text_field(wp_unslash($_POST['tag_id'])) : '';
    $paged = isset($_POST['paged']) ? absint($_POST['paged']) : 1;
    $paged = max(1, min($paged, 500));
    $is_home = isset($_POST['is_home']) && 'true' === sanitize_text_field(wp_unslash($_POST['is_home']));

    // 3. Query Args
    $args = array(
        'post_status' => 'publish',
        'ignore_sticky_posts' => 1,
    );

    if ($is_home) {
        // Mirror the homepage Latest News Stream options (count + offset).
        $per_page = max(1, absint(mobilenews_get_option('homepage_latest_count', 5)));
        $offset = max(0, absint(mobilenews_get_option('homepage_latest_offset', 15)));
        $args['posts_per_page'] = $per_page;
        $args['offset'] = $offset + (($paged - 1) * $per_page);
        $args['paged'] = 1; // When using offset, handle paged manually
    } else {
        // Match the archive listing size from Theme Options.
        $args['posts_per_page'] = max(1, absint(mobilenews_get_option('archive_posts_per_page', 10)));
        $args['paged'] = $paged;
    }

    if ($cat_id > 0) {
        $args['cat'] = $cat_id;
    }

    // Handle Tag Filter
    if (!empty($tag_id) && $tag_id !== 'all') {
        $args['tag_id'] = absint($tag_id);
    }

    $query = new WP_Query($args);

    // 4. Output
    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();
            get_template_part('template-parts/content', 'stream');
        }
    } else {
        if ($paged === 1) {
            echo '<p class="text-center text-gray-500 mt-8">Tidak ada berita ditemukan.</p>';
        }
    }

    wp_reset_postdata();
    wp_die();
}

add_action('wp_ajax_mobilenews_filter_archive', 'mobilenews_ajax_filter_archive');
add_action('wp_ajax_nopriv_mobilenews_filter_archive', 'mobilenews_ajax_filter_archive');
