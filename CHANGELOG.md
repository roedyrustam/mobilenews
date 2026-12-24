# Changelog - Mobile News

All notable changes to this project will be documented in this file.

## [2.15.0] - 2026-12-25 — Final Production Release

### New Features

**Live Search**
- AJAX endpoint `mobilenews_live_search` — returns JSON `{results, total, query}` dengan thumbnail, kategori, tanggal, dan dukungan CPT `mn_video`.
- Search overlay auto-trigger saat user mengetik ≥2 karakter (debounce 350ms).
- Hasil live ditampilkan di container `#mn-live-results` dengan CSS `mn-live-result`; panel "Berita Terbaru" disembunyikan saat ada hasil.
- Link "Lihat semua N hasil" muncul jika total melebihi 6 item yang ditampilkan.

**PWA — Upgrade Menyeluruh**
- Service Worker ditulis ulang: strategi Stale-While-Revalidate untuk aset + Network-First untuk navigasi HTML.
- Precache offline page (`/mobilenews-offline.html`) saat SW `install` — selalu tersedia walau offline penuh.
- LRU cap: 200 static assets, 30 HTML pages.
- Cache name pakai hash mtime aset + versi → auto-bust saat file berubah tanpa bump versi manual.
- Manifest: tambah `id`, `display_override`, `categories`, `shortcuts` (Beranda + Video), `screenshots`.
- Maskable icons untuk Android adaptive icons (192px+).
- JS: install prompt (A2HS chip), update banner "Versi baru tersedia", `navigator.storage.persist()`, auto-check setiap 60 menit.

**Trending Widget — Featured Image Rank 1**
- Rank 1 ditampilkan sebagai featured card dengan thumbnail 16:9 full-width, gradient overlay, badge kategori, rank number semi-transparan.
- Rank 2–N: row kompak dengan thumbnail kecil 56×56px.

**Category Drawer (Bottom Sheet)**
- Tombol "Kategori" di bottom nav membuka bottom sheet dengan grid 2–3 kolom kategori.
- M3 Emphasized Decelerate easing, backdrop blur, accessibility penuh (`inert`, `aria-hidden`).

### Fixes & Cleanup

- `content-none.php`: hardcoded "Belum ada konten" sekarang dibungkus `esc_html_e()`.
- `searchform.php`: ditulis ulang dengan CSS BEM `.mn-searchform` — desain konsisten dengan tema, tidak lagi pakai Tailwind class tersebar.
- `page-author-dashboard.php`: tambah `wp_reset_postdata()` setelah draft query; dokumentasi komentar `no_found_rows => false` diperjelas.
- Silent catch blocks di `main.js`: semua `.catch()` kosong kini memiliki fallback bermakna + `console.warn`.

### Documentation
- `style.css` versi bumped ke `2.15.0`.
- `CHANGELOG.md` diperbarui.



### Security Fixes (CRITICAL)
- **`inc/consent.php`**: Empat query SQL dengan placeholder `%1s` yang tidak valid diganti dengan interpolasi `{$table}` yang aman (nama tabel internal bukan input user). Query cap/prune 10.000 baris dan GDPR data-deletion sekarang berjalan dengan benar — sebelumnya gagal diam-diam karena WordPress `prepare()` tidak mengenal `%1s` sebagai placeholder valid.

### New Features
- **Video Berita (Custom Post Type `mn_video`)**:
  - Register CPT `/video/` + taxonomy `mn_video_cat` via `inc/video-post-type.php`.
  - Meta box editor: sumber (YouTube/Vimeo/iframe), URL, durasi, badge LIVE.
  - **Auto-import thumbnail YouTube**: saat video disimpan, job WP-Cron download `maxresdefault.jpg` → `sddefault` → `hqdefault` (dengan validasi dimensi agar tidak import placeholder 1×1) dan set sebagai featured image. Thumbnail extrenal YouTube tetap sebagai fallback sementara sebelum cron jalan.
  - `mobilenews_get_video_embed()`: builder iframe yang aman (YouTube via `youtube-nocookie.com`, Vimeo dengan `dnt=1`, iframe custom via `wp_kses`).
  - Schema.org `VideoObject` JSON-LD otomatis pada single video.
  - Video ikut muncul di hasil pencarian WordPress.
  - `archive-mn_video.php`: halaman daftar video dengan filter chip kategori (via `pre_get_posts`), featured card untuk video LIVE, grid 4 kolom, pagination. `posts_per_page` dikontrol dari Theme Options.
  - `single-mn_video.php`: halaman detail dengan embed, meta, related videos, komentar, sidebar.
  - `template-parts/content-video-card.php`: card video dengan 3 layout (grid/list/featured), play overlay, duration badge, live badge.
  - Homepage section `template-parts/home/video-section.php`: tampilkan video terbaru di bawah hero, dikontrol dari Theme Options.
  - Theme Options → **Video Berita Settings**: toggle homepage section, jumlah video, judul section, posts per page archive.

- **Bottom Navigation diperbarui**:
  - Item ke-5 (Login/Akun) **dihapus** → diganti **Cari** (membuka search overlay).
  - Item ke-2 "Explore" → **Kategori** dengan **Category Drawer** (bottom sheet M3 Emphasized Decelerate easing).
  - Center button default: `live_tv/Live` → `play_circle/Video` → mengarah ke archive `/video/`.
  - Category drawer: grid kategori, jumlah artikel, link "Semua Berita", tutup via backdrop/Escape/close button, `inert` + `aria-hidden` untuk accessibility.

- **Rekomendasi berita tersematkan di 2 titik** (single post):
  - **Inline "Baca Juga"**: disematkan otomatis setelah paragraf ke-3 via `the_content` filter, 3 artikel kompak dengan border kiri primary.
  - **Bottom related posts**: grid `mn-related-card` dengan thumbnail 16:9, badge kategori, hover zoom, waktu + estimasi baca, link "Lihat Semua".
  - Kedua cache di-bust saat artikel di-save via `save_post`.

- **Skeleton Loader**: loading text diganti animasi shimmer saat menunggu AJAX local news.

