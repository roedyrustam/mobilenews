import express from 'express';
import fs from 'node:fs';
import path from 'node:path';
import dns from 'node:dns/promises';
import net from 'node:net';
import { fileURLToPath } from 'node:url';
import multer from 'multer';
import {
  SITE,
  GEO_REGIONS,
  CATEGORIES,
  AUTHORS,
  POSTS,
  VIDEOS,
  MEDIA_LIBRARY,
  LOCAL_FONTS,
  COLOR_PRESETS,
  SUBSCRIBERS,
  CITIZEN_SUBMISSIONS,
  COMMENTS,
  getCategory,
  getCategoryCounts,
  getPopularTags,
  slugify,
  formatDateId,
  enrichPost,
  enrichVideo,
  getPosts,
  getTrendingPosts,
  getRelatedPosts,
  getVideoCategories,
  weatherIconFromCode,
  findRegionByCityOrName,
  parseVideoEmbed,
  updateSiteOptions,
  resetSiteOptions,
  safeUrl,
  nextPostId,
  nextVideoId,
} from './data/store.js';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

const app = express();
const PORT = Number(process.env.PORT) || 3000;
const HOST = '0.0.0.0';

app.set('view engine', 'ejs');
app.set('views', path.join(__dirname, 'views'));
app.set('trust proxy', 1);

app.use(express.urlencoded({ extended: true }));
app.use(express.json());

// Static assets preserved from the original theme + generated editorial images
app.use('/assets', express.static(path.join(__dirname, 'assets'), { maxAge: '1h' }));
app.use('/src/assets/images', express.static(path.join(__dirname, 'src/assets/images'), { maxAge: '7d' }));
app.get('/style.css', (_req, res) => res.sendFile(path.join(__dirname, 'style.css')));
app.get('/screenshot.jpg', (_req, res) => res.sendFile(path.join(__dirname, 'screenshot.jpg')));

// Upload handler for citizen news image attachments (in-memory only, image-only, max 5MB)
const upload = multer({
  storage: multer.memoryStorage(),
  limits: { fileSize: 5 * 1024 * 1024 },
  fileFilter: (_req, file, cb) => {
    const allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    cb(null, allowed.includes(file.mimetype));
  },
});

const ajaxFormParser = multer().none();

const backupUpload = multer({
  storage: multer.memoryStorage(),
  limits: { fileSize: 1 * 1024 * 1024 },
  fileFilter: (_req, file, cb) => {
    cb(null, file.mimetype === 'application/json' || /\.json$/i.test(file.originalname || ''));
  },
});

const RSS_PRESETS = [
  { name: 'ANTARA News — Terkini', url: 'https://www.antaranews.com/rss/terkini.xml', category: 'nasional' },
  { name: 'ANTARA News — Tekno', url: 'https://www.antaranews.com/rss/tekno.xml', category: 'teknologi' },
  { name: 'ANTARA News — Ekonomi', url: 'https://www.antaranews.com/rss/ekonomi.xml', category: 'ekonomi' },
  { name: 'CNN Indonesia — Nasional', url: 'https://www.cnnindonesia.com/nasional/rss', category: 'nasional' },
];

function isPrivateOrReservedIp(ip) {
  const family = net.isIP(ip);
  if (family === 4) {
    const parts = ip.split('.').map((n) => Number.parseInt(n, 10));
    const [a, b] = parts;
    if (a === 0 || a === 10 || a === 127) return true;
    if (a === 169 && b === 254) return true;
    if (a === 172 && b >= 16 && b <= 31) return true;
    if (a === 192 && b === 168) return true;
    if (a === 100 && b >= 64 && b <= 127) return true;
    if (a >= 224) return true;
    return false;
  }
  if (family === 6) {
    const low = ip.toLowerCase();
    if (low === '::1' || low === '::' || low.startsWith('fe80:') || low.startsWith('fc') || low.startsWith('fd')) return true;
    const mapped = low.match(/^::ffff:(\d+\.\d+\.\d+\.\d+)$/);
    if (mapped) return isPrivateOrReservedIp(mapped[1]);
    return false;
  }
  return true;
}

async function validateExternalFeedUrl(rawUrl) {
  let u;
  try {
    u = new URL(String(rawUrl || '').trim());
  } catch {
    throw new Error('Format URL feed tidak valid.');
  }
  if (u.protocol !== 'https:' && u.protocol !== 'http:') {
    throw new Error('Hanya URL HTTP/HTTPS yang diizinkan.');
  }
  if (u.username || u.password) {
    throw new Error('URL dengan kredensial tidak diizinkan.');
  }
  const host = u.hostname.toLowerCase();
  if (host === 'localhost' || host.endsWith('.local') || host.endsWith('.internal')) {
    throw new Error('Alamat host internal tidak diizinkan.');
  }
  if (net.isIP(host)) {
    if (isPrivateOrReservedIp(host)) throw new Error('Alamat IP privat tidak diizinkan.');
    return u;
  }
  let records;
  try {
    records = await dns.lookup(host, { all: true, verbatim: true });
  } catch {
    throw new Error('Domain feed tidak dapat dijangkau.');
  }
  if (!records.length || records.some((r) => isPrivateOrReservedIp(r.address))) {
    throw new Error('Tujuan alamat jaringan feed tidak diizinkan.');
  }
  return u;
}

function decodeXmlEntities(str) {
  return String(str || '')
    .replace(/<!\[CDATA\[([\s\S]*?)\]\]>/g, '$1')
    .replace(/&amp;/g, '&')
    .replace(/&lt;/g, '<')
    .replace(/&gt;/g, '>')
    .replace(/&quot;/g, '"')
    .replace(/&#39;|&apos;/g, "'")
    .replace(/&#(\d+);/g, (_, n) => {
      const code = Number.parseInt(n, 10);
      return Number.isFinite(code) && code > 0 && code < 0x10ffff ? String.fromCodePoint(code) : '';
    });
}

function stripHtmlToText(str) {
  return decodeXmlEntities(str)
    .replace(/<script[\s\S]*?<\/script>/gi, ' ')
    .replace(/<style[\s\S]*?<\/style>/gi, ' ')
    .replace(/<[^>]+>/g, ' ')
    .replace(/\s+/g, ' ')
    .trim();
}

function extractTag(block, tagName) {
  const re = new RegExp(`<${tagName}(?:\\s[^>]*)?>([\\s\\S]*?)<\\/${tagName}>`, 'i');
  const m = block.match(re);
  return m ? m[1] : '';
}

function parseRssOrAtom(xml, maxItems = 12) {
  const text = String(xml || '');
  const items = [];
  const rssBlocks = [...text.matchAll(/<item(?:\s[^>]*)?>([\s\S]*?)<\/item>/gi)].map((m) => m[1]);
  const atomBlocks = rssBlocks.length
    ? []
    : [...text.matchAll(/<entry(?:\s[^>]*)?>([\s\S]*?)<\/entry>/gi)].map((m) => m[1]);
  const blocks = rssBlocks.length ? rssBlocks : atomBlocks;

  for (const block of blocks.slice(0, maxItems)) {
    const title = stripHtmlToText(extractTag(block, 'title')).slice(0, 160);
    if (!title) continue;

    let link = stripHtmlToText(extractTag(block, 'link'));
    if (!link) {
      const hrefMatch = block.match(/<link[^>]*href=["']([^"']+)["'][^>]*>/i);
      if (hrefMatch) link = decodeXmlEntities(hrefMatch[1]).trim();
    }
    const safeLink = safeUrl(link);

    const rawDesc =
      extractTag(block, 'description') ||
      extractTag(block, 'content:encoded') ||
      extractTag(block, 'summary') ||
      extractTag(block, 'content');
    const summary = stripHtmlToText(rawDesc).slice(0, 480);

    const rawDate = extractTag(block, 'pubDate') || extractTag(block, 'published') || extractTag(block, 'updated');
    const parsedDate = rawDate ? new Date(stripHtmlToText(rawDate)) : null;
    const pubDate = parsedDate && !Number.isNaN(parsedDate.getTime()) ? parsedDate.toISOString() : new Date().toISOString();

    let imageUrl = '';
    const mediaMatch = block.match(/<(?:media:content|media:thumbnail|enclosure)[^>]*url=["']([^"']+)["'][^>]*>/i);
    if (mediaMatch) {
      const candidate = decodeXmlEntities(mediaMatch[1]).trim();
      if (/\.(jpe?g|png|webp|gif)(\?|$)/i.test(candidate) || /image/i.test(mediaMatch[0])) {
        imageUrl = safeUrl(candidate);
      }
    }

    items.push({ title, link: safeLink, summary, pubDate, imageUrl });
  }
  return items;
}

const RSS_PREVIEW_CACHE = new Map();

