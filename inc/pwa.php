<?php
/**
 * Lightweight PWA support: web app manifest + offline-aware service worker.
 * Endpoints are served through WordPress rewrite rules (no physical files at web root):
 *   /mobilenews-manifest.json
 *   /mobilenews-sw.js
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Register rewrite rules for the manifest and service worker endpoints.
 */
function mobilenews_pwa_register_rules()
{
    add_rewrite_rule('^mobilenews-manifest\.json$', 'index.php?mobilenews_manifest=1', 'top');
    add_rewrite_rule('^mobilenews-sw\.js$', 'index.php?mobilenews_sw=1', 'top');
}
add_action('init', 'mobilenews_pwa_register_rules');

function mobilenews_pwa_query_vars($vars)
{
    $vars[] = 'mobilenews_manifest';
    $vars[] = 'mobilenews_sw';
    return $vars;
}
add_filter('query_vars', 'mobilenews_pwa_query_vars');

/**
 * Flush rewrite rules once when the theme is activated or updated.
 */
function mobilenews_pwa_maybe_flush_rules()
{
    $version = '1';
    if (get_option('mobilenews_rewrite_version') !== $version) {
        mobilenews_pwa_register_rules();
        flush_rewrite_rules(false);
        update_option('mobilenews_rewrite_version', $version, false);
    }
}
add_action('after_switch_theme', 'mobilenews_pwa_maybe_flush_rules');
add_action('admin_init', 'mobilenews_pwa_maybe_flush_rules');

/**
 * Build manifest icons from the site icon, falling back to the theme screenshot.
 */
function mobilenews_pwa_manifest_icons()
{
    $icons = array();

    if (has_site_icon()) {
        foreach (array(192, 512) as $size) {
            $url = get_site_icon_url($size);
            if (!$url) {
                continue;
            }
            $path = wp_parse_url($url, PHP_URL_PATH);
            $filetype = wp_check_filetype(basename((string) $path));
            $icons[] = array(
                'src' => $url,
                'sizes' => $size . 'x' . $size,
                'type' => !empty($filetype['type']) ? $filetype['type'] : 'image/png',
                'purpose' => 'any',
            );
        }
    }

    if (empty($icons)) {
        $screenshot = get_theme_file_path('/screenshot.jpg');
        if (file_exists($screenshot)) {
            $dimensions = @getimagesize($screenshot);
            $icons[] = array(
                'src' => get_theme_file_uri('/screenshot.jpg'),
                'sizes' => ($dimensions ? $dimensions[0] . 'x' . $dimensions[1] : '1200x900'),
                'type' => 'image/jpeg',
                'purpose' => 'any',
            );
        }
    }

    return $icons;
}

/**
 * Output the manifest JSON.
 */