- **Font modern baru**: Plus Jakarta Sans (heading default) dan Instrument Serif diunduh dan didaftarkan sebagai self-hosted woff2.

- **Dummy Ads visual**: mock ads dengan gradient gelap per slot, brand fiktif, tombol CTA — tiga layout (tall/short/standard) sesuai IAB dimensions.

- **CSS `--header-height` dinamis**: diset via `ResizeObserver` JS, dipakai sidebar sticky offset.

- **Category Drawer** (`#mn-category-drawer`): bottom sheet dengan grid kategori, animasi M3 easing, backdrop blur, accessibility penuh.

### Performance Fixes
- `header.php` ticker `WP_Query`: tambah `no_found_rows => true`, `absint()` pada cat ID.
- `inc/ajax-handlers.php` local news fallback query: tambah `no_found_rows => true`.
- Related posts inline cache key `mobilenews_inline_related_*` di-bust saat `save_post`.

### Dead Code Removal
- `mobilenews_get_publisher_logo_url()` di `inc/schema.php` dihapus (tidak dipanggil di manapun; semua pemanggil sudah pakai `mobilenews_get_publisher_logo_data()`).
- `mobilenews_has_adsense_units()` di `inc/google-ads.php` dihapus.
- `mobilenews_get_font_slug()` di `inc/enqueue-scripts.php` dihapus.
- `template-parts/content-search.php` dipindahkan ke `_deprecated/` (tidak direferensikan oleh template mana pun).

### Code Quality
- `inc/performance.php`: tambah guard `if (!defined('ABSPATH')) { exit; }`.
- `template-livestream.php` dijadikan alias/wrapper ke `page-live-streaming.php` (menghilangkan duplikasi logika identik antara dua template).
- `mobilenews_bust_related_cache()` sekarang juga bust `mobilenews_inline_related_*` keys.
- Semua `%1s` placeholder SQL di `consent.php` diperbaiki ke interpolasi `{$table}`.
- `archive.php` load more: ganti `ri-refresh-line` → `material-symbols-outlined` untuk konsistensi icon system.

### Documentation
- `BLUEPRINT.md` diperbarui lengkap: arsitektur direktori, DB schema (custom table + wp_options), semua endpoint AJAX, newsletter double opt-in flow, security measures, CSS architecture, font list, PWA, performance features, versioning.
- `CHANGELOG.md` ini diperbarui.
- `style.css` versi bumped ke `2.14.0`, `Tested up to: 6.7`.


### Added - Consent, Privacy Hooks & Privacy-Aware Geo
- **New `inc/consent.php` module**:
  - Cookie consent banner (`#mobilenews-consent-banner`) with Accept All, Reject Non-Essential, granular category checkboxes (Functional, Analytics, Marketing), expandable details, third-party sharing disclosure, and footer "Cookie Settings" reopen control.
  - **Google Consent Mode v2** bootstrap emitted before analytics/ads: default-denied signals (`ad_storage`, `ad_user_data`, `ad_personalization`, `analytics_storage`, `functionality_storage` denied; `security_storage` granted), updated on consent changes via `gtag('consent', 'update', ...)`.
  - Script gating: admin Header/Footer scripts and the AdSense loader wait for consent (held in a base64 JSON payload and injected as real `<script>` tags after Analytics/Marketing or Marketing consent, respectively).
  - Consent persistence in `localStorage` + first-party cookie (`mobilenews_consent`, 180 days, `SameSite=Lax`), plus `window.mobilenewsConsent` JS API (`state()`, `save()`, `allow()`, `hasChoice()`, `activateScripts()`) and `mobilenews:consent` event.
  - AJAX consent log (`wp_ajax_mobilenews_consent_record`, nonce-protected, 5s IP rate limit, salted SHA-256 IP hash, capped non-autoload `mobilenews_consent_log` option, policy version).
  - **WordPress Privacy Tools** integration: exporter and eraser for newsletter subscribers and consent log entries (matched by email/salted IP hash), plus suggested Privacy Policy content via `wp_add_privacy_policy_content()`.
  - Functional consent gating for geolocation/weather: server IP lookup (`mobilenews_get_visitor_location`, `mobilenews_geolocate_city`) and `mobilenews_detect_geo` AJAX return no location / `403 consent_required` until Functional consent; browser `fetchLocation()`, `initGeoFeatures()`, `detectVisitorRegion()` and location button are gated with a localized message and re-run after consent via `mobilenews:consent`.
- **Theme Options → new Privacy tab**: banner toggle, Google Consent Mode v2 toggle, script gating toggle, functional-consent-for-geo toggle, consent logging toggle, banner title/text, third-party data-sharing disclosure textarea, consent privacy URL, and Accept/Reject/Save button labels. Sanitizer allowlists updated for the new checkbox/textarea fields; `delete_account_url` option registered in Footer.
- **Footer legal links**: Privacy Policy, Terms of Service, Data Deletion (`delete_account_url`, default `/delete-account/`) and Cookie Settings button.

### Fixed - Regional SEO & Canonical
- **Regional page titles**: new `mobilenews_get_regional_seo_data()` shared by document `<title>` (`pre_get_document_title`) and meta tags, producing unique titles/descriptions per region and `rpage` (e.g. `Berita Regional Sulawesi Selatan | Site`, `... - Halaman 2 | Site`).
- **Regional canonical & pagination**: regional canonical now preserves `?region=` (explicit valid region) and `?rpage=`, with `rel="prev"`/`rel="next"` following the same URL builder (`mobilenews_get_regional_page_url()`); removed duplicate WordPress core `rel_canonical` when no SEO plugin is active.
- **Robots noindex**: Regional page requests with empty/invalid region, empty fallback results, generic fallback, or out-of-range/empty pagination (`?rpage=99`) now emit `noindex, follow` while valid region pages remain indexable.
- Shared `mobilenews_get_regional_page_data()` avoids duplicate regional queries between template and SEO head.

