# Mobile News Theme — Architecture Blueprint

> **Last updated:** 2026-07  
> **Theme version:** 2.13.0  
> **WordPress:** 6.0+ · **PHP:** 7.4+

---

## System Architecture Overview

```
WordPress Core
└── MobileNews Theme
    ├── functions.php          Bootstrap — loads /inc modules in order
    ├── /inc                   Feature modules
    │   ├── theme-options.php  Settings API admin panel (90+ options)
    │   ├── theme-setup.php    Theme support, nav, widget areas, image sizes
    │   ├── enqueue-scripts.php CSS/JS queue, inline CSS vars, font preload
    │   ├── consent.php        Cookie consent v2, Google Consent Mode v2
    │   │                       → consent log in {prefix}mobilenews_consent_log table
    │   ├── performance.php    Emoji removal, head cleanup, LCP preload,
    │   │                       related-posts transient cache + bust hook
    │   ├── schema.php         JSON-LD: NewsArticle, WebSite, BreadcrumbList,
    │   │                       Organization (NewsMediaOrganization), CollectionPage
    │   ├── seo.php            OG/Twitter meta, canonical, pagination rel links,
    │   │                       mobilenews_seo_plugin_active() deference guard
    │   ├── ajax-handlers.php  Weather proxy (server-side key), local news AJAX,
    │   │                       citizen news submission, newsletter subscribe
    │   │                       (double opt-in with token + 48h expiry)
    │   ├── paywall.php        Premium meta box, content gate, REST API protection
    │   ├── pwa.php            Manifest + SW via WP rewrite rules (no physical files)
    │   ├── geo.php            38 Indonesian provinces, IP geolocation (cached),
    │   │                       auto post-tagging, regional posts query
    │   ├── views.php          Post view counter (meta + transient)
    │   ├── ads-helper.php     Ad slot renderer (HTML/image/AdSense)
    │   ├── google-ads.php     Auto Ads, ads.txt virtual endpoint
    │   ├── ad-injection.php   In-article ad injection by paragraph frequency
    │   ├── ajax-archive.php   Load-more pagination AJAX
    │   ├── rss-import.php     RSS feed import to drafts
    │   ├── newsletter-admin.php Subscriber list admin (tabs: confirmed/pending/all,
    │   │                       CSV export with status filter, per-row delete)
    │   ├── block-styles.php   Block editor style variations
    │   ├── block-patterns.php Reusable block patterns
    │   ├── widgets.php        Weather, Trending, Post List widgets
    │   ├── template-tags.php  mobilenews_breadcrumbs(), mobilenews_the_time(),
    │   │                       mobilenews_estimated_reading_time(), etc.
    │   ├── class-mobilenews-mega-menu-walker.php  Desktop mega menu (CSS-only hover)
    │   ├── class-mobilenews-mobile-walker.php     Mobile drawer nav
    │   ├── video-post-type.php CPT mn_video + taxonomy + meta box + YouTube auto-thumb
    │   │                       + schema VideoObject + pre_get_posts archive filter
    │   └── class-github-updater.php               Auto-update from GitHub releases
    │
    ├── /template-parts
    │   ├── search-overlay.php       Full-screen search (solid bg, CSS state machine)
    │   ├── social-share.php         Share buttons (compact / full variants)
    │   ├── content-card.php         Universal post card (grid/list/compact layouts)
    │   ├── content-video-card.php   Video card (grid/list/featured), play overlay,
    │   │                            duration/live badge, YouTube thumbnail fallback
    │   ├── related-inline.php       Inline "Baca Juga" (injected via the_content filter)
    │   ├── content.php              Standard post loop content
    │   ├── content-stream.php       Stream/ticker item
    │   └── home/                    Homepage section partials
    │       ├── hero-grid.php
    │       ├── editors-picks.php
    │       ├── quick-read.php
    │       ├── category-spotlight.php
    │       ├── content-dynamic.php
    │       ├── latest-stream.php
    │       └── video-section.php    Latest videos grid (CPT mn_video)
    │
    ├── /_deprecated/                Dead files preserved for reference
    │   └── content-search.php       Replaced by content-card.php layout=list
    │
    ├── /assets
    │   ├── css/tailwind.css   Compiled Tailwind v4 (minified, `npm run build`)
    │   ├── css/main.css       @layer components: search overlay, mega menu,
    │   │                       article prose, ticker, etc.
    │   ├── css/fonts.css      @font-face untuk 9 self-hosted Google Fonts
    │   │                       (Plus Jakarta Sans, Instrument Serif, Inter,
    │   │                       Epilogue, Lora, Merriweather, Noto Sans, Open Sans, Roboto)
    │   ├── css/icons.css      Material Symbols Outlined + Remix Icon
    │   ├── css/blocks.css     Block editor overrides
    │   ├── css/admin.css      Admin panel styles
    │   ├── js/main.js         Vanilla JS (no jQuery): dark mode, geo/weather proxy,
    │   │                       search overlay, mega menu, PWA SW, load-more, etc.
    │   └── js/main.min.js     Minified build (served in production)
    │
    └── /src/tailwind.css      Tailwind v4 source (input for CLI build)
```

