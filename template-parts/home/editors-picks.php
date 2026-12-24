<?php
/**
 * Template part for displaying Editor's Picks on the homepage
 */
?>
<section class="mb-14 border-b border-gray-100 dark:border-gray-800 pb-10">
    <div class="flex items-center justify-between mb-8">
        <h2 class="text-2xl font-black border-l-4 border-primary pl-4"><?php echo esc_html(mobilenews_get_option('homepage_editors_pick_title', 'Pilihan Redaksi')); ?></h2>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-x-6 gap-y-8">
        <?php
        $editors_cat_id = absint(mobilenews_get_option('homepage_editors_pick_category', 0));
        $editors_count = max(1, absint(mobilenews_get_option('homepage_editors_pick_count', 4)));

        if ($editors_cat_id) {
            $editors_query = new WP_Query(array(
                'cat' => $editors_cat_id,
                'posts_per_page' => $editors_count,
                'ignore_sticky_posts' => 1,
                'no_found_rows' => true,
            ));
        } else {
            // Default category slug when no category is selected in Theme Options.
            $editors_query = new WP_Query(array(
                'category_name' => 'pilihan-redaksi',
                'posts_per_page' => $editors_count,
                'ignore_sticky_posts' => 1,
                'no_found_rows' => true,
            ));
        }

        // Fallback: latest posts after the 5 hero posts
        if (!$editors_query->have_posts()) {
            $editors_query = new WP_Query(array(
                'posts_per_page' => $editors_count,
                'ignore_sticky_posts' => 1,
                'offset' => 5,
                'no_found_rows' => true,
            ));
        }

        if ($editors_query->have_posts()):
            while ($editors_query->have_posts()):
                $editors_query->the_post();
                ?>
                <article class="group cursor-pointer">
                    <a href="<?php the_permalink(); ?>" class="aspect-[4/3] rounded-xl overflow-hidden mb-4 relative bg-gray-100 dark:bg-gray-800 block" tabindex="-1" aria-hidden="true">
                        <?php if (has_post_thumbnail()): ?>
                            <?php the_post_thumbnail('medium', array(
                                'class' => 'w-full h-full object-cover group-hover:scale-110 transition-transform duration-500',
                                'sizes' => '(max-width: 1024px) 50vw, 300px',
                            )); ?>
                        <?php endif; ?>
                        <span
                            class="absolute top-2 left-2 bg-black/80 text-white text-[9px] font-bold uppercase px-2 py-1 rounded backdrop-blur-sm">
                            <?php $cat = get_the_category();
                            echo !empty($cat) ? esc_html($cat[0]->name) : 'News'; ?>
                        </span>
                    </a>
                    <h3 class="font-bold text-base leading-snug group-hover:text-primary transition-colors mb-2">
                        <a href="<?php the_permalink(); ?>">
                            <?php the_title(); ?>
                        </a>
                    </h3>
                    <p class="text-xs text-gray-500">
                        <?php mobilenews_the_time('date'); ?>
                    </p>
                </article>
            <?php endwhile;
            wp_reset_postdata();
        endif;
        ?>
    </div>
</section>