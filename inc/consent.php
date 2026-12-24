<?php
/**
 * Cookie consent banner, Google Consent Mode v2 signals, script gating,
 * consent logging and WordPress privacy tools integration.
 *
 * Third-party data recipients are disclosed in the banner and privacy policy:
 * ipwho.is (server-side region lookup), ipapi.co (browser location fallback),
 * api.open-meteo.com / api.openweathermap.org (weather) and Google
 * (Analytics / AdSense via Consent Mode v2).
 *
 * @package MobileNews
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Whether the consent banner and consent gating are enabled.
 */
function mobilenews_consent_enabled()
{
    if (!function_exists('mobilenews_get_option')) {
        return false;
    }
    return (bool) mobilenews_get_option('consent_enable', true);
}

/**
 * Whether Google Consent Mode v2 signals should be emitted.
 */
function mobilenews_consent_google_mode()
{
    if (!function_exists('mobilenews_get_option')) {
        return false;
    }
    return (bool) mobilenews_get_option('consent_google_mode', true);
}

/**
 * Whether admin-provided header/footer scripts wait for consent.
 */
function mobilenews_consent_gate_scripts()
{
    if (!function_exists('mobilenews_get_option')) {
        return false;
    }
    return (bool) mobilenews_get_option('consent_gate_scripts', true);
}

/**
 * Whether client-side location/weather calls require functional consent.
 */
function mobilenews_consent_require_geo()
{
    if (!function_exists('mobilenews_get_option')) {
        return false;
    }
    return (bool) mobilenews_get_option('consent_require_geo', true);
}

/**
 * Whether consent decisions are logged server-side (capped, non-autoload).
 */
function mobilenews_consent_log_enabled()
{
    if (!function_exists('mobilenews_get_option')) {
        return false;
    }
    return (bool) mobilenews_get_option('consent_log_enable', true);
}

/**
 * Default disclosure text listing third parties that may receive visitor data.
 */
function mobilenews_consent_default_disclosure()
{
    return __(
        'Untuk menjalankan situs ini kami memproses data teknis seperti alamat IP dan preferensi Anda. Jika Anda mengizinkan, layanan pihak ketiga berikut dapat menerima data Anda: ipwho.is (deteksi wilayah di server), ipapi.co (deteksi lokasi di browser), api.open-meteo.com dan api.openweathermap.org (informasi cuaca), serta Google (Analytics/AdSense dengan Google Consent Mode v2). Anda dapat mengubah pilihan kapan saja melalui tautan Pengaturan Cookie di footer.',
        'mobilenews'
    );
}

/**
 * Read the visitor consent cookie set by the frontend.
 *
 * @return array{has_choice:bool,functional:bool,analytics:bool,marketing:bool}
 */
function mobilenews_get_consent_cookie()
{
    static $consent = null;
    if (null !== $consent) {
        return $consent;
    }

    $consent = array(
        'has_choice' => false,
        'functional' => false,
        'analytics' => false,
        'marketing' => false,
    );

    if (empty($_COOKIE['mobilenews_consent'])) {
        return $consent;
    }

    $raw = wp_unslash($_COOKIE['mobilenews_consent']);
    if (!is_string($raw)) {
        return $consent;
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        $decoded = json_decode(rawurldecode($raw), true);
    }
    if (!is_array($decoded)) {
        return $consent;
    }

    $consent = array(
        'has_choice' => true,
        'functional' => !empty($decoded['functional']),
        'analytics' => !empty($decoded['analytics']),
        'marketing' => !empty($decoded['marketing']),
    );

    return $consent;
}

/**
 * Whether the current visitor may run admin-provided scripts (analytics or marketing).
 */
function mobilenews_visitor_can_run_scripts()
{
    if (!mobilenews_consent_enabled() || !mobilenews_consent_gate_scripts()) {
        return true;
    }
    $cookie = mobilenews_get_consent_cookie();
    return !empty($cookie['analytics']) || !empty($cookie['marketing']);
}

/**
 * Whether the current visitor has granted a consent category when consent
 * gating is active. Returns true when consent is disabled or gating is off.
 */
function mobilenews_visitor_has_consent_category($category = 'functional')
{
    if (!mobilenews_consent_enabled() || !mobilenews_consent_require_geo()) {
        return true;
    }
    $cookie = mobilenews_get_consent_cookie();
    if (empty($cookie['has_choice'])) {
        return false;
    }
    return !empty($cookie[$category]);
}

