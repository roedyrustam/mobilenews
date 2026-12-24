<?php
/**
 * The template for displaying archive pages (Tailwind Redesign)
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
        <span class="text-gray-900 dark:text-white font-bold" aria-current="page"><?php the_archive_title(); ?></span>
    </nav>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-12">
        <!-- Left Content Area -->
        <div class="<?php echo esc_attr(is_active_sidebar('main-sidebar') ? 'lg:col-span-8 xl:col-span-9' : 'lg:col-span-12'); ?>">
            <!-- Page Heading Container -->
            <div class="relative mb-12 p-8 md:p-12 rounded-3xl bg-gray-50 dark:bg-gray-800/50 overflow-hidden">
                <div class="absolute top-0 right-0 -mr-20 -mt-20 size-64 bg-primary/10 rounded-full blur-3xl"></div>

                <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
                    <div class="max-w-xl">
                        <span
                            class="inline-block px-3 py-1 bg-primary/10 text-primary text-xs font-bold rounded-full mb-4 uppercase tracking-widest">Arsip
                            Berita</span>
                        <h1 class="text-4xl md:text-5xl font-black mb-4 leading-tight tracking-tight">
                            <?php the_archive_title(); ?>
                        </h1>
                        <?php if (get_the_archive_description()): ?>
                            <div class="text-gray-600 dark:text-gray-400 text-lg leading-relaxed">
                                <?php the_archive_description(); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <?php
            // Top Ad (After Title / Before Content)
            if (function_exists('mobilenews_render_ad')) {
                $ad_top = mobilenews_render_ad('after_title');
                if (!empty($ad_top)) {
                    echo '<div class="mobilenews-ad-archive-top mb-10 flex justify-center overflow-hidden">';
                    echo $ad_top;
                    echo '</div>';
                }
            }
            ?>

            <?php if (have_posts()): ?>
                <input type="hidden" id="current-archive-cat" value="<?php echo esc_attr(get_query_var('cat')); ?>">
                <?php 
                $archive_layout = mobilenews_get_option('archive_layout', 'list');
                $container_class = ($archive_layout === 'grid') ? 'grid grid-cols-1 md:grid-cols-2 gap-8' : 'space-y-10';
                ?>
                <div id="mobilenews-archive-posts-container" class="<?php echo esc_attr($container_class); ?>">
                <?php
                while (have_posts()):
                    the_post();
                    get_template_part('template-parts/content', 'card', array('layout' => $archive_layout));
                endwhile;
                ?>
                </div>

                <?php
                // Bottom Ad (After Content)
                if (function_exists('mobilenews_render_ad')) {
                    $ad_bottom = mobilenews_render_ad('after_content');
                    if (!empty($ad_bottom)) {
                        echo '<div class="mobilenews-ad-archive-bottom my-12 flex justify-center overflow-hidden">';
                        echo $ad_bottom;
                        echo '</div>';
                    }
                }
                ?>

            <!-- Load More / Pagination -->
                <?php if ($wp_query->max_num_pages > 1): ?>
                    <div class="mt-16 flex justify-center">
                        <button type="button"
                            id="mobilenews-load-more"
                            data-page="1"
                            data-max-page="<?php echo esc_attr($wp_query->max_num_pages); ?>"
                            class="group relative inline-flex items-center gap-3 bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 text-gray-900 dark:text-white px-10 py-4 rounded-2xl font-bold transition-all hover:border-primary hover:shadow-xl hover:shadow-primary/5 active:scale-95">
                            <span><?php esc_html_e('Muat Berita Lainnya', 'mobilenews'); ?></span>
                            <span class="material-symbols-outlined text-lg group-hover:rotate-180 transition-transform duration-500"
                                  id="load-more-spinner" aria-hidden="true">refresh</span>
                        </button>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <div class="text-center py-20 bg-gray-50 dark:bg-gray-900 rounded-3xl">
                    <span class="material-symbols-outlined text-6xl text-gray-200 dark:text-gray-700 mb-4 block" aria-hidden="true">article</span>
                    <p class="text-gray-500 text-xl font-medium"><?php esc_html_e('Belum ada berita dalam kategori ini.', 'mobilenews'); ?></p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Sidebar (aside landmark is rendered by sidebar.php) -->
        <?php get_sidebar(); ?>
    </div>
</main>

<?php get_footer(); ?>