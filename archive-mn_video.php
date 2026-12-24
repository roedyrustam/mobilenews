<?php
/**
 * Archive template for mn_video post type.
 * URL: /video/
 *
 * @package MobileNews
 */

get_header();

// Active category filter from ?cat=slug
$active_cat = isset($_GET['cat']) ? sanitize_key(wp_unslash($_GET['cat'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification

$video_cats = get_terms(array(
    'taxonomy'   => 'mn_video_cat',
    'hide_empty' => true,
    'number'     => 20,
));
?>

<main id="main-content" class="max-w-[var(--site-max-width,1280px)] mx-auto px-4 lg:px-10 py-8">

    <!-- Page header -->
    <header class="mb-10">
        <div class="flex items-center gap-3 mb-2">
            <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-primary text-white">
                <span class="material-symbols-outlined text-xl" aria-hidden="true">play_circle</span>
            </span>
            <h1 class="text-3xl md:text-4xl font-black tracking-tight dark:text-white">
                <?php esc_html_e('Video Berita', 'mobilenews'); ?>
            </h1>
        </div>
        <p class="text-gray-500 dark:text-gray-400 ml-13 pl-1">
            <?php
            printf(
                /* translators: %d: total video count */
                esc_html__('%d video berita tersedia', 'mobilenews'),
                (int) wp_count_posts('mn_video')->publish
            );
            ?>
        </p>
    </header>

    <!-- Category filter chips -->
    <?php if (!empty($video_cats) && !is_wp_error($video_cats)) : ?>
    <nav class="flex flex-wrap gap-2 mb-8" aria-label="<?php esc_attr_e('Filter kategori video', 'mobilenews'); ?>">
        <a href="<?php echo esc_url(mobilenews_get_video_archive_url()); ?>"
           class="mn-video-chip <?php echo '' === $active_cat ? 'mn-video-chip--active' : ''; ?>">
            <?php esc_html_e('Semua', 'mobilenews'); ?>
        </a>
        <?php foreach ($video_cats as $vcat) : ?>
        <a href="<?php echo esc_url(add_query_arg('cat', $vcat->slug, mobilenews_get_video_archive_url())); ?>"
           class="mn-video-chip <?php echo $active_cat === $vcat->slug ? 'mn-video-chip--active' : ''; ?>">
            <?php echo esc_html($vcat->name); ?>
            <span class="mn-video-chip__count"><?php echo absint($vcat->count); ?></span>
        </a>
        <?php endforeach; ?>
    </nav>
    <?php endif; ?>

    <!-- Video grid -->
    <?php if (have_posts()) : ?>

        <?php
        // Check if first post is live → show as featured
        $posts = $wp_query->posts;
        $first = !empty($posts) ? $posts[0] : null;
        $first_is_live = $first ? !empty(get_post_meta($first->ID, '_mn_video_is_live', true)) : false;
        ?>

        <?php if ($first_is_live) : ?>
        <!-- Featured LIVE video -->
        <div class="mb-8">
            <?php
            setup_postdata($first);
            get_template_part('template-parts/content', 'video-card', array('layout' => 'featured'));
            wp_reset_postdata();
            ?>
        </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
            <?php
            $skip_first = $first_is_live;
            while (have_posts()) :
                the_post();
                if ($skip_first && get_the_ID() === (int) $first->ID) {
                    $skip_first = false;
                    continue;
                }
                get_template_part('template-parts/content', 'video-card', array('layout' => 'grid'));
            endwhile;
            ?>
        </div>

        <!-- Pagination -->
        <?php if ($wp_query->max_num_pages > 1) : ?>
        <div class="mt-12 flex justify-center">
            <?php
            the_posts_pagination(array(
                'prev_text' => '<span class="material-symbols-outlined" aria-hidden="true">chevron_left</span>',
                'next_text' => '<span class="material-symbols-outlined" aria-hidden="true">chevron_right</span>',
                'mid_size'  => 2,
            ));
            ?>
        </div>
        <?php endif; ?>

    <?php else : ?>
        <div class="text-center py-24 bg-gray-50 dark:bg-gray-900 rounded-3xl">
            <span class="material-symbols-outlined text-6xl text-gray-200 dark:text-gray-700 block mb-4" aria-hidden="true">video_library</span>
            <h2 class="text-xl font-bold text-gray-500"><?php esc_html_e('Belum ada video tersedia.', 'mobilenews'); ?></h2>
        </div>
    <?php endif; ?>

</main>

<?php get_footer(); ?>
