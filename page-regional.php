<?php
/**
 * Template Name: Regional News
 *
 * The template for displaying the Regional News page (Tailwind Redesign)
 *
 * @package MobileNews
 */

get_header();

$geo_context = function_exists('mobilenews_get_regional_page_context')
    ? mobilenews_get_regional_page_context()
    : array('region' => '', 'auto_detected' => false, 'paged' => 1);

$selected_region = isset($geo_context['region']) ? (string) $geo_context['region'] : '';
$auto_detected = !empty($geo_context['auto_detected']);
$paged = max(1, isset($geo_context['paged']) ? (int) $geo_context['paged'] : 1);
$region_choices = function_exists('mobilenews_get_geo_region_choices') ? mobilenews_get_geo_region_choices() : array();
$per_page = function_exists('mobilenews_get_option')
    ? max(1, min(30, absint(mobilenews_get_option('geo_regional_posts_per_page', 10))))
    : 10;

$is_fallback = false;
if ('' !== $selected_region && function_exists('mobilenews_query_regional_posts')) {
    $regional_result = mobilenews_query_regional_posts($selected_region, $paged);
    $regional_query = $regional_result['query'];
    $is_fallback = !empty($regional_result['is_fallback']);
} else {
    $regional_query = new WP_Query(array(
        'post_type' => 'post',
        'post_status' => 'publish',
        'posts_per_page' => $per_page,
        'paged' => $paged,
        'ignore_sticky_posts' => true,
        'category_name' => 'regional',
    ));
    if (!$regional_query->have_posts() && $paged <= 1) {
        $regional_query = new WP_Query(array(
            'post_type' => 'post',
            'post_status' => 'publish',
            'posts_per_page' => $per_page,
            'paged' => 1,
            'ignore_sticky_posts' => true,
        ));
    }
}

$regional_cat = get_category_by_slug('regional');
$regional_link = $regional_cat ? get_category_link($regional_cat->term_id) : home_url('/');
?>

