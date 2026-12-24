<?php
/**
 * Homepage Video Section — menampilkan video terbaru.
 *
 * @package MobileNews
 */

// Respect theme option toggle
if (function_exists('mobilenews_get_option') && !mobilenews_get_option('video_homepage_enable', true)) {
    return;
}

$video_count = function_exists('mobilenews_get_option')
    ? max(1, min(8, (int) mobilenews_get_option('video_homepage_count', 4)))
    : 4;

$section_title = function_exists('mobilenews_get_option')
    ? mobilenews_get_option('video_homepage_title', '')
    : '';
if ('' === trim($section_title)) {
    $section_title = __('Video Berita', 'mobilenews');
}

$video_query = new WP_Query(array(
    'post_type'           => 'mn_video',
    'post_status'         => 'publish',
    'posts_per_page'      => $video_count,
    'ignore_sticky_posts' => 1,
    'no_found_rows'       => true,
));

if (!$video_query->have_posts()) {
    return;
}

$archive_url = function_exists('mobilenews_get_video_archive_url')
    ? mobilenews_get_video_archive_url()
    : home_url('/video/');
?>
<section class="mb-14" aria-label="<?php esc_attr_e('Video Berita Terbaru', 'mobilenews'); ?>">

    <!-- Section header -->
    <div class="flex items-center justify-between mb-6 gap-4">
        <h2 class="text-xl font-black flex items-center gap-2 dark:text-white">
            <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-primary text-white shrink-0">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">play_circle</span>
            </span>
            <?php echo esc_html($section_title); ?>
        </h2>
        <a href="<?php echo esc_url($archive_url); ?>"
           class="text-xs font-bold text-primary hover:underline inline-flex items-center gap-1 shrink-0">
            <?php esc_html_e('Lihat Semua', 'mobilenews'); ?>
            <span class="material-symbols-outlined text-sm" aria-hidden="true">arrow_forward</span>
        </a>
    </div>

    <!-- Video cards grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <?php
        $is_first = true;
        while ($video_query->have_posts()) :
            $video_query->the_post();
            $layout = $is_first ? 'featured' : 'grid';
            $is_first = false;
            get_template_part('template-parts/content', 'video-card', array('layout' => 'grid'));
        endwhile;
        wp_reset_postdata();
        ?>
    </div>

</section>
