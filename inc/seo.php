<?php
/**
 * Mobile News SEO & OpenGraph Implementation
 *
 * @package MobileNews
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Build the unpaged canonical base URL for the current request.
 */
function mobilenews_get_canonical_base_url()
{
    if (is_singular()) {
        $url = get_permalink(get_queried_object_id());
    } elseif (is_category() || is_tag() || is_tax()) {
        $term = get_queried_object();
        $url = $term ? get_term_link($term) : '';
    } elseif (is_author()) {
        $url = get_author_posts_url(get_queried_object_id());
    } elseif (is_post_type_archive()) {
        $url = get_post_type_archive_link(get_query_var('post_type'));
    } elseif (is_search()) {
        $url = get_search_link();
    } elseif (is_year()) {
        $url = get_year_link(get_query_var('year'));
    } elseif (is_month()) {
        $url = get_month_link(get_query_var('year'), get_query_var('monthnum'));
    } elseif (is_day()) {
        $url = get_day_link(get_query_var('year'), get_query_var('monthnum'), get_query_var('day'));
    } elseif (is_front_page() || is_home()) {
        $blog_id = (int) get_option('page_for_posts');
        $url = is_front_page() ? home_url('/') : ($blog_id ? get_permalink($blog_id) : home_url('/'));
    } else {
        $url = home_url('/');
    }

    if (is_wp_error($url) || empty($url)) {
        $url = home_url('/');
    }

    return $url;
}

/**
 * Append a page number to an archive URL using the site's permalink structure.
 */
function mobilenews_get_paged_url($base, $paged)
{
    $paged = max(1, (int) $paged);
    if ($paged <= 1) {
        return $base;
    }

    global $wp_rewrite;
    $pagination_base = ($wp_rewrite && !empty($wp_rewrite->pagination_base)) ? $wp_rewrite->pagination_base : 'page';

    if (get_option('permalink_structure')) {
        return trailingslashit($base) . $pagination_base . '/' . $paged . '/';
    }

    return add_query_arg('paged', $paged, $base);
}

/**
 * Build a clean, pagination-aware canonical URL.
 */
function mobilenews_get_canonical_url()
{
    $base = mobilenews_get_canonical_base_url();
    $paged = max(1, (int) get_query_var('paged'), (int) get_query_var('page'));

    if ($paged > 1) {
        if (is_singular()) {
            return trailingslashit($base) . user_trailingslashit($paged, 'single_paged');
        }
        if (is_archive() || is_home()) {
            return mobilenews_get_paged_url($base, $paged);
        }
    }

    return $base;
}

/**
 * Resolve OpenGraph image data with a strict priority order:
 * 1. Featured image of the queried post/page (full size).
 * 2. First inline image in post content (singular only).
 * 3. Theme Option "Default OG Image".
 * 4. Legacy Customizer setting `mobilenews_default_og_image`.
 * 5. Site icon.
 *
 * @param int $post_id Optional post ID for singular contexts.
 * @return array{url:string,width:int|string,height:int|string,alt:string,type:string}
 */