/**
 * Privacy URL used by the consent banner.
 */
function mobilenews_consent_privacy_url()
{
    $url = (string) mobilenews_get_option('consent_privacy_url', '');
    if ('' === trim($url)) {
        $url = (string) mobilenews_get_option('privacy_policy_url', '');
    }
    if ('' === trim($url)) {
        $url = home_url('/privacy-policy/');
    }
    return esc_url_raw($url);
}

/**
 * Hash a client IP for the consent log (non-reversible, salted).
 */
function mobilenews_hash_client_ip($ip)
{
    $ip = (string) $ip;
    if ('' === $ip) {
        return '';
    }
    return hash('sha256', $ip . '|' . wp_salt('auth'));
}

/**
 * Output the consent bootstrap (before any analytics/admin scripts) and the
 * header scripts. Returning visitors who already allowed scripts get them
 * inline; everyone else gets an encoded payload activated after consent.
 */
function mobilenews_output_consent_bootstrap()
{
    $enabled = mobilenews_consent_enabled();
    $google_mode = $enabled && mobilenews_consent_google_mode();
    $gate_scripts = $enabled && mobilenews_consent_gate_scripts();

    if ($enabled) {
        $cfg = array(
            'key' => 'mobilenews_consent',
            'version' => 1,
            'enabled' => true,
            'googleMode' => $google_mode,
            'gateScripts' => $gate_scripts,
            'requireGeo' => mobilenews_consent_require_geo(),
            'logConsent' => mobilenews_consent_log_enabled(),
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('mobilenews_consent_nonce'),
            'payloadId' => 'mobilenews-consent-scripts',
        );
        ?>
<script id="mobilenews-consent-bootstrap">
(function () {
    'use strict';
    var cfg = <?php echo wp_json_encode($cfg); ?>;
    var root = window;
    var d = document;
    var state = { functional: false, analytics: false, marketing: false, ts: 0 };
    var hasChoice = false;
    var scriptsActivated = false;
    var marketingActivated = false;

    function normalize(raw) {
        if (!raw || typeof raw !== 'object') return null;
        if (typeof raw.ts === 'undefined' || !raw.ts) return null;
        return {
            functional: !!raw.functional,
            analytics: !!raw.analytics,
            marketing: !!raw.marketing,
            ts: Number(raw.ts) || 0
        };
    }

    function readStored() {
        try {
            var raw = localStorage.getItem(cfg.key);
            if (raw) return normalize(JSON.parse(raw));
        } catch (e) {}
        try {
            var m = d.cookie.match(new RegExp('(?:^|;\\s*)' + cfg.key + '=([^;]+)'));
            if (m) return normalize(JSON.parse(decodeURIComponent(m[1])));
        } catch (e) {}
        return null;
    }

    var stored = readStored();
    if (stored) {
        state = stored;
        hasChoice = true;
    }

    function consentState() {
        return {
            functional: !!state.functional,
            analytics: !!state.analytics,
            marketing: !!state.marketing,
            ts: state.ts || 0
        };
    }

    function allow(category) {
        if (category === 'necessary' || !cfg.enabled) return true;
        if (category === 'functional' || category === 'analytics' || category === 'marketing') {
            return !!state[category];
        }
        return false;
    }

    function signals() {
        var s = consentState();
        return {
            ad_storage: s.marketing ? 'granted' : 'denied',
            ad_user_data: s.marketing ? 'granted' : 'denied',
            ad_personalization: s.marketing ? 'granted' : 'denied',
            analytics_storage: s.analytics ? 'granted' : 'denied',
            functionality_storage: s.functional ? 'granted' : 'denied',
            security_storage: 'granted'
        };
    }

    function pushConsent(command) {
        if (!cfg.googleMode || typeof root.gtag !== 'function') return;
        root.gtag('consent', command, signals());
    }

    function decodePayload(b64) {
        var binary = atob(b64);
        if (typeof TextDecoder !== 'undefined') {
            var bytes = new Uint8Array(binary.length);
            for (var i = 0; i < binary.length; i++) bytes[i] = binary.charCodeAt(i);
            return new TextDecoder('utf-8').decode(bytes);
        }
        return decodeURIComponent(escape(binary));
    }

    function injectMarkup(markup) {
        if (!markup) return;
        var parsed = new DOMParser().parseFromString('<div id="mn-consent-scripts">' + markup + '</div>', 'text/html');
        var container = parsed.getElementById('mn-consent-scripts');
        if (!container) return;
        var scripts = container.querySelectorAll('script');
        for (var i = 0; i < scripts.length; i++) {
            var srcScript = scripts[i];
            var el = d.createElement('script');
            for (var j = 0; j < srcScript.attributes.length; j++) {
                el.setAttribute(srcScript.attributes[j].name, srcScript.attributes[j].value);
            }
            if (srcScript.src) {
                el.src = srcScript.src;
                d.head.appendChild(el);
            } else {
                el.text = srcScript.textContent || '';
                d.head.appendChild(el);
            }
        }
    }

    function readPayload() {
        if (!cfg.gateScripts) return {};
        var payloadEl = d.getElementById(cfg.payloadId);
        if (!payloadEl) return {};
        try { return JSON.parse(payloadEl.textContent || '{}') || {}; } catch (e) { return {}; }
    }

    function activateScripts() {
        if (!cfg.gateScripts) return;
        if (!scriptsActivated && (allow('analytics') || allow('marketing'))) {
            var payload = readPayload();
            scriptsActivated = true;
            if (payload.scripts) {
                try { injectMarkup(decodePayload(payload.scripts)); } catch (e) {}
            }
        }
        if (!marketingActivated && allow('marketing')) {
            var marketingPayload = readPayload();
            marketingActivated = true;
            if (marketingPayload.marketing) {
                try { injectMarkup(decodePayload(marketingPayload.marketing)); } catch (e) {}
            }
        }
    }

    function persist() {
        var json = JSON.stringify(consentState());
        try { localStorage.setItem(cfg.key, json); } catch (e) {}
        try { d.cookie = cfg.key + '=' + encodeURIComponent(json) + '; path=/; max-age=15552000; SameSite=Lax'; } catch (e) {}
    }

    function logConsent() {
        if (!cfg.logConsent || !cfg.ajaxUrl) return;
        try {
            var body = new URLSearchParams();
            body.append('action', 'mobilenews_consent_record');
            body.append('nonce', cfg.nonce);
            body.append('functional', state.functional ? '1' : '0');
            body.append('analytics', state.analytics ? '1' : '0');
            body.append('marketing', state.marketing ? '1' : '0');
            fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', keepalive: true, body: body }).catch(function () {});
        } catch (e) {}
    }

    function save(next) {
        var src = next || {};
        state = {
            functional: !!src.functional,
            analytics: !!src.analytics,
            marketing: !!src.marketing,
            ts: Date.now()
        };
        hasChoice = true;
        persist();
        pushConsent('update');
        activateScripts();
        logConsent();
        try {
            d.dispatchEvent(new CustomEvent('mobilenews:consent', { detail: consentState() }));
        } catch (e) {}
        return consentState();
    }

    if (cfg.enabled && cfg.googleMode) {
        root.dataLayer = root.dataLayer || [];
        root.gtag = root.gtag || function () { root.dataLayer.push(arguments); };
        root.gtag('consent', 'default', {
            ad_storage: 'denied',
            ad_user_data: 'denied',
            ad_personalization: 'denied',
            analytics_storage: 'denied',
            functionality_storage: 'denied',
            security_storage: 'granted',
            wait_for_update: 500
        });
        if (hasChoice) {
            pushConsent('update');
        }
    }

    root.mobilenewsConsent = {
        enabled: !!cfg.enabled,
        requireGeo: cfg.enabled ? !!cfg.requireGeo : false,
        allow: allow,
        state: consentState,
        save: save,
        hasChoice: function () { return hasChoice; },
        activateScripts: activateScripts
    };

    if (cfg.enabled && cfg.gateScripts) {
        if (d.readyState === 'loading') {
            d.addEventListener('DOMContentLoaded', activateScripts);
        } else {
            activateScripts();
        }
    }
})();
</script>
        <?php
    }

    // Header scripts: inline for consenting visitors (or when gating is off),
    // otherwise held in the footer payload until consent is granted.
    $header_scripts = (string) mobilenews_get_option('header_scripts');
    if ('' !== trim($header_scripts) && mobilenews_visitor_can_run_scripts()) {
        echo "<!-- Header Scripts -->\n";
        echo $header_scripts . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- admin-provided scripts
    }
}
add_action('wp_head', 'mobilenews_output_consent_bootstrap', 0);

