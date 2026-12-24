<?php
/**
 * AJAX & form handlers for Mobile News
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Resolve the visitor IP in a proxy-aware, validated way.
 */
function mobilenews_get_client_ip()
{
    $candidates = array();

    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
        $candidates[] = $_SERVER['HTTP_CF_CONNECTING_IP'];
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $forwarded = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        $candidates[] = trim($forwarded[0]);
    }
    if (!empty($_SERVER['REMOTE_ADDR'])) {
        $candidates[] = $_SERVER['REMOTE_ADDR'];
    }

    foreach ($candidates as $ip) {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return $ip;
        }
    }

    return '';
}

/**
 * Detect a city from an IP address over HTTPS with transient caching.
 */
function mobilenews_geolocate_city($ip)
{
    if (empty($ip) || !filter_var($ip, FILTER_VALIDATE_IP)) {
        return '';
    }

    $cache_key = 'mobilenews_geo_' . md5($ip);
    $cached = get_transient($cache_key);
    if (false !== $cached) {
        return (string) $cached;
    }

    $response = wp_remote_get(
        'https://ipwho.is/' . rawurlencode($ip) . '?fields=success,city',
        array('timeout' => 3)
    );

    $city = '';
    if (!is_wp_error($response) && 200 === wp_remote_retrieve_response_code($response)) {
        $data = json_decode(wp_remote_retrieve_body($response), true);
        if (!empty($data['success']) && !empty($data['city'])) {
            $city = sanitize_text_field($data['city']);
        }
    }

    set_transient($cache_key, $city, 12 * HOUR_IN_SECONDS);
    return $city;
}

/**
 * Handle Local News AJAX
 */
function mobilenews_get_local_news()
{
    check_ajax_referer('mobilenews_nonce', 'nonce');

    $city = isset($_POST['city']) ? sanitize_text_field(wp_unslash($_POST['city'])) : '';

    if (empty($city)) {
        $city = mobilenews_geolocate_city(mobilenews_get_client_ip());
    }

    $args = array(
        'post_type' => 'post',
        'posts_per_page' => 4,
        'post_status' => 'publish',
        'ignore_sticky_posts' => 1,
    );

    if (!empty($city)) {
        $args['tax_query'] = array(
            'relation' => 'OR',
            array(
                'taxonomy' => 'post_tag',
                'field' => 'name',
                'terms' => $city,
            ),
            array(
                'taxonomy' => 'category',
                'field' => 'name',
                'terms' => $city,
            ),
        );
    }

    $query = new WP_Query($args);

    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();
            get_template_part('template-parts/content', 'card', array('layout' => 'grid'));
        }
        wp_reset_postdata();
    } else {
        if (!empty($city)) {
            echo '<p class="no-local-news col-span-full text-sm text-gray-500 dark:text-gray-400 mb-2">Belum ada berita spesifik untuk wilayah ' . esc_html($city) . '. Menampilkan berita nasional terkini.</p>';
        }
        $fallback_query = new WP_Query(array(
            'post_type' => 'post',
            'posts_per_page' => 4,
            'ignore_sticky_posts' => 1,
        ));
        if ($fallback_query->have_posts()) {
            while ($fallback_query->have_posts()) {
                $fallback_query->the_post();
                get_template_part('template-parts/content', 'card', array('layout' => 'grid'));
            }
        }
        wp_reset_postdata();
    }

    wp_die();
}
add_action('wp_ajax_get_local_news', 'mobilenews_get_local_news');
add_action('wp_ajax_nopriv_get_local_news', 'mobilenews_get_local_news');

/**
 * Verify a reCaptcha token when keys are configured.
 * Returns true when verification passes or when reCaptcha is disabled.
 */
function mobilenews_verify_recaptcha($token, $ip = '')
{
    $secret = trim((string) mobilenews_get_option('recaptcha_secret_key'));
    if (empty($secret)) {
        return true;
    }

    if (empty($token) || empty($ip)) {
        return false;
    }

    $response = wp_remote_post('https://www.google.com/recaptcha/api/siteverify', array(
        'timeout' => 5,
        'body' => array(
            'secret' => $secret,
            'response' => $token,
            'remoteip' => $ip,
        ),
    ));

    if (is_wp_error($response)) {
        return false;
    }

    $data = json_decode(wp_remote_retrieve_body($response), true);
    return !empty($data['success']);
}

