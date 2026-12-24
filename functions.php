<?php
/**
 * Mobile News Theme Functions (Bootstrap)
 *
 * Single entry point: defines theme constants, loads modules from /inc/ via a
 * manifest (child-theme overridable with get_theme_file_path()) and boots the
 * GitHub updater.
 *
 * @package MobileNews
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!defined('MOBILENEWS_VERSION')) {
    define('MOBILENEWS_VERSION', wp_get_theme()->get('Version'));
}
if (!defined('MOBILENEWS_DIR')) {
    define('MOBILENEWS_DIR', get_template_directory());
}
if (!defined('MOBILENEWS_URI')) {
    define('MOBILENEWS_URI', get_template_directory_uri());
}

/**
 * Load theme modules in dependency order.
 * Uses get_theme_file_path() so a child theme can override individual modules.
 */
function mobilenews_load_modules()
{
    $modules = array(
        // 1. Core config & options (must load first for global helpers)
        'inc/theme-options.php',
        'inc/consent.php',
        'inc/performance.php',
        'inc/schema.php',

        // 2. Setup & structure
        'inc/theme-setup.php',
        'inc/enqueue-scripts.php',
        'inc/class-mobilenews-mega-menu-walker.php',
        'inc/class-mobilenews-mobile-walker.php',
        'inc/template-tags.php',

        // 3. Geo targeting (before AJAX handlers)
        'inc/geo.php',

        // 4. Handlers & queries
        'inc/ajax-handlers.php',
        'inc/views.php',
        'inc/theme-query.php',
        'inc/ajax-archive.php',
        'inc/rss-import.php',

        // 5. Features & extensions
        'inc/newsletter-admin.php',
        'inc/seo.php',
        'inc/block-styles.php',
        'inc/block-patterns.php',
        'inc/ads-helper.php',
        'inc/google-ads.php',
        'inc/ad-injection.php',
        'inc/paywall.php',
        'inc/pwa.php',
        'inc/video-post-type.php',

        // 5. Updater (class only)
        'inc/class-github-updater.php',
    );

    foreach ($modules as $module) {
        $path = get_theme_file_path($module);
        if (file_exists($path)) {
            require_once $path;
        }
    }
}
mobilenews_load_modules();

/**
 * Boot the GitHub theme updater using Theme Options.
 */
function mobilenews_boot_updater()
{
    if (!class_exists('MobileNews_GitHub_Updater')) {
        return;
    }

    $github_repo = mobilenews_get_option('github_repo', 'roedyrustam/mobilenews');
    if (empty($github_repo)) {
        return;
    }

    $repo_parts = explode('/', (string) $github_repo);
    if (2 !== count($repo_parts)) {
        return;
    }

    $updater = new MobileNews_GitHub_Updater(__FILE__);
    $updater->set_username($repo_parts[0]);
    $updater->set_repository($repo_parts[1]);
    $updater->authorize(mobilenews_get_option('github_token'));
    $updater->initialize();

    add_action('admin_post_mobilenews_check_updates', function () use ($updater) {
        if (!current_user_can('manage_options')) {
            wp_die('Forbidden', 'Forbidden', array('response' => 403));
        }
        check_admin_referer('mobilenews_check_updates_nonce');
        $updater->force_check();
        wp_safe_redirect(add_query_arg(array('page' => 'mobilenews_theme_options', 'update_check' => 'done'), admin_url('admin.php')));
        exit;
    });
}
mobilenews_boot_updater();
