# Mobile News Theme

A dynamic, modern, and SEO-optimized WordPress news theme with Geo-targeting capabilities.

**Version:** 2.13.0  
**Requires:** WordPress 6.0+  
**Tested up to:** WordPress 7.2  
**Requires PHP:** 7.4+

---

## ✨ Features

### Core Functionality
- **Tailwind CSS v4** - Compiled utility-first CSS (`npm run build` → `assets/css/tailwind.css`), no runtime CDN
- **Dark Mode** - Automatic and manual dark/light theme switching
- **Responsive Design** - Mobile-first, fully responsive layout
- **SEO Optimized** - Rich JSON-LD automation (NewsArticle, Organization, WebSite, CollectionPage/ItemList, Breadcrumbs), automatic featured-image OpenGraph/Twitter cards, article meta, regional canonical/title/pagination handling, and refined robots directives
- **Geo-Targeting** - Automatic province detection across 38 Indonesian provinces, geo meta tags, region-aware schema, automatic post geo-classification, and AJAX-powered local news based on user location
- **Privacy & Consent** - Cookie consent banner with granular categories (Functional, Analytics, Marketing), Google Consent Mode v2 defaults, script gating until consent (header/footer tracking codes and AdSense loader), server-side consent log with salted IP hashes, and WordPress Privacy Tools exporter/eraser plus suggested policy content
- **Speed Sovereignty** - Aggressive bloat removal, script deferral, minified `main.min.js` with deferred loading, LCP preload sharing one hero query, trimmed unused icon selectors / latin-ext font subsets, ad-slot CLS reservations, and self-hosted assets
- **E-E-A-T Ready** - Transparent author bios, "Last Updated" timestamps, and reading time estimates
- **Premium Iconography** - Remaining used Remix Icon glyphs self-hosted (purged unused selectors)

### Homepage
- Hero grid section with featured posts (3 posts layout)
- Local news section with geolocation detection
- Category sections with "Berita Terbaru"
- Newsletter subscription component
- Breaking News ticker with auto-scroll animation
- **Ad Integrations:** Header Leaderboard (728x90) and Sidebar Rectangle (300x250)
- **Consent-aware loading** - Header/footer scripts and AdSense loader wait for the appropriate consent category; ad slots reserve height to prevent layout shift
- **Editor's Picks:** Curated selection of top stories

### Single Post
- Reading progress bar
- Sticky social share sidebar
- Author bio with follow button
- Related news section
- Newsletter CTA box
- Comment system integration

### Archive & Category Pages
- Featured card for first post
- Tag-based filter chips with AJAX filtering
- Infinite scroll / Load More button
- Author avatars and timestamps

- **Theme Options Privacy tab** - Enable banner, Google Consent Mode v2, script gating, functional consent for location/weather, consent logging, banner title/text/disclosure, privacy URL and button labels
- **Footer** - Privacy Policy, Terms of Service, Data Deletion links and "Cookie Settings" reopen control

### Special Pages
- Regional news page (`page-regional.php`)
- Citizen journalism submission (`page-submit-news.php`)
- Author dashboard (`page-author-dashboard.php`)
- Live streaming page (`page-live-streaming.php`)

### Widgets
- **Weather Widget** - OpenWeatherMap integration
- **Trending Posts** - Comment-count based popularity
- **Post List** - Recent/category posts with thumbnails

### Navigation
- Mega menu with category dropdowns
- Mobile hamburger menu with sticky bottom share bar
- Search overlay with live suggestions
- Modernized 404, Search, and Archive templates
- **Citizen News Submission** - Public frontend form for community reporting

### 💰 Monetization
- **Ads Manager** - Integrated admin panel for managing ad codes/images
- **Ad Slots** - Pre-defined locations: Header, Sidebar, Before Content, After Content
- **Dummy Ads** - Auto-fallback to placeholders for setup/testing

---

## 📁 File Structure

