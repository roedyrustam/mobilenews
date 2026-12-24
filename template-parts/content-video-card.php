<?php
/**
 * Template part: Video Card
 *
 * Dipakai di archive-mn_video.php dan widget/bagian lain.
 * Args:
 *   $args['layout'] — 'grid' (default) | 'list' | 'featured'
 *
 * @package MobileNews
 */

$layout    = isset($args['layout']) ? $args['layout'] : 'grid';
$post_id   = get_the_ID();
$permalink = get_permalink();
$duration  = get_post_meta($post_id, '_mn_video_duration', true);
$is_live   = !empty(get_post_meta($post_id, '_mn_video_is_live', true));
$yt_id     = false;

$embed_url   = (string) get_post_meta($post_id, '_mn_video_embed_url', true);
$source_type = (string) get_post_meta($post_id, '_mn_video_source_type', true);
if ('youtube' === $source_type || '' === $source_type) {
    $yt_id = function_exists('mobilenews_get_youtube_id') ? mobilenews_get_youtube_id($embed_url) : false;
}

// Thumbnail priority:
// 1. Featured image (diimport otomatis dari YouTube ke media library)
// 2. YouTube external URL sebagai fallback sementara (sebelum cron jalan)
// 3. Placeholder
$thumb_url  = get_the_post_thumbnail_url($post_id, 'medium_large');
$is_ext_thumb = false;
if (!$thumb_url && $yt_id) {
    // Cron belum jalan — pakai external URL sementara
    $thumb_url    = 'https://img.youtube.com/vi/' . rawurlencode($yt_id) . '/mqdefault.jpg';
    $is_ext_thumb = true;
}

$cats = get_the_terms($post_id, 'mn_video_cat');
$cat  = (!empty($cats) && !is_wp_error($cats)) ? $cats[0] : null;
?>
<article <?php post_class('mn-video-card mn-video-card--' . esc_attr($layout)); ?>>
    <a href="<?php echo esc_url($permalink); ?>" class="mn-video-card__media" aria-label="<?php echo esc_attr(get_the_title()); ?>">

        <?php if ($thumb_url) : ?>
            <img src="<?php echo esc_url($thumb_url); ?>"
                 alt="<?php echo esc_attr(get_the_title()); ?>"
                 class="mn-video-card__thumb"
                 loading="lazy"
                 decoding="async"
                 <?php if (!$is_ext_thumb) : ?>
                 width="480" height="270"
                 <?php endif; ?>>
        <?php else : ?>
            <div class="mn-video-card__thumb mn-video-card__thumb--placeholder" aria-hidden="true"></div>
        <?php endif; ?>

        <!-- Play button overlay -->
        <div class="mn-video-card__play" aria-hidden="true">
            <span class="material-symbols-outlined">play_arrow</span>
        </div>

        <!-- Duration badge -->
        <?php if ($duration) : ?>
            <span class="mn-video-card__duration"><?php echo esc_html($duration); ?></span>
        <?php endif; ?>

        <!-- Live badge -->
        <?php if ($is_live) : ?>
            <span class="mn-video-card__live">
                <span class="mn-video-card__live-dot" aria-hidden="true"></span>
                <?php esc_html_e('LIVE', 'mobilenews'); ?>
            </span>
        <?php endif; ?>
    </a>

    <div class="mn-video-card__body">
        <?php if ($cat) : ?>
            <a href="<?php echo esc_url(get_term_link($cat)); ?>" class="mn-video-card__cat">
                <?php echo esc_html($cat->name); ?>
            </a>
        <?php endif; ?>

        <h3 class="mn-video-card__title">
            <a href="<?php echo esc_url($permalink); ?>"><?php the_title(); ?></a>
        </h3>

        <div class="mn-video-card__meta">
            <span class="material-symbols-outlined" aria-hidden="true">schedule</span>
            <?php mobilenews_the_time('human'); ?>
            <?php if ('grid' !== $layout) : ?>
                <span aria-hidden="true">·</span>
                <span class="material-symbols-outlined" aria-hidden="true">person</span>
                <?php the_author(); ?>
            <?php endif; ?>
        </div>

        <?php if ('featured' === $layout || 'list' === $layout) : ?>
            <p class="mn-video-card__excerpt">
                <?php echo esc_html(wp_trim_words(get_the_excerpt(), 18)); ?>
            </p>
        <?php endif; ?>
    </div>
</article>
