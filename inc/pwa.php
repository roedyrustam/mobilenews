<?php
/**
 * Mobile News — Progressive Web App (PWA) Support
 *
 * Menyajikan Web App Manifest dan Service Worker via WordPress rewrite rules
 * (tidak butuh file fisik di root). SW menggunakan strategi:
 *
 *  - Shell assets (CSS/JS/fonts/images)  : Stale-While-Revalidate + LRU cap 200
 *  - Navigasi HTML                       : Network-First + offline fallback page
 *  - API/AJAX WordPress                  : Network-Only (bypass cache)
 *
 * Offline fallback page di-precache saat SW install sehingga selalu tersedia
 * tanpa perlu koneksi sama sekali.
 *
 * @package MobileNews
 */

if (!defined('ABSPATH')) {
    exit;
}

/* =====================================================================
 * 1. Rewrite rules & query vars
 * =================================================================== */

function mobilenews_pwa_register_rules()
{
    add_rewrite_rule('^mobilenews-manifest\.json$', 'index.php?mobilenews_manifest=1', 'top');
    add_rewrite_rule('^mobilenews-sw\.js$',          'index.php?mobilenews_sw=1',       'top');
    add_rewrite_rule('^mobilenews-offline\.html$',   'index.php?mobilenews_offline=1',  'top');
}
add_action('init', 'mobilenews_pwa_register_rules');

function mobilenews_pwa_query_vars($vars)
{
    $vars[] = 'mobilenews_manifest';
    $vars[] = 'mobilenews_sw';
    $vars[] = 'mobilenews_offline';
    return $vars;
}
add_filter('query_vars', 'mobilenews_pwa_query_vars');

function mobilenews_pwa_maybe_flush_rules()
{
    $version = '2';
    if (get_option('mobilenews_rewrite_version') !== $version) {
        mobilenews_pwa_register_rules();
        flush_rewrite_rules(false);
        update_option('mobilenews_rewrite_version', $version, false);
    }
}
add_action('after_switch_theme', 'mobilenews_pwa_maybe_flush_rules');
add_action('admin_init',         'mobilenews_pwa_maybe_flush_rules');

/* =====================================================================
 * 2. Serve endpoints early (template_redirect)
 * =================================================================== */

function mobilenews_pwa_serve_endpoints()
{
    if (get_query_var('mobilenews_manifest')) {
        mobilenews_pwa_output_manifest();
    }
    if (get_query_var('mobilenews_sw')) {
        mobilenews_pwa_output_service_worker();
    }
    if (get_query_var('mobilenews_offline')) {
        mobilenews_pwa_output_offline_page();
    }
}
add_action('template_redirect', 'mobilenews_pwa_serve_endpoints', 0);

/* =====================================================================
 * 3. <head> tags
 * =================================================================== */

function mobilenews_pwa_head_tags()
{
    if (!function_exists('mobilenews_get_option') || !mobilenews_get_option('enable_pwa', true)) {
        return;
    }

    $primary     = mobilenews_get_option('primary_color', '#168098') ?: '#168098';
    $manifest_url = home_url('/mobilenews-manifest.json');
    $sw_url       = home_url('/mobilenews-sw.js');
    ?>
    <link rel="manifest" href="<?php echo esc_url($manifest_url); ?>">
    <meta name="theme-color" content="<?php echo esc_attr($primary); ?>">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="<?php echo esc_attr(get_bloginfo('name')); ?>">
    <?php
    // Apple touch icon fallback
    if (has_site_icon()) {
        echo '<link rel="apple-touch-icon" href="' . esc_url(get_site_icon_url(180)) . '">' . "\n";
    }
}
add_action('wp_head', 'mobilenews_pwa_head_tags', 2);

/* =====================================================================
 * 4. Manifest icons helper
 * =================================================================== */