```
mobilenews/
├── src/
│   └── tailwind.css        # Tailwind v4 source (theme tokens + @source)
├── assets/
│   ├── css/
│   │   ├── tailwind.css    # Compiled Tailwind output (npm run build)
│   │   ├── fonts.css       # Self-hosted variable text fonts (latin subset)
│   │   ├── icons.css       # Material Symbols + used Remix Icon glyphs
│   │   ├── admin.css       # Admin panel styling
│   │   ├── blocks.css      # Block styles
│   │   └── main.css        # Main frontend styles
│   ├── fonts/              # Local icon fonts (woff2/woff)
│   │   └── google/         # Local text fonts (variable woff2, latin subset)
│   └── js/
│       ├── admin.js        # Admin panel scripts
│       └── main.js         # Frontend JavaScript source (vanilla, no jQuery)
│       └── main.min.js     # Minified production bundle (terser, enqueued deferred)
├── .github/workflows/ci.yml # PHP lint + Tailwind build + JS check
├── inc/
│   ├── ads-helper.php      # Ad slot rendering helper
│   ├── ad-injection.php    # In-article ad injection
│   ├── ajax-archive.php    # AJAX archive filter & load more
│   ├── ajax-handlers.php   # Local news AJAX, citizen submission, newsletter
│   ├── block-patterns.php  # Gutenberg patterns + newsletter shortcode
│   ├── block-styles.php    # Gutenberg block styles
│   ├── consent.php         # Cookie consent banner, Consent Mode v2, gating, privacy tools
│   ├── views.php           # View counter + trending helper
│   ├── class-github-updater.php
│   ├── class-mobilenews-mega-menu-walker.php
│   ├── class-mobilenews-mobile-walker.php
│   ├── enqueue-scripts.php # Asset & font enqueueing
│   ├── geo.php             # Geo targeting: provinces, IP lookup, auto-classification, regional/local queries
│   ├── google-ads.php      # Google AdSense loader, units, virtual ads.txt
│   ├── newsletter-admin.php # Subscriber list, CSV export, remove/clear
│   ├── paywall.php         # Premium content restriction + membership detection
│   ├── performance.php     # Speed, preload, bloat removal
│   ├── pwa.php             # Manifest + service worker endpoints
│   ├── rss-import.php      # RSS importer + cron
│   ├── schema.php          # JSON-LD: Organization, WebSite, NewsArticle, CollectionPage, Breadcrumbs
│   ├── seo.php             # Meta tags, OG/Twitter (featured image priority), article meta, robots, canonical
│   ├── template-tags.php   # Breadcrumbs, YouTube live helper
│   ├── theme-options.php   # Admin theme settings
│   ├── theme-query.php     # Sorting & reading time
│   ├── theme-setup.php     # Theme supports, menus, widgets
│   └── widgets.php         # Custom widgets
├── template-parts/
│   ├── home/               # Homepage sections (hero, picks, stream, ...)
│   ├── content.php         # Default content template
│   ├── content-card.php    # Post card component
│   ├── content-stream.php  # News stream row
│   ├── content-search.php  # Search results item
│   ├── search-overlay.php  # Search overlay modal
│   └── social-share.php    # Share buttons
├── 404.php                 # 404 error page
├── archive.php             # Archive/category template
├── author.php              # Author page template
├── comments.php            # Comments template
├── footer.php              # Site footer
├── front-page.php          # Homepage template
├── functions.php           # Theme bootstrap
├── header.php              # Site header
├── index.php               # Blog page fallback
├── page*.php               # Custom page templates (regional, submit, dashboard, live)
├── search.php              # Search results page
├── searchform.php          # Search form
├── sidebar.php             # Sidebar template
├── single.php              # Single post template
├── template-*.php          # Selectable page templates
├── languages/
│   └── mobilenews.pot      # Translation template
├── package.json            # Tailwind build scripts
├── style.css               # Theme header & base CSS
└── screenshot.jpg          # Theme preview image
```

---

## ⚙️ Configuration

### Theme Options (Admin Panel)

Navigate to **Mobile News** in the WordPress admin menu.