---

## Database

### wp_options usage

| Option key                  | Purpose                              |
|-----------------------------|--------------------------------------|
| `mobilenews_theme_options`  | Serialised theme settings array      |
| `mobilenews_subscribers`    | Newsletter list (array of objects)   |
| `mobilenews_rewrite_version`| PWA rewrite flush version guard      |

### Custom tables

| Table                           | Rows cap | Purpose                         |
|---------------------------------|----------|---------------------------------|
| `{prefix}mobilenews_consent_log`| 10 000   | Cookie consent audit log        |

Table is created on `after_switch_theme` and `admin_init` via `dbDelta`. On first
creation it migrates any legacy data from the old `mobilenews_consent_log` option
and deletes that option. The eraser/exporter in `consent.php` queries this table.

---

## Security Measures

| Area | Implementation |
|------|----------------|
| AJAX nonce | `wp_create_nonce()` / `check_ajax_referer()` on every AJAX endpoint |
| Capability checks | `manage_options` required for all admin actions |
| Sanitisation | `sanitize_text_field`, `sanitize_hex_color`, `esc_html`, `esc_attr`, `esc_url` throughout |
| CSS injection | Font names validated against whitelist; colors via `sanitize_hex_color` |
| Weather API key | Never sent to browser — proxied through `mobilenews_weather` AJAX endpoint |
| IP spoofing | `HTTP_CF_CONNECTING_IP` only trusted after CIDR check against Cloudflare ranges |
| Newsletter | Double opt-in with HMAC token (SHA-256 via `wp_hash`), 48h expiry, single-use |
| File uploads | MIME type + extension whitelist, max 5 MB |
| Honeypot | Hidden `website` field on citizen news and newsletter forms |
| Rate limiting | Per-IP transients on submit (45 s citizen, 20 s newsletter, 5 s consent) |
| REST API | Premium content stripped from REST responses for non-members |
| XML-RPC | Disabled via `xmlrpc_enabled` filter |

---

## AJAX Endpoints

| `action`                    | Auth       | Handler                           |
|-----------------------------|------------|-----------------------------------|
| `get_local_news`            | nopriv     | `mobilenews_get_local_news()`     |
| `mobilenews_weather`        | nopriv     | `mobilenews_ajax_weather_proxy()` |
| `mobilenews_load_more_posts`| nopriv     | `inc/ajax-archive.php`            |
| `mobilenews_filter_archive` | nopriv     | `inc/ajax-archive.php`            |
| `mobilenews_detect_geo`     | nopriv     | `inc/geo.php`                     |
| `mobilenews_consent_record` | nopriv     | `mobilenews_ajax_consent_record()`|

| `admin_post action`               | Auth       | Handler                                |
|-----------------------------------|------------|----------------------------------------|
| `submit_citizen_news`             | nopriv     | `mobilenews_handle_citizen_submission()`|
| `mobilenews_subscribe`            | nopriv     | `mobilenews_handle_newsletter_subscribe()` |
| `mobilenews_export_subscribers`   | admin      | `mobilenews_export_subscribers()`      |
| `mobilenews_remove_subscriber`    | admin      | `mobilenews_remove_subscriber()`       |
| `mobilenews_clear_subscribers`    | admin      | `mobilenews_clear_subscribers()`       |
| `mobilenews_check_updates`        | admin      | GitHub updater force check             |