function escXml(str) {
  return String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function escapeHtml(str) {
  return escXml(str);
}

function hexToRgb(hex) {
  const clean = String(hex || '#168098').replace('#', '');
  const full = clean.length === 3 ? clean.split('').map((c) => c + c).join('') : clean;
  if (!/^[0-9a-fA-F]{6}$/.test(full)) return '22, 128, 152';
  const r = Number.parseInt(full.slice(0, 2), 16);
  const g = Number.parseInt(full.slice(2, 4), 16);
  const b = Number.parseInt(full.slice(4, 6), 16);
  return `${r}, ${g}, ${b}`;
}

function primaryNavItems() {
  return [
    { label: 'Nasional', url: '/kategori/nasional', slug: 'nasional' },
    { label: 'Teknologi', url: '/kategori/teknologi', slug: 'teknologi' },
    { label: 'Ekonomi', url: '/kategori/ekonomi', slug: 'ekonomi' },
    { label: 'Gaya Hidup', url: '/kategori/gaya-hidup', slug: 'gaya-hidup' },
    { label: 'Regional', url: '/regional', slug: 'regional' },
    { label: 'Olahraga', url: '/kategori/olahraga', slug: 'olahraga' },
    { label: 'Video', url: '/video', slug: 'video' },
  ].map((item) => {
    const isCat = Boolean(getCategory(item.slug));
    return {
      ...item,
      posts: isCat ? getPosts({ category: item.slug, limit: 4 }).items : [],
    };
  });
}

function getBaseUrl(req) {
  if (process.env.APP_URL) return process.env.APP_URL.replace(/\/$/, '');
  return `${req.protocol}://${req.get('host')}`;
}

function absUrl(req, maybePath) {
  if (!maybePath) return '';
  if (/^https?:\/\//i.test(maybePath)) return maybePath;
  return `${getBaseUrl(req)}${maybePath.startsWith('/') ? '' : '/'}${maybePath}`;
}

function countAllComments() {
  let total = 0;
  for (const list of COMMENTS.values()) total += list.length;
  return total;
}

function listAllComments() {
  const rows = [];
  for (const [postId, list] of COMMENTS.entries()) {
    const post = POSTS.find((p) => p.id === postId);
    if (!post) continue;
    for (const c of list) {
      rows.push({
        id: c.id,
        postId,
        postTitle: post.title,
        postUrl: `/artikel/${post.slug}`,
        author: c.author,
        body: c.body,
        date: c.date,
        dateFormatted: formatDateId(c.date),
      });
    }
  }
  return rows.sort((a, b) => new Date(b.date) - new Date(a.date));
}

// Common view locals injected into every EJS template
app.use((req, res, next) => {
  const categoryCounts = getCategoryCounts();
  const baseUrl = getBaseUrl(req);
  res.locals.site = SITE;
  res.locals.primaryRgb = hexToRgb(SITE.primaryColor);
  res.locals.currentPath = req.path;
  res.locals.baseUrl = baseUrl;
  res.locals.canonicalUrl = `${baseUrl}${req.path}`;
  res.locals.metaDescription = SITE.description;
  res.locals.ogType = 'website';
  res.locals.ogImage = `${baseUrl}/src/assets/images/hero_jakarta_mrt_1798136734466.jpg`;
  res.locals.schemaJson = null;
  res.locals.todayIso = new Date().toISOString();
  res.locals.todayFormatted = formatDateId(new Date().toISOString(), true);
  res.locals.year = new Date().getFullYear();
  res.locals.primaryNav = primaryNavItems();
  res.locals.topCategories = categoryCounts;
  res.locals.popularTags = getPopularTags(8);
  res.locals.tickerPosts = getPosts({ limit: 5 }).items;
  res.locals.recentOverlayPosts = getPosts({ limit: 4 }).items;
  res.locals.trendingPosts = getTrendingPosts(5);
  res.locals.newsletterStatus = typeof req.query.newsletter === 'string' ? req.query.newsletter : '';
  res.locals.isFrontPage = req.path === '/' && !req.query.s;
  res.locals.isSingle = req.path.startsWith('/artikel/');
  res.locals.escapeHtml = escapeHtml;
  res.locals.slugify = slugify;
  next();
});

// --- Clean editorial vector fallback for secondary slots (no ghost watermarks) ---
app.get('/media/:name.svg', (req, res) => {
  const raw = req.params.name;
  let kicker = 'MOBILE NEWS';
  let c1 = '#1e293b';
  let c2 = '#334155';
  let isVideo = false;

  if (raw.startsWith('video-')) {
    const slug = raw.slice('video-'.length);
    const v = VIDEOS.find((item) => item.slug === slug);
    if (v) {
      kicker = v.categoryName.toUpperCase();
      [c1, c2] = v.color;
      isVideo = true;
    }
  } else if (raw.startsWith('post-')) {
    const slug = raw.slice('post-'.length);
    const p = POSTS.find((item) => item.slug === slug);
    if (p) {
      const cat = getCategory(p.category) || CATEGORIES[0];
      kicker = p.thumbLabel || cat.name.toUpperCase();
      [c1, c2] = cat.color;
    }
  }

  const svg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 960 540" role="img" aria-label="${escXml(kicker)}">
  <defs>
    <linearGradient id="bg" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="${escXml(c1)}"/>
      <stop offset="100%" stop-color="${escXml(c2)}"/>
    </linearGradient>
    <radialGradient id="sun" cx="76%" cy="24%" r="52%">
      <stop offset="0%" stop-color="#ffffff" stop-opacity="0.18"/>
      <stop offset="100%" stop-color="#ffffff" stop-opacity="0"/>
    </radialGradient>
  </defs>
  <rect width="960" height="540" fill="url(#bg)"/>
  <rect width="960" height="540" fill="url(#sun)"/>
  <path d="M0 410 C 260 320, 540 440, 960 330 L960 540 L0 540 Z" fill="#000000" fill-opacity="0.18"/>
  <path d="M0 465 C 320 400, 620 490, 960 415 L960 540 L0 540 Z" fill="#000000" fill-opacity="0.14"/>
  <line x1="64" y1="68" x2="132" y2="68" stroke="#ffffff" stroke-opacity="0.45" stroke-width="2"/>
  <text x="148" y="74" fill="#ffffff" fill-opacity="0.82" font-family="system-ui, -apple-system, sans-serif" font-size="16" font-weight="600" letter-spacing="3">${escXml(kicker)}</text>
  ${
    isVideo
      ? `<circle cx="480" cy="270" r="52" fill="#000000" fill-opacity="0.34" stroke="#ffffff" stroke-opacity="0.6" stroke-width="2"/><polygon points="467,248 506,270 467,292" fill="#ffffff"/>`
      : `<circle cx="770" cy="140" r="110" fill="none" stroke="#ffffff" stroke-opacity="0.1" stroke-width="1.5"/><circle cx="770" cy="140" r="64" fill="none" stroke="#ffffff" stroke-opacity="0.14" stroke-width="1"/>`
  }
</svg>`;

  res.setHeader('Content-Type', 'image/svg+xml; charset=utf-8');
  res.setHeader('Cache-Control', 'public, max-age=3600');
  res.send(svg);
});

// --- Health & Consent Log ---
app.get('/api/health', (_req, res) => {
  res.json({
    status: 'ok',
    posts: POSTS.length,
    videos: VIDEOS.length,
    subscribers: SUBSCRIBERS.size,
    submissions: CITIZEN_SUBMISSIONS.length,
  });
});

app.post('/api/consent', (_req, res) => {
  res.json({ ok: true });
});

// --- PWA manifest & virtual ads.txt ---
app.get('/mobilenews-manifest.json', (_req, res) => {
  res.json({
    name: SITE.name,
    short_name: SITE.name,
    description: SITE.description,
    start_url: '/',
    display: 'standalone',
    background_color: '#ffffff',
    theme_color: SITE.primaryColor,
    icons: [{ src: '/screenshot.jpg', sizes: '1200x900', type: 'image/jpeg' }],
  });
});

app.get('/ads.txt', (_req, res) => {
  res.type('text/plain').send('# Virtual ads.txt served by Mobile News\n');
});

// --- SEO: robots.txt, sitemap.xml, RSS feed.xml ---
app.get('/robots.txt', (req, res) => {
  const base = getBaseUrl(req);
  res.type('text/plain').send(
    `User-agent: *\nAllow: /\nDisallow: /dashboard-penulis\nDisallow: /admin/\nDisallow: /kustomizer\nSitemap: ${base}/sitemap.xml\n`
  );
});

app.get('/sitemap.xml', (req, res) => {
  const base = getBaseUrl(req);
  const now = new Date().toISOString();
  const staticUrls = ['/', '/regional', '/video', '/live-streaming', '/kirim-berita', '/privacy-policy', '/terms-of-service'];
  const urls = [
    ...staticUrls.map((u) => ({ loc: `${base}${u}`, lastmod: now, priority: u === '/' ? '1.0' : '0.7' })),
    ...CATEGORIES.map((c) => ({ loc: `${base}/kategori/${c.slug}`, lastmod: now, priority: '0.8' })),
    ...POSTS.map((p) => ({ loc: `${base}/artikel/${p.slug}`, lastmod: p.modifiedAt || p.publishedAt, priority: '0.9' })),
    ...VIDEOS.map((v) => ({ loc: `${base}/video/${v.slug}`, lastmod: v.publishedAt, priority: '0.7' })),
  ];
  const xml = `<?xml version="1.0" encoding="UTF-8"?>\n<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">\n${urls
    .map(
      (u) =>
        `  <url><loc>${escXml(u.loc)}</loc><lastmod>${escXml(new Date(u.lastmod).toISOString())}</lastmod><priority>${u.priority}</priority></url>`
    )
    .join('\n')}\n</urlset>`;
  res.type('application/xml; charset=utf-8').send(xml);
});

app.get('/feed.xml', (req, res) => {
  const base = getBaseUrl(req);
  const items = getPosts({ limit: 20 }).items;
  const xml = `<?xml version="1.0" encoding="UTF-8"?>\n<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">\n<channel>\n  <title>${escXml(SITE.name)}</title>\n  <link>${escXml(base)}</link>\n  <description>${escXml(SITE.description)}</description>\n  <language>id</language>\n  <atom:link href="${escXml(base)}/feed.xml" rel="self" type="application/rss+xml"/>\n${items
    .map(
      (p) => `  <item>
    <title>${escXml(p.title)}</title>
    <link>${escXml(base + p.url)}</link>
    <guid isPermaLink="true">${escXml(base + p.url)}</guid>
    <pubDate>${escXml(new Date(p.publishedAt).toUTCString())}</pubDate>
    <category>${escXml(p.categoryObj.name)}</category>
    <description>${escXml(p.excerpt)}</description>
  </item>`
    )
    .join('\n')}\n</channel>\n</rss>`;
  res.type('application/rss+xml; charset=utf-8').send(xml);
});

// --- PWA Service Worker & Offline Fallback ---
app.get('/sw.js', (_req, res) => {
  const sw = `const CACHE = 'mobilenews-v2';
const PRECACHE = ['/offline', '/assets/css/tailwind.css', '/assets/css/fonts.css', '/assets/css/icons.css', '/assets/css/main.css', '/assets/js/main.min.js'];
self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(CACHE).then((c) => c.addAll(PRECACHE)).then(() => self.skipWaiting()));
});
self.addEventListener('activate', (e) => {
  e.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k)))).then(() => self.clients.claim()));
});
self.addEventListener('fetch', (e) => {
  if (e.request.method !== 'GET') return;
  const url = new URL(e.request.url);
  if (url.origin !== self.location.origin) return;
  if (url.pathname.startsWith('/dashboard-penulis') || url.pathname.startsWith('/kustomizer') || url.pathname.startsWith('/api/') || url.pathname.startsWith('/admin/')) return;
  if (e.request.mode === 'navigate') {
    e.respondWith(fetch(e.request).catch(() => caches.match('/offline')));
    return;
  }
  if (url.pathname.startsWith('/assets/') || url.pathname.startsWith('/src/assets/images/')) {
    e.respondWith(caches.match(e.request).then((hit) => hit || fetch(e.request).then((res) => {
      if (res.ok) {
        const clone = res.clone();
        caches.open(CACHE).then((c) => c.put(e.request, clone));
      }
      return res;
    })));
  }
});`;
  res.setHeader('Content-Type', 'application/javascript; charset=utf-8');
  res.setHeader('Cache-Control', 'no-cache');
  res.send(sw);
});

app.get('/offline', (_req, res) => {
  res.render('page', {
    pageTitle: `Mode Offline — ${SITE.name}`,
    page: {
      title: 'Anda Sedang Offline',
      paragraphs: [
        'Koneksi internet saat ini tidak tersedia. Periksa jaringan Anda lalu muat ulang halaman untuk membaca berita terbaru dari Mobile News.',
        'Artikel yang sudah Anda simpan di halaman Tersimpan tetap dapat dilihat daftarnya begitu koneksi kembali terhubung.',
      ],
    },
  });
});

// --- Saved Articles (localStorage-backed reading list) ---
app.get('/tersimpan', (_req, res) => {
  res.render('saved', {
    pageTitle: `Artikel Tersimpan — ${SITE.name}`,
    metaDescription: 'Daftar artikel pilihan yang Anda simpan untuk dibaca nanti di Mobile News.',
    suggestedPosts: getPosts({ limit: 4 }).items,
  });
});

app.get('/api/posts-by-ids', (req, res) => {
  const raw = String(req.query.ids || '');
  const ids = raw
    .split(',')
    .map((n) => Number.parseInt(n.trim(), 10))
    .filter((n) => Number.isFinite(n) && n > 0)
    .slice(0, 50);
  const found = ids
    .map((id) => POSTS.find((p) => p.id === id))
    .filter(Boolean)
    .map(enrichPost);
  res.json({ ok: true, items: found });
});

// --- Homepage & search query (/?s=...) ---
app.get('/', (req, res) => {
  const searchQuery = typeof req.query.s === 'string' ? req.query.s.trim() : '';
  if (searchQuery) {
    return renderSearch(req, res, searchQuery);
  }

  const sort = typeof req.query.sort === 'string' ? req.query.sort : 'latest';
  if (sort === 'popular') {
    const { items, total } = getPosts({ sort: 'popular', limit: 12 });
    return res.render('archive', {
      pageTitle: `Berita Terpopuler — ${SITE.name}`,
      archiveLabel: 'Trending',
      archiveTitle: 'Berita Terpopuler',
      archiveDescription: 'Kumpulan berita paling banyak dibaca oleh pengunjung Mobile News.',
      archiveCatSlug: '',
      posts: items,
      totalPosts: total,
      currentSort: 'popular',
      currentTag: 'all',
      layout: 'list',
      maxPages: Math.max(1, Math.ceil(total / 12)),
    });
  }

  const heroPosts = getPosts({ limit: 5 }).items;
  const videoPosts = VIDEOS.slice(0, 4).map(enrichVideo);
  const editorsPicks = POSTS.filter((p) => p.editorsPick).slice(0, 4).map(enrichPost);
  const quickReads = getPosts({ limit: 6, offset: 5 }).items;
  const spotlightCategories = ['teknologi', 'gaya-hidup']
    .map((slug) => {
      const cat = getCategory(slug);
      if (!cat) return null;
      return {
        category: cat,
        posts: getPosts({ category: slug, limit: 5 }).items,
      };
    })
    .filter(Boolean);

  const latestCount = 5;
  const latestOffset = 6;
  const latestPosts = getPosts({ limit: latestCount, offset: latestOffset }).items;
  const latestMaxPages = Math.max(1, Math.ceil(Math.max(0, POSTS.length - latestOffset) / latestCount));

  const baseUrl = getBaseUrl(req);
  const homeSchema = {
    '@context': 'https://schema.org',
    '@type': 'WebSite',
    name: SITE.name,
    url: baseUrl,
    description: SITE.description,
    inLanguage: 'id-ID',
    potentialAction: {
      '@type': 'SearchAction',
      target: `${baseUrl}/?s={search_term_string}`,
      'query-input': 'required name=search_term_string',
    },
  };

  res.render('front-page', {
    pageTitle: `${SITE.name} — ${SITE.description}`,
    schemaJson: homeSchema,
    heroPosts,
    videoPosts,
    editorsPicks,
    quickReads,
    spotlightCategories,
    latestPosts,
    latestMaxPages,
  });
});

function renderSearch(req, res, query) {
  const page = Math.max(1, Number.parseInt(String(req.query.page || '1'), 10) || 1);
  const perPage = 8;
  const { total, items } = getPosts({ search: query, limit: perPage, offset: (page - 1) * perPage });
  res.render('search', {
    pageTitle: `Pencarian: "${query}" — ${SITE.name}`,
    query,
    posts: items,
    totalPosts: total,
    page,
    maxPages: Math.max(1, Math.ceil(total / perPage)),
  });
}

app.get('/search', (req, res) => {
  const q = typeof req.query.s === 'string' ? req.query.s.trim() : '';
  return renderSearch(req, res, q);
});

// --- Single Article ---
app.get('/artikel/:slug', (req, res) => {
  const rawPost = POSTS.find((p) => p.slug === req.params.slug);
  if (!rawPost) return render404(res);
  rawPost.views = (rawPost.views || 0) + 1;
  const post = enrichPost(rawPost);
  const relatedPosts = getRelatedPosts(rawPost, 4);
  const comments = COMMENTS.get(rawPost.id) || [];
  const commentStatus = typeof req.query.comment === 'string' ? req.query.comment : '';

  const articleUrl = absUrl(req, post.url);
  const articleImage = absUrl(req, post.thumb);
  const articleSchema = {
    '@context': 'https://schema.org',
    '@type': 'NewsArticle',
    headline: post.title,
    description: post.excerpt,
    image: [articleImage],
    datePublished: post.publishedAt,
    dateModified: post.modifiedAt || post.publishedAt,
    author: { '@type': 'Person', name: post.author.name },
    publisher: { '@type': 'Organization', name: SITE.name },
    mainEntityOfPage: articleUrl,
    articleSection: post.categoryObj.name,
    inLanguage: 'id-ID',
  };

  res.render('single', {
    pageTitle: `${post.title} — ${SITE.name}`,
    metaDescription: post.excerpt,
    ogType: 'article',
    ogImage: articleImage,
    schemaJson: articleSchema,
    post,
    relatedPosts,
    comments: comments.map((c) => ({ ...c, dateFormatted: formatDateId(c.date) })),
    commentStatus,
    shareUrl: articleUrl,
  });
});

// --- Category / Tag / Author Archives ---
app.get('/kategori/:slug', (req, res) => {
  const cat = getCategory(req.params.slug);
  if (!cat) return render404(res);

  const sort = typeof req.query.sort === 'string' ? req.query.sort : 'latest';
  const layout = req.query.layout === 'grid' ? 'grid' : 'list';
  const perPage = 6;
  const { total, items } = getPosts({ category: cat.slug, sort, limit: perPage, offset: 0 });

  res.render('archive', {
    pageTitle: `${cat.name} — ${SITE.name}`,
    archiveLabel: 'Kategori Berita',
    archiveTitle: cat.name,
    archiveDescription: cat.description,
    archiveCatSlug: cat.slug,
    posts: items,
    totalPosts: total,
    currentSort: sort,
    currentTag: 'all',
    layout,
    maxPages: Math.max(1, Math.ceil(total / perPage)),
  });
});

app.get('/tag/:slug', (req, res) => {
  const sort = typeof req.query.sort === 'string' ? req.query.sort : 'latest';
  const layout = req.query.layout === 'grid' ? 'grid' : 'list';
  const tagName = getPopularTags(50).find((t) => t.slug === req.params.slug)?.name || req.params.slug;
  const { total, items } = getPosts({ tag: req.params.slug, sort, limit: 12 });

  res.render('archive', {
    pageTitle: `#${tagName} — ${SITE.name}`,
    archiveLabel: 'Topik',
    archiveTitle: `#${tagName}`,
    archiveDescription: `Berita terbaru dengan topik ${tagName}.`,
    archiveCatSlug: '',
    posts: items,
    totalPosts: total,
    currentSort: sort,
    currentTag: req.params.slug,
    layout,
    maxPages: Math.max(1, Math.ceil(total / 12)),
  });
});

