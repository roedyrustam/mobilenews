<?php
/**
 * Newsletter subscribers admin screen.
 *
 * Subscribers are stored as an array of objects by mobilenews_handle_newsletter_subscribe():
 *   [ 'email' => '...', 'status' => 'pending|confirmed', 'consent_at' => ts, 'confirmed_at' => ts ]
 *
 * @package MobileNews
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Return all subscriber records (raw array of objects/strings, normalised).
 * Handles both the legacy flat-string format and the new double opt-in format.
 *
 * @return array<int, array{email:string, status:string, consent_at:int, confirmed_at:int}>
 */
function mobilenews_get_subscribers()
{
    $raw = get_option('mobilenews_subscribers', array());
    if (!is_array($raw)) {
        return array();
    }

    $out = array();
    foreach ($raw as $item) {
        if (is_string($item) && is_email($item)) {
            // Legacy flat-string entry — treat as confirmed.
            $out[] = array(
                'email'        => sanitize_email($item),
                'status'       => 'confirmed',
                'consent_at'   => 0,
                'confirmed_at' => 0,
            );
        } elseif (is_array($item) && !empty($item['email']) && is_email($item['email'])) {
            $out[] = array(
                'email'        => sanitize_email($item['email']),
                'status'       => in_array($item['status'] ?? '', array('pending', 'confirmed'), true) ? $item['status'] : 'confirmed',
                'consent_at'   => isset($item['consent_at'])   ? (int) $item['consent_at']   : 0,
                'confirmed_at' => isset($item['confirmed_at']) ? (int) $item['confirmed_at'] : 0,
            );
        }
    }

    return $out;
}

/**
 * Register the Newsletter submenu.
 */
function mobilenews_newsletter_admin_menu()
{
    add_submenu_page(
        'mobilenews_theme_options',
        __('Newsletter', 'mobilenews'),
        __('Newsletter', 'mobilenews'),
        'manage_options',
        'mobilenews_newsletter',
        'mobilenews_newsletter_admin_page'
    );
}
add_action('admin_menu', 'mobilenews_newsletter_admin_menu');

/**
 * Export confirmed subscribers as CSV.
 */
