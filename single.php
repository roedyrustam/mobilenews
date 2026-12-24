<?php
/**
 * The template for displaying all single posts (Tailwind "Clean Article" Redesign)
 */

get_header();
?>

<main id="main-content" class="max-w-[1440px] mx-auto px-4 lg:px-10 py-8">

    <?php while (have_posts()):
        the_post();

        $share_variant = mobilenews_share_variant();
        $share_position = mobilenews_share_position();
        $show_share = mobilenews_show_social_share();
        $share_top = $show_share && in_array($share_position, array('top', 'both'), true);
        $share_bottom = $show_share && in_array($share_position, array('bottom', 'both'), true);
        ?>

        <!-- Breadcrumbs -->
        <?php mobilenews_breadcrumbs(); ?>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12">
            <!-- Main Content -->
            <?php $article_cols = is_active_sidebar('main-sidebar') ? 'lg:col-span-8 xl:col-span-9' : 'lg:col-span-12'; ?>
            <article id="post-<?php the_ID(); ?>" <?php post_class($article_cols); ?>>


                <!-- Category Label -->
                <span
                    class="inline-block bg-accent-yellow text-black text-[10px] font-black uppercase px-2 py-0.5 rounded-sm mb-4">
                    <?php $cat = get_the_category();
                    echo !empty($cat) ? esc_html($cat[0]->name) : 'News'; ?>
                </span>

                <h1 class="text-4xl md:text-5xl font-extrabold leading-[1.1] tracking-tight mb-6">
                    <?php the_title(); ?>
                </h1>

                <!-- Author & Meta (share buttons aligned with the author row) -->
                <div class="flex flex-wrap items-center justify-between gap-4 border-y border-gray-100 dark:border-white/5 py-6 mb-8">

                    <div class="flex items-center gap-4">
                        <?php if (mobilenews_get_option('single_show_author_meta', true)): ?>
                        <div class="size-12 rounded-full overflow-hidden bg-gray-200 dark:bg-white/5">

                            <?php echo get_avatar(get_the_author_meta('ID'), 96, '', '', array('class' => 'w-full h-full object-cover')); ?>
                        </div>
                        <?php endif; ?>
                        <div>
                            <?php if (mobilenews_get_option('single_show_author_meta', true)): ?>
                            <p class="font-bold text-base"><?php the_author(); ?></p>
                            <?php endif; ?>
                            <div class="text-sm text-gray-500 dark:text-gray-400 flex items-center gap-2">
                                <?php mobilenews_the_time('date'); ?>
                                <?php if (get_the_modified_time('U') > get_the_time('U') + 86400): ?>
                                    <span class="text-xs text-gray-400">• Diperbarui:
                                        <time datetime="<?php echo esc_attr(get_the_modified_date('c')); ?>"><?php echo esc_html(get_the_modified_date()); ?></time></span>
                                <?php endif; ?>
                                <?php if (mobilenews_get_option('single_show_reading_time', true)): ?>
                                <span aria-hidden="true">•</span>
                                <?php if (function_exists('mobilenews_estimated_reading_time')) {
                                    echo esc_html(mobilenews_estimated_reading_time());
                                } ?>
                                <?php endif; ?>
                                <?php if (mobilenews_show_post_views() && function_exists('mobilenews_get_post_views')): ?>
                                <span aria-hidden="true">•</span>
                                <span class="flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[14px]" aria-hidden="true">visibility</span>
                                    <?php echo esc_html(number_format_i18n(mobilenews_get_post_views(get_the_ID()))); ?>
                                </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <?php if ($share_top && 'compact' === $share_variant): ?>
                            <?php get_template_part('template-parts/social-share', null, array('variant' => 'compact')); ?>
                        <?php endif; ?>
                        <a href="<?php echo esc_url(get_author_posts_url(get_the_author_meta('ID'))); ?>"
                            class="border border-primary text-primary px-4 py-1.5 rounded-lg text-sm font-bold hover:bg-primary hover:text-white transition-all">
                            Ikuti
                        </a>
                    </div>
                </div>

                <?php if ($share_top && 'full' === $share_variant): ?>
                    <?php get_template_part('template-parts/social-share', null, array('variant' => 'full', 'class' => 'mt-2 mb-10')); ?>
                <?php endif; ?>

                <!-- Hero Image -->
                <?php if (has_post_thumbnail()): ?>
                    <figure class="mb-10">
                        <div class="aspect-[16/9] w-full bg-gray-100 dark:bg-gray-800 rounded-xl overflow-hidden mb-3">
                            <?php the_post_thumbnail('large', array(
                                'class' => 'w-full h-full object-cover',
                                'fetchpriority' => 'high',
                                'loading' => 'eager',
                                'decoding' => 'async',
                                'sizes' => '(max-width: 1024px) 100vw, 900px'
                            )); ?>
                        </div>
                        <?php if (get_the_post_thumbnail_caption()): ?>
                            <figcaption class="text-sm text-gray-500 italic leading-relaxed">
                                <?php the_post_thumbnail_caption(); ?>
                            </figcaption>
                        <?php endif; ?>
                    </figure>
                <?php endif; ?>



                <!-- Article Body -->
                <div
                    class="entry-content prose prose-lg dark:prose-invert max-w-none leading-relaxed text-gray-800 dark:text-gray-200">
                    <?php
                    // Top Ad (After Title / Before Content)
                    if (function_exists('mobilenews_render_ad')) {
                        $ad_top = mobilenews_render_ad('after_title');
                        if (!empty($ad_top)) {
                            echo '<div class="mobilenews-ad-single-top my-8 flex justify-center overflow-hidden">';
                            echo $ad_top;
                            echo '</div>';
                        }
                    }
                    ?>

                    <?php the_content(); ?>

                    <?php
                    wp_link_pages(array(
                        'before' => '<nav class="page-links flex flex-wrap gap-2 mt-8 text-sm font-bold" aria-label="Halaman artikel">',
                        'after' => '</nav>',
                    ));
                    ?>

                    <?php
                    // Bottom Ad (After Content)
                    if (function_exists('mobilenews_render_ad')) {
                        $ad_bottom = mobilenews_render_ad('after_content');
                        if (!empty($ad_bottom)) {
                            echo '<div class="mobilenews-ad-single-bottom my-8 flex justify-center overflow-hidden">';
                            echo $ad_bottom;
                            echo '</div>';
                        }
                    }
                    ?>

                    <!-- Tags & Engagement -->
                    <?php if (mobilenews_get_option('single_show_tags', true)): ?>
                    <div class="flex flex-wrap gap-2 mt-12 pt-8 border-t border-gray-100 dark:border-gray-800">
                        <?php
                        $tags = get_the_tags();
                        if ($tags) {
                            foreach ($tags as $tag) {
                                echo '<a class="bg-gray-100 dark:bg-gray-800 px-3 py-1 rounded-full text-xs font-semibold hover:bg-primary hover:text-white transition-all" href="' . esc_url(get_tag_link($tag->term_id)) . '">#' . esc_html($tag->name) . '</a>';
                            }
                        }
                        ?>
                    </div>
                    <?php endif; ?>

                    <!-- Newsletter -->
                    <?php if (mobilenews_get_option('single_show_newsletter', true)): ?>
                    <div class="mt-12 bg-primary p-8 rounded-2xl text-white flex flex-col md:flex-row items-center gap-8">
                        <div class="flex-1 text-center md:text-left">
                            <h3 class="text-2xl font-bold mb-2"><?php echo esc_html(mobilenews_get_option('single_newsletter_title', 'Jangan Lewatkan Berita Penting')); ?></h3>
                            <p class="text-white/80"><?php echo esc_html(mobilenews_get_option('single_newsletter_text', 'Dapatkan ringkasan berita terbaik langsung di inbox Anda setiap pagi.')); ?>
                            </p>
                        </div>
                        <form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post" class="w-full md:w-auto flex gap-2">
                            <input type="hidden" name="action" value="mobilenews_subscribe">
                            <?php mobilenews_newsletter_nonce_field(); ?>
                            <input type="text" name="website" value="" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">
                            <label class="sr-only" for="article-newsletter-email">Email Anda</label>
                            <input id="article-newsletter-email" name="newsletter_email" required
                                class="rounded-lg border-none text-black px-4 py-2.5 w-full md:w-64 focus:ring-2 focus:ring-accent-yellow"
                                placeholder="Email Anda" type="email" />
                            <button type="submit"
                                class="bg-accent-yellow text-black font-bold px-6 py-2.5 rounded-lg hover:opacity-90 transition-opacity whitespace-nowrap">Daftar</button>
                        </form>
                    </div>
                    <?php endif; ?>

                    <!-- Author Bio Box -->
                    <?php if (mobilenews_get_option('single_show_author_meta', true) && mobilenews_get_option('single_show_author_bio', true) && get_the_author_meta('description')): ?>
                    <div class="mt-12 p-8 bg-gray-50 dark:bg-white/5 border border-gray-100 dark:border-white/10 rounded-2xl flex flex-col md:flex-row gap-6 items-center md:items-start text-center md:text-left">
                        <div class="size-24 shrink-0 rounded-full overflow-hidden bg-gray-200 dark:bg-zinc-800 border-4 border-white dark:border-zinc-900 shadow-sm">
                            <?php echo get_avatar(get_the_author_meta('ID'), 192, '', '', array('class' => 'w-full h-full object-cover')); ?>
                        </div>
                        <div class="flex-1">
                            <h4 class="text-xl font-bold mb-2 text-gray-900 dark:text-white">Ditulis oleh <?php the_author_posts_link(); ?></h4>
                            <p class="text-gray-600 dark:text-gray-400 text-sm leading-relaxed mb-4">
                                <?php echo wp_kses_post(nl2br(get_the_author_meta('description'))); ?>
                            </p>
                            <?php $author_url = get_the_author_meta('user_url'); ?>
                            <?php if ($author_url): ?>
                            <a href="<?php echo esc_url($author_url); ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-primary font-bold text-sm hover:underline">
                                <span class="material-symbols-outlined text-[16px]">language</span> Website Penulis
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Article Footer Share -->
                    <?php if ($share_bottom): ?>
                        <?php get_template_part('template-parts/social-share', null, array(
                            'variant' => $share_variant,
                            'class' => 'full' === $share_variant ? 'mt-8 mb-4' : 'mt-10 mb-4',
                        )); ?>
                    <?php endif; ?>

                </div><!-- .entry-content -->

                <!-- Comments Section -->
                <?php
                if (comments_open() || get_comments_number()):
                    comments_template();
                endif;
                ?>


            </article>

            <!-- Sidebar Right (Trending) -->
            <?php get_sidebar(); ?>
        </div>

        <!-- Related News Section -->
        <?php if (mobilenews_get_option('single_show_related_posts', true)):
            $related_count = max(1, absint(mobilenews_get_option('single_related_posts_count', 4)));
            $post_id_rel   = get_the_ID();

            // Cache key shared with inline block (busted on save_post).
            $rel_cache_key = 'mobilenews_related_' . $post_id_rel . '_' . $related_count;
            $cached_related = get_transient($rel_cache_key);
            ?>
        <section class="mt-16 border-t border-gray-100 dark:border-gray-800 pt-12 pb-16"
                 aria-label="<?php esc_attr_e('Berita Terkait', 'mobilenews'); ?>">

            <!-- Section header -->
            <div class="flex items-center justify-between mb-8 gap-4">
                <h3 class="text-xl font-black flex items-center gap-3">
                    <span class="inline-block w-1 h-6 bg-primary rounded-full" aria-hidden="true"></span>
                    <?php echo esc_html(mobilenews_get_option('single_related_title', 'Berita Terkait')); ?>
                </h3>
                <?php
                $primary_cat = mobilenews_get_primary_category($post_id_rel);
                if ($primary_cat) :
                ?>
                <a href="<?php echo esc_url(get_category_link($primary_cat->term_id)); ?>"
                   class="text-xs font-bold text-primary hover:underline inline-flex items-center gap-1 shrink-0">
                    <?php esc_html_e('Lihat Semua', 'mobilenews'); ?>
                    <span class="material-symbols-outlined text-sm" aria-hidden="true">arrow_forward</span>
                </a>
                <?php endif; ?>
            </div>

            <!-- Cards grid -->
            <div class="mn-related-grid">
                <?php
                if (false !== $cached_related) {
                    echo $cached_related; // phpcs:ignore WordPress.Security.EscapeOutput
                } else {
                    ob_start();

                    // Tag-first, category fallback.
                    $rel_query = null;
                    $tags_rel  = get_the_tags($post_id_rel);
                    if ($tags_rel) {
                        $rel_query = new WP_Query(array(
                            'tag__in'             => wp_list_pluck($tags_rel, 'term_id'),
                            'post__not_in'        => array($post_id_rel),
                            'posts_per_page'      => $related_count,
                            'ignore_sticky_posts' => 1,
                            'no_found_rows'       => true,
                        ));
                    }
                    if (!$rel_query || !$rel_query->have_posts()) {
                        $cats_rel = get_the_category($post_id_rel);
                        if ($cats_rel) {
                            $rel_query = new WP_Query(array(
                                'category__in'        => wp_list_pluck($cats_rel, 'term_id'),
                                'post__not_in'        => array($post_id_rel),
                                'posts_per_page'      => $related_count,
                                'ignore_sticky_posts' => 1,
                                'no_found_rows'       => true,
                            ));
                        }
                    }

                    if ($rel_query && $rel_query->have_posts()) :
                        while ($rel_query->have_posts()) : $rel_query->the_post();
                            $r_cat = get_the_category();
                            ?>
                            <a href="<?php the_permalink(); ?>" class="mn-related-card">
                                <div class="mn-related-card__thumb">
                                    <?php if (has_post_thumbnail()) : ?>
                                        <?php the_post_thumbnail('medium', array(
                                            'class'   => 'mn-related-card__img',
                                            'loading' => 'lazy',
                                            'decoding'=> 'async',
                                        )); ?>
                                    <?php else : ?>
                                        <div class="mn-related-card__img" style="background:linear-gradient(135deg,#e5e7eb,#f9fafb);display:flex;align-items:center;justify-content:center;">
                                            <span class="material-symbols-outlined" style="color:#d1d5db;font-size:2rem;" aria-hidden="true">image</span>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($r_cat)) : ?>
                                        <span class="mn-related-card__badge"><?php echo esc_html($r_cat[0]->name); ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="mn-related-card__body">
                                    <h4 class="mn-related-card__title"><?php the_title(); ?></h4>
                                    <div class="mn-related-card__meta">
                                        <span class="material-symbols-outlined" aria-hidden="true">schedule</span>
                                        <?php mobilenews_the_time('human'); ?>
                                        <span aria-hidden="true">·</span>
                                        <?php echo esc_html(mobilenews_estimated_reading_time()); ?>
                                    </div>
                                </div>
                            </a>
                            <?php
                        endwhile;
                        wp_reset_postdata();
                    else :
                        echo '<p class="text-sm text-gray-400 italic col-span-full">'
                            . esc_html__('Tidak ada berita terkait saat ini.', 'mobilenews')
                            . '</p>';
                    endif;

                    $html_rel = ob_get_clean();
                    set_transient($rel_cache_key, $html_rel, HOUR_IN_SECONDS);
                    echo $html_rel; // phpcs:ignore WordPress.Security.EscapeOutput
                }
                ?>
            </div>
        </section>
        <?php endif; ?>

    <?php endwhile; // End of the loop. ?>

</main>

<?php get_footer(); ?>