function mobilenews_get_og_image_data($post_id = 0)
{
    $data = array(
        'url' => '',
        'width' => '',
        'height' => '',
        'alt' => '',
        'type' => '',
    );

    $post_id = (int) $post_id;

    // 1. Featured image.
    if ($post_id && has_post_thumbnail($post_id)) {
        $thumb_id = get_post_thumbnail_id($post_id);
        if ($thumb_id) {
            $src = wp_get_attachment_image_src($thumb_id, 'full');
            if ($src && !empty($src[0])) {
                $alt = get_post_meta($thumb_id, '_wp_attachment_image_alt', true);
                if ('' === trim((string) $alt)) {
                    $alt = get_the_title($thumb_id);
                }
                $data = array(
                    'url' => $src[0],
                    'width' => isset($src[1]) ? (int) $src[1] : '',
                    'height' => isset($src[2]) ? (int) $src[2] : '',
                    'alt' => wp_strip_all_tags((string) $alt),
                    'type' => (string) get_post_mime_type($thumb_id),
                );
            }
        }
    }

    // 2. First inline content image (only for singular views without a featured image).
    if ('' === $data['url'] && $post_id && is_singular()) {
        $content = (string) get_post_field('post_content', $post_id);
        if ('' !== $content && preg_match('/<img\b[^>]*>/i', $content, $tag_match)) {
            $tag = $tag_match[0];
            $alt = '';
            if (preg_match('/\balt=(["\'])(.*?)\1/i', $tag, $alt_match)) {
                $alt = wp_strip_all_tags($alt_match[2]);
            }

            $attachment_id = 0;
            if (preg_match('/\bwp-image-(\d+)\b/i', $tag, $class_match)) {
                $attachment_id = (int) $class_match[1];
            }

            if ($attachment_id) {
                $src = wp_get_attachment_image_src($attachment_id, 'full');
                if ($src && !empty($src[0])) {
                    if ('' === $alt) {
                        $alt = get_post_meta($attachment_id, '_wp_attachment_image_alt', true);
                    }
                    $data = array(
                        'url' => $src[0],
                        'width' => isset($src[1]) ? (int) $src[1] : '',
                        'height' => isset($src[2]) ? (int) $src[2] : '',
                        'alt' => wp_strip_all_tags((string) $alt),
                        'type' => (string) get_post_mime_type($attachment_id),
                    );
                }
            } elseif (preg_match('/\bsrc=(["\'])(.*?)\1/i', $tag, $src_match)) {
                $src_url = esc_url_raw(html_entity_decode($src_match[2], ENT_QUOTES, 'UTF-8'));
                if ('' !== $src_url && preg_match('/^https?:\/\//i', $src_url)) {
                    $data['url'] = $src_url;
                    $data['alt'] = $alt;
                }
            }
        }
    }

    // 3. Theme Option default OG image.
    if ('' === $data['url'] && function_exists('mobilenews_get_option')) {
        $option_image = mobilenews_get_option('default_og_image', '');
        if (is_string($option_image) && '' !== trim($option_image)) {
            $data['url'] = esc_url_raw($option_image);
        }
    }

    // 4. Customizer fallback.
    if ('' === $data['url'] && function_exists('get_theme_mod')) {
        $mod_image = get_theme_mod('mobilenews_default_og_image');
        if (is_string($mod_image) && '' !== trim($mod_image)) {
            $data['url'] = esc_url_raw($mod_image);
        }
    }

    // 5. Site icon.
    if ('' === $data['url'] && has_site_icon()) {
        $data['url'] = esc_url_raw(get_site_icon_url(1200));
    }

    $data = apply_filters('mobilenews_og_image_data', $data, $post_id);

    return is_array($data) ? array_merge(array('url' => '', 'width' => '', 'height' => '', 'alt' => '', 'type' => ''), $data) : array();
}

/**
 * Normalize a Twitter/X handle to the "@handle" format.
 */
function mobilenews_normalize_twitter_handle($handle)
{
    $handle = ltrim(trim((string) $handle), '@');
    return '' !== $handle ? '@' . $handle : '';
}