---

## Newsletter Flow (double opt-in)

```
Visitor submits form
  → POST admin-post.php?action=mobilenews_subscribe
  → Validate nonce, honeypot, rate-limit, email format
  → Save as status=pending with HMAC token (wp_hash)
  → Send confirmation email with ?mobilenews_confirm=&token= link
  → Redirect with ?newsletter=pending

Visitor clicks confirmation link
  → template_redirect hook fires mobilenews_confirm_newsletter_subscription()
  → Validate token (hash_equals), check 48h expiry
  → Set status=confirmed, unset token
  → Redirect with ?newsletter=confirmed
```

---

## CSS Architecture

```
assets/css/tailwind.css     Compiled Tailwind v4 utilities (auto-purged)
assets/css/main.css         @layer base  — CSS variables, element defaults
                            @layer components — BEM components:
                              .search-overlay / .search-overlay--open
                              .mega-panel, .mega-card, .mn-nav-link
                              .mobilenews-ticker-*, article/entry-content
assets/css/fonts.css        @font-face (7 variable woff2, latin subset)
assets/css/icons.css        Material Symbols + Remix Icon
Inline <style>              CSS custom properties from theme options
                            (injected via wp_add_inline_style)
```

### Design Tokens (CSS custom properties)

```css
--color-primary      /* teal, default #168098 */
--color-primary-rgb  /* r, g, b tuple for rgba() */
--color-secondary    /* dark blue, default #1e293b */
--bg-header          /* header background */
--bg-light           /* body background */
--font-heading       /* heading font family */
--font-body          /* body font family */
--radius-md          /* border radius, default 0.4rem */
--site-max-width     /* max-width, default 1280px */
```

---

## PWA

Endpoints served via WP rewrite rules (no physical files):

| URL                        | Handler                          |
|----------------------------|----------------------------------|
| `/mobilenews-manifest.json`| `mobilenews_pwa_output_manifest()`|
| `/mobilenews-sw.js`        | `mobilenews_pwa_output_service_worker()` |

SW strategy: navigations → network-first with offline HTML fallback; static
assets (css/js/fonts/images) → stale-while-revalidate with versioned cache name.

---

## Performance

| Feature | Detail |
|---------|--------|
| LCP preload | Featured image `<link rel=preload>` on singular + hero on front page |
| Font preload | Heading font woff2 preloaded if file exists locally |
| Related posts cache | 1-hour transient per `post_id × count`; busted on `save_post` |
| Homepage hero query | Static singleton via `mobilenews_get_homepage_hero_query()` |
| Weather cache | 20-min transient keyed by 0.1° coordinate grid |
| Cloudflare IP cache | 24-hour transient for CIDR range list |
| JS defer | Main JS loaded with `strategy=defer` |
| Emoji | Disabled (JS + CSS + TinyMCE plugin) |
| XML-RPC | Disabled |
| WP head bloat | Generator, RSD, WLW manifest, shortlink removed |

---

## Versioning

| Version | Key changes |
|---------|-------------|
| 1.0.0   | Initial release |
| 1.2.0   | Ads Manager, Citizen News, Widgets |
| 2.2.x   | Ad settings fixes |
| 2.13.0  | Mega menu CSS rewrite, search overlay fix, weather API proxy, newsletter double opt-in, consent log → custom DB table, CSS injection hardening, Cloudflare IP validation, related posts cache, SEO plugin guard, theme.json sync |
| 2.14.0  | Video Berita CPT (YouTube auto-thumbnail, archive, single, homepage section), bottom nav redesign (Kategori drawer + Search, hapus Login), inline "Baca Juga" + bottom related grid, skeleton loader, font baru (Plus Jakarta Sans + Instrument Serif), dummy ads visual, CSS `--header-height` dinamis, CRITICAL SQL fix (`%1s` → `{$table}`), dead code removal, `inc/performance.php` ABSPATH guard |