/**
 * Output footer scripts (raw when allowed, otherwise the bootstrap activates
 * them from the encoded footer payload).
 */
function mobilenews_output_footer_scripts()
{
    if (!function_exists('mobilenews_get_option')) {
        return;
    }

    $footer_scripts = (string) mobilenews_get_option('footer_scripts');
    if ('' === trim($footer_scripts)) {
        return;
    }

    if (!mobilenews_visitor_can_run_scripts()) {
        return;
    }

    echo "<!-- Footer Scripts -->\n";
    echo $footer_scripts . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- admin-provided scripts
}
add_action('wp_footer', 'mobilenews_output_footer_scripts', 2);

/**
 * Footer payload holding admin scripts until consent is granted.
 */
function mobilenews_output_consent_scripts_payload()
{
    if (!mobilenews_consent_enabled() || !mobilenews_consent_gate_scripts()) {
        return;
    }
    if (mobilenews_visitor_can_run_scripts()) {
        return;
    }

    $header_scripts = (string) mobilenews_get_option('header_scripts');
    $footer_scripts = (string) mobilenews_get_option('footer_scripts');
    $combined = trim($header_scripts . "\n" . $footer_scripts);
    $marketing = (string) apply_filters('mobilenews_consent_deferred_marketing_scripts', '');
    if ('' === $combined && '' === trim($marketing)) {
        return;
    }

    $payload = array();
    if ('' !== $combined) {
        $payload['scripts'] = base64_encode($combined);
    }
    if ('' !== trim($marketing)) {
        $payload['marketing'] = base64_encode($marketing);
    }

    echo '<script type="application/json" id="mobilenews-consent-scripts">'
        . wp_json_encode($payload)
        . '</script>' . "\n";
}
add_action('wp_footer', 'mobilenews_output_consent_scripts_payload', 1);

