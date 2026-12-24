<?php
/**
 * Mobile News Schema.org Implementation
 *
 * @package MobileNews
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Output Schema.org JSON-LD in wp_head (single source of truth).
 */
function mobilenews_output_schema()
{
    if (function_exists('mobilenews_seo_plugin_active') && mobilenews_seo_plugin_active()) {
        return;
    }

    mobilenews_organization_schema();

    if (is_singular('post')) {
        mobilenews_single_post_schema();
    }
    mobilenews_website_schema();

    if (!is_singular() || is_page_template('page-regional.php')) {
        mobilenews_archive_collection_schema();
    }

    if (is_singular('post') || is_category() || is_tag() || is_tax() || is_page() || is_author()) {
        mobilenews_breadcrumb_schema();
    }
}
add_action('wp_head', 'mobilenews_output_schema');

/**
 * Resolve publisher logo data (URL + dimensions) from Theme Options, custom logo or site icon.
 *
 * @return array{url:string,width:int,height:int}
 */
function mobilenews_get_publisher_logo_data()
{
    $data = array('url' => '', 'width' => 0, 'height' => 0);

    if (function_exists('mobilenews_get_option')) {
        $option_logo = trim((string) mobilenews_get_option('publisher_logo_url', ''));
        if ('' !== $option_logo) {
            $data['url'] = esc_url_raw($option_logo);
            return $data;
        }
    }

    $custom_logo_id = (int) get_theme_mod('custom_logo');
    if ($custom_logo_id) {
        $custom_logo = wp_get_attachment_image_src($custom_logo_id, 'full');
        if ($custom_logo && !empty($custom_logo[0])) {
            return array(
                'url' => $custom_logo[0],
                'width' => isset($custom_logo[1]) ? (int) $custom_logo[1] : 0,
                'height' => isset($custom_logo[2]) ? (int) $custom_logo[2] : 0,
            );
        }
    }

    if (has_site_icon()) {
        $icon = get_site_icon_url(512);
        if (!empty($icon)) {
            return array('url' => $icon, 'width' => 512, 'height' => 512);
        }
    }

    if (function_exists('mobilenews_get_option')) {
        $fallback = trim((string) mobilenews_get_option('default_og_image', ''));
        if ('' !== $fallback) {
            $data['url'] = esc_url_raw($fallback);
        }
    }

    return $data;
}

/**
 * Resolve the publisher logo URL from theme options, custom logo or site icon.
 */
function mobilenews_get_publisher_logo_url()
{
    $logo = mobilenews_get_publisher_logo_data();
    return isset($logo['url']) ? $logo['url'] : '';
}

/**
 * Print a JSON-LD block safely.
 */
function mobilenews_print_json_ld($schema)
{
    $flags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP;
    echo '<script type="application/ld+json">' . wp_json_encode($schema, $flags) . '</script>' . "\n";
}

/**
 * Build the Organization (NewsMediaOrganization) schema node.
 */