### Performance
- **Icons CSS purged**: `assets/css/icons.css` reduced from ~139 KB / 2,850 selectors to ~2 KB containing only the 18 `.ri-*` glyphs actually used, plus `@font-face` and base rules.
- **Fonts trimmed**: removed 7 unused `*-latin-ext.woff2` files and their `@font-face` blocks from `assets/css/fonts.css` (Latin subset only); font preloads adjusted.
- **JS minification & deferral**: added `terser` build (`npm run build` produces `assets/js/main.min.js`, ~17 KB) and enqueue prefers the minified file with `in_footer` + `strategy => 'defer'`.
- **LCP hero query dedupe**: `mobilenews_get_homepage_hero_query()` caches one `WP_Query` shared by the homepage LCP preload (`inc/performance.php`) and `template-parts/home/hero-grid.php`.
- **CLS ad-slot reservations**: `min-height` added for header/leaderboard, in-article/sidebar, and sticky-footer ad slots in `assets/css/main.css`; ad image markup now includes `width`/`height` attributes.

### Changed
- Theme header bumped to Version `2.13.0`, `Tested up to: 7.2`; README and POT updated.
- Removed raw header/footer script output from `header.php` / `footer.php`; scripts now emitted only through the consent-aware module.

### Verified
- PHP lint passes for all modified/new PHP files; `node --check` passes for `assets/js/main.js` and `assets/js/main.min.js`; `npm run build` succeeds.
- HTTP smoke tests: consent banner visible without cookie; header/footer scripts hidden without consent and in a payload; printed inline with analytics consent; Consent Mode default denied present; consent AJAX logs entries; `mobilenews_detect_geo` returns `403 consent_required` without Functional consent and success with it.
- Regional SEO checks: region/`rpage` titles, descriptions, canonical, `og:title` correct; single canonical tag; `noindex, follow` on invalid region, empty region, and out-of-range `rpage`.

## [2.12.1] - 2026-12-24
### Fixed
- **Regional page CollectionPage schema**: `mobilenews_output_schema()` now runs `mobilenews_archive_collection_schema()` when the Regional News page template (`page-regional.php`) is active, even though it is a singular page. The Regional page now emits a valid `CollectionPage` JSON-LD node with `about` → `Place` (province name, ISO code and coordinates) alongside the Organization, WebSite and BreadcrumbList nodes.
- Confirmed `geo.region`, `geo.placename`, `geo.position` and `geo.country` meta output and selected-province state on the Regional page.

## [2.12.0] - 2026-12-24
### Added - Powerful Automatic SEO, Schema & Geo Targeting
- **Automatic OG/Twitter image from featured image**: `mobilenews_get_og_image_data()` resolves in order: post/page featured image (full size with width, height, MIME type, alt) → first inline content image → Theme Option **Default OG Image** → Customizer fallback → site icon. Used by both `<meta property="og:image">` / `twitter:image` and NewsArticle JSON-LD, so every article with a featured image publishes that image.
- **Richer SEO head output** (`inc/seo.php`):
  - Pagination-aware canonical URLs for posts, pages, categories, tags, taxonomies, authors, dates, post type archives and search; `rel="prev"` / `rel="next"` on paged archives.
  - Full OpenGraph set (`og:image:secure_url`, `width`, `height`, `type`, `alt`), `article:published_time`, `article:modified_time`, `article:author`, `article:section`, `article:tag`.
  - Twitter card switches to `summary_large_image` when an image exists, with `twitter:image:alt` and optional `twitter:site` / `twitter:creator` from the new **Twitter/X Handle** option.
  - Author, search, 404 and archive titles/descriptions handled; `wp_robots` filter keeps `max-image-preview:large`, `max-snippet:-1`, `max-video-preview:-1` and forces `noindex, follow` on search results and 404 pages (filterable via `mobilenews_wp_robots`).
- **Expanded JSON-LD** (`inc/schema.php`):
  - `NewsMediaOrganization` (id, logo `ImageObject` with dimensions, `sameAs` from Social Media URLs, editorial `contactPoint` from Contact email/phone, postal address) output site-wide.
  - `WebSite` with `publisher` reference, `inLanguage`, description and `SearchAction` `EntryPoint`.
  - Richer `NewsArticle`: `@id`, `url`, ImageObject array from OG resolver, `thumbnailUrl`, `keywords`, `articleSection`, `wordCount`, `inLanguage`, `isAccessibleForFree` (false for premium posts), `contentLocation` Place from geo metadata, publisher logo dimensions.
  - `CollectionPage` + `ItemList` for archives/home, `CollectionPage` with `about` Place for the Regional News page, and `BreadcrumbList` extended to pages, authors and posts.
  - JSON-LD encoded with `JSON_HEX_TAG | JSON_HEX_AMP` to prevent script breakouts from titles.
  - Publisher logo resolver now prefers new **Publisher Logo URL** option → custom logo → site icon → default OG image (dimensions captured for schema).
- **New `inc/geo.php` module** (loaded before AJAX handlers):
  - 38-province Indonesian dictionary with ISO codes, coordinates, major cities/regencies and aliases (English names from IP providers + common abbreviations).
  - `mobilenews_geolocate_ip()` / `mobilenews_get_visitor_location()`: server-side ipwho.is lookup returning city, raw region, canonical province, country code, latitude/longitude with 12h transient cache; safe fallback on localhost/API failure.
  - Automatic post classification on save (`save_post_post`) using weighted scanning (title 6, terms 4, excerpt 3, content 1) with longest-match masking; stores `_mobilenews_geo_regions`, `_mobilenews_geo_cities`, `_mobilenews_geo_place`, `_mobilenews_geo_region_code`, `_mobilenews_geo_lat/lng`; existing posts backfilled 200 per admin request.
  - `mobilenews_get_regional_page_context()`: `?region=` → auto-detected province (if enabled) → default region fallback.
  - Tiered queries `mobilenews_query_regional_posts()` (geo meta → tag/category → national fallback on first page only) and `mobilenews_query_local_posts()` (city meta/tag → province meta/tag → national fallback).
  - Geo meta tags (`geo.region`, `geo.placename`, `geo.position`, `ICBM`, `geo.country`) for geo-tagged posts and Regional page.
  - New AJAX endpoint `wp_ajax_mobilenews_detect_geo` (logged-in/out) returning resolved visitor province/city.