app.get('/penulis/:slug', (req, res) => {
  const author = AUTHORS.find((a) => a.slug === req.params.slug);
  if (!author) return render404(res);

  const { total, items } = getPosts({ authorSlug: author.slug, limit: 20 });
  res.render('archive', {
    pageTitle: `${author.name} — ${SITE.name}`,
    archiveLabel: author.role,
    archiveTitle: author.name,
    archiveDescription: author.bio,
    archiveCatSlug: '',
    posts: items,
    totalPosts: total,
    currentSort: 'latest',
    currentTag: 'all',
    layout: 'list',
    maxPages: 1,
  });
});

// --- Regional News ---
app.get('/regional', (req, res) => {
  const selectedRegion = typeof req.query.region === 'string' ? req.query.region.trim() : '';
  const paged = Math.max(1, Number.parseInt(String(req.query.rpage || '1'), 10) || 1);
  const perPage = 7;

  let { total, items } = getPosts({ region: selectedRegion || undefined, limit: perPage, offset: (paged - 1) * perPage });
  let isFallback = false;

  if (selectedRegion && items.length === 0) {
    isFallback = true;
    const fallback = getPosts({ limit: perPage, offset: 0 });
    total = fallback.total;
    items = fallback.items;
  }

  res.render('regional', {
    pageTitle: selectedRegion ? `Berita ${selectedRegion} — ${SITE.name}` : `Berita Regional — ${SITE.name}`,
    regions: GEO_REGIONS,
    selectedRegion,
    autoDetected: false,
    posts: items,
    isFallback,
    paged,
    maxPages: Math.max(1, Math.ceil(total / perPage)),
  });
});

