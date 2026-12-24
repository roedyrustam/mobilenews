<?php
/**
 * Mobile News Paywall / Premium Content
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Detect an active paid membership from popular membership plugins.
 * Returns true when the current user has an active subscription/membership.
 */
function mobilenews_user_is_member()
{
    if (!is_user_logged_in()) {
        return false;
    }

    $user_id = get_current_user_id();

    // Paid Memberships Pro
    if (function_exists('pmpro_hasMembershipLevel') && pmpro_hasMembershipLevel()) {
        return true;
    }

    // Restrict Content Pro
    if (function_exists('rcp_user_has_active_subscription') && rcp_user_has_active_subscription($user_id)) {
        return true;
    }

    // MemberPress
    if (class_exists('MeprUser')) {
        $mepr_user = new MeprUser($user_id);
        if (is_object($mepr_user) && method_exists($mepr_user, 'is_active') && $mepr_user->is_active()) {
            return true;
        }
    }

    // WooCommerce Subscriptions (any active subscription)
    if (function_exists('wcs_user_has_subscription') && wcs_user_has_subscription($user_id, '', 'active')) {
        return true;
    }

    // WooCommerce Memberships (any active membership plan)
    if (function_exists('wc_memberships_get_user_active_memberships')) {
        $memberships = wc_memberships_get_user_active_memberships($user_id);
        if (!empty($memberships)) {
            return true;
        }
    }

    return (bool) apply_filters('mobilenews_user_is_member', false, $user_id);
}

/**
 * Whether the current visitor may read a premium post.
 * Editors/authors always can; other roles require the `read_premium_content`
 * capability or an active membership (PMPro, RCP, MemberPress, WooCommerce
 * Subscriptions/Memberships). Any integration can also hook the filter.
 */
function mobilenews_user_can_read_premium($post_id = 0)
{
    $can = false;

    if (is_user_logged_in()) {
        $can = current_user_can('edit_posts')
            || current_user_can('read_premium_content')
            || mobilenews_user_is_member();
    }

    return (bool) apply_filters('mobilenews_user_can_read_premium', $can, $post_id);
}

// 1. Add Custom Checkbox to Post Editor
function mobilenews_add_premium_meta_box()
{
    add_meta_box(
        'mobilenews_premium_meta',
        __('Premium Content', 'mobilenews'),
        'mobilenews_render_premium_meta_box',
        'post',
        'side',
        'high'
    );
}
add_action('add_meta_boxes', 'mobilenews_add_premium_meta_box');

function mobilenews_render_premium_meta_box($post)
{
    $is_premium = get_post_meta($post->ID, '_mobilenews_is_premium', true);
    wp_nonce_field('mobilenews_save_premium_meta', 'mobilenews_premium_nonce');
    ?>
    <label for="mobilenews_is_premium">
        <input type="checkbox" id="mobilenews_is_premium" name="mobilenews_is_premium" value="1" <?php checked($is_premium, 1); ?> />
        <?php esc_html_e('Mark as Premium (Subscribers Only)', 'mobilenews'); ?>
    </label>
    <?php
}

function mobilenews_save_premium_meta($post_id)
{
    if (!isset($_POST['mobilenews_premium_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['mobilenews_premium_nonce'])), 'mobilenews_save_premium_meta')) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    if (isset($_POST['mobilenews_is_premium'])) {
        update_post_meta($post_id, '_mobilenews_is_premium', 1);
    } else {
        delete_post_meta($post_id, '_mobilenews_is_premium');
    }
}
add_action('save_post', 'mobilenews_save_premium_meta');

// 2. Restrict Content
function mobilenews_restrict_premium_content($content)
{
    if (is_singular('post') && !is_admin()) {
        $post_id = get_the_ID();
        $is_premium = get_post_meta($post_id, '_mobilenews_is_premium', true);

        if ($is_premium && !mobilenews_user_can_read_premium($post_id)) {
            // Get first paragraph only as teaser (fallback to trimmed text).
            if (false !== strpos($content, '</p>')) {
                $paragraphs = explode('</p>', $content);
                $teaser = $paragraphs[0] . '</p>';
            } else {
                $teaser = '<p>' . esc_html(wp_trim_words(wp_strip_all_tags($content), 45, '...')) . '</p>';
            }

            $cta = '<div class="mobilenews-paywall-notice bg-gray-100 dark:bg-zinc-800 p-8 rounded-xl text-center my-8 border border-gray-200 dark:border-zinc-700">';
            $cta .= '<h3 class="text-xl font-bold mb-4">' . esc_html__('Konten Premium', 'mobilenews') . '</h3>';
            $cta .= '<p class="mb-6">' . esc_html__('Artikel ini khusus untuk pelanggan premium. Silakan berlangganan untuk membaca selengkapnya.', 'mobilenews') . '</p>';

            $sub_url = '#';
            if (function_exists('mobilenews_get_option')) {
                $sub_url = mobilenews_get_option('subscribe_url', '#');
            }
            $cta .= '<a href="' . esc_url($sub_url) . '" class="inline-block bg-primary text-white px-6 py-2 rounded-full font-bold hover:brightness-110 transition-colors">' . esc_html__('Berlangganan Sekarang', 'mobilenews') . '</a>';
            $cta .= '</div>';

            return $teaser . $cta;
        }
    }
    return $content;
}
add_filter('the_content', 'mobilenews_restrict_premium_content', 20);

// Prevent premium bodies leaking through the REST API.
function mobilenews_restrict_premium_rest($response, $post)
{
    if (get_post_meta($post->ID, '_mobilenews_is_premium', true) && !mobilenews_user_can_read_premium($post->ID)) {
        if (isset($response->data['content'])) {
            $response->data['content']['rendered'] = '';
            $response->data['content']['protected'] = true;
        }
    }
    return $response;
}
add_filter('rest_prepare_post', 'mobilenews_restrict_premium_rest', 10, 2);