function mobilenews_get_organization_schema()
{
    $site_name = get_bloginfo('name');
    $organization = array(
        '@type' => 'NewsMediaOrganization',
        '@id' => home_url('/#organization'),
        'name' => $site_name,
        'url' => home_url('/'),
    );

    $logo = mobilenews_get_publisher_logo_data();
    if (!empty($logo['url'])) {
        $logo_object = array(
            '@type' => 'ImageObject',
            '@id' => home_url('/#logo'),
            'url' => $logo['url'],
            'caption' => $site_name,
        );
        if (!empty($logo['width'])) {
            $logo_object['width'] = (int) $logo['width'];
        }
        if (!empty($logo['height'])) {
            $logo_object['height'] = (int) $logo['height'];
        }
        $organization['logo'] = $logo_object;
        $organization['image'] = array('@id' => home_url('/#logo'));
    }

    if (function_exists('mobilenews_get_option')) {
        $same_as = array();
        foreach (array('social_facebook', 'social_twitter', 'social_instagram', 'social_youtube', 'social_tiktok') as $key) {
            $link = trim((string) mobilenews_get_option($key, ''));
            if ('' !== $link) {
                $clean_link = esc_url_raw($link);
                if ('' !== $clean_link) {
                    $same_as[] = $clean_link;
                }
            }
        }
        if (!empty($same_as)) {
            $organization['sameAs'] = array_values(array_unique($same_as));
        }

        $email = trim((string) mobilenews_get_option('contact_email', ''));
        $phone = trim((string) mobilenews_get_option('contact_phone', ''));
        if ('' !== $email || '' !== $phone) {
            $contact = array(
                '@type' => 'ContactPoint',
                'contactType' => 'editorial',
                'areaServed' => 'ID',
                'availableLanguage' => array('id'),
            );
            if ('' !== $email) {
                $contact['email'] = sanitize_email($email);
            }
            if ('' !== $phone) {
                $contact['telephone'] = $phone;
            }
            $organization['contactPoint'] = array($contact);
        }

        $address = trim((string) mobilenews_get_option('contact_address', ''));
        if ('' !== $address) {
            $address = trim(preg_replace('/\s*\r?\n\s*/', ', ', wp_strip_all_tags($address)));
            if ('' !== $address) {
                $organization['address'] = array(
                    '@type' => 'PostalAddress',
                    'streetAddress' => $address,
                    'addressCountry' => 'ID',
                );
            }
        }
    }

    return $organization;
}

/**
 * Output Organization schema.
 */
function mobilenews_organization_schema()
{
    $organization = mobilenews_get_organization_schema();
    $organization = array_merge(
        array('@context' => 'https://schema.org'),
        $organization
    );
    mobilenews_print_json_ld($organization);
}

/**
 * NewsArticle Schema for Single Posts
 */
function mobilenews_single_post_schema()
{
    $post_id = get_queried_object_id();
    if (!$post_id) {
        return;
    }

    $permalink = get_permalink($post_id);
    $author_id = (int) get_post_field('post_author', $post_id);

    $raw_excerpt = (string) get_post_field('post_excerpt', $post_id);
    $raw_content = (string) get_post_field('post_content', $post_id);
    $description_source = '' !== trim($raw_excerpt) ? $raw_excerpt : $raw_content;
    $description = wp_trim_words(wp_strip_all_tags(strip_shortcodes($description_source)), 28, '...');
    if ('' === trim($description)) {
        $description = get_bloginfo('description');
    }

    $schema = array(
        '@context' => 'https://schema.org',
        '@type' => 'NewsArticle',
        '@id' => $permalink . '#article',
        'headline' => wp_strip_all_tags(get_the_title($post_id)),
        'url' => $permalink,
        'datePublished' => get_the_date('c', $post_id),
        'dateModified' => get_the_modified_date('c', $post_id),
        'author' => array(
            array(
                '@type' => 'Person',
                'name' => get_the_author_meta('display_name', $author_id),
                'url' => get_author_posts_url($author_id),
            ),
        ),
        'publisher' => array(
            '@type' => 'Organization',
            '@id' => home_url('/#organization'),
            'name' => get_bloginfo('name'),
        ),
        'description' => $description,
        'inLanguage' => get_bloginfo('language'),
        'mainEntityOfPage' => array(
            '@type' => 'WebPage',
            '@id' => $permalink,
        ),
    );

    $logo = mobilenews_get_publisher_logo_data();
    if (!empty($logo['url'])) {
        $logo_object = array(
            '@type' => 'ImageObject',
            'url' => $logo['url'],
        );
        if (!empty($logo['width'])) {
            $logo_object['width'] = (int) $logo['width'];
        }
        if (!empty($logo['height'])) {
            $logo_object['height'] = (int) $logo['height'];
        }
        $schema['publisher']['logo'] = $logo_object;
    }

    $image = function_exists('mobilenews_get_og_image_data')
        ? mobilenews_get_og_image_data($post_id)
        : array('url' => get_the_post_thumbnail_url($post_id, 'full'), 'width' => '', 'height' => '', 'alt' => '');

    if (!empty($image['url'])) {
        $image_object = array(
            '@type' => 'ImageObject',
            'url' => $image['url'],
        );
        if (!empty($image['width']) && !empty($image['height'])) {
            $image_object['width'] = (int) $image['width'];
            $image_object['height'] = (int) $image['height'];
        }
        if (!empty($image['alt'])) {
            $image_object['caption'] = $image['alt'];
        }
        $schema['image'] = array($image_object);
        $schema['thumbnailUrl'] = $image['url'];
    }

    $primary_category = function_exists('mobilenews_get_primary_category')
        ? mobilenews_get_primary_category($post_id)
        : null;
    if (!$primary_category) {
        $categories = get_the_category($post_id);
        $primary_category = !empty($categories) ? $categories[0] : null;
    }
    if ($primary_category) {
        $schema['articleSection'] = wp_strip_all_tags($primary_category->name);
    }

    $keywords = array();
    $post_tags = get_the_tags($post_id);
    if (!empty($post_tags) && !is_wp_error($post_tags)) {
        foreach ($post_tags as $post_tag) {
            $keywords[] = wp_strip_all_tags($post_tag->name);
        }
    }
    if (empty($keywords)) {
        $post_categories = get_the_category($post_id);
        if (!empty($post_categories)) {
            foreach ($post_categories as $post_category) {
                $keywords[] = wp_strip_all_tags($post_category->name);
            }
        }
    }
    if (!empty($keywords)) {
        $schema['keywords'] = implode(', ', array_unique($keywords));
    }

    $plain_content = trim(preg_replace('/\s+/', ' ', wp_strip_all_tags(strip_shortcodes($raw_content))));
    if ('' !== $plain_content) {
        $word_count = str_word_count($plain_content);
        if ($word_count > 0) {
            $schema['wordCount'] = $word_count;
        }
    }

    $is_premium = (bool) get_post_meta($post_id, '_mobilenews_is_premium', true);
    $schema['isAccessibleForFree'] = !$is_premium;

    if (function_exists('mobilenews_get_post_geo_schema')) {
        $content_location = mobilenews_get_post_geo_schema($post_id);
        if (!empty($content_location)) {
            $schema['contentLocation'] = $content_location;
        }
    }

    mobilenews_print_json_ld($schema);
}

