/**
 * In-memory data store for the Mobile News Express + EJS migration.
 * Replaces WordPress WP_Query, post_meta, taxonomies, options, and subscribers
 * with fast in-memory arrays/Maps (no database required).
 */

export const SITE = {
  name: 'Mobile News',
  description: 'Portal Berita Modern & Regional Indonesia',
  version: '2.15.0',
  lang: 'id',
  primaryColor: '#168098',
  secondaryColor: '#1e293b',
  headerBg: '#ffffff',
  bodyBg: '#f3f4f6',
  headingFont: 'Epilogue',
  bodyFont: 'Noto Sans',
  borderRadius: '0.4',
  siteWidth: 1440,
  darkModeDefault: 'auto',
  stickyHeader: true,
  headerShowDate: true,
  headerShowSubscribe: true,
  subscribeLabel: 'Langganan',
  subscribeUrl: '#newsletter-footer',
  enableLiveStreaming: true,
  livestreamIsActive: true,
  livestreamBadgeText: 'LIVE STREAMING',
  tickerEnable: true,
  tickerTitle: 'Breaking News',
  footerAbout:
    'Mobile News menyajikan laporan nasional, teknologi, gaya hidup, dan berita regional dari 38 provinsi Indonesia secara cepat, jernih, dan akurat.',
  footerCopyright: 'All rights reserved.',
  social: {
    facebook: 'https://facebook.com',
    twitter: 'https://x.com',
    instagram: 'https://instagram.com',
    youtube: 'https://youtube.com',
    tiktok: 'https://tiktok.com',
  },
  geoDefaultCity: 'Jakarta',
  geoDefaultRegion: 'DKI Jakarta',
};

export const GEO_REGIONS = [
  { name: 'Aceh', code: 'ID-AC', lat: 5.5483, lng: 95.3238, cities: ['Banda Aceh', 'Sabang', 'Lhokseumawe', 'Langsa', 'Meulaboh'] },
  { name: 'Sumatera Utara', code: 'ID-SU', lat: 3.5952, lng: 98.6722, cities: ['Medan', 'Binjai', 'Deli Serdang', 'Pematangsiantar', 'Sibolga'] },
  { name: 'Sumatera Barat', code: 'ID-SB', lat: -0.9471, lng: 100.4172, cities: ['Padang', 'Bukittinggi', 'Payakumbuh', 'Pariaman', 'Solok'] },
  { name: 'Riau', code: 'ID-RI', lat: 0.5071, lng: 101.4478, cities: ['Pekanbaru', 'Dumai', 'Kampar', 'Siak', 'Bengkalis'] },
  { name: 'Kepulauan Riau', code: 'ID-KR', lat: 0.9186, lng: 104.4467, cities: ['Tanjung Pinang', 'Batam', 'Bintan', 'Karimun', 'Natuna'] },
  { name: 'Jambi', code: 'ID-JA', lat: -1.6101, lng: 103.6131, cities: ['Jambi', 'Sungai Penuh', 'Muaro Jambi', 'Kerinci', 'Bungo'] },
  { name: 'Sumatera Selatan', code: 'ID-SS', lat: -2.9761, lng: 104.7754, cities: ['Palembang', 'Prabumulih', 'Pagar Alam', 'Lubuklinggau', 'Lahat'] },
  { name: 'Kepulauan Bangka Belitung', code: 'ID-BB', lat: -2.1291, lng: 106.1134, cities: ['Pangkal Pinang', 'Bangka', 'Belitung'] },
  { name: 'Bengkulu', code: 'ID-BE', lat: -3.7928, lng: 102.2608, cities: ['Bengkulu', 'Rejang Lebong', 'Mukomuko', 'Kepahiang'] },
  { name: 'Lampung', code: 'ID-LA', lat: -5.3971, lng: 105.2668, cities: ['Bandar Lampung', 'Metro', 'Lampung Selatan', 'Pringsewu'] },
  { name: 'Banten', code: 'ID-BT', lat: -6.1104, lng: 106.15, cities: ['Serang', 'Cilegon', 'Tangerang', 'Tangerang Selatan', 'BSD'] },
  { name: 'DKI Jakarta', code: 'ID-JK', lat: -6.2088, lng: 106.8456, cities: ['Jakarta', 'Jakarta Selatan', 'Jakarta Timur', 'Jakarta Barat', 'Jakarta Utara', 'Jakarta Pusat'] },
  { name: 'Jawa Barat', code: 'ID-JB', lat: -6.9175, lng: 107.6191, cities: ['Bandung', 'Bekasi', 'Depok', 'Bogor', 'Cirebon', 'Tasikmalaya'] },
  { name: 'Jawa Tengah', code: 'ID-JT', lat: -6.9932, lng: 110.4203, cities: ['Semarang', 'Surakarta', 'Solo', 'Magelang', 'Pekalongan', 'Tegal'] },
  { name: 'DI Yogyakarta', code: 'ID-YO', lat: -7.7956, lng: 110.3695, cities: ['Yogyakarta', 'Jogja', 'Sleman', 'Bantul', 'Gunungkidul', 'Kulon Progo'] },
  { name: 'Jawa Timur', code: 'ID-JI', lat: -7.2575, lng: 112.7521, cities: ['Surabaya', 'Malang', 'Sidoarjo', 'Kediri', 'Jember', 'Banyuwangi'] },
  { name: 'Bali', code: 'ID-BA', lat: -8.6705, lng: 115.2126, cities: ['Denpasar', 'Badung', 'Gianyar', 'Ubud', 'Kuta', 'Sanur'] },
  { name: 'Nusa Tenggara Barat', code: 'ID-NB', lat: -8.5833, lng: 116.1167, cities: ['Mataram', 'Lombok', 'Sumbawa', 'Bima', 'Dompu'] },
  { name: 'Nusa Tenggara Timur', code: 'ID-NT', lat: -10.1772, lng: 123.607, cities: ['Kupang', 'Labuan Bajo', 'Flores', 'Sumba', 'Maumere'] },
  { name: 'Kalimantan Barat', code: 'ID-KB', lat: -0.0263, lng: 109.3425, cities: ['Pontianak', 'Singkawang', 'Ketapang', 'Sambas'] },
  { name: 'Kalimantan Tengah', code: 'ID-KT', lat: -2.208, lng: 113.9167, cities: ['Palangka Raya', 'Sampit', 'Pangkalan Bun'] },
  { name: 'Kalimantan Selatan', code: 'ID-KS', lat: -3.3186, lng: 114.5944, cities: ['Banjarmasin', 'Banjarbaru', 'Martapura'] },
  { name: 'Kalimantan Timur', code: 'ID-KI', lat: -0.5022, lng: 117.1536, cities: ['Samarinda', 'Balikpapan', 'Bontang', 'Penajam'] },
  { name: 'Kalimantan Utara', code: 'ID-KU', lat: 2.8363, lng: 117.3663, cities: ['Tanjung Selor', 'Tarakan', 'Nunukan'] },
  { name: 'Sulawesi Utara', code: 'ID-SA', lat: 1.4748, lng: 124.8421, cities: ['Manado', 'Bitung', 'Tomohon', 'Minahasa'] },
  { name: 'Gorontalo', code: 'ID-GO', lat: 0.5435, lng: 123.0568, cities: ['Gorontalo', 'Bone Bolango', 'Pohuwato'] },
  { name: 'Sulawesi Tengah', code: 'ID-ST', lat: -0.9003, lng: 119.878, cities: ['Palu', 'Poso', 'Donggala', 'Morowali', 'Luwuk'] },
  { name: 'Sulawesi Barat', code: 'ID-SR', lat: -2.6806, lng: 118.8861, cities: ['Mamuju', 'Majene', 'Polewali Mandar'] },
  { name: 'Sulawesi Selatan', code: 'ID-SN', lat: -5.1477, lng: 119.4327, cities: ['Makassar', 'Parepare', 'Palopo', 'Gowa', 'Toraja'] },
  { name: 'Sulawesi Tenggara', code: 'ID-SG', lat: -3.9985, lng: 122.5127, cities: ['Kendari', 'Baubau', 'Kolaka', 'Wakatobi'] },
  { name: 'Maluku', code: 'ID-MA', lat: -3.6954, lng: 128.1814, cities: ['Ambon', 'Tual', 'Banda', 'Maluku Tengah'] },
  { name: 'Maluku Utara', code: 'ID-MU', lat: 0.7373, lng: 127.5588, cities: ['Sofifi', 'Ternate', 'Tidore', 'Morotai'] },
  { name: 'Papua', code: 'ID-PA', lat: -2.5916, lng: 140.669, cities: ['Jayapura', 'Sentani', 'Biak', 'Timika'] },
  { name: 'Papua Barat', code: 'ID-PB', lat: -0.8615, lng: 134.0783, cities: ['Manokwari', 'Fakfak', 'Kaimana', 'Raja Ampat'] },
  { name: 'Papua Barat Daya', code: 'ID-PD', lat: -0.8762, lng: 131.2558, cities: ['Sorong', 'Raja Ampat', 'Waisai'] },
  { name: 'Papua Tengah', code: 'ID-PT', lat: -3.3678, lng: 135.4964, cities: ['Nabire', 'Paniai', 'Mimika'] },
  { name: 'Papua Pegunungan', code: 'ID-PE', lat: -4.0963, lng: 138.9442, cities: ['Wamena', 'Jayawijaya', 'Tolikara'] },
  { name: 'Papua Selatan', code: 'ID-PS', lat: -8.4932, lng: 140.4018, cities: ['Merauke', 'Asmat', 'Mappi'] },
];