function mobilenews_seo_meta_tags()
{
    // Do not fight dedicated SEO plugins.
    if (function_exists('mobilenews_seo_plugin_active') && mobilenews_seo_plugin_active()) {
        return;
    }

    $site_name = get_bloginfo('name');
    $tagline = get_bloginfo('description');
    $description = $tagline;
    $type = 'website';
    $title = $site_name;
    $post_id = 0;

    if (is_singular()) {
        $post_id = (int) get_queried_object_id();
        $single_title = wp_strip_all_tags(get_the_title($post_id));
        if ('' === trim($single_title)) {
            $single_title = $site_name;
        }
        $title = $single_title . ' | ' . $site_name;

        $raw_excerpt = (string) get_post_field('post_excerpt', $post_id);
        $raw_content = (string) get_post_field('post_content', $post_id);
        $raw_description = '' !== trim($raw_excerpt) ? $raw_excerpt : $raw_content;
        $description = wp_trim_words(wp_strip_all_tags(strip_shortcodes($raw_description)), 28, '...');
        if ('' === trim($description)) {
            $description = $tagline;
        }
        $type = is_singular('post') ? 'article' : 'website';
    } elseif (is_category() || is_tag() || is_tax()) {
        $term = get_queried_object();
        $term_name = $term ? wp_strip_all_tags(single_term_title('', false)) : '';
        $title = ('' !== $term_name ? $term_name : $site_name) . ' | ' . $site_name;
        $term_description = $term ? wp_strip_all_tags(term_description($term)) : '';
        $description = '' !== trim($term_description) ? wp_trim_words($term_description, 28, '...') : $tagline;
    } elseif (is_author()) {
        $author_name = get_the_author_meta('display_name', (int) get_queried_object_id());
        $title = sprintf(
            /* translators: 1: author name, 2: site name */
            __('Articles by %1$s | %2$s', 'mobilenews'),
            $author_name,
            $site_name
        );
        $bio = wp_strip_all_tags((string) get_the_author_meta('description', (int) get_queried_object_id()));
        $description = '' !== trim($bio) ? wp_trim_words($bio, 28, '...') : $tagline;
    } elseif (is_search()) {
        $title = sprintf(
            /* translators: 1: search query, 2: site name */
            __('Search results: %1$s | %2$s', 'mobilenews'),
            wp_strip_all_tags(get_search_query()),
            $site_name
        );
        $description = $tagline;
    } elseif (is_404()) {
        $title = sprintf(
            /* translators: 1: site name */
            __('Page not found | %s', 'mobilenews'),
            $site_name
        );
        $description = $tagline;
    } elseif (is_archive()) {
        $title = wp_strip_all_tags(get_the_archive_title()) . ' | ' . $site_name;
        $archive_description = wp_strip_all_tags((string) get_the_archive_description());
        $description = '' !== trim($archive_description) ? wp_trim_words($archive_description, 28, '...') : $tagline;
    } elseif (is_front_page() || is_home()) {
        $title = $site_name;
        $description = $tagline;
    }

    $description = trim(wp_strip_all_tags((string) $description));
    if ('' === $description) {
        $description = $site_name;
    }

    $url = mobilenews_get_canonical_url();
    $image_data = mobilenews_get_og_image_data($post_id);
    $image = $image_data['url'];
    $image_width = $image_data['width'];
    $image_height = $image_data['height'];
    $image_alt = $image_data['alt'];
    $image_type = $image_data['type'];

    $twitter_site = '';
    if (function_exists('mobilenews_get_option')) {
        $twitter_site = mobilenews_normalize_twitter_handle(mobilenews_get_option('twitter_site', ''));
    }

    $paged = max(1, (int) get_query_var('paged'));
    ?>
    <!-- SEO Meta Tags -->
    <meta name="description" content="<?php echo esc_attr($description); ?>">
    <link rel="canonical" href="<?php echo esc_url($url); ?>">
    <?php
    // Pagination rel links for paged archives/home.
    if ($paged > 1 && (is_archive() || is_home())) {
        $base_url = mobilenews_get_canonical_base_url();
        $prev_url = mobilenews_get_paged_url($base_url, $paged - 1);
        echo '<link rel="prev" href="' . esc_url($prev_url) . '">' . "\n";
        global $wp_query;
        $max_pages = isset($wp_query->max_num_pages) ? (int) $wp_query->max_num_pages : 0;
        if ($max_pages > $paged) {
            echo '<link rel="next" href="' . esc_url(mobilenews_get_paged_url($base_url, $paged + 1)) . '">' . "\n";
        }
    }
    ?>

    <!-- OpenGraph / Facebook -->
    <meta property="og:site_name" content="<?php echo esc_attr($site_name); ?>">
    <meta property="og:type" content="<?php echo esc_attr($type); ?>">
    <meta property="og:locale" content="<?php echo esc_attr(get_locale()); ?>">
    <meta property="og:url" content="<?php echo esc_url($url); ?>">
    <meta property="og:title" content="<?php echo esc_attr($title); ?>">
    <meta property="og:description" content="<?php echo esc_attr($description); ?>">
    <?php if ('' !== $image) : ?>
        <meta property="og:image" content="<?php echo esc_url($image); ?>">
        <meta property="og:image:secure_url" content="<?php echo esc_url(set_url_scheme($image, 'https')); ?>">
        <?php if ($image_width && $image_height) : ?>
            <meta property="og:image:width" content="<?php echo esc_attr($image_width); ?>">
            <meta property="og:image:height" content="<?php echo esc_attr($image_height); ?>">
        <?php endif; ?>
        <?php if ('' !== $image_type) : ?>
            <meta property="og:image:type" content="<?php echo esc_attr($image_type); ?>">
        <?php endif; ?>
        <?php if ('' !== $image_alt) : ?>
            <meta property="og:image:alt" content="<?php echo esc_attr($image_alt); ?>">
        <?php endif; ?>
    <?php endif; ?>

    <?php if ('article' === $type && $post_id) : ?>
        <!-- Article Meta -->
        <meta property="article:published_time" content="<?php echo esc_attr(get_the_date('c', $post_id)); ?>">
        <meta property="article:modified_time" content="<?php echo esc_attr(get_the_modified_date('c', $post_id)); ?>">
        <?php
        $author_id = (int) get_post_field('post_author', $post_id);
        if ($author_id) {
            echo '<meta property="article:author" content="' . esc_url(get_author_posts_url($author_id)) . '">' . "\n";
        }

        $primary_category = function_exists('mobilenews_get_primary_category') ? mobilenews_get_primary_category($post_id) : null;
        if (!$primary_category) {
            $categories = get_the_category($post_id);
            $primary_category = !empty($categories) ? $categories[0] : null;
        }
        if ($primary_category) {
            echo '<meta property="article:section" content="' . esc_attr(wp_strip_all_tags($primary_category->name)) . '">' . "\n";
        }

        $post_tags = get_the_tags($post_id);
        if (!empty($post_tags) && !is_wp_error($post_tags)) {
            foreach ($post_tags as $post_tag) {
                echo '<meta property="article:tag" content="' . esc_attr(wp_strip_all_tags($post_tag->name)) . '">' . "\n";
            }
        }
        ?>
    <?php endif; ?>

    <!-- Twitter Card -->
    <meta name="twitter:card" content="<?php echo '' !== $image ? 'summary_large_image' : 'summary'; ?>">
    <?php if ('' !== $twitter_site) : ?>
        <meta name="twitter:site" content="<?php echo esc_attr($twitter_site); ?>">
        <meta name="twitter:creator" content="<?php echo esc_attr($twitter_site); ?>">
    <?php endif; ?>
    <meta name="twitter:url" content="<?php echo esc_url($url); ?>">
    <meta name="twitter:title" content="<?php echo esc_attr($title); ?>">
    <meta name="twitter:description" content="<?php echo esc_attr($description); ?>">
    <?php if ('' !== $image) : ?>
        <meta name="twitter:image" content="<?php echo esc_url($image); ?>">
        <?php if ('' !== $image_alt) : ?>
            <meta name="twitter:image:alt" content="<?php echo esc_attr($image_alt); ?>">
        <?php endif; ?>
    <?php endif; ?>
<?php
}
add_action('wp_head', 'mobilenews_seo_meta_tags', 1);

/**
 * Refine WordPress core robots directives for richer snippets while keeping
 * search results and 404 pages out of the index.
 *
 * @param array $robots Robots directives.
 * @return array
 */
function mobilenews_filter_wp_robots($robots)
{
    if (function_exists('mobilenews_seo_plugin_active') && mobilenews_seo_plugin_active()) {
        return $robots;
    }

    if (is_search() || is_404()) {
        $robots['noindex'] = true;
        $robots['follow'] = true;
        unset($robots['index']);
    }

    $robots['max-image-preview'] = 'large';
    $robots['max-snippet'] = '-1';
    $robots['max-video-preview'] = '-1';

    return apply_filters('mobilenews_wp_robots', $robots);
}
add_filter('wp_robots', 'mobilenews_filter_wp_robots', 20);