| Tab | Settings |
|-----|----------|
| **General** | Sticky header, PWA, header date toggle, default color scheme (auto / light / dark) |
| **Homepage** | Toggle and customize Hero Grid, Category Spotlight, Local News, Editor's Picks, Quick Read, Latest News Stream (title, count, offset), and Newsletter box |
| **Style** | Primary/secondary/header/body colors, border radius, site width, heading/body font |
| **SEO** | Default Open Graph image URL (fallback only), Publisher Logo URL (Schema.org), Twitter/X handle |
| **Geo** | Enable geo targeting, IP auto-detection, post auto-classification, default region fallback, custom coverage list, default city, local news count, regional posts per page |
| **Single Post** | Progress bar, author meta/bio, reading time, view count + view tracking toggle, related posts (count/title), social share (show, variant, position), tags, newsletter CTA (toggle/title/text) |
| **Archive** | Archive layout, excerpt toggle, posts per page (also applies to search results and AJAX load more) |
| **Livestream** | Global live status, badge text, video/chat embeds, YouTube API key + channel ID |
| **Features** | Live streaming, Citizen news, Subscribe URL and header subscribe button/label |
| **Social Media** | Facebook, Twitter, Instagram, YouTube, TikTok URLs |
| **Contact** | Email, Phone, Office address |
| **Footer** | About text, newsletter form toggle, copyright, Privacy & Terms URLs |
| **Bottom Nav** | Enable/disable, auto-hide on scroll, per-item labels, icons and URLs |
| **API / Analytics** | Google Maps & OpenWeatherMap keys, header/footer scripts |
| **Ads / Google Ads** | Per-slot ad type (HTML/JS, image, AdSense), AdSense publisher ID, Auto Ads, virtual ads.txt |
| **Ticker / Trending / Updates** | Breaking news ticker (category, count), trending category, GitHub updater |

All checkboxes include a hidden `0` field so unchecking saves reliably, and the sanitizer clamps numeric ranges and whitelists colors, URLs, fonts and select values. Toggles that default to "on" preserve the theme's existing behaviour for fresh installs and upgraded databases alike.

### Navigation Menus
- **Primary Menu** - Main header navigation (supports mega menu)
- **Footer Menu** - Footer navigation links

### Widget Areas
- **Main Sidebar** - Appears on single posts and archives
- **Footer Column 1** - Branding/About section
- **Footer Column 2** - Category links
- **Footer Column 3** - Company/Contact info (shown when column 2 is empty)

### Newsletter
All newsletter forms (footer, homepage, article CTA, regional page, widget, `[mobilenews_newsletter]` shortcode) post to `admin-post.php?action=mobilenews_subscribe` (nonce, honeypot, rate limit, email validation) and store emails in the `mobilenews_subscribers` option.
Manage them under **Mobile News → Newsletter**: view count, remove a subscriber, clear the list, or export CSV (UTF-8 BOM) for import into Mailchimp/Brevo/Kit/etc.

### Google AdSense / Google Ads
1. **Theme Options → Google Ads**: paste your publisher ID (`ca-pub-XXXXXXXXXXXXXXXX`; `pub-…` or 16 digits are normalized automatically).
   - *Enable Auto Ads (page-level)* adds the Auto Ads push (`enable_page_level_ads`) — enable Auto Ads in your AdSense dashboard too.
   - *Serve virtual ads.txt* serves `/ads.txt` → `google.com, pub-XXXXXXXXXXXXXXXX, DIRECT, f08c47fec0942fa0` unless a physical `ads.txt` exists at the site root.
2. **Theme Options → Ads**: for each slot choose type **Google AdSense**, then fill:
   - *AdSense Slot ID* — numeric `data-ad-slot` from AdSense → Ads → By ad unit,
   - *AdSense Format* — Responsive (Auto), Horizontal, Rectangle, or Vertical.
3. Slots supported: header, below ticker, sidebar, after title, after content, in-article, homepage mid, sticky footer.
4. The loader `adsbygoogle.js?client=…` (async, crossorigin) is enqueued automatically in `<head>` when a valid publisher ID exists.
5. HTML/JS Code slots still accept any manual snippet (Ad Manager, DoubleClick, sponsored banners, etc.).

Hooks/filters: `mobilenews_adsense_client_id` (override client ID), `mobilenews_in_article_max_ads` (default 3), `mobilenews_render_adsense_unit($slot)` (render a unit programmatically).

### Citizen News Setup
1. Create a new page (e.g., "Submit News").
2. Assign the **"Citizen News Submission"** template to it.
3. The form will appear automatically on the frontend.
4. Submissions are saved as **Drafts** in the Posts menu for editorial review and the admin email is notified.
5. Optional: fill reCaptcha Site Key + Secret Key in Theme Options → API to require reCaptcha on submissions.

### Premium Content
Mark a post as premium from the post editor sidebar. Access is granted to:
- users with `edit_posts` (editors/authors/admin) or the `read_premium_content` capability,
- active members detected automatically from **Paid Memberships Pro**, **Restrict Content Pro**, **MemberPress**, **WooCommerce Subscriptions**, or **WooCommerce Memberships**,
- any custom rule hooking `mobilenews_user_can_read_premium` (or `mobilenews_user_is_member`).