export const CATEGORIES = [
  { id: 1, slug: 'nasional', name: 'Nasional', description: 'Berita politik, kebijakan publik, dan peristiwa penting dari seluruh penjuru Indonesia.', icon: 'flag', color: ['#0f4c5c', '#168098'] },
  { id: 2, slug: 'teknologi', name: 'Teknologi', description: 'Inovasi digital, startup, kecerdasan buatan, gawai, dan keamanan siber.', icon: 'memory', color: ['#0f172a', '#0284c7'] },
  { id: 3, slug: 'ekonomi', name: 'Ekonomi', description: 'Dinamika pasar, bisnis lokal, UMKM, investasi, dan kebijakan moneter.', icon: 'trending_up', color: ['#064e3b', '#059669'] },
  { id: 4, slug: 'gaya-hidup', name: 'Gaya Hidup', description: 'Kuliner, wisata, kesehatan, desain, dan tren keseharian masyarakat urban.', icon: 'diamond', color: ['#4c1d95', '#a855f7'] },
  { id: 5, slug: 'regional', name: 'Regional', description: 'Laporan mendalam langsung dari 38 provinsi dan kota di Nusantara.', icon: 'location_on', color: ['#7c2d12', '#ea580c'] },
  { id: 6, slug: 'olahraga', name: 'Olahraga', description: 'Kabar terkini sepak bola nasional, bulu tangkis, balap, dan ajang internasional.', icon: 'sports_soccer', color: ['#14532d', '#16a34a'] },
  { id: 7, slug: 'pilihan-redaksi', name: 'Pilihan Redaksi', description: 'Kurasi liputan khusus, opini tajam, dan laporan investigasi terbaik kami.', icon: 'star', color: ['#1e293b', '#0e7490'] },
];

export const AUTHORS = [
  {
    id: 1,
    slug: 'nadia-pratama',
    name: 'Nadia Pratama',
    role: 'Editor Teknologi & Digital',
    bio: 'Jurnalis teknologi dengan pengalaman lebih dari 8 tahun meliput ekosistem startup, infrastruktur telekomunikasi, dan kebijakan digital Asia Tenggara.',
    url: 'https://example.com',
    initials: 'NP',
    bg: '#168098',
  },
  {
    id: 2,
    slug: 'bagas-saputra',
    name: 'Bagas Saputra',
    role: 'Koresponden Nasional & Regional',
    bio: 'Berfokus pada laporan lapangan dari berbagai provinsi Indonesia, transportasi publik, dan tata kelola kota berkelanjutan.',
    url: 'https://example.com',
    initials: 'BS',
    bg: '#0f766e',
  },
  {
    id: 3,
    slug: 'citra-maheswari',
    name: 'Citra Maheswari',
    role: 'Redaktur Gaya Hidup & Ekonomi Kreatif',
    bio: 'Menulis cerita tentang kuliner nusantara, wisata bertanggung jawab, desain modern, serta geliat UMKM kreatif di daerah.',
    url: 'https://example.com',
    initials: 'CM',
    bg: '#7c3aed',
  },
  {
    id: 4,
    slug: 'reza-fauzi',
    name: 'Reza Fauzi',
    role: 'Reporter Olahraga & Multimedia',
    bio: 'Pengamat sepak bola nasional dan bulu tangkis yang juga memproduksi konten video liputan langsung dari berbagai arena.',
    url: 'https://example.com',
    initials: 'RF',
    bg: '#dc2626',
  },
];

const now = Date.now();
const hoursAgo = (h) => new Date(now - h * 3600 * 1000).toISOString();

