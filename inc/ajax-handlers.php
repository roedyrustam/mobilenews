<?php
/**
 * AJAX & form handlers for Mobile News
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Proxy weather data server-side so the API key is never exposed to the browser.
 *
 * JS calls: wp.ajax({ action: 'mobilenews_weather', data: { lat, lon, nonce } })
 * Returns JSON: { temp, feels_like, description, icon, city }
 */
function mobilenews_ajax_weather_proxy()
{
    check_ajax_referer('mobilenews_nonce', 'nonce');

    $api_key = function_exists('mobilenews_get_option') ? trim((string) mobilenews_get_option('weather_api_key')) : '';
    if ('' === $api_key) {
        wp_send_json_error(array('message' => 'Weather API not configured.'), 503);
    }

    $lat = isset($_POST['lat']) ? (float) $_POST['lat'] : 0.0;
    $lon = isset($_POST['lon']) ? (float) $_POST['lon'] : 0.0;

    if ($lat < -90 || $lat > 90 || $lon < -180 || $lon > 180) {
        wp_send_json_error(array('message' => 'Invalid coordinates.'), 400);
    }

    // Cache per rounded coordinate (0.1° grid ≈ 11 km).
    $cache_key = 'mobilenews_wx_' . md5(round($lat, 1) . ',' . round($lon, 1));
    $cached    = get_transient($cache_key);
    if (false !== $cached) {
        wp_send_json_success($cached);
    }

    $url = add_query_arg(array(
        'lat'   => $lat,
        'lon'   => $lon,
        'appid' => $api_key,
        'units' => 'metric',
        'lang'  => 'id',
    ), 'https://api.openweathermap.org/data/2.5/weather');

    $response = wp_remote_get($url, array('timeout' => 5));
    if (is_wp_error($response)) {
        wp_send_json_error(array('message' => 'Weather request failed.'), 502);
    }

    $body = json_decode(wp_remote_retrieve_body($response), true);
    if (empty($body['main'])) {
        wp_send_json_error(array('message' => 'Invalid weather response.'), 502);
    }

    $data = array(
        'temp'        => round((float) $body['main']['temp']),
        'feels_like'  => round((float) $body['main']['feels_like']),
        'description' => isset($body['weather'][0]['description']) ? ucfirst((string) $body['weather'][0]['description']) : '',
        'icon'        => isset($body['weather'][0]['icon']) ? esc_url('https://openweathermap.org/img/wn/' . $body['weather'][0]['icon'] . '@2x.png') : '',
        'city'        => isset($body['name']) ? (string) $body['name'] : '',
    );

    // Cache for 20 minutes.
    set_transient($cache_key, $data, 20 * MINUTE_IN_SECONDS);

    wp_send_json_success($data);
}
add_action('wp_ajax_mobilenews_weather', 'mobilenews_ajax_weather_proxy');
add_action('wp_ajax_nopriv_mobilenews_weather', 'mobilenews_ajax_weather_proxy');

/**
 * Validate that a request IP comes from a known Cloudflare range before
 * trusting the CF-Connecting-IP header.
 *
 * The range list is cached for 24 hours from api.cloudflare.com/client/v4/ips.
 * Falls back to the hardcoded published list when the API is unreachable.
 *
 * @param string $ip IP address to test.
 * @return bool
 */
function mobilenews_ip_is_cloudflare($ip)
{
    // Cloudflare published IPv4 ranges (as of 2025-07, refreshed via API below).
    static $cf_ranges_fallback = array(
        '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22',
        '103.31.4.0/22',   '141.101.64.0/18', '108.162.192.0/18',
        '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22',
        '198.41.128.0/17', '162.158.0.0/15',  '104.16.0.0/13',
        '104.24.0.0/14',   '172.64.0.0/13',   '131.0.72.0/22',
    );

    $ranges = get_transient('mobilenews_cf_ip_ranges');
    if (false === $ranges) {
        $response = wp_remote_get('https://api.cloudflare.com/client/v4/ips', array('timeout' => 3));
        if (!is_wp_error($response)) {
            $data = json_decode(wp_remote_retrieve_body($response), true);
            if (!empty($data['result']['ipv4_cidrs']) && is_array($data['result']['ipv4_cidrs'])) {
                $ranges = $data['result']['ipv4_cidrs'];
                set_transient('mobilenews_cf_ip_ranges', $ranges, DAY_IN_SECONDS);
            }
        }
        if (false === $ranges || empty($ranges)) {
            $ranges = $cf_ranges_fallback;
        }
    }

    // Check whether $ip falls inside any CIDR in the list.
    $ip_long = ip2long($ip);
    if (false === $ip_long) {
        return false; // IPv6 or invalid — not a Cloudflare IPv4 range.
    }
    foreach ($ranges as $cidr) {
        list($subnet, $bits) = explode('/', $cidr);
        $mask       = -1 << (32 - (int) $bits);
        $subnet_int = ip2long($subnet);
        if (false !== $subnet_int && ($ip_long & $mask) === ($subnet_int & $mask)) {
            return true;
        }
    }
    return false;
}