### PWA
Toggle under **Theme Options → General → Enable PWA**. When enabled, the theme exposes:
- `/<site>/mobilenews-manifest.json` — app name, theme color, icons (site icon 192/512 or theme screenshot fallback),
- `/<site>/mobilenews-sw.js` — service worker: stale-while-revalidate for static assets, network-first navigation with an inline offline fallback. HTML articles, wp-admin, REST, and admin-ajax are never cached.

The service worker registers only on secure contexts (HTTPS or localhost). Rewrite rules flush automatically on theme activation and on first admin load after update.

### Translations
`languages/mobilenews.pot` is included. Regenerate after changing translatable strings:

```bash
wp i18n make-pot . languages/mobilenews.pot --domain=mobilenews --skip-js --exclude=node_modules
```

---

## 🎨 Customization

### Theme Customizer
Access via **Appearance → Customize**:
- Primary color
- Secondary color
- Header background
- Body background

### Tailwind Build

The theme ships with a prebuilt `assets/css/tailwind.css`. After changing template classes, rebuild it:

```bash
npm install        # first time only
npm run build      # one-off minified build
npm run dev        # watch mode during development
```

Theme tokens (colors, fonts, radius) live in `src/tailwind.css` via `@theme`. The active `primary`, font, radius and width values are still injected from Theme Options as CSS variables.

### Template Semantics & Structure

Landmark contract (one per page):
- `header.php` → `<header class="site-header">` with `<nav aria-label="Navigasi utama">`; mobile drawer is a `role="dialog"` with `<nav aria-label="Navigasi mobile">`.
- Each template renders exactly one `<main id="main-content">`; the search overlay uses `div` elements and an `<h2>` inside the dialog so no duplicate landmarks/`h1` exist.
- `sidebar.php` renders the single `<aside id="secondary">` landmark (templates must not wrap it in another `<aside>`).
- `footer.php` → `<footer>` with footer widgets, optional `<nav aria-label="Menu footer">` (Footer menu location), and bottom mobile nav.

Heading hierarchy: one `<h1>` per page (homepage dynamic layout provides a screen-reader `<h1>`), `<h2>` for sections, `<h3>` for cards/widgets, `<h4>` only nested under `<h3>`.

Dates render through `mobilenews_the_time('human'|'date', $class)` → `<time datetime="ISO8601">`. Cards are `<article>` elements. Decorative icon-font glyphs are hidden from assistive tech automatically in `main.js`.

### Module Loader & Child Theme Scalability

`functions.php` only defines constants (`MOBILENEWS_VERSION`, `MOBILENEWS_DIR`, `MOBILENEWS_URI`), loads `inc/` modules via a manifest in dependency order, and boots the updater. All module/asset paths use `get_theme_file_path()` / `get_theme_file_uri()`, so a child theme can override any file in `inc/` or `assets/` by mirroring its path.

Template helpers live in `inc/template-tags.php`: `mobilenews_get_primary_category()`, `mobilenews_get_time_html()`, `mobilenews_the_time()`, `mobilenews_breadcrumbs()`, `mobilenews_is_youtube_live()`.

Non-paginated `WP_Query` calls use `no_found_rows => true`; paginated main loops rely on the WordPress main query.

### CSS Architecture & Layers

Tailwind v4 emits native cascade layers: `theme, base, components, utilities`. All custom CSS is layered so utilities always win:

| Layer | Files | Contents |
|-------|-------|----------|
| unlayered | inline `:root` vars from Theme Options | `--color-primary`, `--primary-color`, `--font-heading`, `--font-body`, `--radius-md`, `--site-max-width` |
| `base` | `style.css`, `assets/css/main.css`, inline base block | WP alignment/caption classes, CSS variables, element defaults, reduced-motion, mobile radius container query vars |
| `components` | `style.css`, `assets/css/main.css`, `assets/css/blocks.css` | `.container`, `.section-title`, `.hover-lift`, ticker, mobile drawer/bottom nav, livestream, block styles, pagination |
| `utilities` | `assets/css/tailwind.css` | Tailwind utilities generated from `src/tailwind.css` |