export const POSTS = [
  {
    id: 101,
    slug: 'perluasan-mrt-dan-integrasi-transportasi-jakarta-2027',
    title: 'Perluasan Jaringan MRT dan Integrasi Transportasi Publik Jakarta Masuki Tahap Baru',
    excerpt: 'Pemerintah provinsi mempercepat pembangunan koridor timur-barat dan menargetkan integrasi tarif tunggal untuk jutaan komuter Jabodetabek.',
    content: [
      'Pengembangan jaringan transportasi massal berbasis rel di kawasan Jabodetabek memasuki tonggak penting pada kuartal terakhir tahun ini. Sejumlah stasiun bawah tanah di koridor utama telah menyelesaikan pengeboran terowongan dan mulai memasuki tahap pemasangan sistem persinyalan modern.',
      'Integrasi fisik antara MRT, LRT, kereta komuter, dan bus cepat ditargetkan memangkas waktu perpindahan penumpang menjadi kurang dari lima menit di simpul-simpul transit utama seperti Dukuh Atas, Lebak Bulus, dan Harmoni.',
      'Menurut pengamat transportasi perkotaan, kunci keberhasilan program ini tidak hanya terletak pada panjang jalur baru, tetapi juga konsistensi tarif terpadu, akses trotoar yang ramah pejalan kaki, serta penyediaan kantong parkir sepeda di sekitar stasiun.',
      'Dengan peningkatan kapasitas angkut harian yang diproyeksikan naik hingga 40 persen, emisi karbon dari kendaraan pribadi di jam sibuk diharapkan dapat ditekan secara bertahap sekaligus menggerakkan aktivitas ekonomi di sekitar kawasan berorientasi transit.',
    ],
    category: 'nasional',
    tags: ['Transportasi', 'Jakarta', 'Infrastruktur', 'Kota Cerdas'],
    authorSlug: 'bagas-saputra',
    region: 'DKI Jakarta',
    city: 'Jakarta',
    views: 4820,
    publishedAt: hoursAgo(1.5),
    modifiedAt: hoursAgo(0.8),
    thumbLabel: 'INFRASTRUKTUR',
    thumbCaption: 'Ilustrasi jaringan transportasi massal terintegrasi di kawasan pusat Jakarta.',
    featured: true,
    editorsPick: true,
  },
  {
    id: 102,
    slug: 'startup-ai-lokal-luncurkan-model-bahasa-daerah',
    title: 'Konsorsium Riset Luncurkan Model Bahasa Terbuka untuk 12 Bahasa Daerah Indonesia',
    excerpt: 'Inisiatif kolaborasi universitas dan pengembang lokal ini mempermudah layanan publik digital menjangkau masyarakat di luar Jawa.',
    content: [
      'Sebuah konsorsium yang terdiri dari peneliti universitas dan komunitas pengembang kecerdasan buatan resmi merilis model bahasa terbuka yang mendukung 12 bahasa daerah, mulai dari Jawa, Sunda, Bugis, Minangkabau, hingga Bali.',
      'Dataset pelatihan dikumpulkan secara etis bersama penutur asli, budayawan, dan arsip perpustakaan daerah untuk menjaga akurasi konteks budaya sekaligus menghindari bias penerjemahan otomatis.',
      'Teknologi ini segera diujicobakan pada layanan informasi kesehatan desa dan asisten pendaftaran administrasi kependudukan berbasis suara sehingga warga lansia dapat mengakses layanan publik dengan bahasa sehari-hari mereka.',
      'Tim pengembang menegaskan seluruh bobot model dapat dijalankan secara efisien di perangkat server berukuran kecil tanpa bergantung pada pusat data lintas negara.',
    ],
    category: 'teknologi',
    tags: ['AI', 'Bahasa Daerah', 'Open Source', 'Startup'],
    authorSlug: 'nadia-pratama',
    region: 'DI Yogyakarta',
    city: 'Yogyakarta',
    views: 6210,
    publishedAt: hoursAgo(3),
    thumbLabel: 'KECERDASAN BUATAN',
    thumbCaption: 'Kolaborasi pengembang dan penutur asli dalam pelestarian bahasa daerah secara digital.',
    featured: true,
    editorsPick: true,
  },
  {
    id: 103,
    slug: 'ekonomi-kreatif-bandung-tembus-pasar-ekspor-eropa',
    title: 'Produk Desain dan Fesyen Berkelanjutan Asal Bandung Tembus Pasar Ritel Eropa',
    excerpt: 'Penggunaan bahan serat alami lokal dan sertifikasi jejak karbon menjadi nilai jual utama puluhan merek independen Jawa Barat.',
    content: [
      'Puluhan pelaku usaha kreatif asal Bandung mencatat peningkatan kontrak ekspor sepanjang semester kedua tahun ini setelah mengikuti pameran desain berkelanjutan di Berlin dan Amsterdam.',
      'Konsumen internasional menunjukkan minat tinggi terhadap tekstil yang memanfaatkan pewarna alami nabati serta proses produksi bervolume terbatas yang mempekerjakan perajin lokal secara adil.',
      'Kamar dagang setempat menyiapkan klinik ekspor terpadu untuk membantu UMKM mengurus sertifikasi lingkungan, logistik rantai dingin untuk produk kriya organik, serta integrasi pembayaran lintas mata uang.',
    ],
    category: 'ekonomi',
    tags: ['UMKM', 'Ekspor', 'Bandung', 'Ekonomi Kreatif'],
    authorSlug: 'citra-maheswari',
    region: 'Jawa Barat',
    city: 'Bandung',
    views: 3190,
    publishedAt: hoursAgo(5),
    thumbLabel: 'EKONOMI KREATIF',
    thumbCaption: 'Koleksi fesyen dan kriya berbasis serat alami asal Jawa Barat.',
    featured: true,
    editorsPick: true,
  },
  {
    id: 104,
    slug: 'timnas-bulu-tangkis-raih-dua-gelar-di-turnamen-asia',
    title: 'Tim Bulu Tangkis Indonesia Raih Dua Gelar di Kejuaraan Terbuka Asia',
    excerpt: 'Sektor ganda putra dan tunggal putri tampil konsisten di partai puncak dan mengamankan poin penting menuju klasemen akhir musim.',
    content: [
      'Skuad bulu tangkis nasional menutup kejuaraan terbuka Asia dengan raihan dua trofi setelah melewati pertandingan final yang berlangsung ketat selama lebih dari satu jam.',
      'Pelatih kepala memuji ketenangan para pemain muda pada poin-poin kritis set penentuan serta peningkatan stamina yang terlihat sejak babak perempat final.',
      'Hasil ini menjadi modal berharga sebelum rangkaian turnamen seri dunia selanjutnya pada awal tahun depan sekaligus membuka peluang promosi bagi beberapa pasangan pelapis.',
    ],
    category: 'olahraga',
    tags: ['Bulu Tangkis', 'Timnas', 'Olahraga'],
    authorSlug: 'reza-fauzi',
    region: 'DKI Jakarta',
    city: 'Jakarta Pusat',
    views: 5400,
    publishedAt: hoursAgo(7),
    thumbLabel: 'OLAHRAGA',
    thumbCaption: 'Aksi pasangan ganda putra Indonesia pada partai final.',
    featured: true,
    editorsPick: false,
  },
  {
    id: 105,
    slug: 'wisata-hijau-ubud-terapkan-kuota-harian-destinasi',
    title: 'Desa Wisata di Bali Terapkan Sistem Kuota Harian dan Pengolahan Sampah Mandiri',
    excerpt: 'Langkah ini dilakukan untuk menjaga keseimbangan lingkungan sekaligus meningkatkan kualitas pengalaman wisatawan mancanegara dan domestik.',
    content: [
      'Pengelola desa wisata di Gianyar mulai memberlakukan reservasi digital dengan batas kunjungan harian guna mencegah kepadatan di kawasan persawahan terasering dan jalur trekking sungai.',
      'Sebagian retribusi masuk dialokasikan langsung untuk fasilitas kompos komunitas, bank sampah, serta pelatihan pemandu wisata lokal tentang konservasi keanekaragaman hayati.',
      'Pelaku penginapan mencatat bahwa wisatawan justru bertahan lebih lama dan lebih menghargai ketenangan lingkungan yang terkelola dengan baik.',
    ],
    category: 'gaya-hidup',
    tags: ['Wisata', 'Bali', 'Keberlanjutan', 'Gaya Hidup'],
    authorSlug: 'citra-maheswari',
    region: 'Bali',
    city: 'Denpasar',
    views: 2870,
    publishedAt: hoursAgo(9),
    thumbLabel: 'WISATA HIJAU',
    thumbCaption: 'Lanskap persawahan terasering Bali yang menerapkan kuota kunjungan harian.',
    featured: true,
    editorsPick: true,
  },
  {
    id: 106,
    slug: 'jaringan-5g-mandiri-mulai-beroperasi-di-surabaya',
    title: 'Operator Telekomunikasi Uji Coba Jaringan 5G Mandiri untuk Kawasan Industri Surabaya',
    excerpt: 'Latensi super rendah dimanfaatkan untuk otomatisasi logistik pelabuhan dan pemantauan kualitas produksi secara waktu nyata.',
    content: [
      'Jaringan 5G standalone mulai diuji coba secara komersial di koridor industri dan pelabuhan Surabaya dengan fokus pada aplikasi otomatisasi kendaraan angkut serta kamera inspeksi berbasis kecerdasan buatan.',
      'Dengan latensi di bawah 10 milidetik, sistem manajemen gudang dapat melacak pergerakan ribuan peti kemas secara akurat tanpa hambatan gangguan sinyal.',
      'Pemerintah daerah menilai infrastruktur konektivitas baru ini akan menarik investasi manufaktur bernilai tambah tinggi di Jawa Timur.',
    ],
    category: 'teknologi',
    tags: ['5G', 'Surabaya', 'Industri', 'Teknologi'],
    authorSlug: 'nadia-pratama',
    region: 'Jawa Timur',
    city: 'Surabaya',
    views: 2150,
    publishedAt: hoursAgo(11),
    thumbLabel: 'KONEKTIVITAS 5G',
    thumbCaption: 'Uji coba jaringan 5G mandiri di area logistik dan industri Jawa Timur.',
  },
  {
    id: 107,
    slug: 'kebangkitan-kopi-specialty-toraja-dan-makassar',
    title: 'Kopi Specialty Toraja Menarik Perhatian Roastery Independen dari Jepang dan Korea',
    excerpt: 'Proses pascapanen madu dan pengeringan terkontrol mengangkat harga jual petani di Sulawesi Selatan hingga 35 persen.',
    content: [
      'Petani kopi di dataran tinggi Toraja mulai mengadopsi metode fermentasi terukur dan pencatatan kadar air digital bersama komunitas penyangrai di Makassar.',
      'Karakter aroma rempah, gula aren, dan keasaman buah yang bersih membuat biji kopi panen raya tahun ini mendapat skor cupping tinggi di ajang lelang regional.',
      'Kemitraan langsung antara koperasi tani dan roastery luar negeri juga memperpendek rantai distribusi sehingga porsi pendapatan terbesar kembali ke desa.',
    ],
    category: 'gaya-hidup',
    tags: ['Kopi', 'Kuliner', 'Makassar', 'UMKM'],
    authorSlug: 'citra-maheswari',
    region: 'Sulawesi Selatan',
    city: 'Makassar',
    views: 1940,
    publishedAt: hoursAgo(14),
    thumbLabel: 'KULINER & KOPI',
    thumbCaption: 'Panen dan proses sangrai kopi specialty dataran tinggi Sulawesi Selatan.',
  },
  {
    id: 108,
    slug: 'pelabuhan-belawan-modernisasi-sistem-bongkar-muat',
    title: 'Digitalisasi Pelabuhan Belawan Pangkas Waktu Sandar Kapal Logistik di Sumatera Utara',
    excerpt: 'Penerapan sistem penjadwalan gerbang elektronik mengurangi antrean truk di sekitar kawasan industri Medan.',
    content: [
      'Otoritas pelabuhan di Sumatera Utara melaporkan penurunan waktu tunggu kapal kargo sebesar 22 persen sejak sistem penjadwalan bongkar muat otomatis beroperasi penuh.',
      'Integrasi data antara eksportir, bea cukai, dan perusahaan angkutan darat mempercepat distribusi komoditas unggulan daerah menuju pasar regional Asia.',
    ],
    category: 'regional',
    tags: ['Medan', 'Logistik', 'Ekonomi', 'Regional'],
    authorSlug: 'bagas-saputra',
    region: 'Sumatera Utara',
    city: 'Medan',
    views: 1620,
    publishedAt: hoursAgo(17),
    thumbLabel: 'REGIONAL',
    thumbCaption: 'Aktivitas bongkar muat terdigitalisasi di pelabuhan Sumatera Utara.',
  },
  {
    id: 109,
    slug: 'keamanan-siber-panduan-autentikasi-passkey-2026',
    title: 'Era Kata Sandi Berakhir? Mengenal Passkey dan Cara Mengamankan Akun Harian Anda',
    excerpt: 'Adopsi autentikasi biometrik lintas perangkat menurunkan risiko phishing hingga lebih dari 80 persen menurut laporan keamanan terbaru.',
    content: [
      'Semakin banyak platform perbankan, surel, dan layanan belanja daring di Indonesia yang mendukung passkey sebagai pengganti kata sandi konvensional.',
      'Berbeda dengan password yang mudah ditebak atau dicuri lewat tautan palsu, passkey menyimpan kunci kriptografi privat di perangkat pengguna dan hanya aktif ketika sidik jari atau pemindaian wajah terverifikasi.',
      'Pengguna disarankan mengaktifkan sinkronisasi kunci cadangan terenkripsi serta tetap menjaga pembaruan sistem operasi secara rutin.',
    ],
    category: 'teknologi',
    tags: ['Keamanan Siber', 'Passkey', 'Teknologi', 'Privasi'],
    authorSlug: 'nadia-pratama',
    region: 'DKI Jakarta',
    city: 'Jakarta Selatan',
    views: 3780,
    publishedAt: hoursAgo(20),
    thumbLabel: 'KEAMANAN SIBER',
    thumbCaption: 'Ilustrasi autentikasi modern berbasis passkey dan biometrik.',
  },
  {
    id: 110,
    slug: 'revitalisasi-taman-kota-dan-jalur-sepeda-semarang',
    title: 'Semarang Tambah Tiga Ruang Terbuka Hijau dan Jalur Sepeda Terhubung di Pusat Kota',
    excerpt: 'Program peneduhan kota menurunkan suhu permukaan lokal sekaligus menjadi ruang berkumpul baru bagi warga setiap akhir pekan.',
    content: [
      'Pemerintah kota Semarang meresmikan tiga taman lingkungan lengkap dengan kolam resapan air hujan, area bermain anak inklusif, dan jalur sepeda yang terhubung ke koridor bus Trans.',
      'Komunitas pesepeda dan warga sekitar terlibat langsung dalam perencanaan penerangan malam hari dan pemilihan pohon peneduh asli Nusantara.',
    ],
    category: 'regional',
    tags: ['Semarang', 'Lingkungan', 'Kota Cerdas'],
    authorSlug: 'bagas-saputra',
    region: 'Jawa Tengah',
    city: 'Semarang',
    views: 1310,
    publishedAt: hoursAgo(24),
    thumbLabel: 'TATA KOTA',
    thumbCaption: 'Ruang terbuka hijau dan jalur sepeda ramah lingkungan di Semarang.',
  },
  {
    id: 111,
    slug: 'tren-rumah-hemat-energi-dan-panel-surya-atap',
    title: 'Minat Panel Surya Atap Rumah Tangga Melonjak Seiring Turunnya Biaya Instalasi',
    excerpt: 'Skema cicilan ringan dan teknologi baterai kompak mendorong pemilik rumah urban beralih ke energi bersih.',
    content: [
      'Penurunan harga modul fotovoltaik selama dua tahun terakhir membuat investasi panel surya atap rumah tangga kini dapat mencapai titik impas jauh lebih cepat.',
      'Desain arsitektur tropis yang mengoptimalkan pencahayaan alami dan ventilasi silang juga kembali diminati untuk memangkas beban pendingin ruangan sepanjang hari.',
    ],
    category: 'gaya-hidup',
    tags: ['Energi Bersih', 'Arsitektur', 'Gaya Hidup'],
    authorSlug: 'citra-maheswari',
    region: 'Banten',
    city: 'Tangerang Selatan',
    views: 2450,
    publishedAt: hoursAgo(28),
    thumbLabel: 'GAYA HIDUP',
    thumbCaption: 'Hunian urban tropis yang memanfaatkan energi surya atap.',
  },
  {
    id: 112,
    slug: 'liga-sepak-bola-nasional-adopsi-analisis-data-real-time',
    title: 'Klub Liga Nasional Mulai Gunakan Pelacak Biometrik dan Analisis Video Otomatis',
    excerpt: 'Teknologi kebugaran modern membantu staf pelatih meminimalkan risiko cedera otot saat jadwal kompetisi padat.',
    content: [
      'Mayoritas klub kasta tertinggi kini mewajibkan penggunaan rompi GPS selama sesi latihan guna memantau beban kerja sprint, detak jantung, dan pemulihan tiap pemain.',
      'Analis pertandingan mengombinasikan data posisi dengan rekaman kamera sudut lebar untuk menyiapkan skema transisi bertahan dan menyerang secara lebih presisi.',
    ],
    category: 'olahraga',
    tags: ['Sepak Bola', 'Sport Science', 'Olahraga'],
    authorSlug: 'reza-fauzi',
    region: 'Jawa Barat',
    city: 'Bandung',
    views: 2040,
    publishedAt: hoursAgo(32),
    thumbLabel: 'SPORT SCIENCE',
    thumbCaption: 'Pemanfaatan teknologi analitik pada sesi latihan sepak bola nasional.',
  },
  {
    id: 113,
    slug: 'inflasi-terkendali-daya-beli-masyarakat-menjelang-akhir-tahun',
    title: 'Inflasi Pangan Terkendali, Pelaku Ritel Optimistis Penjualan Akhir Tahun Meningkat',
    excerpt: 'Stok komoditas pokok yang merata di gudang regional membantu menjaga stabilitas harga di pasar tradisional.',
    content: [
      'Laporan ekonomi bulanan menunjukkan laju inflasi tahunan tetap berada dalam rentang sasaran berkat kelancaran distribusi bahan pangan antarprovinsi.',
      'Asosiasi ritel memproyeksikan lonjakan transaksi didorong oleh belanja kebutuhan rumah tangga, sektor pariwisata domestik, serta promosi perdagangan daring.',
    ],
    category: 'ekonomi',
    tags: ['Ekonomi', 'Inflasi', 'Ritel', 'Nasional'],
    authorSlug: 'bagas-saputra',
    region: 'DKI Jakarta',
    city: 'Jakarta Pusat',
    views: 1870,
    publishedAt: hoursAgo(36),
    thumbLabel: 'EKONOMI',
    thumbCaption: 'Dinamika perdagangan dan kestabilan harga kebutuhan pokok akhir tahun.',
  },
  {
    id: 114,
    slug: 'chip-hemat-daya-baru-untuk-ponsel-kelas-menengah',
    title: 'Chipset 4nm Kelas Menengah Bawa Fitur Kamera Malam dan AI Lokal Lebih Merata',
    excerpt: 'Ponsel harga terjangkau tahun depan menjanjikan daya tahan baterai dua hari dan pemrosesan foto lebih tajam.',
    content: [
      'Produsen semikonduktor resmi memperkenalkan prosesor kelas menengah dengan fabrikasi 4 nanometer yang meningkatkan efisiensi daya hingga 25 persen.',
      'Kehadiran unit pemrosesan neural terdedikasi memungkinkan fitur penyuntingan foto cerdas, penerjemahan langsung, dan peredaman bising panggilan suara berjalan tanpa koneksi internet.',
    ],
    category: 'teknologi',
    tags: ['Gadget', 'Smartphone', 'Chipset', 'Teknologi'],
    authorSlug: 'nadia-pratama',
    region: 'DKI Jakarta',
    city: 'Jakarta Barat',
    views: 4120,
    publishedAt: hoursAgo(40),
    thumbLabel: 'GAWAI & CHIPSET',
    thumbCaption: 'Inovasi semikonduktor 4nm untuk smartphone kelas menengah.',
  },
  {
    id: 115,
    slug: 'kebijakan-pendidikan-vokasi-dan-sertifikasi-digital',
    title: 'Program Vokasi Digital Siapkan 150 Ribu Talenta Cloud dan Analisis Data Baru',
    excerpt: 'Kurikulum berbasis proyek industri menjembatani kesenjangan kebutuhan tenaga terampil di perusahaan teknologi nasional.',
    content: [
      'Kementerian bersama puluhan mitra industri meluncurkan kurikulum vokasi intensif berdurasi enam bulan yang mencakup rekayasa cloud, keamanan jaringan, serta analitik data terapan.',
      'Peserta dari luar pulau Jawa mendapatkan akses beasiswa pelatihan daring penuh dan sesi bimbingan karir bersama praktisi senior.',
    ],
    category: 'nasional',
    tags: ['Pendidikan', 'Talenta Digital', 'Nasional'],
    authorSlug: 'nadia-pratama',
    region: 'Kalimantan Timur',
    city: 'Balikpapan',
    views: 1520,
    publishedAt: hoursAgo(44),
    thumbLabel: 'PENDIDIKAN',
    thumbCaption: 'Pelatihan talenta cloud dan data untuk mendukung ekonomi digital nasional.',
  },
  {
    id: 116,
    slug: 'festival-buku-dan-literasi-yogyakarta-ramai-pengunjung',
    title: 'Festival Literasi Yogyakarta Catat Rekor Kunjungan Generasi Muda dan Penerbit Independen',
    excerpt: 'Lebih dari 200 penerbit kecil memamerkan karya fiksi, sejarah lokal, dan buku desain cetak berkualitas tinggi.',
    content: [
      'Antusiasme generasi muda terhadap buku fisik kembali terlihat pada perhelatan festival literasi tahunan di Yogyakarta yang memadati gedung budaya sejak hari pertama.',
      'Selain bazar buku, sesi diskusi penulisan kreatif, lokakarya penjilidan manual, dan panggung musik akustik menjadi magnet tersendiri bagi pengunjung lintas kota.',
    ],
    category: 'gaya-hidup',
    tags: ['Literasi', 'Yogyakarta', 'Budaya', 'Gaya Hidup'],
    authorSlug: 'citra-maheswari',
    region: 'DI Yogyakarta',
    city: 'Yogyakarta',
    views: 2630,
    publishedAt: hoursAgo(48),
    thumbLabel: 'LITERASI & BUDAYA',
    thumbCaption: 'Pameran penerbit independen dan diskusi buku di Yogyakarta.',
  },
  {
    id: 117,
    slug: 'inovasi-aplikasi-cuaca-lokal-untuk-nelayan-nusantara',
    title: 'Aplikasi Cuaca Maritim Bantu Nelayan Tradisional Pantau Tinggi Gelombang Secara Akurat',
    excerpt: 'Pembaruan data setiap jam dan antarmuka hemat kuota meningkatkan keselamatan melaut di pesisir Indonesia timur.',
    content: [
      'Nelayan di sejumlah pelabuhan rakyat di Maluku dan Nusa Tenggara Timur kini mengandalkan peringatan gelombang tinggi berbasis ponsel yang bekerja baik pada jaringan 3G.',
      'Aplikasi ini juga menyediakan pencatatan tangkapan sederhana yang membantu koperasi mengatur distribusi es dan harga jual ikan segar.',
    ],
    category: 'teknologi',
    tags: ['Maritim', 'Teknologi', 'Regional', 'Cuaca'],
    authorSlug: 'bagas-saputra',
    region: 'Maluku',
    city: 'Ambon',
    views: 1790,
    publishedAt: hoursAgo(52),
    thumbLabel: 'TEKNOLOGI MARITIM',
    thumbCaption: 'Pemanfaatan informasi cuaca maritim waktu nyata oleh nelayan pesisir.',
  },
  {
    id: 118,
    slug: 'panduan-pola-makan-seimbang-untuk-pekerja-komuter',
    title: 'Lima Kebiasaan Sederhana Menjaga Energi dan Fokus bagi Pekerja Komuter Kota Besar',
    excerpt: 'Pengaturan hidrasi, jeda layar, dan persiapan bekal bergizi terbukti mengurangi kelelahan di sore hari.',
    content: [
      'Ahli gizi menekankan pentingnya sarapan tinggi protein dan serat larut dibandingkan makanan manis cepat saji sebelum menempuh perjalanan pagi.',
      'Selain itu, melakukan peregangan ringan setiap 60 menit bekerja serta membatasi konsumsi kafein setelah pukul dua siang membantu memperbaiki kualitas tidur malam.',
    ],
    category: 'gaya-hidup',
    tags: ['Kesehatan', 'Gaya Hidup', 'Produktivitas'],
    authorSlug: 'citra-maheswari',
    region: 'DKI Jakarta',
    city: 'Jakarta Selatan',
    views: 2290,
    publishedAt: hoursAgo(58),
    thumbLabel: 'KESEHATAN',
    thumbCaption: 'Tips praktis menjaga energi dan kebugaran bagi pekerja urban.',
  },
  {
    id: 119,
    slug: 'pelabuhan-udara-baru-dorong-pariwisata-labuan-bajo',
    title: 'Peningkatan Rute Penerbangan Langsung Dorong Pertumbuhan Pariwisata Labuan Bajo',
    excerpt: 'Okupansi hotel bintang dan kapal wisata naik signifikan sepanjang kuartal keempat.',
    content: [
      'Penambahan frekuensi penerbangan langsung dari Jakarta, Surabaya, dan Denpasar memudahkan wisatawan menjangkau Labuan Bajo tanpa transit panjang.',
      'Pemerintah daerah mengimbau seluruh operator kapal wisata mematuhi protokol keselamatan pelayaran dan standar pengelolaan sampah laut.',
    ],
    category: 'regional',
    tags: ['Labuan Bajo', 'Wisata', 'NTT', 'Regional'],
    authorSlug: 'bagas-saputra',
    region: 'Nusa Tenggara Timur',
    city: 'Labuan Bajo',
    views: 2110,
    publishedAt: hoursAgo(64),
    thumbLabel: 'PARIWISATA NTT',
    thumbCaption: 'Gerbang penerbangan dan panorama kepulauan wisata Labuan Bajo.',
  },
  {
    id: 120,
    slug: 'transisi-bus-listrik-antarkota-pulau-jawa',
    title: 'Perusahaan Otobus Uji Coba Armada Bus Listrik Jarak Menengah di Rute Jakarta–Bandung',
    excerpt: 'Pengisian cepat di rest area utama memungkinkan operasional bolak-balik tanpa jeda panjang.',
    content: [
      'Operator angkutan antarkota meluncurkan sepuluh armada bus listrik dengan jarak tempuh hingga 350 kilometer dalam sekali pengisian daya.',
      'Selain lebih senyap dan bebas emisi gas buang, biaya operasional harian disebut lebih efisien dibanding armada bermesin diesel konvensional.',
    ],
    category: 'pilihan-redaksi',
    tags: ['Kendaraan Listrik', 'Transportasi', 'Jakarta', 'Bandung'],
    authorSlug: 'bagas-saputra',
    region: 'Jawa Barat',
    city: 'Bandung',
    views: 3440,
    publishedAt: hoursAgo(70),
    thumbLabel: 'ENERGI & MOBILITAS',
    thumbCaption: 'Uji coba bus listrik antarkota dengan pengisian daya cepat.',
    editorsPick: true,
  },
];

