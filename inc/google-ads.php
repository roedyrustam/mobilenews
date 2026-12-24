<?php
/**
 * Google AdSense support:
 *  - normalizes & validates the publisher ID (ca-pub-XXXXXXXXXXXXXXXX)
 *  - enqueues the AdSense loader script (async, crossorigin) + optional Auto Ads
 *  - renders responsive AdSense units for ad slots
 *  - serves a virtual /ads.txt entry for the configured publisher
 *
 * @package MobileNews
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Normalize an AdSense publisher ID to `ca-pub-` + 16 digits.
 * Accepts "ca-pub-123...", "pub-123...", or raw "123...".
 */
function mobilenews_normalize_adsense_client($value)
{
    $value = strtolower(preg_replace('/\s+/', '', (string) $value));

    if (preg_match('/^ca-pub-(\d{16})$/', $value, $m)) {
        return 'ca-pub-' . $m[1];
    }
    if (preg_match('/^pub-(\d{16})$/', $value, $m)) {
        return 'ca-pub-' . $m[1];
    }
    if (preg_match('/^(\d{16})$/', $value, $m)) {
        return 'ca-pub-' . $m[1];
    }

    return '';
}

/**
 * Get the validated AdSense publisher ID (filterable).
 */
function mobilenews_get_adsense_client()
{
    $raw = function_exists('mobilenews_get_option') ? mobilenews_get_option('google_ads_client_id', '') : '';
    $client = mobilenews_normalize_adsense_client($raw);

    return apply_filters('mobilenews_adsense_client_id', $client);
}

/**
 * Enqueue the AdSense loader script when a publisher ID is configured.
 */
function mobilenews_adsense_enqueue_script()
{
    if (is_admin() || is_feed() || wp_doing_ajax()) {
        return;
    }

    $client = mobilenews_get_adsense_client();
    if (empty($client)) {
        return;
    }

    // Under consent gating, defer the AdSense loader until Marketing consent;
    // Google Consent Mode v2 defaults remain denied until then.
    if (function_exists('mobilenews_consent_enabled') && mobilenews_consent_enabled() && mobilenews_consent_gate_scripts() && !mobilenews_visitor_has_consent_category('marketing')) {
        add_filter('mobilenews_consent_deferred_marketing_scripts', static function ($scripts) use ($client) {
            $tag = '<script async crossorigin="anonymous" src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=' . rawurlencode($client) . '"></script>';
            if (function_exists('mobilenews_get_option') && mobilenews_get_option('google_ads_auto_ads', false)) {
                $tag .= '<script>(adsbygoogle = window.adsbygoogle || []).push({google_ad_client: ' . wp_json_encode($client) . ', enable_page_level_ads: true});</script>';
            }
            return $scripts . "\n" . $tag;
        });
        return;
    }

    wp_enqueue_script(
        'mobilenews-adsense',
        'https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=' . rawurlencode($client),
        array(),
        null,
        false
    );

    if (function_exists('mobilenews_get_option') && mobilenews_get_option('google_ads_auto_ads', false)) {
        wp_add_inline_script(
            'mobilenews-adsense',
            '(adsbygoogle = window.adsbygoogle || []).push({google_ad_client: ' . wp_json_encode($client) . ', enable_page_level_ads: true});'
        );
    }
}
add_action('wp_enqueue_scripts', 'mobilenews_adsense_enqueue_script', 5);

/**
 * Add async + crossorigin attributes to the AdSense loader tag.
 */
function mobilenews_adsense_script_tag($tag, $handle)
{
    if ('mobilenews-adsense' !== $handle) {
        return $tag;
    }

    return preg_replace('/^<script /', '<script async crossorigin="anonymous" ', $tag, 1);
}
add_filter('script_loader_tag', 'mobilenews_adsense_script_tag', 10, 2);

/**
 * Render a responsive AdSense unit for a theme ad slot.
 */
function mobilenews_render_adsense_unit($slot)
{
    $client = mobilenews_get_adsense_client();
    if (empty($client)) {
        return '';
    }

    $slot_id = preg_replace('/\D+/', '', (string) mobilenews_get_option("ads_{$slot}_adsense_slot", ''));
    if ('' === $slot_id) {
        return '';
    }

    $format = (string) mobilenews_get_option("ads_{$slot}_adsense_format", 'auto');
    if (!in_array($format, array('auto', 'horizontal', 'rectangle', 'vertical'), true)) {
        $format = 'auto';
    }

    $responsive = in_array($format, array('auto', 'horizontal'), true) ? 'true' : 'false';
    $style = in_array($format, array('auto', 'horizontal'), true)
        ? 'display:block;width:100%'
        : 'display:inline-block';

    $html = '<div class="mn-slot-adsense mn-slot-' . esc_attr($slot) . ' flex justify-center w-full my-4 overflow-hidden">';
    $html .= '<ins class="adsbygoogle" style="' . esc_attr($style) . '"';
    $html .= ' data-ad-client="' . esc_attr($client) . '"';
    $html .= ' data-ad-slot="' . esc_attr($slot_id) . '"';
    $html .= ' data-ad-format="' . esc_attr($format) . '"';
    $html .= ' data-full-width-responsive="' . esc_attr($responsive) . '"></ins>';
    $html .= '<script>(adsbygoogle = window.adsbygoogle || []).push({});</script>';
    $html .= '</div>';

    return $html;
}

/**
 * Whether any ad slot uses the AdSense type.
 */
function mobilenews_has_adsense_units()
{
    $slots = array('header', 'below_ticker', 'sidebar', 'after_title', 'after_content', 'in_article', 'homepage_mid', 'sticky_footer');
    foreach ($slots as $slot) {
        if ('adsense' === mobilenews_get_option("ads_{$slot}_type", 'code')) {
            return true;
        }
    }
    return false;
}

/* -------------------------------------------------------------------------
 * Virtual /ads.txt
 * ---------------------------------------------------------------------- */

function mobilenews_ads_txt_register_rule()
{
    add_rewrite_rule('^ads\.txt$', 'index.php?mobilenews_ads_txt=1', 'top');
}
add_action('init', 'mobilenews_ads_txt_register_rule');

function mobilenews_ads_txt_query_vars($vars)
{
    $vars[] = 'mobilenews_ads_txt';
    return $vars;
}
add_filter('query_vars', 'mobilenews_ads_txt_query_vars');

/**
 * Serve /ads.txt once for the configured publisher unless a physical file exists.
 */
function mobilenews_ads_txt_maybe_flush()
{
    if (get_option('mobilenews_ads_rewrite_version') !== '1') {
        mobilenews_ads_txt_register_rule();
        flush_rewrite_rules(false);
        update_option('mobilenews_ads_rewrite_version', '1', false);
    }
}
add_action('after_switch_theme', 'mobilenews_ads_txt_maybe_flush');
add_action('admin_init', 'mobilenews_ads_txt_maybe_flush');

function mobilenews_serve_ads_txt()
{
    if (!get_query_var('mobilenews_ads_txt')) {
        return;
    }

    status_header(200);
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: public, max-age=3600');

    $enabled = function_exists('mobilenews_get_option') ? mobilenews_get_option('google_ads_ads_txt', true) : true;
    $client = mobilenews_get_adsense_client();

    if ($enabled && !empty($client)) {
        $publisher = str_replace('ca-', '', $client); // pub-XXXXXXXXXXXXXXXX
        echo 'google.com, ' . esc_html($publisher) . ", DIRECT, f08c47fec0942fa0\n";
    } else {
        echo "# No AdSense publisher configured\n";
    }
    exit;
}
add_action('template_redirect', 'mobilenews_serve_ads_txt', 0);