/**
 * WebSite and SearchAction Schema
 */
function mobilenews_website_schema()
{
    $website_schema = array(
        '@context' => 'https://schema.org',
        '@type' => 'WebSite',
        '@id' => home_url('/#website'),
        'name' => get_bloginfo('name'),
        'url' => home_url('/'),
        'description' => get_bloginfo('description'),
        'inLanguage' => get_bloginfo('language'),
        'publisher' => array('@id' => home_url('/#organization')),
        'potentialAction' => array(
            '@type' => 'SearchAction',
            'target' => array(
                '@type' => 'EntryPoint',
                'urlTemplate' => home_url('/?s={search_term_string}'),
            ),
            'query-input' => 'required name=search_term_string',
        ),
    );

    mobilenews_print_json_ld($website_schema);
}

/**
 * CollectionPage + ItemList schema for archives and the Regional News page.
 */
function mobilenews_archive_collection_schema()
{
    $is_regional = is_page_template('page-regional.php');
    if (!$is_regional && !is_archive() && !is_home() && !is_author() && !is_post_type_archive()) {
        return;
    }

    $url = function_exists('mobilenews_get_canonical_url') ? mobilenews_get_canonical_url() : home_url('/');
    $name = get_bloginfo('name');
    $description = get_bloginfo('description');

    if ($is_regional) {
        $name = sprintf(
            /* translators: %s: region name */
            __('Regional News: %s', 'mobilenews'),
            __('All Indonesia', 'mobilenews')
        );
        if (function_exists('mobilenews_get_regional_page_context')) {
            $context = mobilenews_get_regional_page_context();
            if (!empty($context['region'])) {
                $name = sprintf(
                    /* translators: %s: region name */
                    __('Regional News: %s', 'mobilenews'),
                    $context['region']
                );
            }
        }
    } elseif (is_category() || is_tag() || is_tax()) {
        $term = get_queried_object();
        if ($term) {
            $name = wp_strip_all_tags($term->name);
            $term_description = wp_strip_all_tags(term_description($term));
            if ('' !== trim($term_description)) {
                $description = wp_trim_words($term_description, 28, '...');
            }
        }
    } elseif (is_author()) {
        $name = sprintf(
            /* translators: %s: author name */
            __('Articles by %s', 'mobilenews'),
            get_the_author_meta('display_name', (int) get_queried_object_id())
        );
    } elseif (is_archive()) {
        $name = wp_strip_all_tags(get_the_archive_title());
        $archive_description = wp_strip_all_tags((string) get_the_archive_description());
        if ('' !== trim($archive_description)) {
            $description = wp_trim_words($archive_description, 28, '...');
        }
    }

    $collection = array(
        '@context' => 'https://schema.org',
        '@type' => 'CollectionPage',
        '@id' => $url . '#collection',
        'url' => $url,
        'name' => $name,
        'description' => $description,
        'isPartOf' => array('@id' => home_url('/#website')),
        'inLanguage' => get_bloginfo('language'),
    );

    if ($is_regional && function_exists('mobilenews_get_regional_page_context')) {
        $context = mobilenews_get_regional_page_context();
        if (!empty($context['region']) && function_exists('mobilenews_get_region_geo_schema')) {
            $place = mobilenews_get_region_geo_schema($context['region']);
            if (!empty($place)) {
                $collection['about'] = $place;
            }
        }
    }

    if (!$is_regional) {
        global $wp_query;
        if ($wp_query && !empty($wp_query->posts) && is_array($wp_query->posts)) {
            $items = array();
            $position = 1;
            foreach ($wp_query->posts as $post) {
                if (!($post instanceof WP_Post)) {
                    continue;
                }
                $items[] = array(
                    '@type' => 'ListItem',
                    'position' => $position++,
                    'url' => get_permalink($post),
                    'name' => wp_strip_all_tags(get_the_title($post)),
                );
                if ($position > 20) {
                    break;
                }
            }
            if (!empty($items)) {
                $collection['mainEntity'] = array(
                    '@type' => 'ItemList',
                    'itemListElement' => $items,
                );
            }
        }
    }

    mobilenews_print_json_ld($collection);
}