// --- Video Archive & Single ---
app.get('/video', (req, res) => {
  const activeCat = typeof req.query.cat === 'string' ? req.query.cat.trim() : '';
  const videoCats = getVideoCategories();
  const filtered = activeCat ? VIDEOS.filter((v) => v.category === activeCat) : VIDEOS;
  const videos = filtered.map(enrichVideo);

  res.render('video-archive', {
    pageTitle: `Video Berita — ${SITE.name}`,
    videoCats,
    activeCat,
    totalVideos: VIDEOS.length,
    videos,
  });
});

app.get('/video/:slug', (req, res) => {
  const rawVideo = VIDEOS.find((v) => v.slug === req.params.slug);
  if (!rawVideo) return render404(res);
  const video = enrichVideo(rawVideo);
  const moreVideos = VIDEOS.filter((v) => v.id !== rawVideo.id).slice(0, 4).map(enrichVideo);

  const videoImage = absUrl(req, video.thumb);
  const videoSchema = {
    '@context': 'https://schema.org',
    '@type': 'VideoObject',
    name: video.title,
    description: video.excerpt,
    thumbnailUrl: [videoImage],
    uploadDate: video.publishedAt,
    inLanguage: 'id-ID',
  };

  res.render('video-single', {
    pageTitle: `${video.title} — ${SITE.name}`,
    metaDescription: video.excerpt,
    ogType: 'video.other',
    ogImage: videoImage,
    schemaJson: videoSchema,
    video,
    moreVideos,
    saved: req.query.saved === '1',
  });
});

// Quick embed update right from a video detail page
app.post('/video/:slug/embed', (req, res) => {
  const rawVideo = VIDEOS.find((v) => v.slug === req.params.slug);
  if (!rawVideo) return render404(res);
  rawVideo.embedUrl = safeUrl(req.body?.embedUrl);
  return res.redirect(`/video/${rawVideo.slug}?saved=1`);
});

// --- Live Streaming ---
app.get('/live-streaming', (req, res) => {
  const liveUpdates = getPosts({ limit: 5 }).items;
  res.render('live-streaming', {
    pageTitle: `Siaran Langsung — ${SITE.name}`,
    liveUpdates,
    livestreamEmbed: parseVideoEmbed(SITE.livestreamEmbedUrl),
    saved: req.query.saved === '1',
  });
});

app.post('/live-streaming/settings', (req, res) => {
  SITE.livestreamEmbedUrl = safeUrl(req.body?.livestreamEmbedUrl);
  if (typeof req.body?.livestreamTitle === 'string' && req.body.livestreamTitle.trim()) {
    SITE.livestreamTitle = req.body.livestreamTitle.trim().slice(0, 140);
  }
  SITE.livestreamIsActive = req.body?.livestreamIsActive === '1' || req.body?.livestreamIsActive === 'on';
  return res.redirect('/live-streaming?saved=1');
});

// --- Citizen News Submission ---
app.get('/kirim-berita', (req, res) => {
  const submissionStatus = typeof req.query.submission === 'string' ? req.query.submission : '';
  res.render('submit-news', {
    pageTitle: `Kirim Berita Warga — ${SITE.name}`,
    categories: CATEGORIES,
    submissionStatus,
  });
});