export const VIDEOS = [
  {
    id: 201,
    slug: 'laporan-langsung-perkembangan-mrt-jakarta',
    title: 'Laporan Langsung: Melihat Dari Dekat Progres Terowongan MRT Koridor Timur-Barat',
    category: 'liputan-khusus',
    categoryName: 'Liputan Khusus',
    duration: '12:45',
    isLive: true,
    authorSlug: 'bagas-saputra',
    publishedAt: hoursAgo(1),
    excerpt: 'Tim liputan kami turun langsung ke area konstruksi bawah tanah untuk melihat kesiapan stasiun transit masa depan Jakarta.',
    content: [
      'Liputan multimedia khusus ini menampilkan penjelasan insinyur lapangan mengenai sistem ventilasi, keamanan gempa, serta integrasi jalur pejalan kaki menuju kawasan komersial sekitar stasiun.',
    ],
    tags: ['MRT', 'Jakarta', 'Infrastruktur'],
    color: ['#0f172a', '#168098'],
  },
  {
    id: 202,
    slug: 'ulas-tuntas-ai-bahasa-daerah-indonesia',
    title: 'Ulas Tuntas: Bagaimana AI Bahasa Daerah Membantu Layanan Kesehatan di Pelosok',
    category: 'teknologi',
    categoryName: 'Teknologi',
    duration: '08:20',
    isLive: false,
    authorSlug: 'nadia-pratama',
    publishedAt: hoursAgo(4),
    excerpt: 'Wawancara eksklusif bersama tim peneliti mengenai tantangan melatih model suara untuk 12 bahasa Nusantara.',
    content: [
      'Simak demonstrasi penerjemahan suara waktu nyata dan bagaimana komunitas lokal ikut berpartisipasi memvalidasi ratusan ribu kalimat percakapan sehari-hari.',
    ],
    tags: ['AI', 'Teknologi', 'Bahasa Daerah'],
    color: ['#1e1b4b', '#0284c7'],
  },
  {
    id: 203,
    slug: 'jelajah-kopi-specialty-toraja',
    title: 'Jelajah Rasa: Perjalanan Biji Kopi Toraja dari Kebun Hingga Meja Sangrai',
    category: 'gaya-hidup',
    categoryName: 'Gaya Hidup',
    duration: '10:12',
    isLive: false,
    authorSlug: 'citra-maheswari',
    publishedAt: hoursAgo(15),
    excerpt: 'Menyusuri kebun kopi dataran tinggi Sulawesi Selatan bersama petani generasi ketiga yang menembus pasar ekspor.',
    content: [
      'Video dokumenter singkat ini memperlihatkan proses petik merah, fermentasi terukur, dan teknik seduh manual pilihan para roaster.',
    ],
    tags: ['Kopi', 'Toraja', 'Kuliner'],
    color: ['#451a03', '#d97706'],
  },
  {
    id: 204,
    slug: 'cuplikan-final-bulu-tangkis-asia',
    title: 'Momen Terbaik: Detik-Detik Penentuan Dua Gelar Indonesia di Final Asia',
    category: 'olahraga',
    categoryName: 'Olahraga',
    duration: '06:54',
    isLive: false,
    authorSlug: 'reza-fauzi',
    publishedAt: hoursAgo(18),
    excerpt: 'Rangkuman reli panjang, analisis taktik, dan wawancara pemain seusai seremoni penyerahan piala.',
    content: [
      'Dua gelar yang diraih di sektor ganda putra dan tunggal putri memperlihatkan kematangan taktik para atlet pelatnas di partai besar.',
    ],
    tags: ['Bulu Tangkis', 'Olahraga', 'Timnas'],
    color: ['#052e16', '#16a34a'],
  },
];