- **Regional News template** (`page-regional.php`): now options-driven (coverage list, default region, per-page), auto-detects visitor province server-side, shows "detected automatically" badge, accessible labeled select, i18n-ready strings, custom accessible pagination, and meta/tag-aware queries with fallback notice only on first page.
- **Homepage Local News AJAX** (`mobilenews_get_local_news`): now uses the tiered geo query, configurable count and default city, server geolocation fallback, and localized fallback notice.
- **Theme Options → SEO**: Publisher Logo URL (Schema.org), Twitter/X Handle (@handle); updated SEO description explaining featured-image priority.
- **New Theme Options → Geo tab**: Enable Geo Targeting, Auto-Detect Visitor Region (IP), Auto-Classify Posts by Region, Default Region Fallback (province select), Region Coverage List (one per line, up to 60), Default City (fallback), Local News Count (1-12), Regional Page Posts Per Page (1-30).
- **Sanitizer & localization**: added `geo_enable`, `geo_auto_detect`, `geo_auto_tag` to boolean allowlist; clamped counts; line-normalized `geo_regions`; validated `geo_default_region`; localized `geo_enable`, `geo_auto_detect`, `geo_default_city`, `geo_default_region` to `mobilenews_ajax`.
- **Frontend JS** (`assets/js/main.js`): `fetchLocation()` stores region/region_code/country_code; local news falls back to configured default city; Regional "Detect location" button now calls `mobilenews_detect_geo` with client-side city fallback and keeps the button state accessible.

### Verified
- PHP lint passes for all modified/new files; `node --check assets/js/main.js` and `assets/js/admin.js` pass; `npm run build` succeeds.
- Geo backfill test classifies all test posts (Sulawesi Selatan / Luwu) correctly; region alias resolution covers English province names; local/regional queries return expected matches and fallbacks.
- Sanitizer round-trip verified for all new SEO/Geo fields (clamping, line normalization, empty coverage).
- Admin Theme Options render test confirms Geo tab + SEO fields with no warnings/fatals.
- HTTP smoke tests: single post `<meta property="og:image">` equals its featured image URL; `<head>` contains article meta, robots directives and valid JSON-LD (`Organization`, `WebSite`, `NewsArticle`, `BreadcrumbList`, `contentLocation`); archives contain `CollectionPage`/`ItemList`; Regional page renders detected/default region and geo meta; `/ads.txt`, manifest and service worker still return 200.

## [2.11.0] - 2026-12-24
### Added - Deep Customizability (Theme Options)
- **Header**: toggle today's date (`header_show_date`), toggle the Subscribe button (`header_show_subscribe`), custom Subscribe label (`subscribe_label`), live badge text (`livestream_badge_text`).
- **Footer**: About text (`footer_about`, multi-line via `wpautop`), toggle newsletter form (`footer_show_newsletter`), custom copyright (`footer_copyright`), Privacy/Terms URLs already wired.
- **Bottom Navigation**: enable/disable (`bottomnav_enable`), **auto-hide on scroll** (`bottom_nav_autohide`, now configurable in UI), labels/icons/URLs for Explore, Center and Trending items plus Home/Account labels; empty Explore URL keeps the drawer trigger.
- **Visual Style**: Secondary color, header background, body background (color pickers with defaults), border radius (0–2 rem, step 0.05), site max width (960–1920 px, step 10), heading/body font choices.
- **Homepage sections** (each configurable in toggle/title/count/offset):
  - Hero Grid + category, Category Spotlight (two categories), Local News title prefix.
  - Editor's Picks toggle, **title**, category, count.
  - Quick Read toggle, title, count, offset (default 9 / 6).
  - Latest News Stream toggle, title, count, offset (default 15 / 5; replaces overlapping hardcoded offset 10).
  - Homepage Newsletter box toggle, title, text.
- **Single Post**: toggles for progress bar, author meta, reading time, view count in meta, related posts (count + title), social share, tags, author bio box, newsletter CTA (custom title/text); **social share variant** (`compact` icon row / `full` labelled box) and **position** (`top` / `bottom` / `both`) wired in `single.php`, `template-narrow.php`, `template-fullwidth.php`.
- **Archive**: posts per page (1–50, default 10) applied to archive/search main queries and mirrored by the AJAX load-more endpoint; archive layout + excerpt toggle retained.
- **View tracking toggle**: `enable_views` disables server-side view counting, the single view badge, and popular/trending queries fall back gracefully (comment count for popular sort, newest posts for trending).
- **General**: default color scheme (`auto` follows OS, or force `light` / `dark`) applied in the inline head script, passed to `main.js` (`dark_mode_default`), and respected by the OS-change listener.
- **Mobile**: added hidden-input checkbox defaults so all toggles save reliably; removed the unused `mobile_compact_mode` field/tab.

### Fixed
- Restored missing Theme Options section callbacks (`SEO & OpenGraph`, `Trending Settings`) and removed the orphaned mobile section.
- `mobilenews_theme_field_numeric_cb` now respects `min`, `max`, `step`, `default` and guards non-array option values; `select` callback honors defaults.
- Sanitization: boolean allowlist extended for new toggles, select whitelists for share variant/position and default color scheme, clamping for archive per-page (1–50) and site width (960–1920), textarea-safe sanitization for `footer_about`, `contact_address`, and `single_newsletter_text`.
- `mobilenews_show_social_share()` bridges the legacy `mobilenews_show_social_share_bottom` theme_mod to the new `single_show_share` option; no direct legacy calls remain in templates.
- Homepage Latest News Stream load-more now uses the configured count/offset and hides when there is only one page; archive load-more uses the configured archive page size.
- `editors-picks.php` falls back to latest posts after the first 5 when the chosen/default category is empty; title is configurable.

### Verified
- PHP lint across all theme files passes; `node --check assets/js/main.js` and `assets/js/admin.js` pass; `npm run build` succeeds and `assets/css/tailwind.css` is up to date.
- Sanitizer round-trip test confirms booleans, whitelists, clamping, textarea newlines, and invalid-value fallbacks.
- HTTP smoke tests: front page, single post, archive/search, `/ads.txt`, manifest, service worker, and admin Theme Options tabs render without PHP notices/fatals.