<main id="main-content" class="max-w-[1440px] mx-auto px-6 py-8">

    <!-- Geo-Targeting Section -->
    <section class="mb-12">
        <div
            class="bg-surface-light dark:bg-regional-surface-dark rounded-3xl p-8 border border-gray-100 dark:border-gray-800 flex flex-col md:flex-row gap-12 items-center">
            <div class="flex-1 space-y-6">
                <div>
                    <span
                        class="inline-block bg-primary/10 text-primary px-3 py-1 rounded-full text-xs font-bold mb-4"><?php echo esc_html__('GEO-TARGETING', 'mobilenews'); ?></span>
                    <h1 class="text-4xl md:text-5xl font-black leading-tight tracking-tight"><?php echo esc_html__('Eksplorasi Berita', 'mobilenews'); ?><br /><span class="text-primary"><?php echo esc_html__('Berdasarkan Wilayah', 'mobilenews'); ?></span></h1>
                    <p class="mt-4 text-gray-500 dark:text-gray-400 text-lg leading-relaxed"><?php echo esc_html__('Dapatkan informasi terkini yang relevan dengan lokasi Anda. Pilih provinsi melalui peta atau daftar drop-down.', 'mobilenews'); ?></p>
                </div>
                <!-- Province Selector Form -->
                <form action="<?php echo esc_url(get_permalink()); ?>" method="get"
                    class="flex flex-wrap gap-4 items-end">
                    <div class="flex-1 min-w-[240px]">
                        <label for="regional-region-select" class="block text-sm font-bold mb-2"><?php echo esc_html__('Pilih Provinsi', 'mobilenews'); ?></label>
                        <div class="relative">
                            <select id="regional-region-select" name="region"
                                class="w-full bg-white dark:bg-regional-bg-dark border border-gray-200 dark:border-gray-700 rounded-xl px-4 py-3 appearance-none focus:ring-2 focus:ring-primary focus:border-primary outline-none">
                                <option value="" <?php selected($selected_region, ''); ?>><?php echo esc_html__('Semua Wilayah', 'mobilenews'); ?></option>
                                <?php foreach ($region_choices as $region_value => $region_label): ?>
                                    <option value="<?php echo esc_attr($region_value); ?>" <?php selected($selected_region, $region_value); ?>><?php echo esc_html($region_label); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <span
                                class="material-symbols-outlined absolute right-4 top-1/2 -translate-y-1/2 pointer-events-none text-gray-400" aria-hidden="true">expand_more</span>
                        </div>
                    </div>
                    <button type="submit"
                        class="bg-primary text-white h-[50px] px-8 rounded-xl font-bold flex items-center gap-2 hover:opacity-90 transition-opacity">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">filter_list</span>
                        <?php echo esc_html__('Filter Wilayah', 'mobilenews'); ?>
                    </button>
                    <button type="button" id="regional-detect-location" aria-label="<?php echo esc_attr__('Deteksi lokasi saya', 'mobilenews'); ?>"
                        class="bg-gray-100 dark:bg-gray-800 text-text-dark dark:text-white h-[50px] px-6 rounded-xl font-bold flex items-center gap-2 hover:opacity-90 transition-opacity">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">near_me</span>
                    </button>
                </form>
            </div>

            <!-- Region Info Panel -->
            <div class="flex-1 w-full max-w-[500px]">
                <div class="relative">
                    <div class="w-full aspect-square bg-gradient-to-br from-primary/10 via-white to-gray-50 dark:from-primary/20 dark:via-regional-bg-dark dark:to-regional-surface-dark rounded-2xl border border-gray-200 dark:border-gray-700 p-8 shadow-xl overflow-hidden flex flex-col items-center justify-center text-center gap-4">
                        <span class="material-symbols-outlined text-primary text-6xl" aria-hidden="true">public</span>
                        <div>
                            <p class="text-xs font-black uppercase tracking-widest text-primary mb-1"><?php echo esc_html__('Wilayah Terpilih', 'mobilenews'); ?></p>
                            <p class="text-2xl font-black dark:text-white"><?php echo $selected_region ? esc_html($selected_region) : esc_html__('Semua Indonesia', 'mobilenews'); ?></p>
                        </div>
                        <?php if ($auto_detected): ?>
                            <p class="inline-flex items-center gap-1 text-xs font-bold text-primary bg-primary/10 rounded-full px-3 py-1">
                                <span class="material-symbols-outlined text-sm" aria-hidden="true">my_location</span>
                                <?php echo esc_html__('Terdeteksi otomatis dari lokasi Anda', 'mobilenews'); ?>
                            </p>
                        <?php endif; ?>
                        <p class="text-sm text-gray-500 dark:text-gray-400 max-w-xs"><?php echo esc_html__('Gunakan pemilih provinsi atau tombol deteksi lokasi untuk melihat berita dari wilayah Anda.', 'mobilenews'); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Main Content Area -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">

        <!-- News Feed -->
        <div class="<?php echo esc_attr(is_active_sidebar('main-sidebar') ? 'lg:col-span-8 xl:col-span-9' : 'lg:col-span-12'); ?> space-y-10">
            <!-- Region Headline -->
            <div class="flex flex-wrap items-center justify-between border-b-4 border-primary pb-4">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-primary text-3xl" aria-hidden="true">location_on</span>
                    <h2 class="text-3xl font-black tracking-tight">
                        <?php
                        if ('' !== $selected_region) {
                            echo sprintf(
                                /* translators: %s: selected region name */
                                esc_html__('Berita: %s', 'mobilenews'),
                                esc_html($selected_region)
                            );
                        } else {
                            echo esc_html__('Berita Regional Terkini', 'mobilenews');
                        }
                        ?>
                    </h2>
                </div>
                <a href="<?php echo esc_url($regional_link); ?>"
                    class="text-sm font-bold text-primary flex items-center gap-1 hover:underline">
                    <?php echo esc_html__('Lihat Semua', 'mobilenews'); ?> <span class="material-symbols-outlined text-sm" aria-hidden="true">arrow_forward</span>
                </a>
            </div>

            <?php if ($is_fallback && '' !== $selected_region && $paged <= 1): ?>
                <div role="status" class="p-4 bg-yellow-50 dark:bg-yellow-900/20 text-yellow-800 dark:text-yellow-200 rounded-lg">
                    <?php echo esc_html__('Belum ada berita spesifik untuk wilayah ini. Berikut adalah berita terkini lainnya.', 'mobilenews'); ?>
                </div>
            <?php endif; ?>

            <?php if ($regional_query->have_posts()): ?>
                <?php
                // First post as "Featured Story".
                $regional_query->the_post();
                ?>
                <article class="relative group overflow-hidden rounded-3xl">
                    <div class="aspect-[16/9] w-full bg-gray-200 overflow-hidden">
                        <?php if (has_post_thumbnail()): ?>
                            <?php the_post_thumbnail('large', array(
                                'class' => 'w-full h-full object-cover group-hover:scale-105 transition-transform duration-700',
                                'sizes' => '(max-width: 1024px) 100vw, 800px',
                            )); ?>
                        <?php else: ?>
                            <div class="w-full h-full bg-gray-300"></div>
                        <?php endif; ?>
                    </div>
                    <div
                        class="absolute inset-0 bg-gradient-to-t from-black via-black/40 to-transparent flex flex-col justify-end p-8 text-white">
                        <div class="flex gap-3 mb-4">
                            <span
                                class="bg-primary px-3 py-1 rounded text-[10px] font-black tracking-widest uppercase"><?php echo esc_html__('TERKINI', 'mobilenews'); ?></span>
                            <span
                                class="bg-white/20 backdrop-blur-md px-3 py-1 rounded text-[10px] font-bold"><?php mobilenews_the_time('human'); ?></span>
                        </div>
                        <h3
                            class="text-3xl md:text-4xl font-black mb-4 leading-tight group-hover:text-accent-yellow transition-colors">
                            <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                        </h3>
                        <p class="text-gray-200 line-clamp-2 max-w-2xl mb-6 font-medium">
                            <?php echo esc_html(wp_trim_words(wp_strip_all_tags(get_the_excerpt()), 28)); ?>
                        </p>
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-full border border-white/20 overflow-hidden">
                                <?php echo get_avatar(get_the_author_meta('ID'), 32); ?>
                            </div>
                            <span class="text-sm font-medium"><?php echo esc_html__('Oleh', 'mobilenews'); ?> <span
                                    class="font-bold underline"><?php the_author(); ?></span></span>
                        </div>
                    </div>
                </article>

                <?php if ($regional_query->have_posts()): ?>
                    <!-- Grid Stories Container -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        <?php while ($regional_query->have_posts()): ?>
                            <?php $regional_query->the_post(); ?>
                            <article class="space-y-4 group">
                                <div class="aspect-video rounded-2xl overflow-hidden bg-gray-100">
                                    <?php if (has_post_thumbnail()): ?>
                                        <?php the_post_thumbnail('medium_large', array(
                                            'class' => 'w-full h-full object-cover group-hover:scale-110 transition-transform duration-500',
                                            'sizes' => '(max-width: 768px) 100vw, 400px',
                                        )); ?>
                                    <?php else: ?>
                                        <div class="w-full h-full bg-gray-200"></div>
                                    <?php endif; ?>
                                </div>
                                <div class="space-y-2">
                                    <div class="flex items-center gap-2 text-[10px] font-bold text-primary uppercase">
                                        <?php
                                        $post_categories = get_the_category();
                                        $post_category_name = !empty($post_categories) ? $post_categories[0]->name : __('News', 'mobilenews');
                                        ?>
                                        <span><?php echo esc_html($post_category_name); ?></span>
                                        <span class="text-gray-300 dark:text-gray-600" aria-hidden="true">&bull;</span>
                                        <span class="text-gray-500"><?php mobilenews_the_time('human'); ?></span>
                                    </div>
                                    <h3 class="text-xl font-bold leading-snug group-hover:text-primary transition-colors">
                                        <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                                    </h3>
                                    <p class="text-gray-500 dark:text-gray-400 text-sm line-clamp-2">
                                        <?php echo esc_html(wp_trim_words(wp_strip_all_tags(get_the_excerpt()), 22)); ?>
                                    </p>
                                </div>
                            </article>
                        <?php endwhile; ?>
                    </div>
                <?php endif; ?>

                <?php
                wp_reset_postdata();
                $total_pages = (int) $regional_query->max_num_pages;
                if ($total_pages > 1):
                    $base_query_args = '' !== $selected_region ? array('region' => $selected_region) : array();
                    $page_link = static function ($page_number) use ($base_query_args) {
                        $query_args = $base_query_args;
                        if ($page_number > 1) {
                            $query_args['rpage'] = $page_number;
                        }
                        return add_query_arg($query_args, get_permalink());
                    };
                    $window_start = max(1, $paged - 2);
                    $window_end = min($total_pages, $paged + 2);
                    ?>
                    <nav class="pt-2 flex justify-center" aria-label="<?php echo esc_attr__('Navigasi halaman berita regional', 'mobilenews'); ?>">
                        <div class="flex flex-wrap items-center gap-2">
                            <?php if ($paged > 1): ?>
                                <a href="<?php echo esc_url($page_link($paged - 1)); ?>" rel="prev"
                                    class="inline-flex items-center gap-1 px-4 py-2 rounded-xl border border-gray-200 dark:border-gray-700 text-sm font-bold hover:border-primary hover:text-primary transition-colors">
                                    <span class="material-symbols-outlined text-base" aria-hidden="true">chevron_left</span>
                                    <?php echo esc_html__('Sebelumnya', 'mobilenews'); ?>
                                </a>
                            <?php endif; ?>

                            <?php for ($page_number = $window_start; $page_number <= $window_end; $page_number++): ?>
                                <?php if ($page_number === $paged): ?>
                                    <span aria-current="page"
                                        class="inline-flex items-center justify-center min-w-[40px] h-10 px-3 rounded-xl bg-primary text-white text-sm font-bold tabular-nums">
                                        <?php echo esc_html((string) $page_number); ?>
                                    </span>
                                <?php else: ?>
                                    <a href="<?php echo esc_url($page_link($page_number)); ?>"
                                        class="inline-flex items-center justify-center min-w-[40px] h-10 px-3 rounded-xl border border-gray-200 dark:border-gray-700 text-sm font-bold tabular-nums hover:border-primary hover:text-primary transition-colors"
                                        aria-label="<?php echo esc_attr(sprintf(
                                            /* translators: %s: page number */
                                            __('Halaman %s', 'mobilenews'),
                                            (string) $page_number
                                        )); ?>">
                                        <?php echo esc_html((string) $page_number); ?>
                                    </a>
                                <?php endif; ?>
                            <?php endfor; ?>

                            <?php if ($paged < $total_pages): ?>
                                <a href="<?php echo esc_url($page_link($paged + 1)); ?>" rel="next"
                                    class="inline-flex items-center gap-1 px-4 py-2 rounded-xl border border-gray-200 dark:border-gray-700 text-sm font-bold hover:border-primary hover:text-primary transition-colors">
                                    <?php echo esc_html__('Berikutnya', 'mobilenews'); ?>
                                    <span class="material-symbols-outlined text-base" aria-hidden="true">chevron_right</span>
                                </a>
                            <?php endif; ?>
                        </div>
                    </nav>
                <?php endif; ?>
            <?php else: ?>
                <p class="text-lg"><?php echo esc_html__('Belum ada berita regional saat ini.', 'mobilenews'); ?></p>
                <?php wp_reset_postdata(); ?>
            <?php endif; ?>

            <!-- Newsletter Banner -->
            <div
                class="bg-primary/5 rounded-3xl p-8 border border-primary/20 flex flex-col md:flex-row items-center justify-between gap-6 dark:bg-primary/10 dark:border-primary/30">
                <div class="space-y-1 text-center md:text-left">
                    <h3 class="text-2xl font-black"><?php echo esc_html__('Ikuti Berita Regional', 'mobilenews'); ?></h3>
                    <p class="text-gray-600 dark:text-gray-300"><?php echo esc_html__('Dapatkan update mingguan langsung ke email Anda.', 'mobilenews'); ?></p>
                </div>
                <form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post" class="flex w-full md:w-auto gap-2">
                    <input type="hidden" name="action" value="mobilenews_subscribe">
                    <?php mobilenews_newsletter_nonce_field(); ?>
                    <input type="text" name="website" value="" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">
                    <label class="sr-only" for="regional-newsletter-email"><?php echo esc_html__('Email Anda', 'mobilenews'); ?></label>
                    <input id="regional-newsletter-email" name="newsletter_email" required
                        class="flex-1 md:w-64 bg-white dark:bg-regional-bg-dark border-gray-200 dark:border-gray-700 rounded-xl px-4 py-3 focus:ring-primary focus:border-primary outline-none"
                        placeholder="<?php echo esc_attr__('Email Anda', 'mobilenews'); ?>" type="email" />
                    <button type="submit"
                        class="bg-primary text-white px-6 py-3 rounded-xl font-bold hover:bg-primary/90 transition-colors"><?php echo esc_html__('Langganan', 'mobilenews'); ?></button>
                </form>
            </div>

        </div>

        <!-- Sidebar -->
        <?php get_sidebar(); ?>

    </div>

</main>

<?php get_footer(); ?>