// In-memory mutable collections
export const SUBSCRIBERS = new Set(['redaksi@mobilenews.local']);
export const CITIZEN_SUBMISSIONS = [];
export const COMMENTS = new Map([
  [
    101,
    [
      {
        id: 1,
        author: 'Andi Wijaya',
        date: hoursAgo(0.5),
        body: 'Sangat menantikan integrasi tarif tunggalnya supaya pindah moda dari bus ke MRT tidak repot lagi.',
      },
      {
        id: 2,
        author: 'Rina Kusuma',
        date: hoursAgo(0.2),
        body: 'Semoga akses trotoar dan parkir sepeda di stasiun pinggiran juga ikut dibenahi bersamaan.',
      },
    ],
  ],
]);

// --- Query & formatting helpers ---

export function getAuthor(slug) {
  return AUTHORS.find((a) => a.slug === slug) || AUTHORS[0];
}

export function getCategory(slug) {
  return CATEGORIES.find((c) => c.slug === slug) || null;
}

export function getCategoryCounts() {
  const counts = new Map();
  for (const post of POSTS) {
    counts.set(post.category, (counts.get(post.category) || 0) + 1);
  }
  return CATEGORIES.map((cat) => ({ ...cat, count: counts.get(cat.slug) || 0 }))
    .sort((a, b) => b.count - a.count);
}