## [2.10.0] - 2026-12-24
### Added — Google AdSense / Google Ads
- New **`inc/google-ads.php`** module:
  - Publisher ID normalization/validation (`ca-pub-XXXXXXXXXXXXXXXX`, accepts `pub-…` or raw 16 digits), filterable via `mobilenews_adsense_client_id`.
  - Automatic AdSense loader script enqueue (`adsbygoogle.js?client=…`) with `async crossorigin="anonymous"` attributes; optional **Auto Ads** page-level push (`enable_page_level_ads`).
  - `mobilenews_render_adsense_unit($slot)` renders responsive `<ins class="adsbygoogle">` units with `data-ad-client`, `data-ad-slot`, `data-ad-format` (auto/horizontal/rectangle/vertical) and `data-full-width-responsive`, followed by `adsbygoogle.push({})`.
  - Virtual **`/ads.txt`** endpoint (rewrite rule) serving `google.com, pub-XXXX, DIRECT, f08c47fec0942fa0` unless a physical ads.txt exists; toggleable.
- **Theme Options → Google Ads tab**: AdSense Publisher ID, Enable Auto Ads, Serve virtual ads.txt.
- **Ads tab**: each slot type now supports **Google AdSense** in addition to HTML/JS Code and Banner Image, with per-slot *AdSense Slot ID* and *Format* fields (shown/hidden automatically in `admin.js`).
- `ads-helper.php` renders the `adsense` type via the new helper; image ads get `loading="lazy" decoding="async"`.
- `ad-injection.php`: guards against frequency `0` (division by zero), caps in-article ads to 3 per article (`mobilenews_in_article_max_ads` filter).
- Sanitization added for publisher ID, slot IDs (digits only), formats (whitelist), and boolean toggles; code fields remain protected by `unfiltered_html`.
- Manual Google Ad Manager / AdSense snippets can still be pasted into any HTML/JS Code slot.

### Verified
- Tested with temporary publisher `ca-pub-1234567890123456`: homepage head contains AdSense loader with `async crossorigin="anonymous"`, Auto Ads push, and the header slot `<ins data-ad-slot="1234567890">`; single post contains the in-article rectangle unit (`data-ad-slot="9876543210"`, `data-ad-format="rectangle"`, `data-full-width-responsive="false"`); `/ads.txt` returns `google.com, pub-1234567890123456, DIRECT, f08c47fec0942fa0`. Test options removed afterwards.
- Version bumped to 2.10.0; README updated; translation template regenerated.

## [2.9.5] - 2026-12-24
### Changed
- **Original brand colors for every social media button**:
  - Share buttons (`template-parts/social-share.php`): Facebook `#1877F2`, X `#000000` (auto-inverted to white/black in dark mode), WhatsApp `#25D366`, LinkedIn `#0A66C2` — always colored (no longer neutral gray), white icon, subtle lift/brightness on hover. Applies to both `compact` and `full` variants.
  - Footer social icons (`footer.php`): brand-colored buttons — Facebook `#1877F2`, X black (white in dark), Instagram gradient (`#f09433 → #dc2743 → #bc1888`), YouTube `#FF0000`, TikTok black (white in dark).
  - Social Follow widget (`inc/widgets.php`): cards use solid brand backgrounds with white icon/label.
- Tailwind rebuilt with brand color/gradient utilities; verified with headless Chrome screenshot (single post share row shows blue Facebook, X, green WhatsApp, blue LinkedIn aligned with the author row).
- Version bumped to 2.9.5; translation template regenerated.

## [2.9.4] - 2026-12-24
### Changed
- **Redesigned social share component** (`template-parts/social-share.php`):
  - New default `compact` variant: icon-only circular buttons (36px) with brand-color hover, `role="group"` + `aria-label`, `title`, and accessible labels per network; no large box/heading.
  - `full` variant (boxed buttons with labels) preserved and selectable via `array('variant' => 'full')`.
- **Share buttons now aligned with the author byline**:
  - `single.php`: compact share group sits in the right side of the author/meta row alongside the "Ikuti" button (row is `flex-wrap` for mobile).
  - `template-narrow.php`: share buttons placed at the right end of the author row (`ml-auto` via `flex-1` info block).
  - `template-fullwidth.php`: share buttons appended to the centered author/date meta row separated by a divider.
  - Livestream templates keep using the compact variant in their header row.
- Tailwind rebuilt (new `size-9`, brand hover utilities); version bumped to 2.9.4; translation template regenerated. Verified with headless Chrome screenshot of a single post: share icons render in one line with author info and "Ikuti".

## [2.9.3] - 2026-12-24
### Fixed (dark mode switch)
- **`assets/css/icons.css` was unlayered**, so `.material-symbols-outlined { display:inline-block; font-size:24px }` overrode Tailwind's `hidden`, `dark:hidden`, `dark:block`, and icon size utilities. Result: moon *and* sun icons appeared together in the theme toggle, and icon sizing utilities were ignored. Icon class rules now live in `@layer base` (Material Symbols) and `@layer components` (Remix Icon); `@font-face` stays unlayered.
- **Dark mode switch hardened**:
  - Inline head script now toggles both `dark`/`light` classes, sets `colorScheme`, and safely falls back to `prefers-color-scheme` when `localStorage` is unavailable.
  - `main.js` `applyTheme()` updates `aria-pressed` (header toggles), `aria-checked` (drawer switch), `<meta name="theme-color">` (`#09090b` in dark, primary color in light), and dispatches `mobilenews:themechange`.
  - Follows OS `prefers-color-scheme` changes while the visitor has not chosen manually; syncs the theme across tabs via the `storage` event.
  - Drawer control is now `role="switch"` with `aria-checked`; header toggle icons marked `aria-hidden`/`focusable="false"`.
  - Added `color-scheme: light/dark` and `html` background (Theme Options bg / `#09090b`) in `@layer base` to avoid wrong scrollbar/form/overscroll colors.
