<?php
/**
 * Template Name: Citizen News Submission
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();

$submission_status = isset($_GET['submission']) ? sanitize_key(wp_unslash($_GET['submission'])) : '';
$categories = get_categories(array('hide_empty' => false));
$recaptcha_site_key = function_exists('mobilenews_get_option') ? mobilenews_get_option('recaptcha_site_key') : '';
$recaptcha_secret_key = function_exists('mobilenews_get_option') ? mobilenews_get_option('recaptcha_secret_key') : '';

if (!empty($recaptcha_site_key) && !empty($recaptcha_secret_key)) {
    wp_enqueue_script('mobilenews-recaptcha', 'https://www.google.com/recaptcha/api.js', array(), null, true);
}
?>

<main id="main-content" class="max-w-[960px] mx-auto px-4 py-12">
    <div class="mb-10">
        <?php if ('success' === $submission_status): ?>
            <div class="mb-6 p-4 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 text-green-700 dark:text-green-400 rounded-xl flex items-center gap-3" role="status">
                <span class="material-symbols-outlined" aria-hidden="true">check_circle</span>
                <span><strong>Terima kasih!</strong> Laporan Anda berhasil dikirim dan sedang ditinjau oleh redaksi.</span>
            </div>
        <?php elseif ('ratelimit' === $submission_status): ?>
            <div class="mb-6 p-4 bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 text-yellow-800 dark:text-yellow-400 rounded-xl" role="alert">
                Anda baru saja mengirim laporan. Silakan tunggu beberapa saat sebelum mengirim lagi.
            </div>
        <?php elseif ('invalid' === $submission_status): ?>
            <div class="mb-6 p-4 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-400 rounded-xl" role="alert">
                Data laporan belum lengkap atau tidak valid. Judul 5–150 karakter dan isi minimal 20 karakter.
            </div>
        <?php elseif ('error' === $submission_status): ?>
            <div class="mb-6 p-4 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-400 rounded-xl" role="alert">
                Terjadi kesalahan saat mengirim laporan. Silakan coba lagi.
            </div>
        <?php endif; ?>

        <div class="flex flex-wrap justify-between items-end gap-6 mb-6">
            <div class="max-w-2xl">
                <span class="inline-block bg-primary/10 text-primary text-xs font-bold rounded-full px-3 py-1 mb-4 uppercase tracking-widest">Citizen Journalism</span>
                <h1 class="text-4xl md:text-5xl font-extrabold tracking-tighter text-gray-900 dark:text-white mb-4">
                    Bagikan <span class="text-primary">Cerita Anda</span>
                </h1>
                <p class="text-lg text-gray-500 dark:text-gray-400 font-medium">
                    Suara Anda penting. Laporkan kejadian, prestasi, atau keluhan masyarakat langsung ke redaksi kami.
                </p>
            </div>
            <a href="<?php echo esc_url(home_url('/')); ?>" class="h-11 px-6 bg-gray-100 dark:bg-gray-800 text-gray-900 dark:text-white rounded-xl font-bold text-sm flex items-center gap-2 hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors">
                <span class="material-symbols-outlined text-lg" aria-hidden="true">newspaper</span>
                Beranda
            </a>
        </div>
    </div>

    <form class="space-y-10" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post" enctype="multipart/form-data">
        <input type="hidden" name="action" value="submit_citizen_news">
        <?php wp_nonce_field('citizen_news_submission', 'citizen_news_nonce'); ?>
        <div class="hidden" aria-hidden="true">
            <label for="citizen-website">Website</label>
            <input id="citizen-website" type="text" name="website" value="" tabindex="-1" autocomplete="off">
        </div>

        <!-- Section 1: Upload Media -->
        <section class="bg-white dark:bg-gray-900 rounded-2xl p-8 shadow-sm border border-gray-100 dark:border-gray-800">
            <div class="flex items-center gap-3 mb-6">
                <div class="size-10 bg-primary/10 rounded-lg flex items-center justify-center text-primary">
                    <span class="material-symbols-outlined" aria-hidden="true">add_a_photo</span>
                </div>
                <h2 class="text-2xl font-bold dark:text-white">1. Bukti &amp; Visual</h2>
            </div>
            <label class="flex flex-col items-center gap-6 rounded-2xl border-2 border-dashed border-gray-200 dark:border-gray-700 px-8 py-12 bg-gray-50/50 dark:bg-gray-800/30 hover:border-primary transition-colors cursor-pointer relative">
                <input id="news_image" type="file" name="news_image" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                    accept="image/jpeg,image/png,image/webp,image/gif">
                <span class="size-16 bg-white dark:bg-gray-800 rounded-full shadow-sm flex items-center justify-center text-primary">
                    <span class="material-symbols-outlined text-4xl" aria-hidden="true">cloud_upload</span>
                </span>
                <span class="text-center max-w-md block">
                    <span class="text-lg font-bold dark:text-white mb-2 block">Pilih foto sebagai bukti visual</span>
                    <span class="text-sm text-gray-500 dark:text-gray-400 block">
                        Format JPG, PNG, WEBP, atau GIF. Maksimal 5MB. Foto berkualitas baik meningkatkan peluang laporan Anda ditayangkan.
                    </span>
                </span>
                <span class="px-8 h-12 inline-flex items-center bg-primary/10 text-primary font-bold rounded-xl">
                    Pilih File
                </span>
            </label>
        </section>

        <!-- Section 2: Story Details -->
        <section class="bg-white dark:bg-gray-900 rounded-2xl p-8 shadow-sm border border-gray-100 dark:border-gray-800">
            <div class="flex items-center gap-3 mb-8">
                <div class="size-10 bg-primary/10 rounded-lg flex items-center justify-center text-primary">
                    <span class="material-symbols-outlined" aria-hidden="true">description</span>
                </div>
                <h2 class="text-2xl font-bold dark:text-white">2. Isi Laporan</h2>
            </div>
            <div class="space-y-8">
                <div class="space-y-3">
                    <label for="news_title" class="text-sm font-extrabold text-gray-900 dark:text-white uppercase tracking-wider">
                        Judul Laporan <span class="text-red-500">*</span>
                    </label>
                    <input id="news_title" name="news_title" required minlength="5" maxlength="150"
                        class="w-full h-14 bg-gray-50 dark:bg-gray-800 border-2 border-transparent focus:border-primary focus:ring-0 rounded-xl px-4 text-lg font-bold dark:text-white placeholder:text-gray-400"
                        placeholder="Contoh: Banjir di Jakarta Selatan Menyebabkan Kemacetan Parah" type="text" />
                </div>
                <div class="space-y-4">
                    <label for="news_category" class="text-sm font-extrabold text-gray-900 dark:text-white uppercase tracking-wider">Kategori Berita</label>
                    <select id="news_category" name="news_category"
                        class="w-full h-12 bg-gray-50 dark:bg-gray-800 border-none focus:ring-2 focus:ring-primary rounded-xl px-4 text-sm font-bold text-gray-600 dark:text-gray-300">
                        <?php if (!empty($categories)): ?>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo esc_attr($category->term_id); ?>"><?php echo esc_html($category->name); ?></option>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <option value="0">Umum</option>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="space-y-3">
                    <label for="news_content" class="text-sm font-extrabold text-gray-900 dark:text-white uppercase tracking-wider">
                        Apa yang terjadi? <span class="text-red-500">*</span>
                    </label>
                    <textarea id="news_content" name="news_content" required minlength="20" maxlength="20000" rows="7"
                        class="w-full bg-gray-50 dark:bg-gray-800 border-2 border-transparent focus:border-primary focus:ring-0 rounded-xl px-4 py-4 text-base leading-relaxed dark:text-white placeholder:text-gray-400"
                        placeholder="Jelaskan kejadian secara detail (Siapa, Apa, Di mana, Kapan, Mengapa)..."></textarea>
                </div>
            </div>
        </section>

        <!-- Section 3: Geo-Tagging -->
        <section class="bg-white dark:bg-gray-900 rounded-2xl p-8 shadow-sm border border-gray-100 dark:border-gray-800">
            <div class="flex items-center gap-3 mb-8">
                <div class="size-10 bg-primary/10 rounded-lg flex items-center justify-center text-primary">
                    <span class="material-symbols-outlined" aria-hidden="true">location_on</span>
                </div>
                <h2 class="text-2xl font-bold dark:text-white">3. Lokasi Kejadian</h2>
            </div>
            <div class="space-y-3">
                <label for="news_location" class="text-sm font-extrabold text-gray-900 dark:text-white uppercase tracking-wider">Lokasi</label>
                <div class="relative">
                    <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-primary" aria-hidden="true">search</span>
                    <input id="news_location" name="news_location" maxlength="120"
                        class="w-full h-12 pl-12 bg-gray-50 dark:bg-gray-800 border-none focus:ring-2 focus:ring-primary rounded-xl text-sm dark:text-white"
                        placeholder="Contoh: Sudirman, Jakarta Pusat" type="text" />
                </div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Menandai lokasi membantu redaksi memverifikasi dan menayangkan laporan ke pembaca di wilayah terkait.</p>
            </div>
        </section>

        <!-- Section 4: Metadata & SEO -->
        <section class="bg-white dark:bg-gray-900 rounded-2xl p-8 shadow-sm border border-gray-100 dark:border-gray-800">
            <div class="flex items-center gap-3 mb-6">
                <div class="size-10 bg-primary/10 rounded-lg flex items-center justify-center text-primary">
                    <span class="material-symbols-outlined" aria-hidden="true">tag</span>
                </div>
                <h2 class="text-2xl font-bold dark:text-white">4. Tag &amp; Identitas</h2>
            </div>
            <div class="space-y-4">
                <label for="news_tags" class="text-sm font-extrabold text-gray-900 dark:text-white uppercase tracking-wider">Kata Kunci</label>
                <input id="news_tags" name="news_tags" maxlength="200"
                    class="w-full h-12 bg-gray-50 dark:bg-gray-800 border-none focus:ring-2 focus:ring-primary rounded-xl px-4 text-sm dark:text-white"
                    placeholder="Pisahkan dengan koma, misal: BanjirJakarta, LaluLintas" type="text" />
                <div class="flex items-center gap-4 py-2">
                    <input name="post_anonymous" value="1"
                        class="w-5 h-5 rounded border-gray-300 text-primary focus:ring-primary" id="anon"
                        type="checkbox" />
                    <label class="text-sm font-semibold text-gray-500 dark:text-gray-400 cursor-pointer" for="anon">
                        Kirim laporan ini secara anonim
                    </label>
                </div>
            </div>
        </section>

        <?php if (!empty($recaptcha_site_key) && !empty($recaptcha_secret_key)): ?>
            <div class="g-recaptcha" data-sitekey="<?php echo esc_attr($recaptcha_site_key); ?>"></div>
        <?php endif; ?>

        <!-- Final Actions -->
        <div class="flex flex-col md:flex-row items-center justify-between gap-6 py-6">
            <a href="<?php echo esc_url(home_url('/')); ?>" class="text-gray-500 dark:text-gray-400 font-bold hover:text-gray-900 dark:hover:text-white transition-colors">
                Batal
            </a>
            <div class="flex flex-col sm:flex-row items-center gap-4 w-full md:w-auto">
                <p class="text-xs text-gray-500 dark:text-gray-400 order-2 sm:order-1">Laporan disimpan sebagai draft dan ditinjau redaksi.</p>
                <button type="submit"
                    class="order-1 sm:order-2 w-full sm:w-auto px-10 h-14 bg-primary text-white font-extrabold text-lg rounded-2xl shadow-lg shadow-primary/20 hover:scale-[1.02] transition-all">
                    Kirim untuk Ditinjau
                </button>
            </div>
        </div>
    </form>
</main>

<?php get_footer(); ?>