export function getPopularTags(limit = 8) {
  const map = new Map();
  for (const post of POSTS) {
    for (const tag of post.tags || []) {
      map.set(tag, (map.get(tag) || 0) + 1);
    }
  }
  return [...map.entries()]
    .sort((a, b) => b[1] - a[1])
    .slice(0, limit)
    .map(([name, count]) => ({ name, slug: slugify(name), count }));
}

export function slugify(text) {
  return String(text || '')
    .toLowerCase()
    .trim()
    .replace(/[^a-z0-9\s-]/g, '')
    .replace(/\s+/g, '-')
    .replace(/-+/g, '-');
}

export function estimateReadingTime(post) {
  const words = (Array.isArray(post.content) ? post.content.join(' ') : String(post.content || ''))
    .trim()
    .split(/\s+/)
    .filter(Boolean).length;
  const minutes = Math.max(1, Math.ceil(words / 180));
  return `${minutes} menit baca`;
}

export function humanTimeDiff(isoDate) {
  const diffSec = Math.max(60, Math.floor((Date.now() - new Date(isoDate).getTime()) / 1000));
  if (diffSec < 3600) return `${Math.floor(diffSec / 60)} menit lalu`;
  if (diffSec < 86400) return `${Math.floor(diffSec / 3600)} jam lalu`;
  const days = Math.floor(diffSec / 86400);
  if (days < 30) return `${days} hari lalu`;
  return formatDateId(isoDate);
}

