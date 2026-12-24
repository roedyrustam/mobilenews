<?php
/**
 * Video News — Custom Post Type, Meta Boxes, and Helper Functions.
 *
 * Post type: mn_video
 * Taxonomy:  mn_video_cat  (Video Category, hierarchical)
 *
 * Meta fields (stored in post meta):
 *   _mn_video_embed_url   — YouTube/Vimeo/iframe URL or embed code
 *   _mn_video_source_type — 'youtube' | 'vimeo' | 'iframe' | 'upload'
 *   _mn_video_duration    — human-readable string, e.g. "4:32"
 *   _mn_video_is_live     — '1' if currently live
 *
 * @package MobileNews
 */

if (!defined('ABSPATH')) {
    exit;
}

/* =====================================================================
 * 1. Register Post Type
 * =================================================================== */
function mobilenews_register_video_post_type()
{
    $labels = array(
        'name'               => __('Video Berita', 'mobilenews'),
        'singular_name'      => __('Video', 'mobilenews'),
        'menu_name'          => __('Video Berita', 'mobilenews'),
        'add_new'            => __('Tambah Video', 'mobilenews'),
        'add_new_item'       => __('Tambah Video Baru', 'mobilenews'),
        'edit_item'          => __('Edit Video', 'mobilenews'),
        'view_item'          => __('Lihat Video', 'mobilenews'),
        'all_items'          => __('Semua Video', 'mobilenews'),
        'search_items'       => __('Cari Video', 'mobilenews'),
        'not_found'          => __('Video tidak ditemukan.', 'mobilenews'),
        'not_found_in_trash' => __('Video tidak ditemukan di sampah.', 'mobilenews'),
    );

    register_post_type('mn_video', array(
        'labels'              => $labels,
        'public'              => true,
        'publicly_queryable'  => true,
        'show_ui'             => true,
        'show_in_menu'        => true,
        'show_in_rest'        => true,
        'query_var'           => true,
        'rewrite'             => array('slug' => 'video', 'with_front' => false),
        'capability_type'     => 'post',
        'has_archive'         => 'video',          // /video/ → archive
        'hierarchical'        => false,
        'menu_position'       => 6,
        'menu_icon'           => 'dashicons-video-alt3',
        'supports'            => array('title', 'editor', 'thumbnail', 'excerpt', 'author', 'comments'),
        'taxonomies'          => array('mn_video_cat'),
        'template'            => array(              // Block editor starter template
            array('core/paragraph', array('placeholder' => __('Deskripsi video…', 'mobilenews'))),
        ),
    ));
}
add_action('init', 'mobilenews_register_video_post_type');

/* =====================================================================
 * 2. Register Taxonomy: Video Category
 * =================================================================== */
function mobilenews_register_video_taxonomy()
{
    $labels = array(
        'name'          => __('Kategori Video', 'mobilenews'),
        'singular_name' => __('Kategori Video', 'mobilenews'),
        'search_items'  => __('Cari Kategori', 'mobilenews'),
        'all_items'     => __('Semua Kategori', 'mobilenews'),
        'edit_item'     => __('Edit Kategori', 'mobilenews'),
        'add_new_item'  => __('Tambah Kategori Baru', 'mobilenews'),
        'menu_name'     => __('Kategori', 'mobilenews'),
    );

    register_taxonomy('mn_video_cat', array('mn_video'), array(
        'labels'            => $labels,
        'hierarchical'      => true,
        'public'            => true,
        'show_in_rest'      => true,
        'rewrite'           => array('slug' => 'video-kategori'),
        'show_admin_column' => true,
    ));
}
add_action('init', 'mobilenews_register_video_taxonomy');

/* =====================================================================
 * 3. Flush rewrite rules on theme activation / update
 * =================================================================== */
function mobilenews_video_flush_rewrite()
{
    mobilenews_register_video_post_type();
    mobilenews_register_video_taxonomy();
    flush_rewrite_rules(false);
}
add_action('after_switch_theme', 'mobilenews_video_flush_rewrite');

