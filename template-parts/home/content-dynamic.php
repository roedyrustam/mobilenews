<?php
/**
 * Template part for displaying the dynamic homepage layout (Tailwind Redesign)
 */
?>

<div class="max-w-[1440px] mx-auto px-4 lg:px-10 py-8">

    <!-- Hero Grid Section -->
    <?php if (mobilenews_get_option('homepage_hero_enable', true)): ?>
        <?php get_template_part('template-parts/home/hero-grid'); ?>
    <?php endif; ?>

    <!-- Top Homepage Ad -->
    <?php
    if (function_exists('mobilenews_render_ad')) {
        $homepage_top_ad = mobilenews_render_ad('after_title');
        if (!empty($homepage_top_ad)) {
            echo '<div class="mb-8 mt-4 overflow-hidden flex justify-center">';
            echo $homepage_top_ad;
            echo '</div>';
        }
    }
    ?>

    <!-- Video Berita Section (hanya tampil jika CPT mn_video aktif & ada konten) -->
    <?php if (post_type_exists('mn_video')): ?>
        <?php get_template_part('template-parts/home/video-section'); ?>
    <?php endif; ?>

    <!-- Editor's Picks Section -->
    <?php if (mobilenews_get_option('homepage_editors_pick_enable', true)): ?>
        <?php get_template_part('template-parts/home/editors-picks'); ?>
    <?php endif; ?>

    <!-- Homepage Mid Ad -->
    <?php
    if (function_exists('mobilenews_render_ad')) {
        $homepage_mid_ad = mobilenews_render_ad('homepage_mid');
        if (!empty($homepage_mid_ad)) {
            echo '<div class="mb-12 mt-4 overflow-hidden flex justify-center">';
            echo $homepage_mid_ad;
            echo '</div>';
        }
    }
    ?>

    <!-- Main Content Area with Sidebar -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-10">
        <!-- Primary Column -->
        <div class="lg:col-span-8 xl:col-span-9">

            <!-- Category Section: News Near You (AJAX Placeholder) -->
            <?php if (mobilenews_get_option('homepage_local_news_enable', true)): ?>
            <div id="local-news-container"
                class="mb-12 bg-gray-50 dark:bg-gray-900 rounded-2xl p-6 border border-gray-100 dark:border-gray-800">
                <div class="flex items-center justify-between mb-6">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined text-primary" aria-hidden="true">location_on</span>
                        <h2 class="text-xl font-extrabold tracking-tight local-news-title"><?php echo esc_html(mobilenews_get_option('homepage_local_news_title', 'Kabar dari')); ?> <span>...</span>
                            (Sekitarmu)</h2>
                    </div>
                </div>
                <!-- ID for AJAX content to populate -->
                <div id="local-news-grid" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Skeleton cards shown while AJAX loads -->
                    <?php for ($i = 0; $i < 4; $i++): ?>
                    <div class="mn-skeleton-card" aria-hidden="true">
                        <div class="mn-skeleton mn-skeleton--thumb"></div>
                        <div class="mn-skeleton-body">
                            <div class="mn-skeleton mn-skeleton--line mn-skeleton--line-sm"></div>
                            <div class="mn-skeleton mn-skeleton--line"></div>
                            <div class="mn-skeleton mn-skeleton--line mn-skeleton--line-short"></div>
                        </div>
                    </div>
                    <?php endfor; ?>
                </div>
            </div>
            <?php endif; ?>


            <!-- Section: Quick Read (Sekilas Info) -->
            <?php if (mobilenews_get_option('homepage_quick_read_enable', true)): ?>
                <?php get_template_part('template-parts/home/quick-read'); ?>
            <?php endif; ?>

            <!-- Section: Category Spotlight (Teknologi & Gaya Hidup) -->
            <?php if (mobilenews_get_option('homepage_spotlight_enable', true)): ?>
                <?php get_template_part('template-parts/home/category-spotlight'); ?>
            <?php endif; ?>


            <!-- Latest News Stream -->
            <?php if (mobilenews_get_option('homepage_latest_enable', true)): ?>
                <?php get_template_part('template-parts/home/latest-stream'); ?>
            <?php endif; ?>

            <!-- Newsletter / Ad Slot -->
            <?php
            if (function_exists('mobilenews_render_ad')) {
                $homepage_bottom_ad = mobilenews_render_ad('after_content');
                if (!empty($homepage_bottom_ad)) {
                    echo '<div class="mb-12 overflow-hidden flex justify-center">';
                    echo $homepage_bottom_ad;
                    echo '</div>';
                }
            }
            ?>
            
            <?php if (mobilenews_get_option('homepage_newsletter_enable', true)): ?>
            <div
                class="mb-12 bg-primary/10 border border-primary/20 rounded-2xl p-8 flex flex-col md:flex-row items-center justify-between gap-6">
                <div class="text-center md:text-left">
                    <h3 class="text-2xl font-extrabold mb-2"><?php echo esc_html(mobilenews_get_option('homepage_newsletter_title', 'Morning Briefing')); ?></h3>
                    <p class="text-gray-600 dark:text-gray-400 font-medium"><?php echo nl2br(esc_html(mobilenews_get_option('homepage_newsletter_text', 'Dapatkan ringkasan berita terpenting setiap pagi langsung di email Anda.'))); ?></p>
                </div>
                <form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post" class="flex w-full md:w-auto gap-2">
                    <input type="hidden" name="action" value="mobilenews_subscribe">
                    <?php mobilenews_newsletter_nonce_field(); ?>
                    <input type="text" name="website" value="" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">
                    <label class="sr-only" for="home-newsletter-email">Email Anda</label>
                    <input id="home-newsletter-email" name="newsletter_email" required
                        class="rounded-lg border-gray-200 dark:bg-gray-800 dark:border-gray-700 flex-1 md:w-64"
                        placeholder="Email Anda" type="email" />
                    <button type="submit"
                        class="bg-primary text-white font-bold px-6 py-2 rounded-lg hover:brightness-110">Daftar</button>
                </form>
            </div>
            <?php endif; ?>
        </div>

        <!-- Sidebar (Custom for Homepage) -->
        <aside id="secondary" class="widget-area lg:col-span-4 xl:col-span-3 space-y-8">

            <!-- Trending / Terpopuler Section -->
            <div
                class="bg-white dark:bg-zinc-900 border border-gray-100 dark:border-gray-800 rounded-2xl p-6 shadow-sm sticky top-24">
                <h3
                    class="text-xl font-black mb-6 flex items-center gap-2 border-b-2 border-gray-100 dark:border-gray-800 pb-3">
                    <span class="text-red-500 material-symbols-outlined">trending_up</span>
                    Sedang Hangat
                </h3>
                <div class="flex flex-col gap-6">
                    <?php
                    $trending = mobilenews_trending_query(5);
                    $t_count = 1;
                    if ($trending->have_posts()):
                        while ($trending->have_posts()):
                            $trending->the_post();
                            ?>
                            <article class="flex gap-4 items-start group">
                                <span aria-hidden="true"
                                    class="text-4xl font-black text-gray-200 dark:text-gray-700 leading-[0.8] group-hover:text-primary transition-colors -mt-1 select-none">
                                    <?php echo esc_html(str_pad((string) $t_count, 2, '0', STR_PAD_LEFT)); ?>
                                </span>
                                <div>
                                    <h3
                                        class="font-bold text-sm leading-snug mb-1 group-hover:text-primary transition-colors line-clamp-2">
                                        <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                                    </h3>
                                    <span class="text-[10px] text-gray-400 font-bold uppercase tracking-wider">
                                        <?php $cat = mobilenews_get_primary_category(); ?>
                                        <?php echo esc_html($cat ? $cat->name : 'News'); ?>
                                    </span>
                                </div>
                            </article>
                            <?php
                            $t_count++;
                        endwhile;
                        wp_reset_postdata();
                    endif;
                    ?>
                </div>
            </div>

            <!-- Standard Widgets -->
            <?php
            if (function_exists('mobilenews_render_ad')) {
                echo mobilenews_render_ad('sidebar');
            }
            ?>
            <?php dynamic_sidebar('main-sidebar'); ?>
        </aside>
    </div>
</div>