- Verified with headless Chrome (CDP): light `iconDisplays=["inline-block","none"]`, dark `["none","block"]`, white button text `rgb(255,255,255)` on primary, body/header background switch, ARIA + `theme-color` + `localStorage` sync.
- Version bumped to 2.9.3; translation template regenerated.

## [2.9.2] - 2026-12-24
### Changed
- **Social share buttons moved to the top** of articles (below the title/author meta, before the featured image and body):
  - `single.php` — share block rendered once after the author/meta row, removed from below the article tags.
  - `template-fullwidth.php` and `template-narrow.php` — share block moved from the article footer to right below the header; narrow template footer keeps the tag list only.
  - `template-parts/social-share.php` accepts an optional `class` argument via `get_template_part()` for spacing (defaults to `mt-8 mb-12`). Livestream templates already render it at the top.
- Version bumped to 2.9.2.

## [2.9.1] - 2026-12-24
### Fixed
- **Invisible white text on primary buttons/links** (e.g. header "Langganan" button, card category badges, scroll-to-top icon): removed the `styles` block from `theme.json`. WordPress emitted an unlayered `a:where(:not(.wp-element-button)){color:var(--wp--preset--color--primary)}` (and fixed `body` font-family) global rule that overrode Tailwind `text-white` / font utilities. Link colors, fonts, and line-height are now handled only by the layered theme CSS + Theme Options variables.
- Local news fallback message now uses `col-span-full` so it spans the full grid width instead of occupying one column next to fallback cards (`inc/ajax-handlers.php`).
- Version bumped to 2.9.1.