/**
 * Render the consent banner in the footer.
 */
function mobilenews_render_consent_banner()
{
    if (!mobilenews_consent_enabled() || is_admin() || is_feed()) {
        return;
    }

    $cookie = mobilenews_get_consent_cookie();
    $has_choice = !empty($cookie['has_choice']);
    $title = (string) mobilenews_get_option('consent_title', __('Kami menghormati privasi Anda', 'mobilenews'));
    $text = (string) mobilenews_get_option('consent_text', __('Kami menggunakan cookie untuk menjalankan situs, memahami trafik, dan menampilkan konten yang relevan. Anda dapat memilih kategori yang diizinkan.', 'mobilenews'));
    $disclosure = (string) mobilenews_get_option('consent_disclosure', mobilenews_consent_default_disclosure());
    $accept_label = (string) mobilenews_get_option('consent_accept_label', __('Terima Semua', 'mobilenews'));
    $reject_label = (string) mobilenews_get_option('consent_reject_label', __('Tolak Non-Esensial', 'mobilenews'));
    $save_label = (string) mobilenews_get_option('consent_save_label', __('Simpan Pilihan', 'mobilenews'));
    $privacy_url = mobilenews_consent_privacy_url();
    ?>
<section id="mobilenews-consent-banner" class="mobilenews-consent fixed inset-x-0 bottom-0 z-[130] p-3 sm:p-4 pointer-events-none" role="dialog" aria-modal="false" aria-labelledby="mobilenews-consent-title" aria-describedby="mobilenews-consent-text" data-mobilenews-consent-banner<?php echo $has_choice ? ' hidden' : ''; ?>>
    <div class="pointer-events-auto mx-auto max-w-5xl rounded-3xl border border-gray-200 bg-white p-5 text-sm text-gray-700 shadow-2xl dark:border-zinc-700 dark:bg-zinc-900 dark:text-gray-200 sm:p-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div class="min-w-0 flex-1">
                <h2 id="mobilenews-consent-title" tabindex="-1" class="text-lg font-black tracking-tight text-gray-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary dark:text-white"><?php echo esc_html($title); ?></h2>
                <p id="mobilenews-consent-text" class="mt-2 text-sm leading-relaxed text-gray-600 dark:text-gray-300"><?php echo esc_html($text); ?></p>
                <a href="<?php echo esc_url($privacy_url); ?>" class="mt-2 inline-block text-xs font-bold text-primary underline underline-offset-2 hover:no-underline"><?php echo esc_html__('Pelajari Kebijakan Privasi', 'mobilenews'); ?></a>
            </div>
            <div class="flex flex-wrap items-center gap-2 lg:justify-end">
                <button type="button" data-mobilenews-consent-reject class="inline-flex items-center justify-center rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-xs font-bold text-gray-700 transition-colors hover:bg-gray-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary dark:border-zinc-700 dark:bg-zinc-800 dark:text-gray-200 dark:hover:bg-zinc-700"><?php echo esc_html($reject_label); ?></button>
                <button type="button" data-mobilenews-consent-accept class="inline-flex items-center justify-center rounded-xl bg-primary px-4 py-2.5 text-xs font-black uppercase tracking-wide text-white transition-all hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"><?php echo esc_html($accept_label); ?></button>
            </div>
        </div>
        <details class="mt-4 rounded-2xl border border-gray-200 bg-gray-50 p-4 dark:border-zinc-700 dark:bg-zinc-800/60">
            <summary class="cursor-pointer text-xs font-black uppercase tracking-wide text-gray-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary dark:text-gray-200"><?php echo esc_html__('Rincian & pengaturan cookie', 'mobilenews'); ?></summary>
            <p class="mt-3 text-xs leading-relaxed text-gray-600 dark:text-gray-300"><?php echo esc_html($disclosure); ?></p>
            <fieldset class="mt-4 space-y-2">
                <legend class="text-xs font-bold text-gray-900 dark:text-white"><?php echo esc_html__('Pilih kategori yang Anda izinkan', 'mobilenews'); ?></legend>
                <label class="flex items-start gap-3 text-xs font-medium text-gray-700 dark:text-gray-200">
                    <input type="checkbox" checked disabled class="mt-0.5 rounded border-gray-300 text-primary focus:ring-primary dark:border-zinc-600 dark:bg-zinc-900" aria-describedby="mobilenews-consent-necessary-desc">
                    <span><strong><?php echo esc_html__('Wajib (selalu aktif)', 'mobilenews'); ?></strong> — <span id="mobilenews-consent-necessary-desc"><?php echo esc_html__('Diperlukan untuk login, keamanan, dan fungsi dasar situs.', 'mobilenews'); ?></span></span>
                </label>
                <label class="flex items-start gap-3 text-xs font-medium text-gray-700 dark:text-gray-200">
                    <input type="checkbox" data-mobilenews-consent-category="functional" class="mt-0.5 rounded border-gray-300 text-primary focus:ring-primary dark:border-zinc-600 dark:bg-zinc-900"<?php echo (!empty($cookie['functional']) ? ' checked' : ''); ?>>
                    <span><strong><?php echo esc_html__('Fungsional', 'mobilenews'); ?></strong> — <?php echo esc_html__('Deteksi lokasi di browser dan widget cuaca (ipapi.co, Open-Meteo, OpenWeatherMap).', 'mobilenews'); ?></span>
                </label>
                <label class="flex items-start gap-3 text-xs font-medium text-gray-700 dark:text-gray-200">
                    <input type="checkbox" data-mobilenews-consent-category="analytics" class="mt-0.5 rounded border-gray-300 text-primary focus:ring-primary dark:border-zinc-600 dark:bg-zinc-900"<?php echo (!empty($cookie['analytics']) ? ' checked' : ''); ?>>
                    <span><strong><?php echo esc_html__('Analitik', 'mobilenews'); ?></strong> — <?php echo esc_html__('Mengukur trafik dan performa halaman (mis. Google Analytics, skrip header/footer).', 'mobilenews'); ?></span>
                </label>
                <label class="flex items-start gap-3 text-xs font-medium text-gray-700 dark:text-gray-200">
                    <input type="checkbox" data-mobilenews-consent-category="marketing" class="mt-0.5 rounded border-gray-300 text-primary focus:ring-primary dark:border-zinc-600 dark:bg-zinc-900"<?php echo (!empty($cookie['marketing']) ? ' checked' : ''); ?>>
                    <span><strong><?php echo esc_html__('Pemasaran', 'mobilenews'); ?></strong> — <?php echo esc_html__('Iklan dan konten yang dipersonalisasi (Google AdSense/Ads dengan Consent Mode v2).', 'mobilenews'); ?></span>
                </label>
            </fieldset>
            <div class="mt-4 flex justify-end">
                <button type="button" data-mobilenews-consent-save class="inline-flex items-center justify-center rounded-xl border border-primary px-4 py-2 text-xs font-black uppercase tracking-wide text-primary transition-colors hover:bg-primary hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"><?php echo esc_html($save_label); ?></button>
            </div>
        </details>
    </div>
</section>
    <?php
}
add_action('wp_footer', 'mobilenews_render_consent_banner', 5);