export function formatDateId(isoDate, withDay = false) {
  const d = new Date(isoDate);
  const options = withDay
    ? { weekday: 'long', day: '2-digit', month: 'long', year: 'numeric' }
    : { day: 'numeric', month: 'long', year: 'numeric' };
  return new Intl.DateTimeFormat('id-ID', options).format(d);
}

export function enrichPost(post) {
  const cat = getCategory(post.category) || CATEGORIES[0];
  const author = getAuthor(post.authorSlug);
  return {
    ...post,
    url: `/artikel/${post.slug}`,
    thumb: `/media/post-${post.slug}.svg`,
    categoryObj: cat,
    author,
    readingTime: estimateReadingTime(post),
    dateFormatted: formatDateId(post.publishedAt),
    timeAgo: humanTimeDiff(post.publishedAt),
  };
}

export function enrichVideo(video) {
  const author = getAuthor(video.authorSlug);
  return {
    ...video,
    url: `/video/${video.slug}`,
    thumb: `/media/video-${video.slug}.svg`,
    author,
    dateFormatted: formatDateId(video.publishedAt),
    timeAgo: humanTimeDiff(video.publishedAt),
  };
}

export function getPosts({ category, tag, authorSlug, search, region, sort = 'latest', limit, offset = 0 } = {}) {
  let list = [...POSTS];
  if (category && category !== 'all') {
    list = list.filter((p) => p.category === category);
  }
  if (tag && tag !== 'all') {
    const tSlug = slugify(tag);
    list = list.filter((p) => (p.tags || []).some((t) => slugify(t) === tSlug));
  }
  if (authorSlug) {
    list = list.filter((p) => p.authorSlug === authorSlug);
  }
  if (region) {
    const needle = String(region).toLowerCase();
    list = list.filter(
      (p) =>
        (p.region && p.region.toLowerCase().includes(needle)) ||
        (p.city && p.city.toLowerCase().includes(needle)) ||
        (p.title && p.title.toLowerCase().includes(needle)) ||
        (p.tags || []).some((t) => t.toLowerCase().includes(needle))
    );
  }
  if (search) {
    const q = String(search).toLowerCase().trim();
    list = list.filter(
      (p) =>
        p.title.toLowerCase().includes(q) ||
        p.excerpt.toLowerCase().includes(q) ||
        p.category.toLowerCase().includes(q) ||
        (p.tags || []).some((t) => t.toLowerCase().includes(q)) ||
        (p.region || '').toLowerCase().includes(q) ||
        (p.city || '').toLowerCase().includes(q)
    );
  }
  if (sort === 'oldest') {
    list.sort((a, b) => new Date(a.publishedAt) - new Date(b.publishedAt));
  } else if (sort === 'popular') {
    list.sort((a, b) => (b.views || 0) - (a.views || 0));
  } else {
    list.sort((a, b) => new Date(b.publishedAt) - new Date(a.publishedAt));
  }

  const total = list.length;
  const sliced = typeof limit === 'number' ? list.slice(offset, offset + limit) : list.slice(offset);
  return { total, items: sliced.map(enrichPost) };
}