function mobilenews_export_subscribers()
{
    if (!current_user_can('manage_options')) {
        wp_die('Forbidden', 'Forbidden', array('response' => 403));
    }
    check_admin_referer('mobilenews_export_subscribers');

    $filter      = isset($_POST['export_filter']) ? sanitize_key($_POST['export_filter']) : 'confirmed';
    $subscribers = mobilenews_get_subscribers();

    if ('all' !== $filter) {
        $subscribers = array_values(array_filter($subscribers, function ($s) use ($filter) {
            return $s['status'] === $filter;
        }));
    }

    nocache_headers();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="mobilenews-subscribers-' . $filter . '-' . wp_date('Ymd-His') . '.csv"');

    $output = fopen('php://output', 'w');
    fwrite($output, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel
    fputcsv($output, array('email', 'status', 'confirmed_at', 'subscribed_at'));
    foreach ($subscribers as $sub) {
        fputcsv($output, array(
            $sub['email'],
            $sub['status'],
            $sub['confirmed_at'] ? wp_date('Y-m-d H:i:s', $sub['confirmed_at']) : '',
            $sub['consent_at']   ? wp_date('Y-m-d H:i:s', $sub['consent_at'])   : '',
        ));
    }
    fclose($output);
    exit;
}
add_action('admin_post_mobilenews_export_subscribers', 'mobilenews_export_subscribers');

/**
 * Remove a single subscriber by email.
 */
function mobilenews_remove_subscriber()
{
    if (!current_user_can('manage_options')) {
        wp_die('Forbidden', 'Forbidden', array('response' => 403));
    }
    check_admin_referer('mobilenews_remove_subscriber');

    $email = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
    if (!$email) {
        wp_safe_redirect(add_query_arg(array('page' => 'mobilenews_newsletter'), admin_url('admin.php')));
        exit;
    }

    $raw = get_option('mobilenews_subscribers', array());
    if (is_array($raw)) {
        $kept = array_values(array_filter($raw, function ($item) use ($email) {
            $stored = is_array($item) ? ($item['email'] ?? '') : (is_string($item) ? $item : '');
            return strtolower($stored) !== strtolower($email);
        }));
        update_option('mobilenews_subscribers', $kept, false);
    }

    wp_safe_redirect(add_query_arg(array('page' => 'mobilenews_newsletter', 'mn_notice' => 'removed'), admin_url('admin.php')));
    exit;
}
add_action('admin_post_mobilenews_remove_subscriber', 'mobilenews_remove_subscriber');

/**
 * Clear the entire subscriber list.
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

    $all          = mobilenews_get_subscribers();
    $confirmed    = array_values(array_filter($all, function ($s) { return 'confirmed' === $s['status']; }));
    $pending      = array_values(array_filter($all, function ($s) { return 'pending'   === $s['status']; }));
    $total        = count($all);
    $notice       = isset($_GET['mn_notice']) ? sanitize_key(wp_unslash($_GET['mn_notice'])) : '';

    // Active tab: 'confirmed' | 'pending' | 'all'
    $tab = isset($_GET['mn_tab']) ? sanitize_key(wp_unslash($_GET['mn_tab'])) : 'confirmed';
    $tab = in_array($tab, array('confirmed', 'pending', 'all'), true) ? $tab : 'confirmed';

    $display = 'confirmed' === $tab ? $confirmed : ('pending' === $tab ? $pending : $all);
    ?>
    <div class="wrap mobilenews-admin-wrap">
        <div class="mobilenews-admin-header">
            <h1><?php esc_html_e('Newsletter Subscribers', 'mobilenews'); ?></h1>
            <span class="version">
                <?php
                /* translators: %d: total subscriber count */
                printf(esc_html__('%d total', 'mobilenews'), $total);
                ?>
            </span>
        </div>

        <?php if ('removed' === $notice) : ?>
            <div class="notice notice-success is-dismissible"><p><?php esc_html_e('Subscriber berhasil dihapus.', 'mobilenews'); ?></p></div>
        <?php elseif ('cleared' === $notice) : ?>
            <div class="notice notice-success is-dismissible"><p><?php esc_html_e('Semua subscriber lokal berhasil dihapus.', 'mobilenews'); ?></p></div>
        <?php endif; ?>

        <!-- Stats cards -->
        <div style="display:flex; gap:1rem; margin-bottom:1.5rem; flex-wrap:wrap;">
            <div style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:8px; padding:1rem 1.5rem; min-width:140px;">
                <div style="font-size:1.75rem; font-weight:800; color:#16a34a;"><?php echo esc_html(number_format_i18n(count($confirmed))); ?></div>
                <div style="font-size:0.75rem; font-weight:700; color:#15803d; text-transform:uppercase;"><?php esc_html_e('Terkonfirmasi', 'mobilenews'); ?></div>
            </div>
            <div style="background:#fefce8; border:1px solid #fde68a; border-radius:8px; padding:1rem 1.5rem; min-width:140px;">
                <div style="font-size:1.75rem; font-weight:800; color:#ca8a04;"><?php echo esc_html(number_format_i18n(count($pending))); ?></div>
                <div style="font-size:0.75rem; font-weight:700; color:#a16207; text-transform:uppercase;"><?php esc_html_e('Menunggu Konfirmasi', 'mobilenews'); ?></div>
            </div>
        </div>

        <!-- Actions -->
        <div class="mobilenews-update-card" style="margin-bottom:1.5rem;">
            <div class="mobilenews-subscribers-actions" style="display:flex; gap:0.75rem; flex-wrap:wrap; align-items:center;">
                <form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post" style="display:flex; align-items:center; gap:0.5rem;">
                    <?php wp_nonce_field('mobilenews_export_subscribers'); ?>
                    <input type="hidden" name="action" value="mobilenews_export_subscribers">
                    <select name="export_filter" style="border-radius:6px; border:1px solid #d1d5db; padding:0.3rem 0.5rem; font-size:0.875rem;">
                        <option value="confirmed"><?php esc_html_e('Hanya Terkonfirmasi', 'mobilenews'); ?></option>
                        <option value="pending"><?php esc_html_e('Hanya Pending', 'mobilenews'); ?></option>
                        <option value="all"><?php esc_html_e('Semua', 'mobilenews'); ?></option>
                    </select>
                    <button type="submit" class="button button-primary" <?php disabled($total, 0); ?>>
                        ⬇ <?php esc_html_e('Export CSV', 'mobilenews'); ?>
                    </button>
                </form>

                <?php if ($total > 0) : ?>
                    <form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
                        <?php wp_nonce_field('mobilenews_clear_subscribers'); ?>
                        <input type="hidden" name="action" value="mobilenews_clear_subscribers">
                        <button type="submit" class="button" style="color:#dc2626; border-color:#dc2626;"
                            onclick="return confirm('<?php esc_attr_e('Hapus SEMUA subscriber? Tindakan ini tidak dapat dibatalkan.', 'mobilenews'); ?>');">
                            🗑 <?php esc_html_e('Hapus Semua', 'mobilenews'); ?>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <!-- Tabs -->
        <ul class="subsubsub" style="margin-bottom:1rem;">
            <?php
            $tabs = array(
                'confirmed' => array(__('Terkonfirmasi', 'mobilenews'), count($confirmed)),
                'pending'   => array(__('Pending', 'mobilenews'), count($pending)),
                'all'       => array(__('Semua', 'mobilenews'), $total),
            );
            $i = 0;
            foreach ($tabs as $slug => list($label, $cnt)) :
                $url     = add_query_arg(array('page' => 'mobilenews_newsletter', 'mn_tab' => $slug), admin_url('admin.php'));
                $current = $tab === $slug ? ' class="current"' : '';
                echo '<li' . $current . '><a href="' . esc_url($url) . '"' . $current . '>'
                    . esc_html($label) . ' <span class="count">(' . esc_html(number_format_i18n($cnt)) . ')</span></a>';
                if (++$i < count($tabs)) echo ' | ';
                echo '</li>';
            endforeach;
            ?>
        </ul>

        <!-- Table -->
        <div class="mobilenews-update-card">
            <?php if (empty($display)) : ?>
                <p><?php esc_html_e('Tidak ada subscriber.', 'mobilenews'); ?></p>
            <?php else : ?>
                <table class="widefat striped mobilenews-subscribers-table">
                    <thead>
                        <tr>
                            <th style="width:40px;">#</th>
                            <th><?php esc_html_e('Email', 'mobilenews'); ?></th>
                            <th style="width:100px;"><?php esc_html_e('Status', 'mobilenews'); ?></th>
                            <th style="width:160px;"><?php esc_html_e('Daftar', 'mobilenews'); ?></th>
                            <th style="width:160px;"><?php esc_html_e('Dikonfirmasi', 'mobilenews'); ?></th>
                            <th style="width:80px;"><?php esc_html_e('Aksi', 'mobilenews'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($display as $i => $sub) : ?>
                            <tr>
                                <td><?php echo esc_html(number_format_i18n($i + 1)); ?></td>
                                <td><code><?php echo esc_html($sub['email']); ?></code></td>
                                <td>
                                    <?php if ('confirmed' === $sub['status']) : ?>
                                        <span style="color:#16a34a; font-weight:700;">✓ <?php esc_html_e('Terkonfirmasi', 'mobilenews'); ?></span>
                                    <?php else : ?>
                                        <span style="color:#ca8a04; font-weight:700;">⏳ <?php esc_html_e('Pending', 'mobilenews'); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td style="color:#6b7280; font-size:0.8rem;">
                                    <?php echo $sub['consent_at'] ? esc_html(wp_date('d M Y H:i', $sub['consent_at'])) : '—'; ?>
                                </td>
                                <td style="color:#6b7280; font-size:0.8rem;">
                                    <?php echo $sub['confirmed_at'] ? esc_html(wp_date('d M Y H:i', $sub['confirmed_at'])) : '—'; ?>
                                </td>
                                <td>
                                    <form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
                                        <?php wp_nonce_field('mobilenews_remove_subscriber'); ?>
                                        <input type="hidden" name="action" value="mobilenews_remove_subscriber">
                                        <input type="hidden" name="email" value="<?php echo esc_attr($sub['email']); ?>">
                                        <button type="submit" class="button button-small"
                                            onclick="return confirm('<?php esc_attr_e('Hapus subscriber ini?', 'mobilenews'); ?>');">
                                            <?php esc_html_e('Hapus', 'mobilenews'); ?>
                                        </button>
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