/**
 * Persist a consent decision in a dedicated custom table.
 *
 * Table: {prefix}mobilenews_consent_log
 *   id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY
 *   ts          INT UNSIGNED NOT NULL
 *   ip_hash     VARCHAR(64) NOT NULL
 *   functional  TINYINT(1) NOT NULL DEFAULT 0
 *   analytics   TINYINT(1) NOT NULL DEFAULT 0
 *   marketing   TINYINT(1) NOT NULL DEFAULT 0
 *   policy_ver  VARCHAR(10) NOT NULL DEFAULT '1'
 *
 * Table is created on theme activation and on admin_init if missing.
 */
function mobilenews_consent_log_table_name()
{
    global $wpdb;
    return $wpdb->prefix . 'mobilenews_consent_log';
}

function mobilenews_consent_log_create_table()
{
    global $wpdb;
    $table      = mobilenews_consent_log_table_name();
    $charset    = $wpdb->get_charset_collate();

    // Check if table already exists before running dbDelta.
    if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) === $table) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        return;
    }

    $sql = "CREATE TABLE {$table} (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        ts INT UNSIGNED NOT NULL,
        ip_hash VARCHAR(64) NOT NULL DEFAULT '',
        functional TINYINT(1) NOT NULL DEFAULT 0,
        analytics TINYINT(1) NOT NULL DEFAULT 0,
        marketing TINYINT(1) NOT NULL DEFAULT 0,
        policy_ver VARCHAR(10) NOT NULL DEFAULT '1',
        PRIMARY KEY (id),
        KEY ts (ts),
        KEY ip_hash (ip_hash)
    ) {$charset};";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta($sql);

    // Migrate any existing entries from the old wp_options log.
    $old_log = get_option('mobilenews_consent_log', array());
    if (is_array($old_log) && !empty($old_log)) {
        foreach ($old_log as $entry) {
            if (!is_array($entry) || empty($entry['ts'])) {
                continue;
            }
            $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
                $table,
                array(
                    'ts'         => (int) $entry['ts'],
                    'ip_hash'    => isset($entry['ip_hash']) ? (string) $entry['ip_hash'] : '',
                    'functional' => !empty($entry['functional']) ? 1 : 0,
                    'analytics'  => !empty($entry['analytics'])  ? 1 : 0,
                    'marketing'  => !empty($entry['marketing'])  ? 1 : 0,
                    'policy_ver' => isset($entry['policy_version']) ? (string) $entry['policy_version'] : '1',
                ),
                array('%d', '%s', '%d', '%d', '%d', '%s')
            );
        }
        delete_option('mobilenews_consent_log');
    }
}
add_action('after_switch_theme', 'mobilenews_consent_log_create_table');
add_action('admin_init', 'mobilenews_consent_log_create_table');