/**
 * Handle Citizen News Submission Form
 */
function mobilenews_handle_citizen_submission()
{
    $redirect_url = wp_get_referer() ?: home_url('/');

    // 1. Verify Nonce
    if (!isset($_POST['citizen_news_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['citizen_news_nonce'])), 'citizen_news_submission')) {
        wp_die('Security check failed', 'Security check failed', array('response' => 403));
    }

    // 2. Honeypot check (bots fill hidden fields)
    if (!empty($_POST['website'])) {
        wp_safe_redirect(add_query_arg('submission', 'error', $redirect_url));
        exit;
    }

    $ip = mobilenews_get_client_ip();

    // 3. Rate limit: max 1 submission every 45 seconds per IP
    $rate_key = 'mobilenews_submit_' . md5($ip);
    if ($ip && get_transient($rate_key)) {
        wp_safe_redirect(add_query_arg('submission', 'ratelimit', $redirect_url));
        exit;
    }

    // 4. Optional reCaptcha (when keys are configured)
    if (function_exists('mobilenews_get_option') && mobilenews_get_option('recaptcha_secret_key')) {
        $captcha = isset($_POST['g-recaptcha-response']) ? sanitize_text_field(wp_unslash($_POST['g-recaptcha-response'])) : '';
        if (!mobilenews_verify_recaptcha($captcha, $ip)) {
            wp_safe_redirect(add_query_arg('submission', 'error', $redirect_url));
            exit;
        }
    }

    // 5. Sanitize Input
    $title = isset($_POST['news_title']) ? sanitize_text_field(wp_unslash($_POST['news_title'])) : '';
    $content = isset($_POST['news_content']) ? sanitize_textarea_field(wp_unslash($_POST['news_content'])) : '';
    $category_id = isset($_POST['news_category']) ? absint($_POST['news_category']) : 0;
    $location = isset($_POST['news_location']) ? sanitize_text_field(wp_unslash($_POST['news_location'])) : '';
    $tags = isset($_POST['news_tags']) ? sanitize_text_field(wp_unslash($_POST['news_tags'])) : '';
    $anonymous = isset($_POST['post_anonymous']);

    $title_len = function_exists('mb_strlen') ? mb_strlen($title) : strlen($title);
    $content_len = function_exists('mb_strlen') ? mb_strlen($content) : strlen($content);
    if ($title_len < 5 || $title_len > 150 || $content_len < 20 || $content_len > 20000) {
        wp_safe_redirect(add_query_arg('submission', 'invalid', $redirect_url));
        exit;
    }

    // Validate category belongs to the taxonomy
    if ($category_id && !term_exists($category_id, 'category')) {
        $category_id = 0;
    }

    // 6. Prepare Post Data
    $post_data = array(
        'post_title' => $title,
        'post_content' => $content,
        'post_status' => 'draft', // Always draft for review
        'post_type' => 'post',
        'post_author' => $anonymous ? 0 : get_current_user_id(),
    );

    $post_id = wp_insert_post(wp_slash($post_data), true);

    if (is_wp_error($post_id) || !$post_id) {
        wp_die('Error creating post.', 'Error', array('response' => 500));
    }

    // 7. Meta & Taxonomies
    update_post_meta($post_id, '_mobilenews_is_citizen_submission', 1);
    if ($anonymous && is_user_logged_in()) {
        update_post_meta($post_id, '_mobilenews_submitter_user_id', get_current_user_id());
    }
    if (!empty($location)) {
        update_post_meta($post_id, '_mobilenews_submission_location', $location);
    }

    if ($category_id) {
        wp_set_post_categories($post_id, array($category_id));
    }

    if (!empty($tags)) {
        wp_set_post_tags($post_id, $tags);
    }

    // 8. Handle File Upload (images only, max 5 MB)
    if (!empty($_FILES['news_image']['name'])) {
        $file = $_FILES['news_image'];
        $max_bytes = 5 * MB_IN_BYTES;
        $allowed_types = array(
            'jpg|jpeg|jpe' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
        );

        $filetype = wp_check_filetype(basename($file['name']));
        $is_valid_type = isset($filetype['ext'], $filetype['type']) && array_search($filetype['type'], $allowed_types, true) !== false;

        if (UPLOAD_ERR_OK === (int) $file['error'] && $is_valid_type && (int) $file['size'] <= $max_bytes) {
            require_once ABSPATH . 'wp-admin/includes/image.php';
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/media.php';

            $attachment_id = media_handle_upload('news_image', $post_id);
            if (!is_wp_error($attachment_id)) {
                set_post_thumbnail($post_id, $attachment_id);
            }
        }
    }

    // 9. Throttle marker
    if ($ip) {
        set_transient($rate_key, 1, 45);
    }

    // 10. Notify the newsroom
    $admin_email = get_option('admin_email');
    if ($admin_email) {
        $edit_link = admin_url('post.php?action=edit&post=' . $post_id);
        wp_mail(
            $admin_email,
            sprintf('[%s] Laporan warga baru: %s', wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES), $title),
            sprintf("Laporan baru menunggu review:\n\n%s\n\nEdit: %s", $title, $edit_link)
        );
    }

    // 11. Redirect back safely
    wp_safe_redirect(add_query_arg('submission', 'success', $redirect_url));
    exit;
}
add_action('admin_post_submit_citizen_news', 'mobilenews_handle_citizen_submission');
add_action('admin_post_nopriv_submit_citizen_news', 'mobilenews_handle_citizen_submission');

/**
 * Handle Newsletter Subscription (stores emails in an option list).
 */
function mobilenews_handle_newsletter_subscribe()
{
    $redirect_url = wp_get_referer() ?: home_url('/');

    if (!isset($_POST['mobilenews_newsletter_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['mobilenews_newsletter_nonce'])), 'mobilenews_newsletter')) {
        wp_safe_redirect(add_query_arg('newsletter', 'error', $redirect_url));
        exit;
    }

    // Honeypot
    if (!empty($_POST['website'])) {
        wp_safe_redirect(add_query_arg('newsletter', 'success', $redirect_url));
        exit;
    }

    $ip = mobilenews_get_client_ip();
    $rate_key = 'mobilenews_newsletter_' . md5($ip);
    if ($ip && get_transient($rate_key)) {
        wp_safe_redirect(add_query_arg('newsletter', 'ratelimit', $redirect_url));
        exit;
    }

    $email = isset($_POST['newsletter_email']) ? sanitize_email(wp_unslash($_POST['newsletter_email'])) : '';
    if (!is_email($email)) {
        wp_safe_redirect(add_query_arg('newsletter', 'invalid', $redirect_url));
        exit;
    }

    $subscribers = get_option('mobilenews_subscribers', array());
    if (!is_array($subscribers)) {
        $subscribers = array();
    }

    if (!in_array($email, $subscribers, true)) {
        $subscribers[] = $email;
        // Cap the local list to avoid unbounded option growth.
        if (count($subscribers) > 5000) {
            $subscribers = array_slice($subscribers, -5000);
        }
        update_option('mobilenews_subscribers', $subscribers, false);

        $admin_email = get_option('admin_email');
        if ($admin_email) {
            wp_mail($admin_email, 'Langganan newsletter baru', 'Email baru mendaftar: ' . $email);
        }
    }

    if ($ip) {
        set_transient($rate_key, 1, 20);
    }

    wp_safe_redirect(add_query_arg('newsletter', 'success', $redirect_url));
    exit;
}
add_action('admin_post_mobilenews_subscribe', 'mobilenews_handle_newsletter_subscribe');
add_action('admin_post_nopriv_mobilenews_subscribe', 'mobilenews_handle_newsletter_subscribe');
