<?php
/**
 * Template part for displaying the Hero Grid on the homepage
 */
?>
<section class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-12">
    <?php
    // Reuse the hero query built early for the LCP preload (single query).
    if (function_exists('mobilenews_get_homepage_hero_query')) {
        $hero_query = mobilenews_get_homepage_hero_query();
        if ($hero_query instanceof WP_Query) {
            $hero_query->rewind_posts();
        }
    } else {
        $hero_cat = mobilenews_get_option('homepage_hero_category');
        $hero_args = array(
            'posts_per_page'      => 5,
            'ignore_sticky_posts' => 1,
            'no_found_rows'       => true,
        );
        if (!empty($hero_cat)) {
            $hero_args['cat'] = absint($hero_cat);
        }
        $hero_query = new WP_Query($hero_args);
    }


    if ($hero_query->have_posts()):

        $post_count = 0;
        while ($hero_query->have_posts()):
            $hero_query->the_post();
            $post_count++;

            if ($post_count === 1):
                ?>
                <article class="lg:col-span-7 hero-grid-main group cursor-pointer relative -translate-y-0 transition-all duration-500 hover:-translate-y-2 min-h-[500px] lg:min-h-[580px] xl:min-h-[620px]">
                    <div class="relative h-full overflow-hidden rounded-xl">


                        <!-- Clickable Area (Image & Gradient) -->
                        <a href="<?php the_permalink(); ?>" class="absolute inset-0 z-0 overflow-hidden" tabindex="-1" aria-hidden="true">
                            <?php if (has_post_thumbnail()): ?>
                                <div class="absolute inset-0 scale-100 group-hover:scale-110 transition-transform duration-1000">
                                    <?php the_post_thumbnail('large', array(
                                        'class' => 'w-full h-full object-cover',
                                        'fetchpriority' => 'high',
                                        'loading' => 'eager',
                                        'decoding' => 'async',
                                        'sizes' => '(max-width: 1024px) 100vw, 760px'
                                    )); ?>
                                </div>
                            <?php endif; ?>
                            <!-- Gradient Overlay (Ensures text legibility) -->
                            <div class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/40 to-black/10"></div>
                        </a>

                        <div class="absolute bottom-6 left-6 right-6 p-6 lg:p-8 bg-black/20 backdrop-blur-md border border-white/10 rounded-2xl group-hover:border-primary/30 transition-all duration-500 z-10">
                            <div class="flex items-center gap-3 mb-4">
                                <span class="bg-primary text-white text-[10px] font-black uppercase px-3 py-1 rounded-full tracking-[1.5px] shadow-lg shadow-primary/20">
                                    <?php $cat = get_the_category();
                                    echo !empty($cat) ? esc_html($cat[0]->name) : 'News'; ?>
                                </span>
                                <span class="text-white/60 text-[10px] uppercase font-bold tracking-widest leading-none">Featured Story</span>
                            </div>
                            <h2 class="text-white text-3xl xl:text-5xl font-black leading-[1.1] mb-4 tracking-tighter">
                                <a href="<?php the_permalink(); ?>" class="hover:text-primary transition-colors">
                                    <?php the_title(); ?>
                                </a>
                            </h2>
                            <p class="text-white/70 line-clamp-2 max-w-2xl text-base font-medium leading-relaxed">
                                <?php echo esc_html(wp_trim_words(wp_strip_all_tags(get_the_excerpt()), 24)); ?>
                            </p>
                        </div>

                    </div>
                </article>

                <!-- Open Side Hero Container (2x2 Grid) -->
                <div class="lg:col-span-5 grid grid-cols-1 md:grid-cols-2 gap-4 lg:gap-6">
                <?php else: ?>
                    <!-- Side Hero Item -->
                    <article class="relative h-[250px] lg:h-[280px] xl:h-[300px] rounded-3xl overflow-hidden group cursor-pointer hover-lift shadow-lg">

                        <!-- Clickable Area (Image & Gradient) -->
                        <a href="<?php the_permalink(); ?>" class="absolute inset-0 z-0 overflow-hidden" tabindex="-1" aria-hidden="true">
                            <?php if (has_post_thumbnail()): ?>
                                <?php the_post_thumbnail('medium_large', array(
                                    'class' => 'absolute inset-0 w-full h-full object-cover group-hover:scale-110 transition-transform duration-700',
                                    'sizes' => '(max-width: 1024px) 50vw, 320px',
                                )); ?>
                            <?php endif; ?>
                            <!-- Gradient Overlay for Side Items -->
                            <div class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/20 to-transparent opacity-80 group-hover:opacity-100 transition-opacity duration-500"></div>
                        </a>

                        <!-- Content Overlay -->
                        <div class="absolute inset-0 p-4 flex flex-col justify-end z-10 border-0 group-hover:border-primary/20 transition-all">
                            <div class="flex flex-wrap gap-2 mb-2">
                                <span class="bg-primary/90 text-white text-[8px] font-black uppercase px-2 py-0.5 rounded-full tracking-wider">
                                    <?php $cat = get_the_category(); echo !empty($cat) ? esc_html($cat[0]->name) : 'News'; ?>
                                </span>
                            </div>
                            <h3 class="text-white text-sm xl:text-base font-black leading-tight line-clamp-2">
                                <a href="<?php the_permalink(); ?>" class="hover:text-primary transition-colors">
                                    <?php the_title(); ?>
                                </a>
                            </h3>
                        </div>
                    </article>
                <?php endif;

        endwhile;

        // Close Side Hero Container
        echo '</div>';
        wp_reset_postdata();
    endif;
    ?>
</section>