/**
 * Persist a consent decision in the custom table.
 */
function mobilenews_ajax_consent_record()
{
    check_ajax_referer('mobilenews_consent_nonce', 'nonce');

    if (!mobilenews_consent_enabled() || !mobilenews_consent_log_enabled()) {
        wp_send_json_success(array('logged' => false));
    }

    $ip = function_exists('mobilenews_get_client_ip') ? mobilenews_get_client_ip() : '';
    if ('' !== $ip) {
        $rate_key = 'mobilenews_consent_log_' . md5($ip);
        if (get_transient($rate_key)) {
            wp_send_json_success(array('logged' => false));
        }
        set_transient($rate_key, 1, 5);
    }

    global $wpdb;
    $table = mobilenews_consent_log_table_name();

    // Cap at 10,000 rows — delete oldest batch when exceeded.
    $count = (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $wpdb->prepare('SELECT COUNT(*) FROM `%1s`', $table) // phpcs:ignore WordPress.DB.PreparedSQL
    );
    if ($count >= 10000) {
        $oldest = (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            $wpdb->prepare('SELECT id FROM `%1s` ORDER BY id ASC LIMIT 500,1', $table) // phpcs:ignore WordPress.DB.PreparedSQL
        );
        if ($oldest > 0) {
            $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
                $wpdb->prepare('DELETE FROM `%1s` WHERE id < %d', $table, $oldest) // phpcs:ignore WordPress.DB.PreparedSQL
            );
        }
    }

    $inserted = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $table,
        array(
            'ts'         => time(),
            'ip_hash'    => mobilenews_hash_client_ip($ip),
            'functional' => !empty($_POST['functional']) ? 1 : 0,
            'analytics'  => !empty($_POST['analytics'])  ? 1 : 0,
            'marketing'  => !empty($_POST['marketing'])  ? 1 : 0,
            'policy_ver' => '1',
        ),
        array('%d', '%s', '%d', '%d', '%d', '%s')
    );

    wp_send_json_success(array('logged' => (bool) $inserted));
}
add_action('wp_ajax_mobilenews_consent_record', 'mobilenews_ajax_consent_record');
add_action('wp_ajax_nopriv_mobilenews_consent_record', 'mobilenews_ajax_consent_record');