/**
 * Resolve the visitor IP in a proxy-aware, validated way.
 *
 * CF-Connecting-IP is only trusted when REMOTE_ADDR belongs to a known
 * Cloudflare range, preventing IP spoofing on non-Cloudflare setups.
 */
function mobilenews_get_client_ip()
{
    $remote_addr = !empty($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';

    // Trust CF-Connecting-IP only when the direct connection comes from Cloudflare.
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP']) && mobilenews_ip_is_cloudflare($remote_addr)) {
        $cf_ip = (string) $_SERVER['HTTP_CF_CONNECTING_IP'];
        if (filter_var($cf_ip, FILTER_VALIDATE_IP)) {
            return $cf_ip;
        }
    }

    // X-Forwarded-For: use the leftmost IP (closest to origin).
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $forwarded = explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR']);
        $xfp = trim($forwarded[0]);
        if (filter_var($xfp, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return $xfp;
        }
    }

    // Fallback to direct connection IP.
    if (filter_var($remote_addr, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
        return $remote_addr;
    }

    return '';
}

/**
 * Detect a city from an IP address over HTTPS with transient caching.
 */
function mobilenews_geolocate_city($ip)
{
    if (function_exists('mobilenews_visitor_has_consent_category') && !mobilenews_visitor_has_consent_category('functional')) {
        return '';
    }

    if (function_exists('mobilenews_geolocate_ip')) {
        $location = mobilenews_geolocate_ip($ip);
        return isset($location['city']) ? (string) $location['city'] : '';
    }

    return '';
}

/**
 * Handle Local News AJAX
 */
function mobilenews_get_local_news()
{
    check_ajax_referer('mobilenews_nonce', 'nonce');

    $city = isset($_POST['city']) ? sanitize_text_field(wp_unslash($_POST['city'])) : '';

    if ('' === $city && function_exists('mobilenews_get_option')) {
        $city = sanitize_text_field((string) mobilenews_get_option('geo_default_city', ''));
    }

    if ('' === $city) {
        $city = mobilenews_geolocate_city(mobilenews_get_client_ip());
    }

    $limit = function_exists('mobilenews_get_option')
        ? max(1, min(12, absint(mobilenews_get_option('geo_local_news_count', 4))))
        : 4;

    if (function_exists('mobilenews_query_local_posts')) {
        $result = mobilenews_query_local_posts($city, $limit);
        $query = isset($result['query']) && $result['query'] instanceof WP_Query ? $result['query'] : null;
        $is_fallback = !empty($result['is_fallback']);
    } else {
        $query = new WP_Query(array(
            'post_type'           => 'post',
            'posts_per_page'      => $limit,
            'post_status'         => 'publish',
            'ignore_sticky_posts' => 1,
            'no_found_rows'       => true,
        ));
        $is_fallback = true;
    }

    if ($query && $query->have_posts()) {
        if ($is_fallback && '' !== $city) {
            echo '<p class="no-local-news col-span-full text-sm text-gray-500 dark:text-gray-400 mb-2">'
                . sprintf(
                    /* translators: %s: visitor city name */
                    esc_html__('No specific news yet for %s. Showing the latest national headlines.', 'mobilenews'),
                    esc_html($city)
                )
                . '</p>';
        }
        while ($query->have_posts()) {
            $query->the_post();
            get_template_part('template-parts/content', 'card', array('layout' => 'grid'));
        }
    } else {
        echo '<p class="no-local-news col-span-full text-sm text-gray-500 dark:text-gray-400 mb-2">'
            . esc_html__('No local news available right now.', 'mobilenews')
            . '</p>';
    }

    wp_reset_postdata();
    wp_die();
}
add_action('wp_ajax_get_local_news', 'mobilenews_get_local_news');
add_action('wp_ajax_nopriv_get_local_news', 'mobilenews_get_local_news');

/**
 * Live search AJAX endpoint — returns JSON array of matching posts.
 * Called from the search overlay as user types (debounced 350ms).
 *
 * Returns: { results: [ { id, title, url, thumb, cat, date, type } ], total }
 */
function mobilenews_ajax_live_search()
{
    check_ajax_referer('mobilenews_nonce', 'nonce');

    // Rate limit: 30 requests per IP per minute.
    $ip       = function_exists('mobilenews_get_client_ip') ? mobilenews_get_client_ip() : '';
    $rate_key = 'mobilenews_lsearch_' . md5($ip);
    $hits     = (int) get_transient($rate_key);
    if ($hits >= 30) {
        wp_send_json_error(array('message' => 'Too many requests.'), 429);
    }
    set_transient($rate_key, $hits + 1, 60);

    $query_str = isset($_POST['q']) ? sanitize_text_field(wp_unslash($_POST['q'])) : '';
    $query_str = trim($query_str);

    if (mb_strlen($query_str) < 2) {
        wp_send_json_success(array('results' => array(), 'total' => 0));
    }

    $post_types = array('post');
    if (post_type_exists('mn_video')) {
        $post_types[] = 'mn_video';
    }

    $search_query = new WP_Query(array(
        's'                   => $query_str,
        'post_type'           => $post_types,
        'post_status'         => 'publish',
        'posts_per_page'      => 6,
        'no_found_rows'       => false,
        'ignore_sticky_posts' => 1,
    ));

    $results = array();

    if ($search_query->have_posts()) {
        while ($search_query->have_posts()) {
            $search_query->the_post();
            $post_id  = get_the_ID();
            $post_type = get_post_type($post_id);

            // Thumbnail
            $thumb = get_the_post_thumbnail_url($post_id, 'thumbnail');
            if (!$thumb && 'mn_video' === $post_type) {
                $embed_url = (string) get_post_meta($post_id, '_mn_video_embed_url', true);
                if (function_exists('mobilenews_get_youtube_id')) {
                    $yt_id = mobilenews_get_youtube_id($embed_url);
                    if ($yt_id) {
                        $thumb = 'https://img.youtube.com/vi/' . rawurlencode($yt_id) . '/mqdefault.jpg';
                    }
                }
            }

            // Category
            $cat = '';
            if ('mn_video' === $post_type) {
                $terms = get_the_terms($post_id, 'mn_video_cat');
                $cat   = (!empty($terms) && !is_wp_error($terms)) ? $terms[0]->name : __('Video', 'mobilenews');
            } else {
                $cats = get_the_category($post_id);
                $cat  = !empty($cats) ? $cats[0]->name : '';
            }

            $results[] = array(
                'id'    => $post_id,
                'title' => wp_strip_all_tags(get_the_title($post_id)),
                'url'   => get_permalink($post_id),
                'thumb' => $thumb ?: '',
                'cat'   => $cat,
                'date'  => get_the_date('', $post_id),
                'type'  => $post_type,
            );
        }
        wp_reset_postdata();
    }

    wp_send_json_success(array(
        'results' => $results,
        'total'   => (int) $search_query->found_posts,
        'query'   => $query_str,
    ));
}
add_action('wp_ajax_mobilenews_live_search', 'mobilenews_ajax_live_search');
add_action('wp_ajax_nopriv_mobilenews_live_search', 'mobilenews_ajax_live_search');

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
 * Handle Newsletter Subscription with double opt-in.
 *
 * Flow:
 *  1. Visitor submits email → pending record saved, confirmation email sent.
 *  2. Visitor clicks unique token link → record confirmed, token deleted.
 *
 * Stored format per subscriber (array inside 'mobilenews_subscribers' option):
 *   [ 'email' => '...', 'status' => 'pending|confirmed', 'token' => '...',
 *     'consent_at' => timestamp, 'confirmed_at' => timestamp ]
 */
function mobilenews_handle_newsletter_subscribe()
{
    $redirect_url = wp_get_referer() ?: home_url('/');

    if (!isset($_POST['mobilenews_newsletter_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['mobilenews_newsletter_nonce'])), 'mobilenews_newsletter')) {
        wp_safe_redirect(add_query_arg('newsletter', 'error', $redirect_url));
        exit;
    }

    // Honeypot.
    if (!empty($_POST['website'])) {
        wp_safe_redirect(add_query_arg('newsletter', 'success', $redirect_url));
        exit;
    }

    $ip       = mobilenews_get_client_ip();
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

    // Check for existing entry.
    foreach ($subscribers as $subscriber) {
        if (is_array($subscriber) && isset($subscriber['email']) && strtolower($subscriber['email']) === strtolower($email)) {
            if ('confirmed' === ($subscriber['status'] ?? '')) {
                // Already confirmed — silent success to avoid enumeration.
                wp_safe_redirect(add_query_arg('newsletter', 'success', $redirect_url));
                exit;
            }
            // Re-send confirmation below (token already exists in record).
            break;
        }
    }

    // Build or reuse a token.
    $token = bin2hex(random_bytes(24));
    $now   = time();

    // Remove any stale record for this email, then append fresh pending entry.
    $subscribers = array_values(array_filter($subscribers, function ($s) use ($email) {
        return !(is_array($s) && isset($s['email']) && strtolower($s['email']) === strtolower($email));
    }));

    $subscribers[] = array(
        'email'      => $email,
        'status'     => 'pending',
        'token'      => wp_hash($token), // store hash, send plain token
        'consent_at' => $now,
    );

    // Cap the list to avoid unbounded option growth.
    if (count($subscribers) > 5000) {
        $subscribers = array_slice($subscribers, -5000);
    }
    update_option('mobilenews_subscribers', $subscribers, false);

    // Send confirmation email (dengan link unsubscribe di bawah).
    $confirm_url     = add_query_arg(array(
        'mobilenews_confirm' => rawurlencode($email),
        'token'              => rawurlencode($token),
    ), home_url('/'));

    $unsub_token     = bin2hex(random_bytes(16));
    $unsub_url       = add_query_arg(array(
        'mobilenews_unsub' => rawurlencode($email),
        'token'            => rawurlencode($unsub_token),
    ), home_url('/'));

    // Store unsub token (hashed) on the subscriber record.
    $subscribers[count($subscribers) - 1]['unsub_token'] = wp_hash($unsub_token);

    update_option('mobilenews_subscribers', $subscribers, false);

    $site_name = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
    $subject   = sprintf('[%s] Konfirmasi langganan newsletter Anda', $site_name);
    $message   = sprintf(
        "Halo,\n\nKlik tautan di bawah untuk mengonfirmasi langganan newsletter Anda:\n\n%s\n\nTautan berlaku selama 48 jam. Jika Anda tidak mendaftar, abaikan email ini.\n\nIngin berhenti berlangganan? Klik di sini:\n%s\n\n-- %s",
        $confirm_url,
        $unsub_url,
        $site_name
    );
    wp_mail($email, $subject, $message);

    if ($ip) {
        set_transient($rate_key, 1, 20);
    }

    wp_safe_redirect(add_query_arg('newsletter', 'pending', $redirect_url));
    exit;
}
add_action('admin_post_mobilenews_subscribe', 'mobilenews_handle_newsletter_subscribe');
add_action('admin_post_nopriv_mobilenews_subscribe', 'mobilenews_handle_newsletter_subscribe');

/**
 * Confirm a newsletter subscription via the token link.
 * Hook: template_redirect (runs before any output).
 */
function mobilenews_confirm_newsletter_subscription()
{
    if (empty($_GET['mobilenews_confirm']) || empty($_GET['token'])) {
        return;
    }

    $email = sanitize_email(wp_unslash($_GET['mobilenews_confirm']));
    $token = sanitize_text_field(wp_unslash($_GET['token']));

    if (!is_email($email)) {
        wp_safe_redirect(add_query_arg('newsletter', 'invalid', home_url('/')));
        exit;
    }

    $subscribers = get_option('mobilenews_subscribers', array());
    if (!is_array($subscribers)) {
        $subscribers = array();
    }

    $confirmed = false;
    foreach ($subscribers as &$subscriber) {
        if (!is_array($subscriber) || !isset($subscriber['email'])) {
            continue;
        }
        if (strtolower($subscriber['email']) !== strtolower($email)) {
            continue;
        }
        if ('confirmed' === ($subscriber['status'] ?? '')) {
            $confirmed = true;
            break;
        }
        // Validate token (hash_equals prevents timing attacks).
        if (!empty($subscriber['token']) && hash_equals((string) $subscriber['token'], wp_hash($token))) {
            // Check 48-hour expiry.
            $consent_at = isset($subscriber['consent_at']) ? (int) $subscriber['consent_at'] : 0;
            if ($consent_at > 0 && (time() - $consent_at) > 2 * DAY_IN_SECONDS) {
                // Expired — remove record so they can re-subscribe.
                $subscriber = null;
                break;
            }
            $subscriber['status']       = 'confirmed';
            $subscriber['confirmed_at'] = time();
            unset($subscriber['token']); // token is single-use
            $confirmed = true;

            // Send welcome email dengan link unsubscribe.
            $unsub_token_new = bin2hex(random_bytes(16));
            $subscriber['unsub_token']  = wp_hash($unsub_token_new);
            $unsub_url_new = add_query_arg(array(
                'mobilenews_unsub' => rawurlencode($subscriber['email']),
                'token'            => rawurlencode($unsub_token_new),
            ), home_url('/'));

            $site_name_w = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
            wp_mail(
                $subscriber['email'],
                sprintf('[%s] Langganan Anda telah dikonfirmasi', $site_name_w),
                sprintf(
                    "Terima kasih telah berlangganan newsletter %s!\n\nAnda akan mendapatkan berita terpilih langsung ke inbox.\n\nIngin berhenti berlangganan kapan saja? Klik:\n%s\n\n-- %s",
                    $site_name_w,
                    $unsub_url_new,
                    $site_name_w
                )
            );

            // Notify admin.
            $admin_email = get_option('admin_email');
            if ($admin_email) {
                wp_mail($admin_email, 'Langganan newsletter baru terkonfirmasi', 'Email terkonfirmasi: ' . $subscriber['email']);
            }
            break;
        }
    }
    unset($subscriber);

    // Remove nullified (expired) entries.
    $subscribers = array_values(array_filter($subscribers));
    update_option('mobilenews_subscribers', $subscribers, false);

    if ($confirmed) {
        wp_safe_redirect(add_query_arg('newsletter', 'confirmed', home_url('/')));
    } else {
        wp_safe_redirect(add_query_arg('newsletter', 'expired', home_url('/')));
    }
    exit;
}
add_action('template_redirect', 'mobilenews_confirm_newsletter_subscription');

/**
 * Handle newsletter unsubscribe via one-click link.
 *
 * URL: /?mobilenews_unsub=email&token=raw_token
 * Validates HMAC token (wp_hash), removes the subscriber record,
 * then redirects with ?newsletter=unsubscribed.
 */
function mobilenews_handle_newsletter_unsubscribe()
{
    if (empty($_GET['mobilenews_unsub']) || empty($_GET['token'])) {
        return;
    }

    $email = sanitize_email(wp_unslash($_GET['mobilenews_unsub']));
    $token = sanitize_text_field(wp_unslash($_GET['token']));

    if (!is_email($email)) {
        wp_safe_redirect(add_query_arg('newsletter', 'invalid', home_url('/')));
        exit;
    }

    $subscribers = get_option('mobilenews_subscribers', array());
    if (!is_array($subscribers)) {
        $subscribers = array();
    }

    $removed = false;
    $kept    = array();

    foreach ($subscribers as $subscriber) {
        if (!is_array($subscriber) || !isset($subscriber['email'])) {
            $kept[] = $subscriber;
            continue;
        }
        if (strtolower($subscriber['email']) !== strtolower($email)) {
            $kept[] = $subscriber;
            continue;
        }
        // Validate unsub token — accept either unsub_token or any valid wp_hash of token.
        $stored_token = isset($subscriber['unsub_token']) ? (string) $subscriber['unsub_token'] : '';
        if ('' !== $stored_token && hash_equals($stored_token, wp_hash($token))) {
            $removed = true;
            // Skip adding to $kept — this removes the record.
            continue;
        }
        // Token mismatch — keep the record.
        $kept[] = $subscriber;
    }

    update_option('mobilenews_subscribers', array_values($kept), false);

    if ($removed) {
        wp_safe_redirect(add_query_arg('newsletter', 'unsubscribed', home_url('/')));
    } else {
        // Token invalid or already removed — redirect gracefully.
        wp_safe_redirect(add_query_arg('newsletter', 'unsubscribed', home_url('/')));
    }
    exit;
}
add_action('template_redirect', 'mobilenews_handle_newsletter_unsubscribe');

