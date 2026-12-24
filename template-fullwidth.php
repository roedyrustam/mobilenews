<?php
/**
 * Template Name: Full-Width (Modern News)
 * Template Post Type: post, page
 */

get_header();
?>

<main id="main-content" class="max-w-[1440px] mx-auto px-4 lg:px-10 py-12">
    <?php
    while (have_posts()):
        the_post();

        $share_variant = mobilenews_share_variant();
        $share_position = mobilenews_share_position();
        $show_share = mobilenews_show_social_share();
        $share_top = $show_share && in_array($share_position, array('top', 'both'), true);
        $share_bottom = $show_share && in_array($share_position, array('bottom', 'both'), true);
        ?>
        <article id="post-<?php the_ID(); ?>" <?php post_class('max-w-4xl mx-auto'); ?>>

            <!-- Breadcrumbs -->
            <?php mobilenews_breadcrumbs(); ?>

            <!-- Header Section -->
            <header class="mb-12 text-center">
                <?php if (is_singular('post')): ?>
                    <span class="inline-block bg-accent-yellow text-black text-[10px] font-black uppercase px-2 py-1 rounded-md mb-4 shadow-sm">
                        <?php $cat = get_the_category();
                        echo !empty($cat) ? esc_html($cat[0]->name) : 'News'; ?>
                    </span>
                <?php endif; ?>

                <h1 class="text-4xl md:text-6xl font-black tracking-tight mb-6 leading-[1.1]">
                    <?php the_title(); ?>
                </h1>

                <?php if (is_singular('post')): ?>
                    <div class="flex flex-wrap items-center justify-center gap-4 text-sm text-gray-500 font-medium">
                        <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">person</span> <?php the_author(); ?></span>
                        <span class="w-1 h-1 bg-gray-300 rounded-full" aria-hidden="true"></span>
                        <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">schedule</span> <?php mobilenews_the_time('date'); ?></span>
                        <?php if ($share_top && 'compact' === $share_variant): ?>
                            <span class="w-px h-5 bg-gray-200 dark:bg-zinc-700" aria-hidden="true"></span>
                            <?php get_template_part('template-parts/social-share', null, array('variant' => 'compact')); ?>
                        <?php endif; ?>
                    </div>
                    <?php if ($share_top && 'full' === $share_variant): ?>
                        <?php get_template_part('template-parts/social-share', null, array('variant' => 'full', 'class' => 'mt-8 mb-6 text-left')); ?>
                    <?php endif; ?>
                <?php endif; ?>
            </header>

            <!-- Featured Image (Cinema Wide) -->
            <?php if (has_post_thumbnail()): ?>
                <figure class="mb-16 rounded-[2rem] overflow-hidden aspect-[21/9] shadow-2xl">
                    <?php the_post_thumbnail('large', array(
                        'class' => 'w-full h-full object-cover',
                        'sizes' => '(max-width: 1024px) 100vw, 900px',
                        'fetchpriority' => 'high',
                    )); ?>
                </figure>
            <?php endif; ?>

            <!-- Content Area -->
            <div class="prose prose-xl dark:prose-invert max-w-4xl mx-auto leading-relaxed">
                <?php the_content(); ?>
            </div>
            <?php
            wp_link_pages(array(
                'before' => '<nav class="page-links flex flex-wrap gap-2 mt-8 text-sm font-bold" aria-label="Halaman artikel">',
                'after' => '</nav>',
            ));
            ?>

            <?php if (is_singular('post') && $share_bottom): ?>
                <?php get_template_part('template-parts/social-share', null, array(
                    'variant' => $share_variant,
                    'class' => 'full' === $share_variant ? 'mt-10' : 'mt-8',
                )); ?>
            <?php endif; ?>

            <!-- Comments -->
            <div class="mt-16">
                <?php if (comments_open() || get_comments_number())
                    comments_template(); ?>
            </div>
        </article>
    <?php endwhile; ?>
</main>

<?php get_footer(); ?>
