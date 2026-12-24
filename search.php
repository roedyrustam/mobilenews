<?php
/**
 * The template for displaying search results pages
 */

get_header();
?>

<main id="main-content" class="max-w-[1440px] mx-auto w-full px-6 py-12">
    <!-- Breadcrumbs -->
    <nav aria-label="Breadcrumb" class="flex items-center gap-2 mb-10 text-sm">
        <a class="text-gray-500 hover:text-primary transition-colors flex items-center gap-1"
            href="<?php echo esc_url(home_url('/')); ?>">
            <span class="material-symbols-outlined text-sm" aria-hidden="true">home</span> Beranda
        </a>
        <span class="material-symbols-outlined text-gray-300 text-sm" aria-hidden="true">chevron_right</span>
        <span class="text-gray-900 dark:text-white font-bold" aria-current="page">Hasil Pencarian</span>
    </nav>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-12">
        <!-- Left Content Area -->
        <div class="<?php echo esc_attr(is_active_sidebar('main-sidebar') ? 'lg:col-span-8 xl:col-span-9' : 'lg:col-span-12'); ?>">
            <header class="mb-12">
                <span
                    class="inline-block px-3 py-1 bg-primary/10 text-primary text-xs font-bold rounded-full mb-4 uppercase tracking-widest">Pencarian</span>
                <h1 class="text-4xl md:text-5xl font-black leading-tight tracking-tight">
                    <?php
                    printf(
                        /* translators: %s: search query. */
                        esc_html__('Hasil untuk: %s', 'mobilenews'),
                        '<span class="text-primary italic">&ldquo;' . esc_html(get_search_query()) . '&rdquo;</span>'
                    );
                    ?>
                </h1>
                <p class="text-gray-500 mt-4">
                    Ditemukan <?php echo esc_html(number_format_i18n((int) $wp_query->found_posts)); ?> berita yang relevan.
                </p>
            </header>

            <?php
            // Top Ad (After Title / Before Content)
            if (function_exists('mobilenews_render_ad')) {
                $ad_top = mobilenews_render_ad('after_title');
                if (!empty($ad_top)) {
                    echo '<div class="mobilenews-ad-search-top mb-10 flex justify-center overflow-hidden">';
                    echo $ad_top;
                    echo '</div>';
                }
            }
            ?>

            <?php if (have_posts()): ?>
                <div class="space-y-10">
                    <?php
                    while (have_posts()):
                        the_post();
                        get_template_part('template-parts/content', 'card');
                    endwhile;
                    ?>
                </div>

                <?php
                // Bottom Ad (After Content)
                if (function_exists('mobilenews_render_ad')) {
                    $ad_bottom = mobilenews_render_ad('after_content');
                    if (!empty($ad_bottom)) {
                        echo '<div class="mobilenews-ad-search-bottom my-12 flex justify-center overflow-hidden">';
                        echo $ad_bottom;
                        echo '</div>';
                    }
                }
                ?>

                <!-- Pagination -->
                <?php if ($wp_query->max_num_pages > 1): ?>
                        <?php
                        the_posts_pagination(array(
                            'mid_size' => 2,
                            'prev_text' => '<span class="material-symbols-outlined">chevron_left</span>',
                            'next_text' => '<span class="material-symbols-outlined">chevron_right</span>',
                        ));
                        ?>
                <?php endif; ?>

            <?php else: ?>
                <div
                    class="text-center py-24 bg-gray-50 dark:bg-gray-900 rounded-3xl border-2 border-dashed border-gray-100 dark:border-gray-800">
                    <div
                        class="size-24 bg-white dark:bg-gray-800 rounded-full flex items-center justify-center mx-auto mb-6 shadow-xl">
                        <span class="material-symbols-outlined text-4xl text-gray-300">search</span>
                    </div>
                    <h2 class="text-2xl font-black mb-4">Tidak Menemukan Apapun</h2>
                    <p class="text-gray-500 max-w-md mx-auto mb-8">
                        Maaf, kami tidak menemukan berita yang cocok dengan kata kunci tersebut. Coba gunakan kata kunci
                        lain.
                    </p>
                    <div class="max-w-md mx-auto">
                        <?php get_search_form(); ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Sidebar (aside landmark is rendered by sidebar.php) -->
        <?php get_sidebar(); ?>
    </div>
</main>

<?php get_footer(); ?>