/* -------------------------------------------------------------------------
 * WordPress privacy tools: exporter, eraser and suggested policy text.
 * ---------------------------------------------------------------------- */

/**
 * Register the Mobile News privacy exporter.
 */
function mobilenews_register_privacy_exporter($exporters)
{
    $exporters['mobilenews-newsletter-consent'] = array(
        'exporter_friendly_name' => __('Mobile News Newsletter & Consent Log', 'mobilenews'),
        'callback' => 'mobilenews_privacy_export',
    );
    return $exporters;
}
add_filter('wp_privacy_personal_data_exporters', 'mobilenews_register_privacy_exporter');

/**
 * Register the Mobile News privacy eraser.
 */
function mobilenews_register_privacy_eraser($erasers)
{
    $erasers['mobilenews-newsletter-consent'] = array(
        'eraser_friendly_name' => __('Mobile News Newsletter & Consent Log', 'mobilenews'),
        'callback' => 'mobilenews_privacy_erase',
    );
    return $erasers;
}
add_filter('wp_privacy_personal_data_erasers', 'mobilenews_register_privacy_eraser');

/**
 * Export newsletter subscription and consent log entries for an email/IP.
 *
 * @param string $email_address Requested email address.
 * @param int    $page          Page number.
 * @return array
 */
function mobilenews_privacy_export($email_address, $page = 1)
{
    $items = array();
    $email = sanitize_email($email_address);

    if (is_email($email)) {
        $subscribers = function_exists('mobilenews_get_subscribers') ? mobilenews_get_subscribers() : get_option('mobilenews_subscribers', array());
        if (is_array($subscribers)) {
            foreach ($subscribers as $subscriber) {
                $stored_email = is_array($subscriber) && isset($subscriber['email']) ? (string) $subscriber['email'] : (is_string($subscriber) ? $subscriber : '');
                $status = is_array($subscriber) && isset($subscriber['status']) ? (string) $subscriber['status'] : 'confirmed';
                if ('' !== $stored_email && strtolower($stored_email) === strtolower($email)) {
                    $data = array(
                        array('name' => __('Email', 'mobilenews'), 'value' => $email),
                        array('name' => __('Subscription status', 'mobilenews'), 'value' => $status),
                    );
                    if (is_array($subscriber)) {
                        if (!empty($subscriber['confirmed_at'])) {
                            $data[] = array('name' => __('Confirmed at', 'mobilenews'), 'value' => wp_date('c', (int) $subscriber['confirmed_at']));
                        }
                        if (!empty($subscriber['consent_at'])) {
                            $data[] = array('name' => __('Consent recorded at', 'mobilenews'), 'value' => wp_date('c', (int) $subscriber['consent_at']));
                        }
                    }
                    $items[] = array(
                        'group_id' => 'mobilenews-newsletter',
                        'group_label' => __('Mobile News Newsletter', 'mobilenews'),
                        'item_id' => 'newsletter-subscription',
                        'data' => $data,
                    );
                    break;
                }
            }
        }
    }

    $ip = function_exists('mobilenews_get_client_ip') ? mobilenews_get_client_ip() : '';
    if ('' !== $ip) {
        global $wpdb;
        $table = mobilenews_consent_log_table_name();
        $hash  = mobilenews_hash_client_ip($ip);
        $rows  = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            $wpdb->prepare("SELECT ts, functional, analytics, marketing FROM {$table} WHERE ip_hash = %s ORDER BY ts DESC LIMIT 50", $hash), // phpcs:ignore WordPress.DB.PreparedSQL
            ARRAY_A
        );
        if (!empty($rows)) {
            $data = array();
            foreach ($rows as $row) {
                $categories = array();
                if (!empty($row['functional'])) { $categories[] = __('Fungsional', 'mobilenews'); }
                if (!empty($row['analytics']))  { $categories[] = __('Analitik', 'mobilenews'); }
                if (!empty($row['marketing']))  { $categories[] = __('Pemasaran', 'mobilenews'); }
                $value  = wp_date('c', (int) $row['ts']) . ' — ';
                $value .= empty($categories) ? __('Hanya yang wajib', 'mobilenews') : implode(', ', $categories);
                $data[] = array('name' => __('Consent decision', 'mobilenews'), 'value' => $value);
            }
            $items[] = array(
                'group_id'    => 'mobilenews-consent',
                'group_label' => __('Cookie Consent Log', 'mobilenews'),
                'item_id'     => 'consent-log-' . substr($hash, 0, 8),
                'data'        => $data,
            );
        }
    }

    return array('data' => $items, 'done' => true);
}

