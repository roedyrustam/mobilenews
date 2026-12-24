Mobile News — Paket Tema WordPress Siap Instal (v2.16.0)
=========================================================

Cara Instal di WordPress:
1. Masuk ke Dashboard WordPress -> Tampilan (Appearance) -> Tema (Themes).
2. Klik "Tambah Tema Baru" -> "Unggah Tema" (Upload Theme).
3. Pilih file mobilenews.zip ini lalu klik "Pasang Sekarang" (Install Now).
4. Setelah selesai, klik "Aktifkan" (Activate).

Mengaktifkan Halaman Khusus:
- Buat halaman baru (Laman -> Tambah Baru), lalu pilih Atribut Laman -> Templat:
  * "Siaran Langsung (Live Streaming)" -> atur URL stream & jadwal di Customizer.
  * "Kirim Berita Warga" -> kiriman warga otomatis masuk ke antrean Menunggu Tinjauan (pending).

Fitur Utama:
- Struktur tema WordPress klasik valid (style.css, index.php, functions.php, header.php, footer.php, single.php, archive.php, page.php, search.php, comments.php, 404.php).
- Template khusus: Siaran Langsung (template-livestream.php) dan Kirim Berita Warga (template-submit-news.php) dengan perlindungan nonce, honeypot, dan batas pengiriman.
- Pencarian langsung AJAX di overlay pencarian menggunakan admin-ajax.php (aman dengan nonce).
- Slot Iklan & Banner (Header, Dalam Artikel, Sidebar, Footer) yang bisa diatur dari Tampilan -> Sesuaikan -> Pengaturan Mobile News -> Iklan & Banner.
- Desain editorial broadsheet lengkap dengan Hero Grid, Pilihan Redaksi, Video Berita (CPT mn_video), Berita Terbaru, dan Sidebar.
- Kontrol Ukuran Teks (A- / A / A+), Tombol Dengarkan Artikel (suara Bahasa Indonesia), Mode Cetak Bersih, dan Mode Fokus pada halaman artikel.
- Mode gelap/terang, banner persetujuan cookie, dan bilah progres baca.
- Font & ikon self-hosted di dalam folder assets/fonts/ tanpa ketergantungan CDN eksternal.