function mobilenews_pwa_manifest_icons()
{
    $icons = array();

    if (has_site_icon()) {
        foreach (array(72, 96, 128, 144, 152, 192, 384, 512) as $size) {
            $url = get_site_icon_url($size);
            if (!$url) continue;
            $path     = wp_parse_url($url, PHP_URL_PATH);
            $filetype = wp_check_filetype(basename((string) $path));
            $mime     = !empty($filetype['type']) ? $filetype['type'] : 'image/png';
            $icons[]  = array(
                'src'     => $url,
                'sizes'   => $size . 'x' . $size,
                'type'    => $mime,
                'purpose' => 'any',
            );
            // Duplicate as maskable for 192+ so Android adaptive icons work
            if ($size >= 192) {
                $icons[] = array(
                    'src'     => $url,
                    'sizes'   => $size . 'x' . $size,
                    'type'    => $mime,
                    'purpose' => 'maskable',
                );
            }
        }
    }

    // Fallback: screenshot.jpg
    if (empty($icons)) {
        $screenshot = get_theme_file_path('/screenshot.jpg');
        if (file_exists($screenshot)) {
            $dim     = @getimagesize($screenshot); // phpcs:ignore WordPress.PHP.NoSilencedErrors
            $icons[] = array(
                'src'     => get_theme_file_uri('/screenshot.jpg'),
                'sizes'   => $dim ? $dim[0] . 'x' . $dim[1] : '1200x900',
                'type'    => 'image/jpeg',
                'purpose' => 'any',
            );
        }
    }

    return $icons;
}

/* =====================================================================
 * 5. Manifest JSON output
 * =================================================================== */

function mobilenews_pwa_output_manifest()
{
    $name    = get_bloginfo('name');
    $primary = function_exists('mobilenews_get_option')
        ? (mobilenews_get_option('primary_color', '#168098') ?: '#168098')
        : '#168098';

    // Shortcuts: home + video archive
    $shortcuts = array(
        array(
            'name'      => __('Beranda', 'mobilenews'),
            'short_name'=> __('Home', 'mobilenews'),
            'url'       => home_url('/'),
            'icons'     => array(array('src' => has_site_icon() ? get_site_icon_url(96) : '', 'sizes' => '96x96')),
        ),
    );

    if (post_type_exists('mn_video')) {
        $shortcuts[] = array(
            'name'      => __('Video Berita', 'mobilenews'),
            'short_name'=> __('Video', 'mobilenews'),
            'url'       => home_url('/video/'),
        );
    }

    // Screenshots (improves Play Store / iOS listing)
    $screenshots = array();
    $screenshot_path = get_theme_file_path('/screenshot.jpg');
    if (file_exists($screenshot_path)) {
        $screenshots[] = array(
            'src'           => get_theme_file_uri('/screenshot.jpg'),
            'sizes'         => '1200x900',
            'type'          => 'image/jpeg',
            'form_factor'   => 'wide',
            'label'         => $name,
        );
    }

    $manifest = array(
        'id'               => home_url('/') . '?source=pwa',
        'name'             => $name,
        'short_name'       => function_exists('mb_substr') ? mb_substr($name, 0, 12) : substr($name, 0, 12),
        'description'      => get_bloginfo('description'),
        'lang'             => str_replace('_', '-', get_locale()),
        'dir'              => is_rtl() ? 'rtl' : 'ltr',
        'start_url'        => home_url('/?source=pwa'),
        'scope'            => home_url('/'),
        'display'          => 'standalone',
        'display_override' => array('window-controls-overlay', 'standalone', 'minimal-ui'),
        'orientation'      => 'portrait-primary',
        'background_color' => '#ffffff',
        'theme_color'      => $primary,
        'categories'       => array('news', 'magazines', 'lifestyle'),
        'icons'            => mobilenews_pwa_manifest_icons(),
        'shortcuts'        => array_filter($shortcuts, function ($s) { return !empty($s['url']); }),
    );

    if (!empty($screenshots)) {
        $manifest['screenshots'] = $screenshots;
    }

    status_header(200);
    header('Content-Type: application/manifest+json; charset=utf-8');
    header('Cache-Control: public, max-age=3600, stale-while-revalidate=86400');

    echo wp_json_encode(
        apply_filters('mobilenews_pwa_manifest', $manifest),
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
    );
    exit;
}

/* =====================================================================
 * 6. Offline fallback page output
 * =================================================================== */