Rules for contributors:
- Put design tokens in `src/tailwind.css` (`@theme`) or `main.css` (`@layer base` variables).
- Never write unlayered CSS in theme files — it will override Tailwind utilities (including dark-mode variants and Theme Options).
- Icon font class rules live in `assets/css/icons.css` inside `@layer base` / `@layer components` — never leave `.material-symbols-outlined` unlayered or it will override `hidden`/`dark:block`/`text-*` utilities.
- Dark mode: `html.dark` class (inline head script prevents FOUC, honoring **Theme Options → General → Default Color Scheme**), toggles in `main.js` (`#theme-toggle`, `#theme-toggle-mobile`, `#drawer-theme-toggle`), stored in `localStorage.theme`, follows OS preference when the default is `auto` until the visitor chooses manually, syncs across tabs, and dispatches `mobilenews:themechange`.
- Do **not** add a `"styles"` block to `theme.json`. WordPress prints theme.json styles as unlayered CSS (e.g. `a:where(:not(.wp-element-button)){color:...}` and `body{font-family:...}`) which beats Tailwind utilities and made white text on primary buttons/badges invisible. Typography/link colors live in `main.css` + Theme Options inline variables instead.
- Rebuild Tailwind after changing template classes: `npm run build`.
- Block editor loads `tailwind.css`, `fonts.css`, `icons.css`, `main.css`, and `blocks.css` so patterns/blocks match the frontend.

Key variables (in `assets/css/main.css` `@layer base`):

```css
:root {
  --primary-color: var(--color-primary, #168098);
  --primary-dark: color-mix(in srgb, var(--primary-color) 82%, #000);
  --font-heading: 'Epilogue', system-ui, sans-serif;
  --font-body: 'Noto Sans', system-ui, sans-serif;
  --container-width: 1440px;
  --gap-md: 1.5rem;
  --radius-3xl / --radius-4xl (overridden to 1rem / 1.5rem on mobile)
  --safe-area-bottom: env(safe-area-inset-bottom, 0px);
}
```

---

## 🔌 External Dependencies

| Resource | Purpose |
|----------|---------|
| Compiled Tailwind CSS (`assets/css/tailwind.css`) | Utility-first CSS framework |
| Self-hosted text fonts (`assets/fonts/google/`, `assets/css/fonts.css`) | Typography — 7 variable families, latin subset (no Google Fonts requests) |
| Self-hosted Material Symbols + Remix Icon (`assets/fonts/`, `assets/css/icons.css`) | Used icon glyphs self-hosted (no icon CDN requests) |
| OpenWeatherMap API / Open-Meteo | Weather widget data (Open-Meteo fallback, no key needed) |
| ipapi.co / ipwho.is | Optional client geolocation and cached server-side IP lookup (city, region/province, country, coordinates) |

---

## 📝 Development Notes

### AJAX Endpoints
- `wp_ajax_get_local_news` - Fetch location-based news (city → province → national fallback, geo meta + tag/category matching, count from Geo options)
- `wp_ajax_mobilenews_detect_geo` - Resolve the visitor's canonical Indonesian province (server-side IP lookup, cached via transient)
- `wp_ajax_mobilenews_filter_archive` - Archive tag filter + load more (also used on homepage)
- `admin_post_mobilenews_subscribe` - Newsletter subscription form handler
- `admin_post_submit_citizen_news` - Citizen news submission handler (draft, rate-limited, image-only upload)

### JavaScript Functions
- Dark mode toggle
- Breaking news ticker animation
- Weather widget initialization
- Search overlay functionality
- Reading progress bar
- Scroll to top button

### Post Sorting
Supported query parameters (archives):
- `?sort=latest` (default)
- `?sort=oldest`
- `?sort=popular` (by real article views once tracking has data; falls back to comment count)

### View Counter & Trending
- Views are tracked server-side on single posts (`_mobilenews_views` post meta), throttled per visitor for 6 hours, bots ignored.
- Disable tracking (and the view-based popular sort) via **Theme Options → Single Post → Enable View Tracking**; the single view badge is controlled separately by **Show View Count in Meta Row**.
- `mobilenews_trending_query($limit)` returns most-viewed posts first, filled with the latest unviewed posts; when tracking is disabled it falls back to the newest published posts.
- Helpers: `mobilenews_get_post_views($post_id)`, `mobilenews_show_post_views()`, `mobilenews_share_variant()`, `mobilenews_share_position()`, `mobilenews_show_social_share()`.
- Background: `mobilenews_views_enabled()` auto-detects existing view meta so older installs keep view-based sorting.

### Archive Pagination & AJAX
- **Posts Per Page (Archives)** clamps to 1–50 and is applied to archive and search main queries; the AJAX load-more handler uses the same value so subsequent pages align.
- Homepage Latest News Stream uses its own count/offset options; the AJAX handler reads the same options and the max-page button is computed from published posts.