// --- Editorial Dashboard (CMS) ---
app.get('/dashboard-penulis', (req, res) => {
  const totalViews = POSTS.reduce((sum, p) => sum + (p.views || 0), 0);
  const tab = ['artikel', 'draf', 'video', 'komentar', 'subscriber', 'rss', 'backup'].includes(req.query.tab)
    ? req.query.tab
    : 'artikel';
  const notice = typeof req.query.notice === 'string' ? req.query.notice : '';
  const editVideoId = Number.parseInt(String(req.query.editVideo || '0'), 10);
  const editingVideo = editVideoId > 0 ? VIDEOS.find((v) => v.id === editVideoId) || null : null;
  const allComments = listAllComments();
  const rssError = typeof req.query.rssError === 'string' ? req.query.rssError : '';
  const rssKey = typeof req.query.rssKey === 'string' ? req.query.rssKey : '';
  const rssPreview = rssKey ? RSS_PREVIEW_CACHE.get(rssKey) || null : null;
  const existingTitles = new Set([
    ...POSTS.map((p) => p.title.toLowerCase()),
    ...CITIZEN_SUBMISSIONS.map((s) => s.title.toLowerCase()),
  ]);

  res.render('author-dashboard', {
    pageTitle: `Dashboard Redaksi — ${SITE.name}`,
    tab,
    notice,
    editingVideo,
    rssPresets: RSS_PRESETS,
    rssError,
    rssKey,
    rssPreview,
    existingTitles: [...existingTitles],
    importedCount: Number.parseInt(String(req.query.imported || '0'), 10) || 0,
    stats: {
      articles: POSTS.length,
      videos: VIDEOS.length,
      views: totalViews,
      subscribers: SUBSCRIBERS.size,
      drafts: CITIZEN_SUBMISSIONS.length,
      comments: countAllComments(),
    },
    allPosts: getPosts({ limit: 100 }).items,
    submissions: CITIZEN_SUBMISSIONS.map((s) => ({
      ...s,
      categoryObj: getCategory(s.category) || CATEGORIES[0],
      dateFormatted: formatDateId(s.publishedAt),
    })),
    videos: VIDEOS.map(enrichVideo),
    comments: allComments,
    subscribers: [...SUBSCRIBERS],
    categories: CATEGORIES,
    regions: GEO_REGIONS,
    mediaLibrary: MEDIA_LIBRARY,
  });
});

app.get('/dashboard-penulis/baru', (_req, res) => {
  res.render('editor-article', {
    pageTitle: `Tulis Artikel Baru — ${SITE.name}`,
    mode: 'create',
    item: {
      title: '',
      excerpt: '',
      contentText: '',
      category: 'nasional',
      region: 'DKI Jakarta',
      city: 'Jakarta',
      tagsText: '',
      imageUrl: MEDIA_LIBRARY[0].url,
      authorSlug: AUTHORS[0].slug,
      editorsPick: false,
      sourceType: 'post',
    },
    categories: CATEGORIES,
    authors: AUTHORS,
    regions: GEO_REGIONS,
    mediaLibrary: MEDIA_LIBRARY,
  });
});

app.get('/dashboard-penulis/edit/:id', (req, res) => {
  const id = Number.parseInt(req.params.id, 10);
  const sourceType = req.query.type === 'draft' ? 'draft' : 'post';
  const collection = sourceType === 'draft' ? CITIZEN_SUBMISSIONS : POSTS;
  const found = collection.find((p) => p.id === id);
  if (!found) return render404(res);

  res.render('editor-article', {
    pageTitle: `Edit: ${found.title} — ${SITE.name}`,
    mode: 'edit',
    item: {
      ...found,
      contentText: Array.isArray(found.content) ? found.content.join('\n\n') : String(found.content || ''),
      tagsText: Array.isArray(found.tags) ? found.tags.join(', ') : '',
      imageUrl: found.imageUrl || '',
      sourceType,
    },
    categories: CATEGORIES,
    authors: AUTHORS,
    regions: GEO_REGIONS,
    mediaLibrary: MEDIA_LIBRARY,
  });
});

app.post('/admin/posts/save', (req, res) => {
  const id = Number.parseInt(String(req.body?.id || '0'), 10);
  const sourceType = req.body?.sourceType === 'draft' ? 'draft' : 'post';
  const title = String(req.body?.title || '').trim();
  const excerpt = String(req.body?.excerpt || '').trim();
  const contentText = String(req.body?.contentText || '').trim();
  const category = getCategory(req.body?.category)?.slug || 'nasional';
  const region = String(req.body?.region || SITE.geoDefaultRegion).trim();
  const city = String(req.body?.city || SITE.geoDefaultCity).trim();
  const authorSlug = AUTHORS.find((a) => a.slug === req.body?.authorSlug)?.slug || AUTHORS[0].slug;
  const tags = String(req.body?.tagsText || '')
    .split(',')
    .map((t) => t.trim())
    .filter(Boolean);
  const imageUrl = safeUrl(req.body?.imageUrl);
  const editorsPick = req.body?.editorsPick === '1' || req.body?.editorsPick === 'on';
  const publishAction = req.body?.publishAction === 'publish';

  if (title.length < 4 || contentText.length < 10) {
    return res.redirect('/dashboard-penulis?tab=artikel&notice=invalid');
  }

  const content = contentText.split(/\n{2,}|\n/).map((p) => p.trim()).filter(Boolean);

  if (id > 0) {
    const collection = sourceType === 'draft' ? CITIZEN_SUBMISSIONS : POSTS;
    const idx = collection.findIndex((p) => p.id === id);
    if (idx !== -1) {
      const updated = {
        ...collection[idx],
        title,
        excerpt: excerpt || content[0].slice(0, 160),
        content,
        category,
        region,
        city,
        authorSlug,
        tags,
        imageUrl,
        editorsPick,
        modifiedAt: new Date().toISOString(),
      };
      if (sourceType === 'draft' && publishAction) {
        CITIZEN_SUBMISSIONS.splice(idx, 1);
        updated.status = 'published';
        updated.publishedAt = new Date().toISOString();
        POSTS.unshift(updated);
        return res.redirect('/dashboard-penulis?tab=artikel&notice=approved');
      }
      collection[idx] = updated;
      return res.redirect(`/dashboard-penulis?tab=${sourceType === 'draft' ? 'draf' : 'artikel'}&notice=updated`);
    }
  }

  const newId = nextPostId();
  POSTS.unshift({
    id: newId,
    slug: `${slugify(title)}-${newId}`,
    title,
    excerpt: excerpt || content[0].slice(0, 160),
    content,
    category,
    tags: tags.length ? tags : [getCategory(category)?.name || 'Berita'],
    authorSlug,
    region,
    city,
    views: 1,
    publishedAt: new Date().toISOString(),
    imageUrl,
    thumbLabel: (getCategory(category)?.name || 'BERITA').toUpperCase(),
    thumbCaption: title,
    featured: false,
    editorsPick,
  });

  return res.redirect('/dashboard-penulis?tab=artikel&notice=created');
});

app.post('/admin/posts/:id/delete', (req, res) => {
  const id = Number.parseInt(req.params.id, 10);
  const idx = POSTS.findIndex((p) => p.id === id);
  if (idx !== -1) POSTS.splice(idx, 1);
  return res.redirect('/dashboard-penulis?tab=artikel&notice=deleted');
});

app.post('/admin/submissions/:id/approve', (req, res) => {
  const id = Number.parseInt(req.params.id, 10);
  const idx = CITIZEN_SUBMISSIONS.findIndex((s) => s.id === id);
  if (idx !== -1) {
    const [draft] = CITIZEN_SUBMISSIONS.splice(idx, 1);
    draft.status = 'published';
    draft.publishedAt = new Date().toISOString();
    POSTS.unshift(draft);
  }
  return res.redirect('/dashboard-penulis?tab=draf&notice=approved');
});

app.post('/admin/submissions/:id/delete', (req, res) => {
  const id = Number.parseInt(req.params.id, 10);
  const idx = CITIZEN_SUBMISSIONS.findIndex((s) => s.id === id);
  if (idx !== -1) CITIZEN_SUBMISSIONS.splice(idx, 1);
  return res.redirect('/dashboard-penulis?tab=draf&notice=draft_deleted');
});

app.post('/admin/videos/save', (req, res) => {
  const title = String(req.body?.title || '').trim();
  const categoryName = String(req.body?.categoryName || 'Liputan Khusus').trim();
  const duration = String(req.body?.duration || '05:00').trim();
  const excerpt = String(req.body?.excerpt || '').trim();
  const embedUrl = safeUrl(req.body?.embedUrl);
  const imageUrl = safeUrl(req.body?.imageUrl) || MEDIA_LIBRARY[0].url;
  const isLive = req.body?.isLive === '1' || req.body?.isLive === 'on';
  const id = Number.parseInt(String(req.body?.id || '0'), 10);

  if (title.length < 4) {
    return res.redirect('/dashboard-penulis?tab=video&notice=invalid');
  }

  if (id > 0) {
    const v = VIDEOS.find((item) => item.id === id);
    if (v) {
      v.title = title;
      v.categoryName = categoryName;
      v.category = slugify(categoryName) || 'video';
      v.duration = duration;
      v.excerpt = excerpt || v.excerpt;
      v.embedUrl = embedUrl;
      v.imageUrl = imageUrl;
      v.isLive = isLive;
      return res.redirect('/dashboard-penulis?tab=video&notice=video_updated');
    }
  }

  const newId = nextVideoId();
  VIDEOS.unshift({
    id: newId,
    slug: `${slugify(title)}-${newId}`,
    title,
    category: slugify(categoryName) || 'liputan-khusus',
    categoryName,
    duration,
    isLive,
    authorSlug: AUTHORS[0].slug,
    publishedAt: new Date().toISOString(),
    excerpt: excerpt || title,
    content: [excerpt || title],
    tags: [categoryName],
    imageUrl,
    embedUrl,
    color: ['#0f172a', '#168098'],
  });
  return res.redirect('/dashboard-penulis?tab=video&notice=video_created');
});