## [2.9.0] - 2026-12-24
### Semantic HTML & Accessibility
- **Single landmark set per page**: search overlay no longer uses `<header>`/`<main>`/`<footer>`/`<h1>` inside the dialog (converted to `div`/`<h2>`), removing duplicate `<main>`/`<h1>` from every page.
- Homepage dynamic layout now has a screen-reader `<h1>`; static page builder mode renders its own content cleanly.
- Added semantic `<time datetime="…">` markup via `mobilenews_the_time()` / `mobilenews_get_time_html()` across cards, hero, editor's picks, category spotlight, quick-read, single, archive, regional, livestream, author, and page templates.
- Posts/cards wrapped in `<article>` (hero grid, editor's picks, category spotlight, homepage trending, author featured); heading hierarchy normalized (h1 page → h2 section → h3 cards/widgets; main sidebar widget title changed from h2 to h3).
- Breadcrumb/sidebar navs labelled; header navigation gets `aria-label="Navigasi utama"`, drawer nav gets `aria-label="Navigasi mobile"`; bottom nav already labelled.
- Decorative icon fonts get `aria-hidden="true"` + `focusable="false"` automatically in `main.js`; duplicate image links in cards set `tabindex="-1"` + `aria-hidden`.
- New `template-parts/content-none.php` with semantic empty state (used by `index.php`).
- Footer now renders the registered **Footer** menu location when assigned (`.footer-nav` layered styles); `wp_link_pages()` added to single/full-width/narrow templates; `index.php` uses `the_posts_pagination()`.

### Structural fixes
- `archive.php`: fixed two missing closing `</div>` tags in the archive header container.
- Removed nested `<aside>` wrappers in `archive.php` and `search.php` (`sidebar.php` already renders the aside landmark with grid column classes).
- `author.php` featured cards restructured to `<article><a>…</a></article>`; author queries avoid unneeded `SQL_CALC_FOUND_ROWS`.
- `404.php` latest query, widgets, livestream updates, related posts, and other non-paginated queries now set `no_found_rows => true`.

### Scalability / Framework conventions
- `functions.php` refactored into a **module manifest loader** (`mobilenews_load_modules()`), theme constants (`MOBILENEWS_VERSION`, `MOBILENEWS_DIR`, `MOBILENEWS_URI`), and `mobilenews_boot_updater()`; manual update check now checks `manage_options` + uses `wp_safe_redirect`.
- All `get_template_directory()/get_template_directory_uri()` asset/include references in `/inc` replaced with `get_theme_file_path()/get_theme_file_uri()` so child themes can override modules/assets.
- Added `add_theme_support('wp-block-styles')`; widgets file include guarded with `file_exists()`.
- Template helpers added: `mobilenews_get_primary_category()`, `mobilenews_get_time_html()`, `mobilenews_the_time()`.
- Version bumped to 2.9.0; README updated; translation template regenerated.

## [2.8.0] - 2026-12-24
### Added
- **Newsletter admin screen** (`inc/newsletter-admin.php`, submenu under Mobile News → Newsletter): subscriber count, paginated-safe table, remove single subscriber, clear all, and CSV export (UTF-8 BOM, nonce + `manage_options` protected). Admin assets now load on all Mobile News admin screens (Theme Options, RSS Import, Newsletter).
- Newsletter widget/shortcode/admin note clarifying local capture vs. external email marketing import.

### Fixed
- `searchform.php`: replaced double `uniqid()` (mismatched `for`/`id`) with a single `wp_unique_id()` field id; escaped search value and translated labels.
- Mobile menu walker: removed duplicate `class` attribute on links (merged to a single class list), escaped menu titles/classes/icons, added `aria-current="page"` for current items, and `type="button"`, `aria-expanded`, `aria-label`, `aria-hidden` on submenu toggles/icons.
- Mega menu walker: escaped menu/mega-post titles, links, dates; merged `aria-current`; uses `the_post_thumbnail` (srcset/sizes) for mega-post images; guards `$args` before/after access.
- Search overlay/mobile drawer accessibility: focus trap while open, initial focus moves into dialog/drawer, focus returns to toggle on close, `aria-hidden` state toggling, `role="dialog"`/`aria-modal`/`aria-label` on drawer.
- `404.php`: removed inline `onclick="history.back()"` (now `data-history-back` handler in `main.js`), added posts-page fallback when no posts page is set, `aria-hidden` icons.
- Escaped/trimmed excerpts in `content-card.php`, `content-search.php`; `content-search.php` now uses `the_post_thumbnail` with sizes; `content.php` escapes date; `comments.php` escapes comment titles.
- GitHub updater: validates HTTP response code and JSON payload (requires `tag_name` + `zipball_url`), safer install-directory move with existence check.
- Widget inline icon style replaced with Tailwind utility classes.

### Changed
- Version bumped to 2.8.0; translation template regenerated; README updated.

## [2.7.0] - 2026-12-24
### Fixed (CSS cascade & visual regressions)
- **Cascade layer refactor**: `style.css`, `assets/css/main.css`, `assets/css/blocks.css`, and the inline Theme Options CSS now live in `@layer base` / `@layer components`, so Tailwind v4 utilities (in `@layer utilities`) always win. Previously unlayered legacy CSS overrode utilities and inline settings.
- Fixed forced **Lora/Inter fonts**: legacy `:root` font variables in `main.css` no longer override the Theme Options heading/body font selection.
- Fixed forced **blue primary color** (`#007bff`) on section accents/pagination/admin; legacy components now use `var(--color-primary)`.
- Fixed **`.widget-title` white text** making sidebar widget titles invisible in light mode (legacy rule removed; Tailwind utilities on the widget title handle styling).
- Fixed **`.site-header` legacy override** (forced sticky/padding/box-shadow/background) that broke the sticky-header toggle and dark-mode header background; header background option now applied via `bg-[var(--bg-header)]/95` utility.
- Fixed **body/header background & dark mode**: `body_bg` option applied via `bg-[var(--bg-light)]` utility, dark mode utilities no longer overridden by unlayered rules.
- Removed dead legacy CSS (hero/news-card/site-footer/floating-glass-bar/glass-overlay duplicates, duplicate `.section-title`, duplicate pagination blocks, unused flex helpers, `.rounded-*` mobile overrides) — `main.css` reduced from ~900 lines to the components actually used.
- Unified pagination into `style.css` using theme primary color + visible `:focus-visible` rings; removed automatic `prefers-color-scheme` dark override (dark mode is class-based only).
- Mobile radius adjustments now work through CSS variables (`--radius-3xl`, `--radius-4xl` overridden in a `max-width: 768px` media query), and `@theme` defines `--radius-4xl` from the radius token.
- Removed duplicated `<style>` blocks from livestream templates; moved `.video-container`, `.chat-container`, `.livestream-bg`, `.live-indicator` into layered `main.css`.
- Added global `prefers-reduced-motion` handling (disables ticker, pulse, lift, transitions), `:selection` color, and `:target` scroll margin under the sticky header.

### Changed
- Admin stylesheet (`admin.css`) rescoped to `.mobilenews-admin-wrap` (no leakage into WP media/color picker), uses theme primary color, adds `body.folded` save-bar offset, responsive breakpoints, focus-visible states, reduced-motion support, and a proper `.mobilenews-update-card` style (replacing non-functional Tailwind-like classes in admin markup).
- Block editor styles now load `tailwind.css`, `fonts.css`, and `icons.css` together with theme `main.css`/`blocks.css` so block patterns and blocks render like the frontend.
- README/version bumped to 2.7.0.

## [2.6.0] - 2026-12-24
### Added
- **Self-hosted text fonts**: all selectable families (Epilogue, Inter, Noto Sans, Roboto, Open Sans, Lora, Merriweather) are bundled as variable woff2 (`assets/fonts/google/*`, latin + latin-ext) with `assets/css/fonts.css`; `fonts.googleapis.com` / `fonts.gstatic.com` requests removed; heading font latin subset preloaded. Font-level preconnect hints removed from header.
- **Paywall membership integrations** (`inc/paywall.php`): auto-detects active memberships from Paid Memberships Pro, Restrict Content Pro, MemberPress, WooCommerce Subscriptions, and WooCommerce Memberships; filterable via `mobilenews_user_is_member`.
- **Lightweight PWA** (`inc/pwa.php`): rewrite-based `/mobilenews-manifest.json` (site name, theme color, site icon 192/512 or screenshot fallback) and `/mobilenews-sw.js` (stale-while-revalidate for static assets, network-first navigation with offline fallback, admin/REST/AJAX excluded). Manifest link + theme-color meta in `<head>`; service worker registered from `main.js` on secure contexts only. Toggle in Theme Options → General: "Enable PWA".
- **Translations**: `languages/mobilenews.pot` generated with WP-CLI (`wp i18n make-pot`).

### Changed
- Version bumped to 2.6.0; README updated (self-hosted fonts, PWA, membership integrations, i18n workflow).

## [2.5.0] - 2026-12-24
### Added
- **Article view counter** (`inc/views.php`): server-side view tracking with per-visitor throttle (6h), bot filtering, and `_mobilenews_views` meta.
- **Trending by real views**: `mobilenews_trending_query()` used by homepage sidebar, Trending widget, and author dashboard; viewed posts ordered by views, filled with latest posts; `?sort=popular` on archives now orders by views via SQL clause (falls back to comment count before any views exist).
- **Self-hosted icon fonts** (`assets/fonts/` + `assets/css/icons.css`): Material Symbols Outlined and Remix Icon no longer loaded from Google/CDN.
- **LCP image preload** on single posts and homepage hero with `imagesrcset`/`imagesizes` + `fetchpriority`.
- **Gutenberg block patterns** (`inc/block-patterns.php`): Newsletter CTA, Poin Penting, Kutipan Redaksi + `[mobilenews_newsletter]` shortcode.
- **GitHub Actions CI** (`.github/workflows/ci.yml`): PHP lint, Tailwind build freshness check, JS syntax check.

### Changed
- Hero, category spotlight, editor's picks, news stream, author page, page template, and regional images now use `the_post_thumbnail()` with proper sizes/srcset instead of raw `full` images.
- Author page now shows real author data (post count, member since year, role, RSS feed link) and no longer uses fake follower/award numbers, random posts, or dead follow/share buttons.
- Widgets: Newsletter widget posts to the real subscribe handler; Social Follow widget uses configured social URLs (no fake follower counts or `#` links); Author Bio widget uses real author archive/website links and escaped bio.
- Editor's Picks fallback offset aligned with the 5-post hero (prevents duplicate stories).
- Search result count formatted with `number_format_i18n`; excerpts are escaped and trimmed.
- README/version bumped to 2.5.0.

## [2.4.0] - 2026-12-24
### Added
- Compiled Tailwind CSS v4 build pipeline (`npm run build` → `assets/css/tailwind.css`) with typography & forms plugins; replaced the production Tailwind CDN.
- Newsletter subscription handler (`admin-post.php` → `mobilenews_subscribe`) with nonce, honeypot, rate limit, and email validation; wired into footer, homepage, article CTA, regional page, and special templates.
- Footer column 3 widget area is now rendered.

### Changed
- `main.js` rewritten in vanilla JS (jQuery dependency removed); geo/weather lookups run only when a weather widget or local news section exists and are cached per session.
- Category filter chips, load more, search overlay, mobile drawer, dark mode, and sticky ad close all work without jQuery.
- Header, footer, search overlay, and buttons now include accessible labels/ARIA attributes.
- `page-submit-news.php` and `page-author-dashboard.php` now use the theme header/footer, theme colors, and site branding instead of standalone HTML with hardcoded "WartaWarga"/"WartaDash".
- Author dashboard now shows real statistics (published posts, drafts/pending, role) instead of random view counts.
- Special templates no longer load a second Tailwind CDN/config or hotlink placeholder images.
- Google Fonts are consolidated into a single request with per-font weight support.
- RSS Import settings are sanitized and imported content is filtered through `wp_kses_post`; cron is cleared on theme switch.
- The "Ikuti" button now links to the author archive; bottom nav Explore opens search and Trending falls back to popular posts.

### Fixed
- Removed duplicate `NewsArticle` JSON-LD (now only from `inc/schema.php`) and duplicate reading progress bar markup.
- SEO output (meta description, canonical, Open Graph, Twitter Card, JSON-LD) now backs off automatically when Yoast, Rank Math, AIOSEO, SEOPress, or The SEO Framework is active; canonical URLs handle pagination.
- Geolocation AJAX now validates IPs, uses HTTPS (`ipwho.is`) with timeout and transient cache instead of plain HTTP `ip-api.com`.
- Citizen news submission hardened: honeypot, per-IP rate limit, optional reCaptcha, image-only uploads (max 5MB), server-side validation, safe redirect, admin email notification, submitter meta.
- Premium/paywall check now requires `edit_posts` or `read_premium_content` (filterable) instead of any logged-in user; premium bodies are also blanked in the REST API.
- Breadcrumb titles, search queries, and social share URLs are properly escaped.
- Theme options: removed duplicate `archive_layout` registration and added missing API & Analytics tabs; sanitization is now type-aware (allowlist for booleans, numbers, colors, fonts, URLs, raw code).
- Removed unused `orderby => rand` fallback on the homepage trending query.
- Updated version to 2.4.0.

## [2.3.0] - 2026-03-21
### Added
- **Bottom Navigation Theme Options:** Enable/disable bottom nav and configure labels, URLs, and center button icon directly from the theme admin panel.
- New **Bottom Nav** tab added to the Mobile News settings page.

## [2.2.2] - 2026-03-21
### Added
- Maintenance update and version bump.
- Minor UI refinements in documentation and theme settings.

## [2.2.1] - 2026-03-21
### Fixed
- **CRITICAL**: Fixed Ads Management settings not saving because the tab was rendered outside the main form.
- Improved ad rendering logic with better concatenation and fallback support.
- Cleaned up debug diagnostics from the frontend.

## [2.2.0] - 2026-03-20
### Added
- **Global Feature Integration:** Fully interconnected v2.x features.
- **Dynamic Header Action:** New "Live Stream" button in header (desktop/mobile).
- **Sticky Header Control:** Enable/disable sticky header from admin.
- **Unified Breadcrumbs:** Centralized `mobilenews_breadcrumbs()` in `inc/template-tags.php`.
- **Template Consistency:** Custom templates (Full-Width, Narrow, Livestream) now support global navigation features.
- **YouTube API Integration:** Added support for YouTube API Key & Channel ID in theme options for future automation.

## [2.1.0] - 2026-03-21
### Added
- **Livestream Theme Options:** New dedicated tab to manage Video and Chat embeds.
- **Global Live Status Toggle:** Control the "LIVE" badge site-wide from admin.
- **Customizable Badge Text:** Change the live indicator text easily.
- **Safe HTML Support:** Whitelisted livestream embeds for iframes and scripts.

## [2.0.0] - 2026-03-21
### Added
- **Livestream Page Template:** Specialized layout for live video coverage.
- **Cinematic Dark Mode:** Dark-themed player area for streaming.
- **Blinking LIVE Indicator:** Dynamic CSS-animated badge for live status.
- **Live Side Column:** Combined video and update/chat feed on desktop.

## [1.9.0] - 2026-03-21
### Added
- **Custom Page & Post Templates:** New selectable templates for custom layouts.
- **Full-Width Template:** Cinematic 1440px layout without sidebar.
- **Narrow Reading Template:** Center-aligned 720px layout for focused reading.

## [1.8.0] - 2026-03-21
### Added
- **Premium Related Posts:** Modern design for related posts section using Tailwind CSS.
- **Archive Navigation:** Clickable thumbnails and enhanced metadata on all archive pages (Category, Tag, Author).
- **Metadata Upgrade:** Linked category labels and author names on all post cards.

### Fixed
- **Query Stability:** Improved global post handling in `single.php`.
- **Card Consistency:** Unified grid/list card templates in `content-card.php`.

## [1.7.0] - 2026-03-20
### Added
- **Clickable Image Engine:** All post thumbnails on homepage are now fully clickable.
- **Fixed Desktop Layout:** Implemented 1440px boxed layout for premium desktop experience.
- **Modern News Stream:** Standardized "Berita Terbaru" template (`content-stream.php`).
- **AJAX Offset Fix:** Resolved duplicate post issues in "Load More" functionality on the homepage.

---
*Generated by Antigravity AI*