### Gutenberg Patterns
Available in the block inserter under **Mobile News**: Newsletter CTA, Poin Penting, Kutipan Redaksi. The `[mobilenews_newsletter]` shortcode renders a working signup form anywhere.

### SEO, OpenGraph & Schema
- **OG image priority** (`mobilenews_get_og_image_data()`): featured image (full size, with width/height/type/alt) → first inline content image → Theme Option **Default OG Image** → Customizer `mobilenews_default_og_image` → site icon. Every article with a featured image therefore publishes that image to OpenGraph, Twitter and NewsArticle `image`.
- **Meta output**: description, canonical (pagination-aware, including `rel="prev"` / `rel="next"` on paged archives), full `og:*` set (`image:secure_url`, `width`, `height`, `type`, `alt`), `article:*` meta (published/modified time, author, section, tags), Twitter `summary_large_image` card with optional `twitter:site` / `twitter:creator`.
- **Robots** (`mobilenews_filter_wp_robots()`): keeps `max-image-preview:large`, `max-snippet:-1`, `max-video-preview:-1`; forces `noindex, follow` on search results and 404 pages. Filterable via `mobilenews_wp_robots`.
- **JSON-LD** (`inc/schema.php`): `NewsMediaOrganization` (logo with dimensions, `sameAs` from Social URLs, editorial `contactPoint`, postal address), `WebSite` + `SearchAction`, rich `NewsArticle` (image object, keywords, articleSection, wordCount, inLanguage, isAccessibleForFree, contentLocation), `CollectionPage` + `ItemList` for archives, `Place` for the Regional page, and `BreadcrumbList`. Encoded with `JSON_HEX_TAG | JSON_HEX_AMP` to prevent script breakouts.
- Everything above is skipped automatically when a dedicated SEO plugin is active.

### Geo Targeting & Regional News
- **Province dictionary** (`mobilenews_get_geo_regions()`): 38 Indonesian provinces with ISO codes, coordinates and major cities/regencies; English region names returned by IP providers (e.g. "East Java") and common abbreviations (Jabar, Jatim, Sulsel, …) are normalized to canonical province names.
- **Visitor location** (`mobilenews_get_visitor_location()`): server-side ipwho.is lookup with 12h transient cache, validated public IP only (proxy/CDN aware), graceful empty fallback on localhost or API failure.
- **Auto-classification on save** (`save_post_post`): scans title (weight 6), terms (4), excerpt (3) and content (1) for province/city names using longest-match masking, then stores `_mobilenews_geo_regions`, `_mobilenews_geo_cities`, `_mobilenews_geo_place`, region code and coordinates. Existing posts are backfilled 200 per admin request.
- **Regional News page template** (`page-regional.php`): automatically resolves `?region=` → detected province → Theme Option default region; query order geo meta → tag/category → national fallback (first page only); configurable per-page, accessible pagination, i18n-ready strings, and a "Detect my location" button backed by `wp_ajax_mobilenews_detect_geo`.
- **Head output** (`mobilenews_geo_meta_tags()`): `geo.region` (ISO code), `geo.placename`, `geo.position`, `ICBM`, `geo.country` for geo-tagged posts and the Regional page; `NewsArticle.contentLocation` and `CollectionPage.about` Place in JSON-LD.
- **Options**: `geo_enable`, `geo_auto_detect`, `geo_auto_tag`, `geo_default_region`, `geo_regions` (custom coverage list), `geo_default_city`, `geo_local_news_count`, `geo_regional_posts_per_page`.

### SEO Plugin Compatibility
Theme meta tags, Open Graph, canonical, and JSON-LD are automatically skipped when Yoast SEO, Rank Math, AIOSEO, SEOPress, or The SEO Framework is active.

### CI
`.github/workflows/ci.yml` runs PHP lint, Tailwind build freshness check (`npm run build` + git diff), and JS syntax check.

---

## 🚀 Getting Started

1. **Install**: Upload theme to `wp-content/themes/`
2. **Build assets** (optional if `assets/css/tailwind.css` is already present): `npm install && npm run build`
3. **Activate**: Go to Appearance → Themes → Activate
4. **Configure Menus**: Create Primary and Footer menus
5. **Add Widgets**: Set up sidebar and footer widgets
6. **Theme Options**: Configure API keys, social links, contact info
7. **Create Pages**: Use page templates for special features

---

## 📄 License

Licensed for use on bijidata.online

**Author:** Roedy  
**Author URI:** https://bijidata.online
