<?php
/**
 * Single template for mn_video post type.
 *
 * @package MobileNews
 */

get_header();
?>
<main id="main-content" class="max-w-[var(--site-max-width,1280px)] mx-auto px-4 lg:px-10 py-8">
<?php while (have_posts()) : the_post();

    $post_id     = get_the_ID();
    $is_live     = !empty(get_post_meta($post_id, '_mn_video_is_live', true));
    $duration    = get_post_meta($post_id, '_mn_video_duration', true);
    $embed_html  = function_exists('mobilenews_get_video_embed') ? mobilenews_get_video_embed($post_id) : '';
    $cats        = get_the_terms($post_id, 'mn_video_cat');
    $cat         = (!empty($cats) && !is_wp_error($cats)) ? $cats[0] : null;
?>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-10">

        <!-- Main column -->
        <article class="<?php echo is_active_sidebar('main-sidebar') ? 'lg:col-span-8 xl:col-span-9' : 'lg:col-span-12'; ?>">

            <!-- Breadcrumbs -->
            <?php mobilenews_breadcrumbs(); ?>

            <!-- Category + Live badge -->
            <div class="flex items-center gap-2 mb-4 flex-wrap">
                <?php if ($cat) : ?>
                    <a href="<?php echo esc_url(get_term_link($cat)); ?>"
                       class="inline-block text-[10px] font-black uppercase px-2.5 py-1 rounded bg-primary text-white tracking-wide">
                        <?php echo esc_html($cat->name); ?>
                    </a>
                <?php endif; ?>
                <?php if ($is_live) : ?>
                    <span class="inline-flex items-center gap-1.5 text-[10px] font-black uppercase px-2.5 py-1 rounded bg-red-600 text-white animate-pulse">
                        <span class="w-1.5 h-1.5 rounded-full bg-white" aria-hidden="true"></span>
                        <?php esc_html_e('LIVE', 'mobilenews'); ?>
                    </span>
                <?php endif; ?>
            </div>

            <!-- Title -->
            <h1 class="text-3xl md:text-4xl font-black leading-tight tracking-tight mb-5 dark:text-white">
                <?php the_title(); ?>
            </h1>

            <!-- Meta row -->
            <div class="flex flex-wrap items-center gap-3 text-sm text-gray-500 dark:text-gray-400 mb-6 pb-6 border-b border-gray-100 dark:border-gray-800">
                <?php echo get_avatar(get_the_author_meta('ID'), 32, '', '', array('class' => 'rounded-full')); ?>
                <span class="font-semibold text-gray-700 dark:text-gray-300"><?php the_author(); ?></span>
                <span aria-hidden="true">·</span>
                <?php mobilenews_the_time('date'); ?>
                <?php if ($duration) : ?>
                    <span aria-hidden="true">·</span>
                    <span class="inline-flex items-center gap-1">
                        <span class="material-symbols-outlined text-[14px]" aria-hidden="true">timer</span>
                        <?php echo esc_html($duration); ?>
                    </span>
                <?php endif; ?>
            </div>

            <!-- Video embed -->
            <?php if ($embed_html) : ?>
                <div class="mb-8 rounded-2xl overflow-hidden shadow-xl">
                    <?php echo $embed_html; // phpcs:ignore WordPress.Security.EscapeOutput — sanitized in helper ?>
                </div>
            <?php elseif (has_post_thumbnail()) : ?>
                <figure class="mb-8">
                    <div class="aspect-video rounded-2xl overflow-hidden">
                        <?php the_post_thumbnail('large', array(
                            'class'        => 'w-full h-full object-cover',
                            'fetchpriority'=> 'high',
                            'loading'      => 'eager',
                        )); ?>
                    </div>
                </figure>
            <?php else :
                // Fallback ke YouTube thumbnail external jika embed belum ada
                // dan featured image belum diimport (cron belum jalan)
                $yt_id_single = false;
                $embed_url_s  = (string) get_post_meta($post_id, '_mn_video_embed_url', true);
                $src_type_s   = (string) get_post_meta($post_id, '_mn_video_source_type', true);
                if ('youtube' === $src_type_s || '' === $src_type_s) {
                    $yt_id_single = function_exists('mobilenews_get_youtube_id')
                        ? mobilenews_get_youtube_id($embed_url_s)
                        : false;
                }
                if ($yt_id_single) : ?>
                <figure class="mb-8">
                    <div class="aspect-video rounded-2xl overflow-hidden bg-gray-100 dark:bg-gray-800">
                        <img src="<?php echo esc_url('https://img.youtube.com/vi/' . rawurlencode($yt_id_single) . '/hqdefault.jpg'); ?>"
                             alt="<?php the_title_attribute(); ?>"
                             class="w-full h-full object-cover"
                             loading="eager">
                    </div>
                </figure>
                <?php endif; ?>
            <?php endif; ?>

            <!-- Article body -->
            <div class="entry-content prose prose-lg dark:prose-invert max-w-none leading-relaxed text-gray-800 dark:text-gray-200">
                <?php the_content(); ?>
            </div>

            <!-- Tags -->
            <?php
            $vtags = get_the_tags();
            if ($vtags) : ?>
            <div class="flex flex-wrap gap-2 mt-10 pt-8 border-t border-gray-100 dark:border-gray-800">
                <?php foreach ($vtags as $vtag) : ?>
                    <a class="bg-gray-100 dark:bg-gray-800 px-3 py-1 rounded-full text-xs font-semibold hover:bg-primary hover:text-white transition-all"
                       href="<?php echo esc_url(get_tag_link($vtag->term_id)); ?>">
                        #<?php echo esc_html($vtag->name); ?>
                    </a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <!-- More Videos from same category -->
            <?php if ($cat) :
                $more = new WP_Query(array(
                    'post_type'           => 'mn_video',
                    'post__not_in'        => array($post_id),
                    'posts_per_page'      => 4,
                    'no_found_rows'       => true,
                    'ignore_sticky_posts' => 1,
                    'tax_query'           => array(array(
                        'taxonomy' => 'mn_video_cat',
                        'field'    => 'term_id',
                        'terms'    => $cat->term_id,
                    )),
                ));
                if ($more->have_posts()) :
            ?>
            <section class="mt-14 pt-10 border-t border-gray-100 dark:border-gray-800">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-xl font-black dark:text-white flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary" aria-hidden="true">video_library</span>
                        <?php
                        printf(
                            /* translators: %s: category name */
                            esc_html__('Video lainnya: %s', 'mobilenews'),
                            esc_html($cat->name)
                        );
                        ?>
                    </h3>
                    <a href="<?php echo esc_url(get_term_link($cat)); ?>"
                       class="text-xs font-bold text-primary hover:underline inline-flex items-center gap-1">
                        <?php esc_html_e('Lihat Semua', 'mobilenews'); ?>
                        <span class="material-symbols-outlined text-sm" aria-hidden="true">arrow_forward</span>
                    </a>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <?php while ($more->have_posts()) : $more->the_post();
                        get_template_part('template-parts/content', 'video-card', array('layout' => 'grid'));
                    endwhile; wp_reset_postdata(); ?>
                </div>
            </section>
            <?php endif; endif; ?>

            <!-- Comments -->
            <?php if (comments_open() || get_comments_number()) : ?>
                <div class="mt-10">
                    <?php comments_template(); ?>
                </div>
            <?php endif; ?>

        </article>

        <!-- Sidebar -->
        <?php get_sidebar(); ?>

    </div>

<?php endwhile; ?>
</main>
<?php get_footer(); ?>