app.post('/admin/videos/:id/delete', (req, res) => {
  const id = Number.parseInt(req.params.id, 10);
  const idx = VIDEOS.findIndex((v) => v.id === id);
  if (idx !== -1) VIDEOS.splice(idx, 1);
  return res.redirect('/dashboard-penulis?tab=video&notice=video_deleted');
});

app.post('/admin/comments/:postId/:commentId/delete', (req, res) => {
  const postId = Number.parseInt(req.params.postId, 10);
  const commentId = Number.parseInt(req.params.commentId, 10);
  const list = COMMENTS.get(postId);
  if (list) {
    COMMENTS.set(
      postId,
      list.filter((c) => Number(c.id) !== commentId)
    );
  }
  return res.redirect('/dashboard-penulis?tab=komentar&notice=comment_deleted');
});

app.post('/admin/subscribers/delete', (req, res) => {
  const email = String(req.body?.email || '').trim().toLowerCase();
  if (email) SUBSCRIBERS.delete(email);
  return res.redirect('/dashboard-penulis?tab=subscriber&notice=subscriber_deleted');
});

app.get('/admin/subscribers/export.csv', (_req, res) => {
  const header = 'email\n';
  const rows = [...SUBSCRIBERS]
    .map((e) => `"${String(e).replace(/"/g, '""')}"`)
    .join('\n');
  res.setHeader('Content-Type', 'text/csv; charset=utf-8');
  res.setHeader('Content-Disposition', 'attachment; filename="mobilenews-subscribers.csv"');
  res.send(header + rows + (rows ? '\n' : ''));
});

// --- RSS Feed Importer into Editorial Drafts ---
app.post('/admin/rss/fetch', async (req, res) => {
  const feedUrl = String(req.body?.feedUrl || '').trim();
  const pastedXml = String(req.body?.rawXml || '').trim();
  const category = getCategory(req.body?.category)?.slug || 'nasional';
  const limit = Math.min(20, Math.max(1, Number.parseInt(String(req.body?.limit || '8'), 10) || 8));

  try {
    let xml = '';
    let sourceLabel = 'XML Feed Tempelan';

    if (pastedXml) {
      if (pastedXml.length > 1500000) throw new Error('Ukuran XML terlalu besar (maksimal 1,5 MB).');
      xml = pastedXml;
    } else if (feedUrl) {
      const target = await validateExternalFeedUrl(feedUrl);
      sourceLabel = target.hostname;
      const response = await fetch(target.href, {
        redirect: 'manual',
        signal: AbortSignal.timeout(6000),
        headers: {
          'User-Agent': 'MobileNewsRSSImporter/1.0',
          Accept: 'application/rss+xml, application/atom+xml, application/xml, text/xml;q=0.9',
        },
      });
      if (response.status >= 300 && response.status < 400) {
        const loc = response.headers.get('location');
        if (!loc) throw new Error('Feed melakukan pengalihan tanpa alamat tujuan.');
        const redirected = await validateExternalFeedUrl(new URL(loc, target.href).href);
        const r2 = await fetch(redirected.href, {
          redirect: 'manual',
          signal: AbortSignal.timeout(6000),
          headers: { 'User-Agent': 'MobileNewsRSSImporter/1.0' },
        });
        if (!r2.ok) throw new Error(`Gagal memuat feed (${r2.status}).`);
        const raw = await r2.text();
        if (raw.length > 2000000) throw new Error('Ukuran feed terlalu besar.');
        xml = raw;
      } else {
        if (!response.ok) throw new Error(`Server feed merespons status ${response.status}.`);
        const raw = await response.text();
        if (raw.length > 2000000) throw new Error('Ukuran feed terlalu besar.');
        xml = raw;
      }
    } else {
      throw new Error('Pilih preset feed, masukkan URL RSS/Atom, atau tempel isi XML.');
    }

    const parsed = parseRssOrAtom(xml, limit);
    if (!parsed.length) {
      throw new Error('Tidak ditemukan item berita valid dalam feed RSS/Atom tersebut.');
    }

    const key = `rss_${Date.now().toString(36)}`;
    if (RSS_PREVIEW_CACHE.size > 10) {
      const firstKey = RSS_PREVIEW_CACHE.keys().next().value;
      RSS_PREVIEW_CACHE.delete(firstKey);
    }
    RSS_PREVIEW_CACHE.set(key, { sourceLabel, category, feedUrl, items: parsed });
    return res.redirect(`/dashboard-penulis?tab=rss&rssKey=${encodeURIComponent(key)}`);
  } catch (err) {
    const msg = err instanceof Error ? err.message : 'Gagal membaca feed RSS.';
    return res.redirect(`/dashboard-penulis?tab=rss&rssError=${encodeURIComponent(msg)}`);
  }
});

app.post('/admin/rss/import', (req, res) => {
  const key = String(req.body?.rssKey || '');
  const preview = RSS_PREVIEW_CACHE.get(key);
  if (!preview) {
    return res.redirect('/dashboard-penulis?tab=rss&rssError=' + encodeURIComponent('Pratinjau feed sudah kedaluwarsa. Muat ulang feed terlebih dahulu.'));
  }

  const rawSelected = req.body?.selected;
  const indices = (Array.isArray(rawSelected) ? rawSelected : rawSelected !== undefined ? [rawSelected] : [])
    .map((n) => Number.parseInt(String(n), 10))
    .filter((n) => Number.isFinite(n) && n >= 0 && n < preview.items.length);

  if (!indices.length) {
    return res.redirect(`/dashboard-penulis?tab=rss&rssKey=${encodeURIComponent(key)}&rssError=${encodeURIComponent('Pilih minimal satu berita untuk diimpor.')}`);
  }

  const category = getCategory(req.body?.category)?.slug || preview.category || 'nasional';
  const existingTitles = new Set([
    ...POSTS.map((p) => p.title.toLowerCase()),
    ...CITIZEN_SUBMISSIONS.map((s) => s.title.toLowerCase()),
  ]);

  let imported = 0;
  for (const idx of indices) {
    const item = preview.items[idx];
    if (!item || existingTitles.has(item.title.toLowerCase())) continue;
    existingTitles.add(item.title.toLowerCase());
    const id = nextPostId();
    const paragraphs = [];
    if (item.summary) paragraphs.push(item.summary);
    if (item.link) paragraphs.push(`Sumber referensi RSS: ${item.link}`);
    if (!paragraphs.length) paragraphs.push(item.title);

    CITIZEN_SUBMISSIONS.unshift({
      id,
      slug: `${slugify(item.title)}-${id}`,
      title: item.title,
      excerpt: (item.summary || item.title).slice(0, 160),
      content: paragraphs,
      category,
      tags: ['Impor RSS', getCategory(category)?.name || 'Berita'],
      authorSlug: AUTHORS[0].slug,
      region: SITE.geoDefaultRegion,
      city: SITE.geoDefaultCity,
      views: 1,
      publishedAt: item.pubDate || new Date().toISOString(),
      imageUrl: safeUrl(item.imageUrl) || '',
      thumbLabel: 'DRAF RSS',
      thumbCaption: item.title,
      reporterName: `Impor RSS (${preview.sourceLabel})`,
      status: 'draft',
    });
    imported++;
  }

  RSS_PREVIEW_CACHE.delete(key);
  return res.redirect(`/dashboard-penulis?tab=draf&notice=rss_imported&imported=${imported}`);
});

app.get('/download/mobilenews-wp.zip', (_req, res) => {
  const zipPath = path.join(__dirname, 'public', 'downloads', 'mobilenews.zip');
  if (!fs.existsSync(zipPath)) {
    return res.status(404).type('text/plain').send('Paket tema WordPress belum tersedia.');
  }
  return res.download(zipPath, 'mobilenews.zip');
});

// --- Local JSON Backup Export / Import (no external database required) ---
app.get('/admin/backup.json', (_req, res) => {
  const commentsObj = {};
  for (const [postId, list] of COMMENTS.entries()) {
    commentsObj[String(postId)] = list;
  }
  const snapshot = {
    version: 1,
    exportedAt: new Date().toISOString(),
    site: SITE,
    posts: POSTS,
    submissions: CITIZEN_SUBMISSIONS,
    videos: VIDEOS,
    subscribers: [...SUBSCRIBERS],
    comments: commentsObj,
  };
  res.setHeader('Content-Type', 'application/json; charset=utf-8');
  res.setHeader('Content-Disposition', 'attachment; filename="mobilenews-backup.json"');
  res.send(JSON.stringify(snapshot, null, 2));
});