function mobilenews_pwa_output_offline_page()
{
    $name       = esc_html(get_bloginfo('name'));
    $home_url   = esc_url(home_url('/'));
    $primary    = function_exists('mobilenews_get_option')
        ? esc_attr(mobilenews_get_option('primary_color', '#168098') ?: '#168098')
        : '#168098';
    $logo_url   = '';
    if (has_custom_logo()) {
        $logo_id  = get_theme_mod('custom_logo');
        $logo_src = $logo_id ? wp_get_attachment_image_src($logo_id, 'medium') : false;
        if ($logo_src) $logo_url = esc_url($logo_src[0]);
    }

    status_header(200);
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: public, max-age=86400');
    // phpcs:disable WordPress.Security.EscapeOutput
    echo '<!doctype html>
<html lang="' . str_replace('_', '-', get_locale()) . '">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>' . $name . ' — Offline</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:system-ui,-apple-system,sans-serif;min-height:100dvh;display:flex;flex-direction:column;align-items:center;justify-content:center;background:#f8fafc;color:#111827;padding:1.5rem;text-align:center}
.card{background:#fff;border-radius:1.25rem;padding:2.5rem 2rem;max-width:420px;width:100%;box-shadow:0 8px 32px rgba(0,0,0,.08)}
.icon{width:4rem;height:4rem;border-radius:1rem;background:' . $primary . '1a;display:flex;align-items:center;justify-content:center;margin:0 auto 1.25rem;font-size:2rem}
.logo{max-height:48px;width:auto;margin:0 auto 1.5rem;display:block}
h1{font-size:1.25rem;font-weight:800;margin-bottom:.5rem;color:#111827}
p{color:#6b7280;font-size:.9rem;line-height:1.6;margin-bottom:1.5rem}
.btn{display:inline-flex;align-items:center;gap:.5rem;background:' . $primary . ';color:#fff;font-weight:700;font-size:.875rem;padding:.75rem 1.5rem;border-radius:.75rem;text-decoration:none;transition:filter .15s}
.btn:hover{filter:brightness(1.1)}
.hint{font-size:.75rem;color:#9ca3af;margin-top:1rem}
</style>
</head>
<body>
<div class="card">
' . ($logo_url ? '<img src="' . $logo_url . '" alt="' . $name . '" class="logo">' : '') . '
<div class="icon">📡</div>
<h1>' . esc_html__('Anda sedang offline', 'mobilenews') . '</h1>
<p>' . esc_html__('Koneksi internet tidak tersedia. Periksa jaringan Anda dan coba lagi, atau kembali ke halaman utama.', 'mobilenews') . '</p>
<a href="' . $home_url . '" class="btn" onclick="location.reload();return false">' . esc_html__('Muat Ulang', 'mobilenews') . '</a>
<p class="hint">' . esc_html__('Halaman yang sudah Anda kunjungi mungkin masih tersedia dalam cache.', 'mobilenews') . '</p>
</div>
</body>
</html>';
    // phpcs:enable
    exit;
}

/* =====================================================================
 * 7. Service Worker output
 * =================================================================== */

function mobilenews_pwa_output_service_worker()
{
    $theme_version = wp_get_theme()->get('Version');
    // Include a hash of key asset mtime so cache busts when files change
    $assets = array(
        get_theme_file_path('/assets/css/tailwind.css'),
        get_theme_file_path('/assets/js/main.min.js'),
    );
    $asset_hash = '';
    foreach ($assets as $asset) {
        if (file_exists($asset)) {
            $asset_hash .= filemtime($asset);
        }
    }
    $cache_version = preg_replace('/[^a-z0-9]/i', '-', $theme_version) . '-' . substr(md5($asset_hash), 0, 6);

    $offline_url   = home_url('/mobilenews-offline.html');
    $home_url      = home_url('/');
    $admin_url_path = wp_parse_url(admin_url('/'), PHP_URL_PATH) ?: '/wp-admin/';
    $ajax_path      = wp_parse_url(admin_url('admin-ajax.php'), PHP_URL_PATH) ?: '/wp-admin/admin-ajax.php';

    status_header(200);
    header('Content-Type: application/javascript; charset=utf-8');
    header('Cache-Control: no-store');
    header('Service-Worker-Allowed: /');

    // phpcs:disable WordPress.Security.EscapeOutput
    echo "/* Mobile News Service Worker v{$cache_version} */\n";
    echo "'use strict';\n\n";
    echo 'const CACHE_STATIC = ' . wp_json_encode('mn-static-' . $cache_version) . ";\n";
    echo 'const CACHE_PAGES  = ' . wp_json_encode('mn-pages-v1') . ";\n";
    echo 'const OFFLINE_URL  = ' . wp_json_encode($offline_url) . ";\n";
    echo 'const HOME_URL     = ' . wp_json_encode($home_url) . ";\n";
    echo 'const ADMIN_PATH   = ' . wp_json_encode($admin_url_path) . ";\n";
    echo 'const AJAX_PATH    = ' . wp_json_encode($ajax_path) . ";\n";
    echo 'const MAX_PAGES_CACHE = 30;' . "\n";
    echo 'const MAX_STATIC_CACHE = 200;' . "\n\n";

    echo <<<'JS'
// Patterns for static cacheable assets
const STATIC_RE = /\.(?:css|js|mjs|woff2?|ttf|otf|eot|png|jpe?g|gif|svg|webp|avif|ico)(?:$|\?)/i;
// Patterns to always bypass (WP admin, AJAX, cron, auth, feeds)
const BYPASS_RE = /wp-admin|admin-ajax\.php|wp-cron\.php|wp-login\.php|xmlrpc\.php|\/feed\/?$|[?&](?:preview|replytocom)=/i;

// ── Install: precache offline page ────────────────────────────────
self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_STATIC)
            .then((cache) => cache.add(OFFLINE_URL))
            .then(() => self.skipWaiting())
    );
});

// ── Activate: delete stale versioned static caches ────────────────
self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(
                keys
                    .filter((k) => k.startsWith('mn-static-') && k !== CACHE_STATIC)
                    .map((k) => caches.delete(k))
            )
        ).then(() => self.clients.claim())
    );
});

