<?php
/**
 * Related Posts — Inline / In-Content Block
 *
 * Ditampilkan di tengah artikel (setelah paragraf ke-3) via the_content filter.
 * Desain: horizontal card strip kompak, max 3 artikel, label "Baca Juga".
 *
 * Args yang diterima saat dipanggil via get_template_part():
 *   $args['post_id']  int   ID artikel yang sedang dibaca.
 *   $args['count']    int   Jumlah rekomendasi (default 3).
 *
 * @package MobileNews
 */

if (!defined('ABSPATH')) {
    exit;
}

$post_id = isset($args['post_id']) ? (int) $args['post_id'] : (int) get_the_ID();
$count   = isset($args['count'])   ? max(1, (int) $args['count']) : 3;

if (!$post_id) {
    return;
}

// Cache key — bust saat artikel diupdate (lihat inc/performance.php save_post hook).
$cache_key = 'mobilenews_inline_related_' . $post_id . '_' . $count;
$cached    = get_transient($cache_key);

if (false !== $cached) {
    echo $cached; // phpcs:ignore WordPress.Security.EscapeOutput
    return;
}

ob_start();

// Query: tag-first, category fallback.
$query = null;
$tags  = get_the_tags($post_id);
if ($tags) {
    $query = new WP_Query(array(
        'tag__in'             => wp_list_pluck($tags, 'term_id'),
        'post__not_in'        => array($post_id),
        'posts_per_page'      => $count,
        'ignore_sticky_posts' => 1,
        'no_found_rows'       => true,
        'orderby'             => 'relevance',
    ));
}

if (!$query || !$query->have_posts()) {
    $cats = get_the_category($post_id);
    if ($cats) {
        $query = new WP_Query(array(
            'category__in'        => wp_list_pluck($cats, 'term_id'),
            'post__not_in'        => array($post_id),
            'posts_per_page'      => $count,
            'ignore_sticky_posts' => 1,
            'no_found_rows'       => true,
        ));
    }
}

if (!$query || !$query->have_posts()) {
    ob_end_clean();
    return;
}
?>
<aside class="mn-related-inline" aria-label="<?php esc_attr_e('Baca juga', 'mobilenews'); ?>">
    <div class="mn-related-inline__label">
        <span class="material-symbols-outlined" aria-hidden="true">bookmark</span>
        <?php esc_html_e('Baca Juga', 'mobilenews'); ?>
    </div>
    <div class="mn-related-inline__list">
        <?php while ($query->have_posts()) : $query->the_post(); ?>
        <article class="mn-related-inline__item">
            <a href="<?php the_permalink(); ?>" class="mn-related-inline__link">
                <?php if (has_post_thumbnail()) : ?>
                <div class="mn-related-inline__thumb">
                    <?php the_post_thumbnail('thumbnail', array(
                        'class'   => 'mn-related-inline__img',
                        'loading' => 'lazy',
                        'decoding'=> 'async',
                        'alt'     => get_the_title(),
                    )); ?>
                </div>
                <?php endif; ?>
                <div class="mn-related-inline__body">
                    <?php
                    $cat = get_the_category();
                    if (!empty($cat)) :
                    ?>
                    <span class="mn-related-inline__cat"><?php echo esc_html($cat[0]->name); ?></span>
                    <?php endif; ?>
                    <h4 class="mn-related-inline__title"><?php the_title(); ?></h4>
                    <span class="mn-related-inline__time"><?php mobilenews_the_time('human'); ?></span>
                </div>
            </a>
        </article>
        <?php endwhile; wp_reset_postdata(); ?>
    </div>
</aside>
<?php

$html = ob_get_clean();
set_transient($cache_key, $html, HOUR_IN_SECONDS);
echo $html; // phpcs:ignore WordPress.Security.EscapeOutput