app.post('/admin/backup/import', backupUpload.single('backup_file'), (req, res) => {
  try {
    if (!req.file?.buffer) {
      return res.redirect('/dashboard-penulis?tab=backup&notice=backup_invalid');
    }
    const parsed = JSON.parse(req.file.buffer.toString('utf8'));
    if (!parsed || typeof parsed !== 'object' || parsed.version !== 1) {
      return res.redirect('/dashboard-penulis?tab=backup&notice=backup_invalid');
    }

    if (parsed.site && typeof parsed.site === 'object') {
      updateSiteOptions({
        ...parsed.site,
        siteName: parsed.site.name,
        siteDescription: parsed.site.description,
      });
    }

    const cleanPost = (p) => ({
      id: Number.parseInt(String(p.id), 10) || nextPostId(),
      slug: slugify(String(p.slug || p.title || 'berita')) || `berita-${nextPostId()}`,
      title: String(p.title || '').trim().slice(0, 180),
      excerpt: String(p.excerpt || '').trim().slice(0, 320),
      content: Array.isArray(p.content) ? p.content.map((x) => String(x || '').trim()).filter(Boolean).slice(0, 40) : [],
      category: getCategory(p.category)?.slug || 'nasional',
      tags: Array.isArray(p.tags) ? p.tags.map((t) => String(t).trim()).filter(Boolean).slice(0, 12) : [],
      authorSlug: AUTHORS.find((a) => a.slug === p.authorSlug)?.slug || AUTHORS[0].slug,
      region: String(p.region || SITE.geoDefaultRegion).slice(0, 80),
      city: String(p.city || SITE.geoDefaultCity).slice(0, 80),
      views: Math.max(0, Number.parseInt(String(p.views || 0), 10) || 0),
      publishedAt: !Number.isNaN(new Date(p.publishedAt).getTime()) ? new Date(p.publishedAt).toISOString() : new Date().toISOString(),
      imageUrl: safeUrl(p.imageUrl),
      thumbLabel: String(p.thumbLabel || 'BERITA').slice(0, 32),
      thumbCaption: String(p.thumbCaption || '').slice(0, 200),
      featured: Boolean(p.featured),
      editorsPick: Boolean(p.editorsPick),
      status: p.status === 'draft' ? 'draft' : 'published',
    });

    if (Array.isArray(parsed.posts) && parsed.posts.length > 0 && parsed.posts.length <= 200) {
      const cleaned = parsed.posts.map(cleanPost).filter((p) => p.title && p.content.length);
      if (cleaned.length) {
        POSTS.length = 0;
        POSTS.push(...cleaned);
      }
    }

    if (Array.isArray(parsed.submissions) && parsed.submissions.length <= 200) {
      const cleaned = parsed.submissions.map(cleanPost).filter((p) => p.title);
      CITIZEN_SUBMISSIONS.length = 0;
      CITIZEN_SUBMISSIONS.push(...cleaned);
    }

    if (Array.isArray(parsed.videos) && parsed.videos.length <= 100) {
      const cleanedV = parsed.videos
        .map((v) => ({
          id: Number.parseInt(String(v.id), 10) || nextVideoId(),
          slug: slugify(String(v.slug || v.title || 'video')),
          title: String(v.title || '').trim().slice(0, 160),
          category: slugify(String(v.category || v.categoryName || 'video')) || 'video',
          categoryName: String(v.categoryName || 'Liputan Khusus').slice(0, 60),
          duration: String(v.duration || '05:00').slice(0, 16),
          isLive: Boolean(v.isLive),
          authorSlug: AUTHORS.find((a) => a.slug === v.authorSlug)?.slug || AUTHORS[0].slug,
          publishedAt: !Number.isNaN(new Date(v.publishedAt).getTime()) ? new Date(v.publishedAt).toISOString() : new Date().toISOString(),
          excerpt: String(v.excerpt || '').slice(0, 300),
          content: Array.isArray(v.content) ? v.content.map(String).slice(0, 20) : [],
          tags: Array.isArray(v.tags) ? v.tags.map(String).slice(0, 10) : [],
          imageUrl: safeUrl(v.imageUrl) || MEDIA_LIBRARY[0].url,
          embedUrl: safeUrl(v.embedUrl),
          color: Array.isArray(v.color) && v.color.length === 2 ? [String(v.color[0]), String(v.color[1])] : ['#0f172a', '#168098'],
        }))
        .filter((v) => v.title);
      if (cleanedV.length) {
        VIDEOS.length = 0;
        VIDEOS.push(...cleanedV);
      }
    }

    if (Array.isArray(parsed.subscribers) && parsed.subscribers.length <= 500) {
      SUBSCRIBERS.clear();
      for (const email of parsed.subscribers) {
        const clean = String(email || '').trim().toLowerCase();
        if (/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(clean)) SUBSCRIBERS.add(clean);
      }
    }

    if (parsed.comments && typeof parsed.comments === 'object') {
      COMMENTS.clear();
      for (const [postIdKey, list] of Object.entries(parsed.comments)) {
        const pid = Number.parseInt(postIdKey, 10);
        if (!Number.isFinite(pid) || !Array.isArray(list)) continue;
        COMMENTS.set(
          pid,
          list
            .slice(0, 100)
            .map((c) => ({
              id: Number.parseInt(String(c.id), 10) || Date.now(),
              author: String(c.author || 'Pembaca').slice(0, 80),
              date: !Number.isNaN(new Date(c.date).getTime()) ? new Date(c.date).toISOString() : new Date().toISOString(),
              body: String(c.body || '').slice(0, 1500),
            }))
            .filter((c) => c.body)
        );
      }
    }

    return res.redirect('/dashboard-penulis?tab=backup&notice=backup_restored');
  } catch {
    return res.redirect('/dashboard-penulis?tab=backup&notice=backup_invalid');
  }
});

// --- Theme Customizer ---
app.get('/kustomizer', (req, res) => {
  res.render('customizer', {
    pageTitle: `Kustomizer Tema — ${SITE.name}`,
    fonts: LOCAL_FONTS,
    presets: COLOR_PRESETS,
    saved: req.query.saved === '1',
    reset: req.query.reset === '1',
  });
});

app.post('/kustomizer/save', (req, res) => {
  updateSiteOptions(req.body || {});
  return res.redirect('/kustomizer?saved=1');
});

app.post('/kustomizer/reset', (_req, res) => {
  resetSiteOptions();
  return res.redirect('/kustomizer?reset=1');
});

// --- Standard info pages ---
const STATIC_PAGES = {
  'privacy-policy': {
    title: 'Kebijakan Privasi',
    paragraphs: [
      'Mobile News menghargai privasi pengunjung. Anda dapat mengatur persetujuan cookie Esensial, Fungsional (cuaca & deteksi lokasi), Analitik, dan Pemasaran kapan saja melalui tombol Pengaturan Cookie di bagian footer.',
      'Data email buletin, komentar, dan laporan warga disimpan sementara di memori aplikasi selama server aktif.',
    ],
  },
  'terms-of-service': {
    title: 'Ketentuan Layanan',
    paragraphs: [
      'Seluruh artikel, video, dan fotografi editorial yang ditampilkan digunakan untuk portal berita Mobile News berbasis Node.js.',
      'Laporan warga yang dikirimkan melalui halaman Kirim Berita masuk sebagai draf untuk ditinjau dan disetujui di Dashboard Redaksi sebelum ditayangkan.',
    ],
  },
  'delete-account': {
    title: 'Penghapusan Data',
    paragraphs: [
      'Aplikasi ini berjalan dengan penyimpanan memori sementara tanpa basis data eksternal. Semua data langganan, komentar, pengaturan kustomizer, dan draf warga akan kembali ke kondisi awal saat server dimulai ulang.',
    ],
  },
};

for (const [slug, page] of Object.entries(STATIC_PAGES)) {
  app.get(`/${slug}`, (_req, res) => {
    res.render('page', { pageTitle: `${page.title} — ${SITE.name}`, page });
  });
}