// ── LRU cap: trim a cache to maxEntries ───────────────────────────
async function trimCache(cacheName, maxEntries) {
    const cache   = await caches.open(cacheName);
    const keys    = await cache.keys();
    const excess  = keys.length - maxEntries;
    if (excess > 0) {
        for (let i = 0; i < excess; i++) {
            await cache.delete(keys[i]);
        }
    }
}

// ── Fetch handler ─────────────────────────────────────────────────
self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET') return;

    const url = new URL(req.url);

    // Always bypass non-same-origin, admin, AJAX and query params that
    // indicate dynamic / personalised responses.
    if (url.origin !== self.location.origin) return;
    if (BYPASS_RE.test(url.pathname + url.search)) return;
    if (url.searchParams.has('s')) return; // WordPress search

    // ── Static assets: Stale-While-Revalidate ─────────────────────
    if (STATIC_RE.test(url.pathname)) {
        event.respondWith(
            caches.open(CACHE_STATIC).then(async (cache) => {
                const cached = await cache.match(req);
                const fetchPromise = fetch(req).then((response) => {
                    if (response && response.ok) {
                        cache.put(req, response.clone());
                        trimCache(CACHE_STATIC, MAX_STATIC_CACHE);
                    }
                    return response;
                }).catch(() => cached);
                // Serve cached immediately; refresh in background.
                return cached || fetchPromise;
            })
        );
        return;
    }

    // ── HTML navigations: Network-First + offline fallback ────────
    if (req.mode === 'navigate' || req.headers.get('accept')?.includes('text/html')) {
        event.respondWith(
            fetch(req)
                .then((response) => {
                    // Cache successful page loads (public pages only).
                    if (response.ok && !url.search.includes('preview')) {
                        caches.open(CACHE_PAGES).then((cache) => {
                            cache.put(req, response.clone());
                            trimCache(CACHE_PAGES, MAX_PAGES_CACHE);
                        });
                    }
                    return response;
                })
                .catch(async () => {
                    // Try page cache first, then generic offline page.
                    const cached = await caches.match(req, { ignoreSearch: false });
                    if (cached) return cached;
                    const offline = await caches.match(OFFLINE_URL);
                    return offline || new Response(
                        '<!doctype html><title>Offline</title><p>Anda sedang offline.</p>',
                        { status: 503, headers: { 'Content-Type': 'text/html; charset=utf-8' } }
                    );
                })
        );
        return;
    }
});

// ── Message: force update from app UI ─────────────────────────────
self.addEventListener('message', (event) => {
    if (event.data && event.data.type === 'SKIP_WAITING') {
        self.skipWaiting();
    }
});
JS;
    echo "\n";
    // phpcs:enable
    exit;
}
