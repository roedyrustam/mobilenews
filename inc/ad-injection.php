<?php
/**
 * Mobile News Ad Injection & Inline Related Posts Injection
 *
 * Menyematkan iklan in-article dan blok "Baca Juga" (related posts) langsung
 * ke dalam konten artikel melalui filter the_content.
 *
 * @package MobileNews
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Inject in-article ads at regular paragraph intervals.
 */
function mobilenews_inject_in_feed_ads($content)
{
    if (!is_singular('post') || is_admin() || !is_main_query()) {
        return $content;
    }
    if (!function_exists('mobilenews_render_ad') || !function_exists('mobilenews_get_option')) {
        return $content;
    }

    $ad_code  = mobilenews_render_ad('in_article');
    if (empty($ad_code)) {
        return $content;
    }

    $frequency = max(1, (int) mobilenews_get_option('ads_in_article_paragraph', 3));
    $max_ads   = max(1, (int) apply_filters('mobilenews_in_article_max_ads', 2));

    $paragraphs  = explode('</p>', $content);
    $new_content = '';
    $p_count     = 0;
    $inserted    = 0;

    foreach ($paragraphs as $paragraph) {
        if ('' !== trim($paragraph)) {
            $new_content .= $paragraph . '</p>';
            $p_count++;

            if ($p_count % $frequency === 0 && $inserted < $max_ads) {
                $new_content .= '<div class="mobilenews-in-feed-ad my-8 not-prose flex justify-center overflow-hidden">'
                    . $ad_code
                    . '</div>';
                $inserted++;
            }
        }
    }

    return $new_content;
}
add_filter('the_content', 'mobilenews_inject_in_feed_ads', 20);

/**
 * Inject a "Baca Juga" (inline related posts) block after the 3rd paragraph.
 * Only fires on singular posts. Skipped when fewer than 3 paragraphs exist.
 */
function mobilenews_inject_inline_related($content)
{
    if (!is_singular('post') || is_admin() || !is_main_query()) {
        return $content;
    }

    // Allow disabling via theme option (reuses single_show_related_posts toggle).
    if (function_exists('mobilenews_get_option') && !mobilenews_get_option('single_show_related_posts', true)) {
        return $content;
    }

    $post_id    = (int) get_the_ID();
    $insert_after = max(2, (int) apply_filters('mobilenews_inline_related_after_paragraph', 3));

    // Split on closing </p> tag.
    $paragraphs = explode('</p>', $content);
    if (count($paragraphs) <= $insert_after) {
        return $content;
    }

    // Build the inline block via output buffering (uses template part).
    ob_start();
    get_template_part('template-parts/related-inline', null, array(
        'post_id' => $post_id,
        'count'   => 3,
    ));
    $block = ob_get_clean();

    if ('' === trim($block)) {
        return $content;
    }

    // Insert after the nth paragraph.
    $before = implode('</p>', array_slice($paragraphs, 0, $insert_after)) . '</p>';
    $after  = implode('</p>', array_slice($paragraphs, $insert_after));

    return $before . $block . $after;
}
add_filter('the_content', 'mobilenews_inject_inline_related', 25);