/**
 * BreadcrumbList Schema
 */
function mobilenews_breadcrumb_schema()
{
    $items = array();
    $position = 1;

    // Home
    $items[] = array(
        '@type' => 'ListItem',
        'position' => $position++,
        'name' => __('Beranda', 'mobilenews'),
        'item' => home_url('/'),
    );

    if (is_category() || is_tag() || is_tax()) {
        $term = get_queried_object();
        if ($term) {
            $term_link = get_term_link($term);
            if (!is_wp_error($term_link)) {
                $items[] = array(
                    '@type' => 'ListItem',
                    'position' => $position++,
                    'name' => wp_strip_all_tags($term->name),
                    'item' => $term_link,
                );
            }
        }
    } elseif (is_singular('post')) {
        $post_id = (int) get_queried_object_id();
        $categories = get_the_category($post_id);
        if (!empty($categories)) {
            $cat = $categories[0];
            $items[] = array(
                '@type' => 'ListItem',
                'position' => $position++,
                'name' => wp_strip_all_tags($cat->name),
                'item' => get_category_link($cat->term_id),
            );
        }
        $items[] = array(
            '@type' => 'ListItem',
            'position' => $position++,
            'name' => wp_strip_all_tags(get_the_title($post_id)),
            'item' => get_permalink($post_id),
        );
    } elseif (is_page()) {
        $post_id = (int) get_queried_object_id();
        $items[] = array(
            '@type' => 'ListItem',
            'position' => $position++,
            'name' => wp_strip_all_tags(get_the_title($post_id)),
            'item' => get_permalink($post_id),
        );
    } elseif (is_author()) {
        $author_id = (int) get_queried_object_id();
        $items[] = array(
            '@type' => 'ListItem',
            'position' => $position++,
            'name' => get_the_author_meta('display_name', $author_id),
            'item' => get_author_posts_url($author_id),
        );
    }

    mobilenews_print_json_ld(array(
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => $items,
    ));
}