/**
 * Erase newsletter subscription and consent log entries for an email/IP.
 *
 * @param string $email_address Requested email address.
 * @param int    $page          Page number.
 * @return array
 */
function mobilenews_privacy_erase($email_address, $page = 1)
{
    $removed = 0;
    $retained = 0;
    $messages = array();
    $email = sanitize_email($email_address);

    if (is_email($email)) {
        $subscribers = function_exists('mobilenews_get_subscribers') ? mobilenews_get_subscribers() : get_option('mobilenews_subscribers', array());
        if (is_array($subscribers)) {
            $kept = array();
            foreach ($subscribers as $subscriber) {
                $stored_email = is_array($subscriber) && isset($subscriber['email']) ? (string) $subscriber['email'] : (is_string($subscriber) ? $subscriber : '');
                if ('' !== $stored_email && strtolower($stored_email) === strtolower($email)) {
                    $removed++;
                    continue;
                }
                $kept[] = $subscriber;
            }
            if ($removed > 0) {
                update_option('mobilenews_subscribers', array_values($kept), false);
            }
        }
    }

    $ip = function_exists('mobilenews_get_client_ip') ? mobilenews_get_client_ip() : '';
    if ('' !== $ip) {
        global $wpdb;
        $table       = mobilenews_consent_log_table_name();
        $hash        = mobilenews_hash_client_ip($ip);
        $log_removed = (int) $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            $wpdb->prepare('DELETE FROM `%1s` WHERE ip_hash = %s', $table, $hash) // phpcs:ignore WordPress.DB.PreparedSQL
        );
        $removed += $log_removed;
    }

    if ($removed > 0) {
        $messages[] = sprintf(
            /* translators: %d: number of removed records */
            _n('%d data pribadi telah dihapus.', '%d data pribadi telah dihapus.', $removed, 'mobilenews'),
            $removed
        );
    }

    return array(
        'items_removed' => $removed,
        'items_retained' => $retained,
        'messages' => $messages,
        'done' => true,
    );
}

/**
 * Suggest privacy policy text covering the theme's data processing.
 */
function mobilenews_add_privacy_policy_content()
{
    if (!function_exists('wp_add_privacy_policy_content')) {
        return;
    }

    $content = '<h2>' . esc_html__('Mobile News Theme: Data & Pihak Ketiga', 'mobilenews') . '</h2>';
    $content .= '<p>' . esc_html__('Tema Mobile News menyimpan langganan newsletter (alamat email), catatan persetujuan cookie (hash alamat IP, waktu, dan kategori pilihan), serta jumlah pembaca artikel. Alamat IP pengunjung dapat dikirim ke ipwho.is dari server untuk mendeteksi provinsi guna menampilkan berita regional.', 'mobilenews') . '</p>';
    $content .= '<p>' . esc_html__('Dengan persetujuan Fungsional, browser Anda dapat menghubungi ipapi.co (deteksi lokasi), api.open-meteo.com dan api.openweathermap.org (informasi cuaca). Dengan persetujuan Analitik/Pemasaran, Google Analytics/AdSense dapat menerima data penggunaan dan perangkat melalui Google Consent Mode v2. Anda dapat menarik atau mengubah persetujuan kapan saja melalui tautan Pengaturan Cookie di footer.', 'mobilenews') . '</p>';

    wp_add_privacy_policy_content('Mobile News', wp_kses_post($content));
}
add_action('admin_init', 'mobilenews_add_privacy_policy_content');