function mobilenews_pwa_output_manifest()
{
    $name = get_bloginfo('name');
    $primary = function_exists('mobilenews_get_option') ? mobilenews_get_option('primary_color', '#168098') : '#168098';

    $manifest = array(
        'name' => $name,
        'short_name' => function_exists('mb_substr') ? mb_substr($name, 0, 12) : substr($name, 0, 12),
        'description' => get_bloginfo('description'),
        'lang' => get_bloginfo('language'),
        'dir' => is_rtl() ? 'rtl' : 'ltr',
        'start_url' => home_url('/'),
        'scope' => home_url('/'),
        'display' => 'standalone',
        'orientation' => 'portrait-primary',
        'background_color' => '#ffffff',
        'theme_color' => $primary ? $primary : '#168098',
        'icons' => mobilenews_pwa_manifest_icons(),
    );

    status_header(200);
    header('Content-Type: application/manifest+json; charset=utf-8');
    header('Cache-Control: public, max-age=3600');
    echo wp_json_encode(apply_filters('mobilenews_pwa_manifest', $manifest), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

/**
 * Output the service worker script.
 * Static assets: stale-while-revalidate. Navigations: network-first with an
 * inline offline fallback (news HTML is never cached, avoiding stale articles).
 */
function mobilenews_pwa_output_service_worker()
{
    $version = wp_get_theme()->get('Version');
    $cache_name = 'mobilenews-static-' . preg_replace('/[^a-z0-9.-]/i', '-', $version);

    status_header(200);
    header('Content-Type: application/javascript; charset=utf-8');
    header('Cache-Control: no-cache');
    header('Service-Worker-Allowed: /');

    $offline_html = '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Offline</title><style>body{font-family:system-ui,sans-serif;display:flex;min-height:100vh;align-items:center;justify-content:center;margin:0;background:#f8fafc;color:#111827}main{text-align:center;padding:24px;max-width:420px}h1{font-size:22px;margin:0 0 8px}p{color:#6b7280;line-height:1.6;margin:0 0 20px}a{display:inline-block;background:#168098;color:#fff;text-decoration:none;font-weight:700;padding:12px 20px;border-radius:12px}</style></head><body><main><h1>Anda sedang offline</h1><p>Koneksi internet tidak tersedia. Periksa jaringan Anda lalu coba lagi.</p><a href="/">Muat Ulang</a></main></body></html>';
    $offline_html = str_replace('href="/"', 'href="' . esc_url(home_url('/')) . '"', $offline_html);

    // phpcs:disable WordPress.Security.EscapeOutput -- static JS output.
    echo "/* Mobile News service worker */\n";
    echo "const CACHE_NAME = " . wp_json_encode($cache_name) . ";\n";
    echo "const OFFLINE_HTML = " . wp_json_encode($offline_html) . ";\n";
    echo <<<'JS'
const STATIC_RE = /\.(?:css|js|mjs|woff2?|ttf|otf|eot|png|jpe?g|gif|svg|webp|avif|ico)(?:$|\?)/i;
const SKIP_RE = /\/wp-admin\/|\/wp-json\/|admin-ajax\.php|wp-login\.php|wp-cron\.php|[?&](?:s|preview|replytocom)=/i;

self.addEventListener('install', (event) => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((k) => k.startsWith('mobilenews-static-') && k !== CACHE_NAME).map((k) => caches.delete(k))))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') return;

    const url = new URL(request.url);
    if (url.origin !== self.location.origin || SKIP_RE.test(url.pathname + url.search)) return;

    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(() => new Response(OFFLINE_HTML, { status: 503, headers: { 'Content-Type': 'text/html; charset=utf-8' } }))
        );
        return;
    }

    if (STATIC_RE.test(url.pathname)) {
        event.respondWith(
            caches.open(CACHE_NAME).then((cache) => cache.match(request).then((cached) => {
                const network = fetch(request).then((response) => {
                    if (response && response.ok) {
                        cache.put(request, response.clone());
                    }
                    return response;
                }).catch(() => cached);
                return cached || network;
            }))
        );
    }
});
JS;
    echo "\n";
    // phpcs:enable
    exit;
}

/**
 * Serve manifest / service worker endpoints early.
 */
function mobilenews_pwa_serve_endpoints()
{
    if (get_query_var('mobilenews_manifest')) {
        mobilenews_pwa_output_manifest();
    }
    if (get_query_var('mobilenews_sw')) {
        mobilenews_pwa_output_service_worker();
    }
}
add_action('template_redirect', 'mobilenews_pwa_serve_endpoints', 0);

/**
 * Add manifest link and theme-color meta tag in <head>.
 */
function mobilenews_pwa_head_tags()
{
    if (!function_exists('mobilenews_get_option') || !mobilenews_get_option('enable_pwa', true)) {
        return;
    }

    $primary = mobilenews_get_option('primary_color', '#168098');
    echo '<link rel="manifest" href="' . esc_url(home_url('/mobilenews-manifest.json')) . '">' . "\n";
    echo '<meta name="theme-color" content="' . esc_attr($primary ? $primary : '#168098') . '">' . "\n";
    echo '<meta name="mobile-web-app-capable" content="yes">' . "\n";
    echo '<meta name="apple-mobile-web-app-capable" content="yes">' . "\n";
}
add_action('wp_head', 'mobilenews_pwa_head_tags', 2);
