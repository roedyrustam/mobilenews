<?php
/**
 * Search Overlay Template
 *
 * Visibility controlled entirely by CSS (.search-overlay / .search-overlay--open).
 * No inline style manipulation from JS — prevents bleed-through on mobile.
 *
 * @package MobileNews
 */
?>
<div id="mobilenews-search-overlay"
     role="dialog"
     aria-modal="true"
     aria-label="<?php esc_attr_e('Pencarian berita', 'mobilenews'); ?>"
     aria-hidden="true"
     inert
     class="search-overlay">

    <!-- ── Top bar ───────────────────────────────────────────── -->
    <div class="search-overlay__bar">
        <div class="search-overlay__bar-inner">
            <div class="flex items-center gap-2 text-primary min-w-0">
                <span class="material-symbols-outlined text-xl shrink-0" aria-hidden="true">search</span>
                <span class="font-bold text-sm text-gray-900 dark:text-white truncate">
                    <?php bloginfo('name'); ?>
                </span>
            </div>
            <button type="button"
                    id="mobilenews-search-close"
                    aria-label="<?php esc_attr_e('Tutup pencarian', 'mobilenews'); ?>"
                    class="search-overlay__close">
                <span class="material-symbols-outlined" aria-hidden="true">close</span>
            </button>
        </div>
    </div>

    <!-- ── Scrollable content ────────────────────────────────── -->
    <div class="search-overlay__body">
        <div class="search-overlay__content">

            <!-- Search form -->
            <form role="search"
                  action="<?php echo esc_url(home_url('/')); ?>"
                  method="get"
                  class="search-overlay__form">
                <h2 class="search-overlay__heading">
                    <?php esc_html_e('Apa yang ingin Anda baca hari ini?', 'mobilenews'); ?>
                </h2>
                <div class="search-overlay__input-wrap">
                    <span class="material-symbols-outlined search-overlay__input-icon" aria-hidden="true">search</span>
                    <label for="mobilenews-search-input" class="sr-only">
                        <?php esc_html_e('Cari berita', 'mobilenews'); ?>
                    </label>
                    <input id="mobilenews-search-input"
                           name="s"
                           type="search"
                           autocomplete="off"
                           spellcheck="false"
                           placeholder="<?php esc_attr_e('Cari berita, topik, atau tren terbaru…', 'mobilenews'); ?>"
                           class="search-overlay__input"
                           aria-autocomplete="list"
                           aria-controls="mn-live-results"
                           aria-expanded="false" />
                    <span class="search-overlay__input-hint" aria-hidden="true">
                        <kbd>Enter</kbd>
                    </span>
                    <button type="submit" class="search-overlay__submit" aria-label="<?php esc_attr_e('Cari', 'mobilenews'); ?>">
                        <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
                    </button>
                </div>
            </form>

            <!-- Live search results (populated by JS) -->
            <div id="mn-live-results"
                 class="hidden rounded-2xl border border-gray-100 dark:border-gray-800 overflow-hidden bg-white dark:bg-gray-900 shadow-sm mb-2"
                 role="region"
                 aria-label="<?php esc_attr_e('Hasil pencarian', 'mobilenews'); ?>"
                 aria-live="polite">
            </div>

            <!-- Two-column layout (stack on mobile) — shown when no live results -->
            <div id="mn-search-recent" class="search-overlay__cols">

                <!-- Left: Trending + Categories -->
                <aside class="search-overlay__aside">

                    <!-- Trending tags -->
                    <section>
                        <h3 class="search-overlay__section-label">
                            <span class="material-symbols-outlined" aria-hidden="true">trending_up</span>
                            <?php esc_html_e('Sedang Populer', 'mobilenews'); ?>
                        </h3>
                        <div class="search-overlay__tags">
                            <?php
                            $popular_tags = get_tags(array('orderby' => 'count', 'order' => 'DESC', 'number' => 8));
                            if ($popular_tags) :
                                foreach ($popular_tags as $tag) :
                                    echo '<a class="search-overlay__tag" href="' . esc_url(get_tag_link($tag->term_id)) . '">'
                                        . esc_html($tag->name)
                                        . '</a>';
                                endforeach;
                            else :
                                echo '<span class="text-sm text-gray-400">' . esc_html__('Belum ada topik populer.', 'mobilenews') . '</span>';
                            endif;
                            ?>
                        </div>
                    </section>

                    <!-- Categories -->
                    <section>
                        <h3 class="search-overlay__section-label">
                            <span class="material-symbols-outlined" aria-hidden="true">grid_view</span>
                            <?php esc_html_e('Kategori Utama', 'mobilenews'); ?>
                        </h3>
                        <ul class="search-overlay__cat-list">
                            <?php
                            $top_cats = get_categories(array('number' => 7, 'orderby' => 'count', 'order' => 'DESC', 'hide_empty' => true));
                            foreach ($top_cats as $cat) :
                                ?>
                                <li>
                                    <a href="<?php echo esc_url(get_category_link($cat->term_id)); ?>"
                                       class="search-overlay__cat-link">
                                        <span class="truncate"><?php echo esc_html($cat->name); ?></span>
                                        <span class="search-overlay__cat-count"><?php echo absint($cat->count); ?></span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </section>
                </aside>

                <!-- Right: Recent posts -->
                <section class="search-overlay__recent">
                    <h3 class="search-overlay__section-label">
                        <span class="material-symbols-outlined" aria-hidden="true">article</span>
                        <?php esc_html_e('Berita Terbaru', 'mobilenews'); ?>
                    </h3>

                    <?php
                    $recent = new WP_Query(array(
                        'posts_per_page'      => 4,
                        'ignore_sticky_posts' => 1,
                        'no_found_rows'       => true,
                    ));
                    if ($recent->have_posts()) :
                        while ($recent->have_posts()) :
                            $recent->the_post();
                            $cat = get_the_category();
                            ?>
                            <article class="search-overlay__post">
                                <a href="<?php the_permalink(); ?>" class="search-overlay__post-link" tabindex="0">
                                    <div class="search-overlay__post-thumb">
                                        <?php if (has_post_thumbnail()) : ?>
                                            <?php the_post_thumbnail('thumbnail', array(
                                                'class'   => 'search-overlay__post-img',
                                                'loading' => 'lazy',
                                                'decoding'=> 'async',
                                            )); ?>
                                        <?php else : ?>
                                            <div class="search-overlay__post-placeholder" aria-hidden="true">
                                                <span class="material-symbols-outlined">image</span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="search-overlay__post-body">
                                        <div class="search-overlay__post-meta">
                                            <span class="search-overlay__post-cat">
                                                <?php echo !empty($cat) ? esc_html($cat[0]->name) : 'News'; ?>
                                            </span>
                                            <span aria-hidden="true">·</span>
                                            <time datetime="<?php echo esc_attr(get_the_date('c')); ?>"
                                                  class="search-overlay__post-date">
                                                <?php echo esc_html(get_the_date()); ?>
                                            </time>
                                        </div>
                                        <h4 class="search-overlay__post-title"><?php the_title(); ?></h4>
                                    </div>
                                </a>
                            </article>
                        <?php endwhile;
                        wp_reset_postdata();
                    else : ?>
                        <p class="text-sm text-gray-400"><?php esc_html_e('Belum ada berita terbaru.', 'mobilenews'); ?></p>
                    <?php endif; ?>
                </section>

            </div><!-- /.search-overlay__cols -->
            </div><!-- /#mn-search-recent -->
        </div><!-- /.search-overlay__content -->
    </div><!-- /.search-overlay__body -->
</div>
