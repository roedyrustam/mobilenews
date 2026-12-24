<?php
/**
 * Newsletter subscribers admin screen (view, export CSV, remove).
 * Subscribers are stored by mobilenews_handle_newsletter_subscribe() in the
 * `mobilenews_subscribers` option.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Get the subscriber list as a clean array of emails.
 */
function mobilenews_get_subscribers()
{
    $subscribers = get_option('mobilenews_subscribers', array());
    if (!is_array($subscribers)) {
        return array();
    }
    return array_values(array_unique(array_filter(array_map('sanitize_email', $subscribers))));
}

/**
 * Register the Newsletter submenu.
 */
function mobilenews_newsletter_admin_menu()
{
    add_submenu_page(
        'mobilenews_theme_options',
        'Newsletter',
        'Newsletter',
        'manage_options',
        'mobilenews_newsletter',
        'mobilenews_newsletter_admin_page'
    );
}
add_action('admin_menu', 'mobilenews_newsletter_admin_menu');

/**
 * Export subscribers as CSV.
 */
function mobilenews_export_subscribers()
{
    if (!current_user_can('manage_options')) {
        wp_die('Forbidden', 'Forbidden', array('response' => 403));
    }
    check_admin_referer('mobilenews_export_subscribers');

    $subscribers = mobilenews_get_subscribers();

    nocache_headers();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="mobilenews-subscribers-' . wp_date('Ymd-His') . '.csv"');

    $output = fopen('php://output', 'w');
    // UTF-8 BOM so Excel opens accented characters correctly.
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, array('email'));
    foreach ($subscribers as $email) {
        fputcsv($output, array($email));
    }
    fclose($output);
    exit;
}
add_action('admin_post_mobilenews_export_subscribers', 'mobilenews_export_subscribers');

/**
 * Remove a single subscriber.
 */
function mobilenews_remove_subscriber()
{
    if (!current_user_can('manage_options')) {
        wp_die('Forbidden', 'Forbidden', array('response' => 403));
    }
    check_admin_referer('mobilenews_remove_subscriber');

    $email = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
    $subscribers = mobilenews_get_subscribers();
    if ($email && in_array($email, $subscribers, true)) {
        $subscribers = array_values(array_diff($subscribers, array($email)));
        update_option('mobilenews_subscribers', $subscribers, false);
    }

    wp_safe_redirect(add_query_arg(array('page' => 'mobilenews_newsletter', 'mn_notice' => 'removed'), admin_url('admin.php')));
    exit;
}
add_action('admin_post_mobilenews_remove_subscriber', 'mobilenews_remove_subscriber');

/**
 * Clear the whole local list.
 */
function mobilenews_clear_subscribers()
{
    if (!current_user_can('manage_options')) {
        wp_die('Forbidden', 'Forbidden', array('response' => 403));
    }
    check_admin_referer('mobilenews_clear_subscribers');

    update_option('mobilenews_subscribers', array(), false);

    wp_safe_redirect(add_query_arg(array('page' => 'mobilenews_newsletter', 'mn_notice' => 'cleared'), admin_url('admin.php')));
    exit;
}
add_action('admin_post_mobilenews_clear_subscribers', 'mobilenews_clear_subscribers');

/**
 * Render the Newsletter admin page.
 */
function mobilenews_newsletter_admin_page()
{
    if (!current_user_can('manage_options')) {
        return;
    }

    $subscribers = mobilenews_get_subscribers();
    $count = count($subscribers);
    $notice = isset($_GET['mn_notice']) ? sanitize_key(wp_unslash($_GET['mn_notice'])) : '';
    ?>
    <div class="wrap mobilenews-admin-wrap">
        <div class="mobilenews-admin-header">
            <h1><?php esc_html_e('Newsletter Subscribers', 'mobilenews'); ?></h1>
            <span class="version"><?php echo esc_html(number_format_i18n($count)); ?> subscriber</span>
        </div>

        <?php if ('removed' === $notice): ?>
            <div class="notice notice-success is-dismissible"><p>Subscriber berhasil dihapus.</p></div>
        <?php elseif ('cleared' === $notice): ?>
            <div class="notice notice-success is-dismissible"><p>Semua subscriber lokal berhasil dihapus.</p></div>
        <?php endif; ?>

        <div class="mobilenews-update-card">
            <p>
                Email ditampung secara lokal saat pengunjung mengisi form newsletter (footer, homepage, artikel, widget, atau shortcode <code>[mobilenews_newsletter]</code>).
                Untuk pengiriman massal, ekspor daftar ini dan impor ke layanan email marketing (Mailchimp, Brevo, Kit, dll).
            </p>
            <div class="mobilenews-subscribers-actions">
                <form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post" style="display:inline-block;">
                    <?php wp_nonce_field('mobilenews_export_subscribers'); ?>
                    <input type="hidden" name="action" value="mobilenews_export_subscribers">
                    <button type="submit" class="button button-primary" <?php disabled($count, 0); ?>>
                        <?php esc_html_e('Export CSV', 'mobilenews'); ?>
                    </button>
                </form>

                <?php if ($count > 0): ?>
                    <form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post" style="display:inline-block; margin-left:8px;">
                        <?php wp_nonce_field('mobilenews_clear_subscribers'); ?>
                        <input type="hidden" name="action" value="mobilenews_clear_subscribers">
                        <button type="submit" class="button mobilenews-clear-subscribers" onclick="return confirm('Hapus SEMUA subscriber lokal? Tindakan ini tidak dapat dibatalkan.');">
                            <?php esc_html_e('Hapus Semua', 'mobilenews'); ?>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <div class="mobilenews-update-card">
            <?php if ($count === 0): ?>
                <p>Belum ada subscriber.</p>
            <?php else: ?>
                <table class="widefat striped mobilenews-subscribers-table">
                    <thead>
                        <tr>
                            <th scope="col" style="width:60px;">#</th>
                            <th scope="col">Email</th>
                            <th scope="col" style="width:120px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($subscribers as $index => $email): ?>
                            <tr>
                                <td><?php echo esc_html(number_format_i18n($index + 1)); ?></td>
                                <td><code><?php echo esc_html($email); ?></code></td>
                                <td>
                                    <form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post" style="margin:0;">
                                        <?php wp_nonce_field('mobilenews_remove_subscriber'); ?>
                                        <input type="hidden" name="action" value="mobilenews_remove_subscriber">
                                        <input type="hidden" name="email" value="<?php echo esc_attr($email); ?>">
                                        <button type="submit" class="button button-small">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
    <?php
}
