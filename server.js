import express from 'express';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import multer from 'multer';
import {
  SITE,
  GEO_REGIONS,
  CATEGORIES,
  AUTHORS,
  POSTS,
  VIDEOS,
  SUBSCRIBERS,
  CITIZEN_SUBMISSIONS,
  COMMENTS,
  getAuthor,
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

// Static assets preserved from the original theme
app.use('/assets', express.static(path.join(__dirname, 'assets'), { maxAge: '1h' }));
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

function primaryNavItems() {
  return [
    { label: 'Nasional', url: '/kategori/nasional', slug: 'nasional' },
    { label: 'Teknologi', url: '/kategori/teknologi', slug: 'teknologi' },
    { label: 'Ekonomi', url: '/kategori/ekonomi', slug: 'ekonomi' },
    { label: 'Gaya Hidup', url: '/kategori/gaya-hidup', slug: 'gaya-hidup' },
    { label: 'Regional', url: '/regional', slug: 'regional' },
    { label: 'Olahraga', url: '/kategori/olahraga', slug: 'olahraga' },
    { label: 'Video', url: '/video', slug: 'video' },
    { label: 'Kirim Berita', url: '/kirim-berita', slug: 'kirim-berita' },
  ].map((item) => {
    const isCat = Boolean(getCategory(item.slug));
    return {
      ...item,
      posts: isCat ? getPosts({ category: item.slug, limit: 4 }).items : [],
    };
  });
}

// Common view locals injected into every EJS template
app.use((req, res, next) => {
  const categoryCounts = getCategoryCounts();
  res.locals.site = SITE;
  res.locals.currentPath = req.path;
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

// --- Dynamic editorial SVG thumbnails (zero broken images / zero external deps) ---
app.get('/media/:name.svg', (req, res) => {
  const raw = req.params.name;
  let title = 'Mobile News';
  let badge = 'BERITA';
  let c1 = '#0f4c5c';
  let c2 = '#168098';
  let accent = '#ffd600';
  let isVideo = false;

  if (raw.startsWith('video-')) {
    const slug = raw.slice('video-'.length);
    const v = VIDEOS.find((item) => item.slug === slug);
    if (v) {
      title = v.categoryName.toUpperCase();
      badge = v.isLive ? 'LIVE STREAM' : v.duration;
      [c1, c2] = v.color;
      isVideo = true;
    }
  } else if (raw.startsWith('post-')) {
    const slug = raw.slice('post-'.length);
    const p = POSTS.find((item) => item.slug === slug);
    if (p) {
      const cat = getCategory(p.category) || CATEGORIES[0];
      title = p.thumbLabel || cat.name.toUpperCase();
      badge = p.region || cat.name;
      [c1, c2] = cat.color;
    }
  }

  const svg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 960 540" role="img" aria-label="${escXml(title)}">
  <defs>
    <linearGradient id="bg" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="${escXml(c1)}"/>
      <stop offset="100%" stop-color="${escXml(c2)}"/>
    </linearGradient>
    <radialGradient id="glow" cx="78%" cy="22%" r="55%">
      <stop offset="0%" stop-color="#ffffff" stop-opacity="0.22"/>
      <stop offset="100%" stop-color="#ffffff" stop-opacity="0"/>
    </radialGradient>
    <pattern id="grid" width="48" height="48" patternUnits="userSpaceOnUse">
      <path d="M 48 0 L 0 0 0 48" fill="none" stroke="#ffffff" stroke-opacity="0.06" stroke-width="1"/>
    </pattern>
  </defs>
  <rect width="960" height="540" fill="url(#bg)"/>
  <rect width="960" height="540" fill="url(#grid)"/>
  <rect width="960" height="540" fill="url(#glow)"/>
  <circle cx="800" cy="110" r="180" fill="#ffffff" fill-opacity="0.07"/>
  <circle cx="140" cy="460" r="220" fill="#000000" fill-opacity="0.16"/>
  <path d="M0 390 Q240 310 480 370 T960 320 L960 540 L0 540 Z" fill="#000000" fill-opacity="0.18"/>
  <g transform="translate(56, 52)">
    <rect x="0" y="0" width="12" height="12" rx="3" fill="${accent}"/>
    <text x="24" y="11" fill="#ffffff" fill-opacity="0.82" font-family="system-ui, -apple-system, sans-serif" font-size="18" font-weight="800" letter-spacing="3">MOBILE NEWS · ${escXml(badge.toUpperCase())}</text>
  </g>
  ${
    isVideo
      ? `<circle cx="480" cy="260" r="56" fill="#000000" fill-opacity="0.32" stroke="#ffffff" stroke-opacity="0.55" stroke-width="2"/><polygon points="466,236 508,260 466,284" fill="#ffffff"/>`
      : `<text x="56" y="458" fill="#ffffff" fill-opacity="0.16" font-family="system-ui, -apple-system, sans-serif" font-size="78" font-weight="900" letter-spacing="-2">${escXml(title)}</text>`
  }
  <rect x="56" y="484" width="108" height="6" rx="3" fill="${accent}" fill-opacity="0.88"/>
</svg>`;

  res.setHeader('Content-Type', 'image/svg+xml; charset=utf-8');
  res.setHeader('Cache-Control', 'public, max-age=3600');
  res.send(svg);
});

// --- Health check ---
app.get('/api/health', (_req, res) => {
  res.json({
    status: 'ok',
    posts: POSTS.length,
    videos: VIDEOS.length,
    subscribers: SUBSCRIBERS.size,
    submissions: CITIZEN_SUBMISSIONS.length,
  });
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
  const latestOffset = 8;
  const latestPosts = getPosts({ limit: latestCount, offset: latestOffset }).items;
  const latestMaxPages = Math.max(1, Math.ceil(Math.max(0, POSTS.length - latestOffset) / latestCount));

  res.render('front-page', {
    pageTitle: `${SITE.name} — ${SITE.description}`,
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
  if (!rawPost) {
    return render404(res);
  }
  rawPost.views = (rawPost.views || 0) + 1;
  const post = enrichPost(rawPost);
  const relatedPosts = getRelatedPosts(rawPost, 4);
  const comments = COMMENTS.get(rawPost.id) || [];
  const commentStatus = typeof req.query.comment === 'string' ? req.query.comment : '';

  res.render('single', {
    pageTitle: `${post.title} — ${SITE.name}`,
    post,
    relatedPosts,
    comments: comments.map((c) => ({ ...c, dateFormatted: formatDateId(c.date) })),
    commentStatus,
    shareUrl: `${req.protocol}://${req.get('host')}${post.url}`,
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
    archiveLabel: 'Topik Tag',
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

  res.render('video-single', {
    pageTitle: `${video.title} — ${SITE.name}`,
    video,
    moreVideos,
  });
});

// --- Live Streaming ---
app.get('/live-streaming', (_req, res) => {
  const liveUpdates = getPosts({ limit: 5 }).items;
  res.render('live-streaming', {
    pageTitle: `Siaran Langsung — ${SITE.name}`,
    liveUpdates,
  });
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

// --- Author Dashboard ---
app.get('/dashboard-penulis', (_req, res) => {
  const totalViews = POSTS.reduce((sum, p) => sum + (p.views || 0), 0);
  res.render('author-dashboard', {
    pageTitle: `Dashboard Penulis — ${SITE.name}`,
    stats: {
      articles: POSTS.length,
      videos: VIDEOS.length,
      views: totalViews,
      subscribers: SUBSCRIBERS.size,
      drafts: CITIZEN_SUBMISSIONS.length,
    },
    recentPosts: getPosts({ limit: 8 }).items,
    submissions: CITIZEN_SUBMISSIONS,
  });
});

// --- Standard info pages ---
const STATIC_PAGES = {
  'privacy-policy': {
    title: 'Kebijakan Privasi',
    paragraphs: [
      'Mobile News menghargai privasi pengunjung. Data email yang dikirim melalui formulir buletin dan laporan jurnalisme warga hanya disimpan sementara di memori sesi aplikasi untuk keperluan demonstrasi.',
      'Anda dapat mengatur preferensi tema gelap/terang secara lokal melalui penyimpanan peramban tanpa pelacakan pihak ketiga.',
    ],
  },
  'terms-of-service': {
    title: 'Ketentuan Layanan',
    paragraphs: [
      'Seluruh artikel, video, dan ilustrasi yang ditampilkan merupakan konten sampel hasil migrasi tema Mobile News ke lingkungan Node.js.',
      'Laporan yang dikirimkan melalui fitur Kirim Berita akan masuk ke daftar tinjauan redaksi sebelum dapat dipublikasikan.',
    ],
  },
  'delete-account': {
    title: 'Penghapusan Data',
    paragraphs: [
      'Aplikasi ini berjalan dengan penyimpanan memori sementara tanpa basis data eksternal. Semua data langganan, komentar, dan draf warga akan terhapus otomatis saat server dimulai ulang.',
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
      <article class="flex gap-4 items-center bg-white dark:bg-zinc-900 p-3 rounded-xl border border-gray-100 dark:border-gray-800 hover:shadow-md transition-all group">
        <a href="${escapeHtml(p.url)}" class="size-20 rounded-lg overflow-hidden shrink-0 bg-gray-100 dark:bg-gray-800 block">
          <img src="${escapeHtml(p.thumb)}" alt="${escapeHtml(p.title)}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" loading="lazy">
        </a>
        <div class="min-w-0 flex-1">
          <span class="text-[10px] font-black uppercase text-primary tracking-wider">${escapeHtml(p.region || p.categoryObj.name)}</span>
          <h3 class="text-sm font-bold leading-snug line-clamp-2 group-hover:text-primary transition-colors mt-0.5">
            <a href="${escapeHtml(p.url)}">${escapeHtml(p.title)}</a>
          </h3>
          <time class="text-[10px] text-gray-400 mt-1 block">${escapeHtml(p.timeAgo)}</time>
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
      const latestOffset = 8 + (paged - 1) * latestCount;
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

  // Honeypot check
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
    const id = 1000 + CITIZEN_SUBMISSIONS.length + 1;
    const slug = `${slugify(title)}-${id}`;

    const entry = {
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
      hasAttachment: Boolean(req.file),
      attachmentName: req.file?.originalname || '',
      status: 'draft',
    };

    CITIZEN_SUBMISSIONS.unshift(entry);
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
    list.push({
      id: Date.now(),
      author,
      date: new Date().toISOString(),
      body,
    });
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
