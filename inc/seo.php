<?php
/**
 * Mobile News SEO & OpenGraph Implementation
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Build a clean, pagination-aware canonical URL.
 */
function mobilenews_get_canonical_url()
{
    $paged = max(1, (int) get_query_var('paged'), (int) get_query_var('page'));

    if (is_singular()) {
        $url = get_permalink(get_queried_object_id());
    } elseif (is_category() || is_tag() || is_tax()) {
        $term = get_queried_object();
        $url = $term ? get_term_link($term) : '';
    } elseif (is_post_type_archive()) {
        $url = get_post_type_archive_link(get_query_var('post_type'));
    } elseif (is_front_page() || is_home()) {
        $url = is_front_page() ? home_url('/') : get_permalink(get_option('page_for_posts'));
    } else {
        $url = home_url('/');
    }

    if (is_wp_error($url) || empty($url)) {
        $url = home_url('/');
    }

    if ($paged > 1 && (is_archive() || is_home())) {
        $url = trailingslashit($url) . user_trailingslashit($paged, 'paged');
    }

    return $url;
}

function mobilenews_seo_meta_tags()
{
    // Do not fight dedicated SEO plugins.
    if (function_exists('mobilenews_seo_plugin_active') && mobilenews_seo_plugin_active()) {
        return;
    }

    $site_name = get_bloginfo('name');
    $description = get_bloginfo('description');
    $url = home_url('/');
    $type = 'website';
    $title = $site_name;
    $image = '';
    $image_width = '';
    $image_height = '';

    if (is_singular()) {
        $post_id = get_queried_object_id();
        $title = get_the_title($post_id) . ' | ' . $site_name;
        $raw_content = get_post_field('post_content', $post_id);
        $description = wp_trim_words(wp_strip_all_tags(strip_shortcodes($raw_content)), 28, '...');
        $url = get_permalink($post_id);
        $type = is_singular('post') ? 'article' : 'website';

        if (has_post_thumbnail($post_id)) {
            $image_src = wp_get_attachment_image_src(get_post_thumbnail_id($post_id), 'full');
            if ($image_src) {
                $image = $image_src[0];
                $image_width = $image_src[1];
                $image_height = $image_src[2];
            }
        }
    } elseif (is_category() || is_tag() || is_tax()) {
        $term = get_queried_object();
        $title = single_term_title('', false) . ' | ' . $site_name;
        $description = wp_strip_all_tags(term_description()) ?: $description;
    } elseif (is_archive()) {
        $title = wp_strip_all_tags(get_the_archive_title()) . ' | ' . $site_name;
    } elseif (is_search()) {
        $title = sprintf('Hasil pencarian: %s | %s', get_search_query(), $site_name);
    }

    $url = mobilenews_get_canonical_url();

    // Fallback 1: Theme Option OG Image
    if (empty($image) && function_exists('mobilenews_get_option')) {
        $image = mobilenews_get_option('default_og_image');
    }

    // Fallback 2: Customizer OG Image
    if (empty($image) && function_exists('get_theme_mod')) {
        $image = get_theme_mod('mobilenews_default_og_image');
    }

    // Fallback 3: Site Icon
    if (empty($image) && has_site_icon()) {
        $image = get_site_icon_url(1200);
    }

    $description = wp_strip_all_tags((string) $description);
    ?>
    <!-- SEO Meta Tags -->
    <meta name="description" content="<?php echo esc_attr($description); ?>">
    <link rel="canonical" href="<?php echo esc_url($url); ?>">

    <!-- OpenGraph / Facebook -->
    <meta property="og:site_name" content="<?php echo esc_attr($site_name); ?>">
    <meta property="og:type" content="<?php echo esc_attr($type); ?>">
    <meta property="og:locale" content="<?php echo esc_attr(get_locale()); ?>">
    <meta property="og:url" content="<?php echo esc_url($url); ?>">
    <meta property="og:title" content="<?php echo esc_attr($title); ?>">
    <meta property="og:description" content="<?php echo esc_attr($description); ?>">
    <?php if ($image): ?>
        <meta property="og:image" content="<?php echo esc_url($image); ?>">
        <meta property="og:image:secure_url" content="<?php echo esc_url($image); ?>">
        <?php if ($image_width && $image_height): ?>
            <meta property="og:image:width" content="<?php echo esc_attr($image_width); ?>">
            <meta property="og:image:height" content="<?php echo esc_attr($image_height); ?>">
        <?php endif; ?>
    <?php endif; ?>

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:url" content="<?php echo esc_url($url); ?>">
    <meta name="twitter:title" content="<?php echo esc_attr($title); ?>">
    <meta name="twitter:description" content="<?php echo esc_attr($description); ?>">
    <?php if ($image): ?>
        <meta name="twitter:image" content="<?php echo esc_url($image); ?>">
    <?php endif; ?>
<?php
}
add_action('wp_head', 'mobilenews_seo_meta_tags', 1);