// --- WordPress-compatible AJAX endpoint (used directly by assets/js/main.js) ---
async function handleAjax(req, res) {
  const action = String(req.body?.action || req.query?.action || '');

  if (action === 'mobilenews_live_search') {
    const q = String(req.body?.q || '').trim();
    if (q.length < 2) {
      return res.json({ success: true, data: { query: q, total: 0, results: [] } });
    }
    const { total, items } = getPosts({ search: q, limit: 5 });
    const videoMatches = VIDEOS.filter(
      (v) => v.title.toLowerCase().includes(q.toLowerCase()) || v.excerpt.toLowerCase().includes(q.toLowerCase())
    )
      .slice(0, 2)
      .map(enrichVideo);

    const results = [
      ...items.map((p) => ({
        url: p.url,
        thumb: p.thumb,
        cat: p.categoryObj.name,
        title: p.title,
        date: p.dateFormatted,
        type: 'post',
      })),
      ...videoMatches.map((v) => ({
        url: v.url,
        thumb: v.thumb,
        cat: v.categoryName,
        title: v.title,
        date: v.dateFormatted,
        type: 'mn_video',
      })),
    ];

    return res.json({
      success: true,
      data: { query: q, total: total + videoMatches.length, results },
    });
  }

  if (action === 'get_local_news') {
    const city = String(req.body?.city || SITE.geoDefaultCity).trim();
    let { items } = getPosts({ region: city, limit: 4 });
    if (items.length < 4) {
      const ids = new Set(items.map((p) => p.id));
      const fill = getPosts({ limit: 8 }).items.filter((p) => !ids.has(p.id));
      items = [...items, ...fill].slice(0, 4);
    }

    const html = items
      .map(
        (p) => `
      <article class="flex gap-4 items-center py-3 border-b border-stone-200/80 dark:border-zinc-800 last:border-0 group">
        <a href="${escapeHtml(p.url)}" class="w-24 h-16 rounded-lg overflow-hidden shrink-0 bg-stone-200 dark:bg-zinc-800 block">
          <img src="${escapeHtml(p.thumb)}" alt="${escapeHtml(p.title)}" referrerpolicy="no-referrer" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" loading="lazy">
        </a>
        <div class="min-w-0 flex-1">
          <div class="text-[11px] text-stone-500 dark:text-zinc-400 flex items-center gap-1.5 mb-0.5">
            <span class="font-semibold text-primary">${escapeHtml(p.region || p.categoryObj.name)}</span>
            <span aria-hidden="true">·</span>
            <time class="tabular-nums">${escapeHtml(p.timeAgo)}</time>
          </div>
          <h3 class="text-sm font-semibold leading-snug line-clamp-2 text-stone-900 dark:text-zinc-100 group-hover:text-primary transition-colors">
            <a href="${escapeHtml(p.url)}">${escapeHtml(p.title)}</a>
          </h3>
        </div>
      </article>`
      )
      .join('');

    return res.type('text/html; charset=utf-8').send(html);
  }

  if (action === 'mobilenews_filter_archive') {
    const catSlug = String(req.body?.category_id || '').trim();
    const tag = String(req.body?.tag_id || 'all').trim();
    const isHome = req.body?.is_home === 'true';
    const paged = Math.max(1, Number.parseInt(String(req.body?.paged || '1'), 10) || 1);

    if (isHome) {
      const latestCount = 5;
      const latestOffset = 6 + (paged - 1) * latestCount;
      const { items } = getPosts({ limit: latestCount, offset: latestOffset });
      return res.render('partials/post-stream-list', { posts: items });
    }

    const perPage = 6;
    const { items } = getPosts({
      category: catSlug && catSlug !== '0' ? catSlug : undefined,
      tag: tag !== 'all' ? tag : undefined,
      limit: perPage,
      offset: (paged - 1) * perPage,
    });
    return res.render('partials/post-card-list', { posts: items, layout: 'list' });
  }

  if (action === 'mobilenews_detect_geo') {
    return res.json({
      success: true,
      data: { region: SITE.geoDefaultRegion, city: SITE.geoDefaultCity, code: 'ID-JK' },
    });
  }

  if (action === 'mobilenews_weather') {
    const lat = Number.parseFloat(String(req.body?.lat ?? '-6.2088'));
    const lon = Number.parseFloat(String(req.body?.lon ?? '106.8456'));
    const cityFallback = findRegionByCityOrName(SITE.geoDefaultCity)?.name || 'Jakarta';

    try {
      const url = `https://api.open-meteo.com/v1/forecast?latitude=${encodeURIComponent(lat)}&longitude=${encodeURIComponent(lon)}&current_weather=true`;
      const response = await fetch(url, { signal: AbortSignal.timeout(4000) });
      if (!response.ok) throw new Error('upstream_error');
      const data = await response.json();
      const cw = data?.current_weather;
      if (!cw) throw new Error('missing_weather');
      return res.json({
        success: true,
        data: {
          city: cityFallback,
          temp: Math.round(cw.temperature),
          icon: weatherIconFromCode(cw.weathercode),
        },
      });
    } catch {
      return res.status(502).json({ success: false, data: null });
    }
  }

  return res.status(400).json({ success: false, error: 'Unknown action' });
}

app.post('/wp-admin/admin-ajax.php', ajaxFormParser, handleAjax);
app.post('/api/ajax', ajaxFormParser, handleAjax);

// --- Form post handlers (Newsletter, Citizen News, Comments) ---
function handleAdminPost(req, res) {
  const action = String(req.body?.action || '');
  const referer = req.get('referer') || '/';
  const safeRedirectPath = (() => {
    try {
      const u = new URL(referer, `http://${req.get('host')}`);
      return u.pathname;
    } catch {
      return '/';
    }
  })();

  if (req.body?.website) {
    return res.redirect(safeRedirectPath);
  }

  if (action === 'mobilenews_subscribe') {
    const email = String(req.body?.newsletter_email || '').trim().toLowerCase();
    const valid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
    if (!valid) {
      return res.redirect(`${safeRedirectPath}?newsletter=invalid`);
    }
    SUBSCRIBERS.add(email);
    return res.redirect(`${safeRedirectPath}?newsletter=success`);
  }

  if (action === 'submit_citizen_news') {
    const title = String(req.body?.news_title || '').trim();
    const content = String(req.body?.news_content || '').trim();
    const categorySlug = String(req.body?.news_category || 'regional').trim();
    const location = String(req.body?.news_location || '').trim();
    const tagsRaw = String(req.body?.news_tags || '').trim();
    const anonymous = req.body?.post_anonymous === '1';

    if (title.length < 5 || title.length > 150 || content.length < 20) {
      return res.redirect('/kirim-berita?submission=invalid');
    }

    const catObj = getCategory(categorySlug) || getCategory('regional') || CATEGORIES[0];
    const matchedRegion = findRegionByCityOrName(location);
    const id = nextPostId();
    const slug = `${slugify(title)}-${id}`;

    CITIZEN_SUBMISSIONS.unshift({
      id,
      slug,
      title,
      excerpt: content.slice(0, 160),
      content: content.split(/\n+/).map((p) => p.trim()).filter(Boolean),
      category: catObj.slug,
      tags: tagsRaw ? tagsRaw.split(',').map((t) => t.trim()).filter(Boolean) : ['Laporan Warga'],
      authorSlug: anonymous ? 'bagas-saputra' : 'citra-maheswari',
      region: matchedRegion?.name || SITE.geoDefaultRegion,
      city: location || SITE.geoDefaultCity,
      views: 1,
      publishedAt: new Date().toISOString(),
      thumbLabel: 'LAPORAN WARGA',
      reporterName: anonymous ? 'Kontributor Anonim' : 'Kontributor Warga',
      hasAttachment: Boolean(req.file),
      attachmentName: req.file?.originalname || '',
      status: 'draft',
    });
    return res.redirect('/kirim-berita?submission=success');
  }

  if (action === 'post_comment') {
    const postId = Number.parseInt(String(req.body?.post_id || '0'), 10);
    const author = String(req.body?.author || '').trim().slice(0, 80);
    const body = String(req.body?.body || '').trim().slice(0, 1500);
    const post = POSTS.find((p) => p.id === postId);
    if (!post || author.length < 2 || body.length < 3) {
      return res.redirect(`${safeRedirectPath}?comment=invalid#comments`);
    }
    const list = COMMENTS.get(postId) || [];
    list.push({ id: Date.now(), author, date: new Date().toISOString(), body });
    COMMENTS.set(postId, list);
    return res.redirect(`${post.url}?comment=success#comments`);
  }

  return res.status(501).json({ error: 'Not yet migrated' });
}

app.post('/admin-post.php', upload.single('news_image'), handleAdminPost);
app.post('/wp-admin/admin-post.php', upload.single('news_image'), handleAdminPost);

// --- 404 Handler ---
function render404(res) {
  return res.status(404).render('404', {
    pageTitle: `Halaman Tidak Ditemukan — ${SITE.name}`,
    latestPosts: getPosts({ limit: 3 }).items,
  });
}

app.use((_req, res) => render404(res));

app.listen(PORT, HOST, () => {
  console.log(`Mobile News server listening on http://${HOST}:${PORT}`);
});
