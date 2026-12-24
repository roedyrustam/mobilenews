<?php
/**
 * Template Name: Narrow Reading (Modern News)
 * Template Post Type: post, page
 */

get_header();
?>

<main id="main-content" class="max-w-[1440px] mx-auto px-4 lg:px-10 py-16">
    <?php
    while (have_posts()):
        the_post();

        $share_variant = mobilenews_share_variant();
        $share_position = mobilenews_share_position();
        $show_share = mobilenews_show_social_share();
        $share_top = $show_share && in_array($share_position, array('top', 'both'), true);
        $share_bottom = $show_share && in_array($share_position, array('bottom', 'both'), true);
        ?>
        <article id="post-<?php the_ID(); ?>" <?php post_class('max-w-[720px] mx-auto'); ?>>
            
            <!-- Breadcrumbs -->
            <?php mobilenews_breadcrumbs(); ?>

            <!-- Header Section -->
            <header class="mb-12">
                <h1 class="text-4xl md:text-5xl font-black tracking-tight mb-8 leading-tight">
                    <?php the_title(); ?>
                </h1>

                <?php if (is_singular('post')): ?>
                <div class="flex flex-wrap items-center gap-4 py-6 border-y border-gray-100 dark:border-white/5 mb-12">
                    <div class="size-12 rounded-full overflow-hidden bg-gray-200 shrink-0">
                        <?php echo get_avatar(get_the_author_meta('ID'), 96, '', '', array('class' => 'w-full h-full object-cover')); ?>
                    </div>
                    <div class="flex flex-col flex-1 min-w-0">
                        <span class="text-sm font-black"><?php the_author(); ?></span>
                        <span class="text-xs text-gray-500"><?php mobilenews_the_time('date'); ?> • <?php if (function_exists('mobilenews_estimated_reading_time')) echo esc_html(mobilenews_estimated_reading_time()); ?></span>
                    </div>
                    <?php if ($share_top && 'compact' === $share_variant): ?>
                        <?php get_template_part('template-parts/social-share', null, array('variant' => 'compact')); ?>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                <?php if (is_singular('post') && $share_top && 'full' === $share_variant): ?>
                    <?php get_template_part('template-parts/social-share', null, array('variant' => 'full', 'class' => 'mt-2 mb-8')); ?>
                <?php endif; ?>
            </header>

            <!-- Content Area (Optimized Typography) -->
            <div class="prose prose-xl dark:prose-invert max-w-none prose-p:leading-[1.8] prose-p:mb-8 prose-headings:font-black prose-img:rounded-3xl">
                <?php the_content(); ?>
            </div>
            <?php
            wp_link_pages(array(
                'before' => '<nav class="page-links flex flex-wrap gap-2 mt-8 text-sm font-bold" aria-label="Halaman artikel">',
                'after' => '</nav>',
            ));
            ?>

            <!-- Footer for Posts -->
            <?php if (is_singular('post')): ?>
                <footer class="mt-16 pt-12 border-t border-gray-100 dark:border-white/5">
                    <?php if (mobilenews_get_option('single_show_tags', true)): ?>
                    <div class="flex flex-wrap gap-2 mb-10">
                        <?php
                        $tags = get_the_tags();
                        if ($tags) {
                            foreach ($tags as $tag) {
                                echo '<a class="bg-gray-50 dark:bg-white/5 px-4 py-2 rounded-xl text-xs font-bold hover:bg-primary hover:text-white transition-all" href="' . esc_url(get_tag_link($tag->term_id)) . '">#' . esc_html($tag->name) . '</a>';
                            }
                        }
                        ?>
                    </div>
                    <?php endif; ?>
                    <?php if ($share_bottom): ?>
                        <?php get_template_part('template-parts/social-share', null, array(
                            'variant' => $share_variant,
                            'class' => 'full' === $share_variant ? 'mt-2 mb-4' : 'mt-2',
                        )); ?>
                    <?php endif; ?>
                </footer>
            <?php endif; ?>

            <!-- Comments -->
            <div class="mt-16">
                <?php if (comments_open() || get_comments_number()) comments_template(); ?>
            </div>
        </article>
    <?php endwhile; ?>
</main>

<?php get_footer(); ?>