export function getTrendingPosts(limit = 5) {
  return [...POSTS].sort((a, b) => (b.views || 0) - (a.views || 0)).slice(0, limit).map(enrichPost);
}

export function getRelatedPosts(post, limit = 4) {
  const tagsLower = new Set((post.tags || []).map((t) => t.toLowerCase()));
  return POSTS.filter((p) => p.id !== post.id)
    .map((p) => {
      const tagMatches = (p.tags || []).filter((t) => tagsLower.has(t.toLowerCase())).length;
      const catMatch = p.category === post.category ? 2 : 0;
      return { post: p, score: tagMatches * 3 + catMatch };
    })
    .sort((a, b) => b.score - a.score || new Date(b.post.publishedAt) - new Date(a.post.publishedAt))
    .slice(0, limit)
    .map((entry) => enrichPost(entry.post));
}

export function getVideoCategories() {
  const map = new Map();
  for (const v of VIDEOS) {
    const existing = map.get(v.category);
    if (existing) {
      existing.count++;
    } else {
      map.set(v.category, { slug: v.category, name: v.categoryName, count: 1 });
    }
  }
  return [...map.values()];
}

export function weatherIconFromCode(code) {
  if (code === 0) return '☀️';
  if (code >= 1 && code <= 3) return '⛅';
  if (code >= 45 && code <= 48) return '🌫️';
  if (code >= 51 && code <= 67) return '🌧️';
  if (code >= 71 && code <= 77) return '❄️';
  if (code >= 80 && code <= 82) return '🌦️';
  if (code >= 95 && code <= 99) return '⚡';
  return '🌡️';
}

export function findRegionByCityOrName(needle) {
  if (!needle) return GEO_REGIONS.find((r) => r.name === 'DKI Jakarta');
  const q = String(needle).toLowerCase().trim();
  return (
    GEO_REGIONS.find((r) => r.name.toLowerCase() === q) ||
    GEO_REGIONS.find((r) => r.cities.some((c) => c.toLowerCase() === q)) ||
    GEO_REGIONS.find((r) => r.name.toLowerCase().includes(q) || r.cities.some((c) => c.toLowerCase().includes(q))) ||
    null
  );
}