/* =====================================================================
 * 4. Meta Boxes
 * =================================================================== */
function mobilenews_video_add_meta_boxes()
{
    add_meta_box(
        'mn_video_details',
        __('Detail Video', 'mobilenews'),
        'mobilenews_video_meta_box_cb',
        'mn_video',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes', 'mobilenews_video_add_meta_boxes');

function mobilenews_video_meta_box_cb($post)
{
    wp_nonce_field('mn_video_save_meta', 'mn_video_nonce');

    $embed_url   = get_post_meta($post->ID, '_mn_video_embed_url', true);
    $source_type = get_post_meta($post->ID, '_mn_video_source_type', true) ?: 'youtube';
    $duration    = get_post_meta($post->ID, '_mn_video_duration', true);
    $is_live     = get_post_meta($post->ID, '_mn_video_is_live', true);
    ?>
    <style>
        .mn-meta-row { margin-bottom: 1rem; }
        .mn-meta-row label { display:block; font-weight:600; margin-bottom:4px; }
        .mn-meta-row input[type=text], .mn-meta-row select, .mn-meta-row textarea {
            width:100%; padding:6px 10px; border:1px solid #ddd; border-radius:4px; font-size:13px;
        }
        .mn-meta-hint { font-size:12px; color:#666; margin-top:4px; }
        .mn-meta-preview { margin-top:8px; }
        .mn-meta-preview iframe { max-width:100%; border-radius:6px; }
    </style>

    <div class="mn-meta-row">
        <label for="mn_video_source_type"><?php esc_html_e('Sumber Video', 'mobilenews'); ?></label>
        <select id="mn_video_source_type" name="mn_video_source_type">
            <option value="youtube"  <?php selected($source_type, 'youtube'); ?>><?php esc_html_e('YouTube', 'mobilenews'); ?></option>
            <option value="vimeo"    <?php selected($source_type, 'vimeo'); ?>><?php esc_html_e('Vimeo', 'mobilenews'); ?></option>
            <option value="iframe"   <?php selected($source_type, 'iframe'); ?>><?php esc_html_e('Embed Code / iFrame', 'mobilenews'); ?></option>
        </select>
    </div>

    <div class="mn-meta-row">
        <label for="mn_video_embed_url"><?php esc_html_e('URL atau Embed Code Video', 'mobilenews'); ?></label>
        <input type="text" id="mn_video_embed_url" name="mn_video_embed_url"
               value="<?php echo esc_attr($embed_url); ?>"
               placeholder="https://www.youtube.com/watch?v=... atau embed code" />
        <p class="mn-meta-hint"><?php esc_html_e('YouTube: paste URL biasa atau URL pendek. Vimeo: paste URL. iFrame: paste kode embed lengkap.', 'mobilenews'); ?></p>
    </div>

    <div class="mn-meta-row">
        <label for="mn_video_duration"><?php esc_html_e('Durasi (opsional)', 'mobilenews'); ?></label>
        <input type="text" id="mn_video_duration" name="mn_video_duration"
               value="<?php echo esc_attr($duration); ?>"
               placeholder="4:32" style="max-width:120px;" />
    </div>

    <div class="mn-meta-row">
        <label>
            <input type="checkbox" name="mn_video_is_live" value="1" <?php checked($is_live, '1'); ?> />
            <?php esc_html_e('Tandai sebagai LIVE (badge merah)', 'mobilenews'); ?>
        </label>
    </div>

    <?php
    // Live preview for YouTube URLs
    $embed_html = mobilenews_get_video_embed($post->ID);
    if (!empty($embed_html)) :
    ?>
    <div class="mn-meta-preview">
        <strong><?php esc_html_e('Preview:', 'mobilenews'); ?></strong>
        <div style="margin-top:8px; max-width:480px;">
            <?php echo $embed_html; // phpcs:ignore WordPress.Security.EscapeOutput — sanitized in helper ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Thumbnail status -->
    <div class="mn-meta-row" style="margin-top:1rem; padding-top:1rem; border-top:1px solid #eee;">
        <?php
        $has_thumb    = has_post_thumbnail($post->ID);
        $imported_id  = get_post_meta($post->ID, '_mn_video_thumb_yt_id', true);
        $yt_id_now    = mobilenews_get_youtube_id((string) $embed_url);
        $thumb_status = '';

        if ($has_thumb) {
            $thumb_status = '<span style="color:#22c55e;">✓ ' . esc_html__('Featured image sudah ada.', 'mobilenews') . '</span>';
        } elseif ($yt_id_now && wp_next_scheduled('mobilenews_import_yt_thumb', array($post->ID, $yt_id_now))) {
            $thumb_status = '<span style="color:#f59e0b;">⏳ ' . esc_html__('Import thumbnail sedang dijadwalkan…', 'mobilenews') . '</span>';
        } elseif ($yt_id_now) {
            $thumb_status = '<span style="color:#6b7280;">' . esc_html__('Thumbnail akan diimport otomatis saat simpan.', 'mobilenews') . '</span>';
        }
        ?>
        <strong><?php esc_html_e('Status Thumbnail', 'mobilenews'); ?>:</strong>
        <span style="margin-left:6px;"><?php echo $thumb_status; ?></span>

        <?php if ($yt_id_now) : ?>
        <div style="margin-top:8px;">
            <img src="https://img.youtube.com/vi/<?php echo esc_attr($yt_id_now); ?>/mqdefault.jpg"
                 alt="YouTube thumbnail preview"
                 style="max-width:200px; border-radius:6px; border:1px solid #ddd;" />
            <p class="mn-meta-hint"><?php esc_html_e('Preview thumbnail YouTube (mqdefault). Versi HD diimport otomatis ke media library.', 'mobilenews'); ?></p>
        </div>
        <?php endif; ?>
    </div>
    <?php
}

function mobilenews_video_save_meta($post_id)
{
    if (!isset($_POST['mn_video_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['mn_video_nonce'])), 'mn_video_save_meta')) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    $source_type = isset($_POST['mn_video_source_type'])
        ? sanitize_key(wp_unslash($_POST['mn_video_source_type']))
        : 'youtube';
    $allowed_sources = array('youtube', 'vimeo', 'iframe');
    if (!in_array($source_type, $allowed_sources, true)) {
        $source_type = 'youtube';
    }

    $embed_url = isset($_POST['mn_video_embed_url'])
        ? sanitize_text_field(wp_unslash($_POST['mn_video_embed_url']))
        : '';

    $duration = isset($_POST['mn_video_duration'])
        ? sanitize_text_field(wp_unslash($_POST['mn_video_duration']))
        : '';

    $is_live = !empty($_POST['mn_video_is_live']) ? '1' : '';

    update_post_meta($post_id, '_mn_video_source_type', $source_type);
    update_post_meta($post_id, '_mn_video_embed_url', $embed_url);
    update_post_meta($post_id, '_mn_video_duration', $duration);
    update_post_meta($post_id, '_mn_video_is_live', $is_live);

    // Auto-import YouTube thumbnail if no featured image is set yet.
    if ('youtube' === $source_type && '' !== $embed_url) {
        mobilenews_maybe_import_yt_thumbnail($post_id, $embed_url);
    }
}
add_action('save_post_mn_video', 'mobilenews_video_save_meta');

/* =====================================================================
 * 4b. Auto-import YouTube thumbnail as featured image
 * =================================================================== */

/**
 * Download the best available YouTube thumbnail and set it as the
 * featured image for the given post — only when no thumbnail exists yet,
 * or when the URL has changed (tracked via _mn_video_thumb_yt_id meta).
 *
 * Quality ladder (highest → lowest):
 *   maxresdefault (1280×720) → sddefault (640×480) → hqdefault (480×360)
 *
 * Uses wp_schedule_single_event() so the HTTP download does not block
 * the admin save response. The actual work runs on the next WP-Cron tick
 * (usually within seconds on a local/active site).
 *
 * @param int    $post_id
 * @param string $embed_url Raw URL stored in meta.
 */
function mobilenews_maybe_import_yt_thumbnail($post_id, $embed_url)
{
    $yt_id = mobilenews_get_youtube_id($embed_url);
    if (!$yt_id) {
        return;
    }

    // Track which YT ID we last imported for this post.
    $imported_yt_id = get_post_meta($post_id, '_mn_video_thumb_yt_id', true);

    // Skip if we already imported this exact video's thumbnail.
    if ($imported_yt_id === $yt_id && has_post_thumbnail($post_id)) {
        return;
    }

    // Schedule async import so save_post does not time out.
    if (!wp_next_scheduled('mobilenews_import_yt_thumb', array($post_id, $yt_id))) {
        wp_schedule_single_event(time() + 1, 'mobilenews_import_yt_thumb', array($post_id, $yt_id));
    }
}

/**
 * WP-Cron callback: download the YouTube thumbnail and attach it.
 *
 * @param int    $post_id
 * @param string $yt_id   11-character YouTube video ID.
 */
function mobilenews_import_yt_thumbnail_job($post_id, $yt_id)
{
    if (!$post_id || !$yt_id) {
        return;
    }

    // Load media sideload dependencies.
    if (!function_exists('media_sideload_image')) {
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';
    }

    // Try quality variants from best to acceptable.
    $qualities = array('maxresdefault', 'sddefault', 'hqdefault', 'mqdefault');
    $attachment_id = 0;

    foreach ($qualities as $quality) {
        $url = 'https://img.youtube.com/vi/' . rawurlencode($yt_id) . '/' . $quality . '.jpg';

        // Validate the image exists and is not the 1×1 "no thumbnail" placeholder
        // YouTube returns for maxresdefault when unavailable (120×90 pixels).
        $response = wp_remote_head($url, array('timeout' => 5, 'redirection' => 2));
        if (is_wp_error($response)) {
            continue;
        }
        $code = wp_remote_retrieve_response_code($response);
        if (200 !== (int) $code) {
            continue;
        }

        // For maxresdefault, verify image dimensions are not the placeholder.
        if ('maxresdefault' === $quality) {
            $tmp = download_url($url, 10);
            if (is_wp_error($tmp)) {
                continue;
            }
            $size = @getimagesize($tmp); // phpcs:ignore WordPress.PHP.NoSilencedErrors
            @unlink($tmp); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
            // YouTube's "no maxres" placeholder is exactly 120×90.
            if ($size && (int) $size[0] <= 120) {
                continue;
            }
        }

        // Sideload image into media library.
        $title      = get_the_title($post_id);
        $attachment_id = media_sideload_image($url, $post_id, $title, 'id');

        if (!is_wp_error($attachment_id) && $attachment_id > 0) {
            break;
        }
        $attachment_id = 0;
    }

    if ($attachment_id > 0) {
        set_post_thumbnail($post_id, $attachment_id);
        update_post_meta($post_id, '_mn_video_thumb_yt_id', $yt_id);
    }
}
add_action('mobilenews_import_yt_thumb', 'mobilenews_import_yt_thumbnail_job', 10, 2);

/**
 * REST API hook: also trigger thumbnail import when a video post is saved
 * via the block editor (which uses the REST API, not save_post directly).
 *
 * @param WP_Post         $post     Inserted/updated post.
 * @param WP_REST_Request $request  Full REST request.
 * @param bool            $creating True when inserting, false when updating.
 */
function mobilenews_rest_after_insert_video($post, $request, $creating)
{
    $source_type = get_post_meta($post->ID, '_mn_video_source_type', true);
    $embed_url   = get_post_meta($post->ID, '_mn_video_embed_url', true);
    if ('youtube' === $source_type && '' !== trim((string) $embed_url)) {
        mobilenews_maybe_import_yt_thumbnail($post->ID, $embed_url);
    }
}
add_action('rest_after_insert_mn_video', 'mobilenews_rest_after_insert_video', 10, 3);

/* =====================================================================
 * 5. Helper: build embed HTML from stored URL/code
 * =================================================================== */

/**
 * Extract YouTube video ID from various URL formats.
 *
 * @param string $url
 * @return string|false
 */
function mobilenews_get_youtube_id($url)
{
    $patterns = array(
        '/(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/)([A-Za-z0-9_\-]{11})/',
        '/youtube\.com\/shorts\/([A-Za-z0-9_\-]{11})/',
    );
    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $url, $m)) {
            return $m[1];
        }
    }
    return false;
}

/**
 * Extract Vimeo video ID.
 *
 * @param string $url
 * @return string|false
 */
function mobilenews_get_vimeo_id($url)
{
    if (preg_match('/vimeo\.com\/(\d+)/', $url, $m)) {
        return $m[1];
    }
    return false;
}

/**
 * Build a responsive embed HTML string for a video post.
 * Returns empty string when no valid embed is configured.
 *
 * @param int $post_id
 * @return string Sanitized HTML.
 */
function mobilenews_get_video_embed($post_id = 0)
{
    $post_id = $post_id ? (int) $post_id : (int) get_the_ID();
    if (!$post_id) {
        return '';
    }

    $embed_url   = (string) get_post_meta($post_id, '_mn_video_embed_url', true);
    $source_type = (string) get_post_meta($post_id, '_mn_video_source_type', true) ?: 'youtube';

    if ('' === trim($embed_url)) {
        return '';
    }

    $wrapper_open  = '<div class="mn-video-embed-wrap">';
    $wrapper_close = '</div>';

    if ('youtube' === $source_type || '' === $source_type) {
        $yt_id = mobilenews_get_youtube_id($embed_url);
        if ($yt_id) {
            $embed_src = 'https://www.youtube-nocookie.com/embed/' . rawurlencode($yt_id)
                . '?rel=0&modestbranding=1&playsinline=1';
            return $wrapper_open
                . '<iframe src="' . esc_url($embed_src) . '"'
                . ' title="' . esc_attr(get_the_title($post_id)) . '"'
                . ' frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen'
                . ' loading="lazy"></iframe>'
                . $wrapper_close;
        }
    }

    if ('vimeo' === $source_type) {
        $vimeo_id = mobilenews_get_vimeo_id($embed_url);
        if ($vimeo_id) {
            $embed_src = 'https://player.vimeo.com/video/' . rawurlencode($vimeo_id) . '?dnt=1';
            return $wrapper_open
                . '<iframe src="' . esc_url($embed_src) . '"'
                . ' title="' . esc_attr(get_the_title($post_id)) . '"'
                . ' frameborder="0" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen'
                . ' loading="lazy"></iframe>'
                . $wrapper_close;
        }
    }

    if ('iframe' === $source_type) {
        // Admin-entered embed code — sanitize iframe attributes only.
        $allowed = array(
            'iframe' => array(
                'src'             => true,
                'title'           => true,
                'width'           => true,
                'height'          => true,
                'frameborder'     => true,
                'allow'           => true,
                'allowfullscreen' => true,
                'loading'         => true,
                'class'           => true,
                'style'           => true,
            ),
        );
        $clean = wp_kses($embed_url, $allowed);
        if ('' !== $clean) {
            return $wrapper_open . $clean . $wrapper_close;
        }
    }

    return '';
}

/**
 * Get the archive URL for the video post type.
 *
 * @return string
 */
function mobilenews_get_video_archive_url()
{
    $url = get_post_type_archive_link('mn_video');
    return $url ? $url : home_url('/video/');
}

/* =====================================================================
 * 6. Schema.org VideoObject for single video posts
 * =================================================================== */
function mobilenews_video_schema()
{
    if (!is_singular('mn_video')) {
        return;
    }
    if (function_exists('mobilenews_seo_plugin_active') && mobilenews_seo_plugin_active()) {
        return;
    }

    $post_id     = get_queried_object_id();
    $embed_url   = (string) get_post_meta($post_id, '_mn_video_embed_url', true);
    $source_type = (string) get_post_meta($post_id, '_mn_video_source_type', true);
    $duration    = (string) get_post_meta($post_id, '_mn_video_duration', true);

    $yt_id = ('youtube' === $source_type || '' === $source_type)
        ? mobilenews_get_youtube_id($embed_url)
        : false;

    $schema = array(
        '@context'    => 'https://schema.org',
        '@type'       => 'VideoObject',
        'name'        => wp_strip_all_tags(get_the_title($post_id)),
        'description' => wp_trim_words(wp_strip_all_tags(
            get_post_field('post_excerpt', $post_id) ?: get_post_field('post_content', $post_id)
        ), 28, '…'),
        'uploadDate'  => get_the_date('c', $post_id),
        'author'      => array(
            '@type' => 'Person',
            'name'  => get_the_author_meta('display_name', (int) get_post_field('post_author', $post_id)),
        ),
        'publisher'   => array(
            '@type' => 'Organization',
            '@id'   => home_url('/#organization'),
            'name'  => get_bloginfo('name'),
        ),
    );

    if ($yt_id) {
        $schema['embedUrl']     = 'https://www.youtube.com/embed/' . $yt_id;
        $schema['thumbnailUrl'] = 'https://img.youtube.com/vi/' . $yt_id . '/maxresdefault.jpg';
    } elseif (has_post_thumbnail($post_id)) {
        $schema['thumbnailUrl'] = get_the_post_thumbnail_url($post_id, 'large');
    }

    if ('' !== $duration && preg_match('/^(\d+):(\d{2})$/', $duration, $dm)) {
        $schema['duration'] = 'PT' . (int) $dm[1] . 'M' . (int) $dm[2] . 'S';
    }

    if (function_exists('mobilenews_print_json_ld')) {
        mobilenews_print_json_ld($schema);
    }
}
add_action('wp_head', 'mobilenews_video_schema');

/* =====================================================================
 * 7. pre_get_posts: archive pagination + category filter
 * =================================================================== */
function mobilenews_video_archive_pre_get($query)
{
    if (is_admin() || !$query->is_main_query()) {
        return;
    }

    if (!$query->is_post_type_archive('mn_video')) {
        return;
    }

    // Posts per page from theme options.
    if (function_exists('mobilenews_get_option')) {
        $ppp = (int) mobilenews_get_option('video_archive_posts_per_page', 12);
        if ($ppp > 0) {
            $query->set('posts_per_page', $ppp);
        }
    }

    // Handle /video/?cat=slug filter chip clicks.
    if (!empty($_GET['cat'])) { // phpcs:ignore WordPress.Security.NonceVerification
        $cat_slug = sanitize_key(wp_unslash($_GET['cat'])); // phpcs:ignore WordPress.Security.NonceVerification
        if ('' !== $cat_slug) {
            $query->set('tax_query', array(array(
                'taxonomy' => 'mn_video_cat',
                'field'    => 'slug',
                'terms'    => $cat_slug,
            )));
        }
    }
}
add_action('pre_get_posts', 'mobilenews_video_archive_pre_get');

/* =====================================================================
 * 8. Include video posts in main search
 * =================================================================== */
function mobilenews_include_videos_in_search($query)
{
    if (!$query->is_main_query() || !$query->is_search() || is_admin()) {
        return;
    }
    $existing  = (array) $query->get('post_type');
    $existing  = empty($existing) ? array('post') : $existing;
    if (!in_array('mn_video', $existing, true)) {
        $existing[] = 'mn_video';
        $query->set('post_type', $existing);
    }
}
add_action('pre_get_posts', 'mobilenews_include_videos_in_search');
