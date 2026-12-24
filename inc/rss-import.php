<?php
/**
 * Mobile News RSS Import Feature
 */

if (!defined('ABSPATH')) {
    exit;
}

// 1. Register Settings
function mobilenews_rss_settings_init()
{
    register_setting('mobilenews_rss', 'mobilenews_rss_options', 'mobilenews_rss_sanitize_options');

    add_settings_section(
        'mobilenews_rss_section_main',
        'RSS Feed Configuration',
        'mobilenews_rss_section_main_cb',
        'mobilenews_rss'
    );

    add_settings_field(
        'rss_feed_urls',
        'Feed URLs (One per line)',
        'mobilenews_rss_field_urls_cb',
        'mobilenews_rss',
        'mobilenews_rss_section_main',
        ['label_for' => 'rss_feed_urls']
    );

    add_settings_field(
        'rss_import_category',
        'Import Category',
        'mobilenews_rss_field_category_cb',
        'mobilenews_rss',
        'mobilenews_rss_section_main',
        ['label_for' => 'rss_import_category']
    );

    add_settings_field(
        'rss_post_status',
        'Default Post Status',
        'mobilenews_rss_field_status_cb',
        'mobilenews_rss',
        'mobilenews_rss_section_main',
        ['label_for' => 'rss_post_status']
    );
}
add_action('admin_init', 'mobilenews_rss_settings_init');

/**
 * Sanitize RSS import options.
 */
function mobilenews_rss_sanitize_options($input)
{
    $output = array();

    if (!is_array($input)) {
        return $output;
    }

    // Feed URLs: one per line, http/https only
    $urls = isset($input['rss_feed_urls']) ? explode("\n", (string) $input['rss_feed_urls']) : array();
    $clean_urls = array();
    foreach ($urls as $url) {
        $url = esc_url_raw(trim($url), array('http', 'https'));
        if (!empty($url)) {
            $clean_urls[] = $url;
        }
    }
    $output['rss_feed_urls'] = implode("\n", array_unique($clean_urls));

    $category = isset($input['rss_import_category']) ? absint($input['rss_import_category']) : 1;
    if ($category && !term_exists($category, 'category')) {
        $category = 1;
    }
    $output['rss_import_category'] = $category;

    $allowed_status = array('draft', 'publish', 'pending');
    $status = isset($input['rss_post_status']) ? sanitize_key($input['rss_post_status']) : 'draft';
    $output['rss_post_status'] = in_array($status, $allowed_status, true) ? $status : 'draft';

    return $output;
}

// 2. Section Callback
function mobilenews_rss_section_main_cb($args)
{
    echo '<p>Configure your external RSS feeds here. The system will automatically fetch news from these sources.</p>';
}

// 3. Field Callbacks
function mobilenews_rss_field_urls_cb($args)
{
    $options = get_option('mobilenews_rss_options');
    $val = isset($options['rss_feed_urls']) ? $options['rss_feed_urls'] : '';
    echo '<textarea name="mobilenews_rss_options[rss_feed_urls]" rows="10" cols="50" class="large-text code" placeholder="https://example.com/feed">' . esc_textarea($val) . '</textarea>';
    echo '<p class="description">Enter one RSS feed URL per line.</p>';
}

function mobilenews_rss_field_category_cb($args)
{
    $options = get_option('mobilenews_rss_options');
    $val = isset($options['rss_import_category']) ? $options['rss_import_category'] : 1;

    wp_dropdown_categories(array(
        'name' => 'mobilenews_rss_options[rss_import_category]',
        'id' => 'rss_import_category',
        'selected' => $val,
        'class' => 'regular-text',
        'show_option_none' => 'Select Category',
        'hide_empty' => 0,
    ));
}

function mobilenews_rss_field_status_cb($args)
{
    $options = get_option('mobilenews_rss_options');
    $val = isset($options['rss_post_status']) ? $options['rss_post_status'] : 'draft';
    ?>
    <select name="mobilenews_rss_options[rss_post_status]">
        <option value="draft" <?php selected($val, 'draft'); ?>>Draft</option>
        <option value="publish" <?php selected($val, 'publish'); ?>>Publish</option>
        <option value="pending" <?php selected($val, 'pending'); ?>>Pending Review</option>
    </select>
    <?php
}

// 4. Add Admin Menu
function mobilenews_rss_options_page()
{
    add_submenu_page(
        'mobilenews_theme_options',
        'RSS Import',
        'RSS Import',
        'manage_options',
        'mobilenews_rss',
        'mobilenews_rss_options_page_html'
    );
}
add_action('admin_menu', 'mobilenews_rss_options_page');

// 5. Render Page
function mobilenews_rss_options_page_html()
{
    if (!current_user_can('manage_options')) {
        return;
    }
    ?>
    <div class="wrap">
        <h1>
            <?php echo esc_html__('RSS Import', 'mobilenews'); ?>
        </h1>
        <form action="options.php" method="post">
            <?php
            settings_fields('mobilenews_rss');
            do_settings_sections('mobilenews_rss');
            submit_button('Save RSS Settings');
            ?>
        </form>

        <hr>

        <h2>Manual Import</h2>
        <p>Run the importer manually to fetch latest news immediately.</p>
        <form method="post" action="">
            <?php wp_nonce_field('mobilenews_rss_manual_import', 'rss_import_nonce'); ?>
            <input type="hidden" name="run_rss_import" value="1">
            <?php submit_button('Run Import Now', 'secondary'); ?>
        </form>
    </div>
    <?php

    // Handle Manual Import
    if (isset($_POST['run_rss_import']) && check_admin_referer('mobilenews_rss_manual_import', 'rss_import_nonce')) {
        mobilenews_run_rss_import();
        echo '<div class="updated"><p>Import process completed.</p></div>';
    }
}

// 6. Import Logic
function mobilenews_run_rss_import()
{
    $options = get_option('mobilenews_rss_options');
    $urls_text = isset($options['rss_feed_urls']) ? $options['rss_feed_urls'] : '';
    $category = isset($options['rss_import_category']) ? absint($options['rss_import_category']) : 1;
    $status = isset($options['rss_post_status']) ? $options['rss_post_status'] : 'draft';

    if (!in_array($status, array('draft', 'publish', 'pending'), true)) {
        $status = 'draft';
    }

    if (empty($urls_text)) {
        return;
    }

    $urls = array_filter(array_map('trim', explode("\n", $urls_text)));
    if (empty($urls)) {
        return;
    }

    include_once ABSPATH . WPINC . '/feed.php';

    foreach ($urls as $url) {
        $url = esc_url_raw($url, array('http', 'https'));
        if (empty($url)) {
            continue;
        }

        $rss = fetch_feed($url);
        if (is_wp_error($rss)) {
            continue;
        }

        $maxitems = $rss->get_item_quantity(5); // Fetch latest 5 items per feed
        $rss_items = $rss->get_items(0, $maxitems);

        if ($maxitems == 0) {
            continue;
        }

        $source_title = sanitize_text_field(wp_strip_all_tags((string) $rss->get_title()));

        foreach ($rss_items as $item) {
            $title = sanitize_text_field(wp_strip_all_tags((string) $item->get_title()));
            $link = esc_url_raw((string) $item->get_permalink(), array('http', 'https'));
            $desc = wp_kses_post((string) $item->get_description());
            $date_raw = $item->get_date('Y-m-d H:i:s');

            if (empty($title) || empty($link)) {
                continue;
            }

            // Check duplicate by link meta
            $existing = new WP_Query(array(
                'meta_key' => '_mobilenews_rss_source_url',
                'meta_value' => $link,
                'post_type' => 'post',
                'post_status' => 'any',
                'posts_per_page' => 1,
                'fields' => 'ids',
                'no_found_rows' => true,
            ));

            if (!empty($existing->posts)) {
                continue;
            }

            $post_data = array(
                'post_title' => $title,
                'post_content' => $desc . '<br><br><a href="' . esc_url($link) . '" target="_blank" rel="nofollow noopener">Read full story at source</a>',
                'post_status' => $status,
                'post_type' => 'post',
                'post_author' => get_current_user_id() ? get_current_user_id() : 1,
                'post_category' => array($category),
            );

            if (!empty($date_raw)) {
                $timestamp = strtotime($date_raw);
                if ($timestamp && $timestamp <= time()) {
                    $post_data['post_date'] = wp_date('Y-m-d H:i:s', $timestamp);
                }
            }

            $post_id = wp_insert_post(wp_slash($post_data), true);

            if (!is_wp_error($post_id) && $post_id) {
                update_post_meta($post_id, '_mobilenews_rss_source_url', $link);
                update_post_meta($post_id, '_mobilenews_rss_source_name', $source_title);
            }
        }
    }
}

// 7. Schedule Cron
function mobilenews_rss_schedule_cron()
{
    if (!wp_next_scheduled('mobilenews_rss_cron_event')) {
        wp_schedule_event(time(), 'hourly', 'mobilenews_rss_cron_event');
    }
}
add_action('init', 'mobilenews_rss_schedule_cron');
add_action('mobilenews_rss_cron_event', 'mobilenews_run_rss_import');

// Clear the cron event when the theme is switched away.
function mobilenews_rss_clear_cron()
{
    $timestamp = wp_next_scheduled('mobilenews_rss_cron_event');
    if ($timestamp) {
        wp_unschedule_event($timestamp, 'mobilenews_rss_cron_event');
    }
}
add_action('switch_theme', 'mobilenews_rss_clear_cron');
