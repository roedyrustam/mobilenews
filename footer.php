<?php
/**
 * The template for displaying the footer
 *
 * @package MobileNews
 */

if (!defined('ABSPATH')) {
    exit;
}

$newsletter_status = isset($_GET['newsletter']) ? sanitize_key(wp_unslash($_GET['newsletter'])) : '';
?>
<footer class="bg-white dark:bg-zinc-900 pt-16 pb-32 border-t border-gray-100 dark:border-white/5 transition-colors duration-300">
    <div class="container max-w-[1440px] mx-auto px-4 lg:px-10">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-12 lg:gap-8 mb-16">
            <!-- Branding & About -->
            <div class="space-y-6">
                <div class="site-branding">
                    <?php if (has_custom_logo()): ?>
                        <?php the_custom_logo(); ?>
                    <?php else: ?>
                        <div class="flex items-center gap-3">
                            <div class="size-10 text-primary" aria-hidden="true">
                                <svg fill="none" viewBox="0 0 48 48" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M8.57829 8.57829C5.52816 11.6284 3.451 15.5145 2.60947 19.7452C1.76794 23.9758 2.19984 28.361 3.85056 32.3462C5.50128 36.3314 8.29667 39.7376 11.8832 42.134C15.4698 44.5305 19.6865 45.8096 24 45.8096C28.3135 45.8096 32.5302 44.5305 36.1168 42.134C39.7033 39.7375 42.4987 36.3314 44.1494 32.3462C45.8002 28.361 46.2321 23.9758 45.3905 19.7452C44.549 15.5145 42.4718 11.6284 39.4217 8.57829L24 24L8.57829 8.57829Z" fill="currentColor"></path>
                                </svg>
                            </div>
                            <span class="text-xl font-black tracking-tighter dark:text-white uppercase">
                                <?php bloginfo('name'); ?>
                            </span>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="text-gray-500 dark:text-gray-400 text-sm leading-relaxed max-w-xs">
                    <?php
                    $footer_about = mobilenews_get_option('footer_about', '');
                    if ($footer_about) {
                        echo wp_kses_post(wpautop($footer_about));
                    } else {
                        echo esc_html(get_bloginfo('description'));
                    }
                    ?>
                </div>
                <div class="flex items-center gap-3">
                    <?php
                    // Original brand colors per network.
                    $social_networks = array(
                        'facebook' => array(
                            'label' => 'Facebook',
                            'icon' => 'ri-facebook-fill',
                            'color' => 'bg-[#1877F2] text-white',
                        ),
                        'twitter' => array(
                            'label' => 'X',
                            'icon' => 'ri-twitter-x-fill',
                            'color' => 'bg-black text-white dark:bg-white dark:text-black',
                        ),
                        'instagram' => array(
                            'label' => 'Instagram',
                            'icon' => 'ri-instagram-line',
                            'color' => 'bg-gradient-to-tr from-[#f09433] via-[#dc2743] to-[#bc1888] text-white',
                        ),
                        'youtube' => array(
                            'label' => 'YouTube',
                            'icon' => 'ri-youtube-fill',
                            'color' => 'bg-[#FF0000] text-white',
                        ),
                        'tiktok' => array(
                            'label' => 'TikTok',
                            'icon' => 'ri-tiktok-fill',
                            'color' => 'bg-black text-white dark:bg-white dark:text-black',
                        ),
                    );

                    foreach ($social_networks as $social => $network):
                        $url = mobilenews_get_option('social_' . $social);
                        if ($url):
                            ?>
                            <a href="<?php echo esc_url($url); ?>" aria-label="<?php echo esc_attr($network['label']); ?>" title="<?php echo esc_attr($network['label']); ?>" target="_blank" rel="noopener noreferrer"
                                class="size-10 rounded-xl flex items-center justify-center shadow-sm hover:brightness-110 hover:-translate-y-0.5 transition-all duration-300 <?php echo esc_attr($network['color']); ?>">
                                <i class="<?php echo esc_attr($network['icon']); ?> text-lg" aria-hidden="true"></i>
                            </a>
                        <?php endif;
                    endforeach; ?>
                </div>

                <?php if (has_nav_menu('footer')): ?>
                    <nav aria-label="Menu footer" class="footer-nav">
                        <?php
                        wp_nav_menu(array(
                            'theme_location' => 'footer',
                            'container' => false,
                            'depth' => 1,
                            'fallback_cb' => false,
                            'items_wrap' => '<ul class="flex flex-wrap gap-x-4 gap-y-2 text-xs font-bold">%3$s</ul>',
                        ));
                        ?>
                    </nav>
                <?php endif; ?>
            </div>

            <!-- Footer Widget Column 1 -->
            <?php if (is_active_sidebar('footer-1')): ?>
                <div class="footer-widget-area">
                    <?php dynamic_sidebar('footer-1'); ?>
                </div>
            <?php endif; ?>

            <!-- Footer Widget Column 2 -->
            <?php if (is_active_sidebar('footer-2')): ?>
                <div class="footer-widget-area">
                    <?php dynamic_sidebar('footer-2'); ?>
                </div>
            <?php else: ?>
                <!-- Optional widget column 3 when column 2 is empty -->
                <?php if (is_active_sidebar('footer-3')): ?>
                    <div class="footer-widget-area">
                        <?php dynamic_sidebar('footer-3'); ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <!-- Newsletter -->
            <?php if (mobilenews_get_option('footer_show_newsletter', true)): ?>
            <div class="space-y-6">
                <h4 class="text-sm font-black uppercase tracking-widest dark:text-white"><?php esc_html_e('Newsletter', 'mobilenews'); ?></h4>
                <p class="text-xs text-gray-500 dark:text-gray-400"><?php esc_html_e('Dapatkan berita terbaru langsung di email Anda setiap hari.', 'mobilenews'); ?></p>

                <?php if ('success' === $newsletter_status): ?>
                    <div class="text-xs font-bold text-green-700 dark:text-green-400 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-xl px-4 py-3">
                        Terima kasih! Email Anda sudah terdaftar.
                    </div>
                <?php elseif ('invalid' === $newsletter_status): ?>
                    <div class="text-xs font-bold text-red-700 dark:text-red-400 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-xl px-4 py-3">
                        Alamat email tidak valid.
                    </div>
                <?php endif; ?>

                <form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post" class="relative group">
                    <input type="hidden" name="action" value="mobilenews_subscribe">
                    <?php mobilenews_newsletter_nonce_field(); ?>
                    <label class="sr-only" for="footer-newsletter-email">Email Anda</label>
                    <input id="footer-newsletter-email" name="newsletter_email" type="email" required placeholder="Email Anda..." class="w-full bg-gray-50 dark:bg-white/5 border-none rounded-xl py-3 px-4 pr-24 text-xs font-bold focus:ring-2 focus:ring-primary transition-all">
                    <input type="text" name="website" value="" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">
                    <button type="submit" class="absolute right-2 top-1.5 bottom-1.5 px-4 bg-primary text-white text-[10px] font-black uppercase rounded-lg hover:brightness-110 transition-all">
                        Daftar
                    </button>
                </form>
            </div>
            <?php endif; ?>
        </div>

        <div class="pt-8 border-t border-gray-100 dark:border-white/5 flex flex-col md:flex-row items-center justify-between gap-6">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                &copy; <?php echo esc_html(wp_date('Y')); ?> <?php bloginfo('name'); ?>.
                <?php
                $footer_copyright = mobilenews_get_option('footer_copyright');
                echo $footer_copyright ? esc_html($footer_copyright) : esc_html__('All rights reserved.', 'mobilenews');
                ?>
            </p>
            <div class="flex flex-wrap items-center gap-x-6 gap-y-2">
                <?php
                $privacy_url = mobilenews_get_option('privacy_policy_url', '');
                $terms_url = mobilenews_get_option('terms_url', '');
                $delete_url = mobilenews_get_option('delete_account_url', '');
                ?>
                <a href="<?php echo esc_url($privacy_url ? $privacy_url : home_url('/privacy-policy/')); ?>" class="text-[10px] font-bold text-gray-400 uppercase tracking-widest hover:text-primary transition-colors"><?php esc_html_e('Privacy Policy', 'mobilenews'); ?></a>
                <a href="<?php echo esc_url($terms_url ? $terms_url : home_url('/terms-of-service/')); ?>" class="text-[10px] font-bold text-gray-400 uppercase tracking-widest hover:text-primary transition-colors"><?php esc_html_e('Terms of Service', 'mobilenews'); ?></a>
                <a href="<?php echo esc_url($delete_url ? $delete_url : home_url('/delete-account/')); ?>" class="text-[10px] font-bold text-gray-400 uppercase tracking-widest hover:text-primary transition-colors"><?php esc_html_e('Data Deletion', 'mobilenews'); ?></a>
                <?php if (function_exists('mobilenews_consent_enabled') && mobilenews_consent_enabled()) : ?>
                    <button type="button" data-mobilenews-consent-open class="text-[10px] font-bold text-gray-400 uppercase tracking-widest hover:text-primary transition-colors bg-transparent border-0 p-0 cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"><?php esc_html_e('Cookie Settings', 'mobilenews'); ?></button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</footer>

<!-- Bottom Navigation (Mobile Only) -->
<?php
$bottomnav_enabled = mobilenews_get_option('bottomnav_enable', 1);
if ($bottomnav_enabled):
    $item1_label  = mobilenews_get_option('bottomnav_item1_label', 'Beranda');
    $item2_label  = mobilenews_get_option('bottomnav_item2_label', 'Kategori');
    $item2_icon   = mobilenews_get_option('bottomnav_item2_icon', 'category');
    $item2_url    = mobilenews_get_option('bottomnav_item2_url', '');
    $center_label = mobilenews_get_option('bottomnav_center_label', 'Video');
    $center_url   = mobilenews_get_option('bottomnav_center_url', '');
    $center_icon  = mobilenews_get_option('bottomnav_center_icon', 'play_circle');
    $item4_label  = mobilenews_get_option('bottomnav_item4_label', 'Trending');
    $item4_icon   = mobilenews_get_option('bottomnav_item4_icon', 'trending_up');
    $item4_url    = mobilenews_get_option('bottomnav_item4_url', '');
    $item5_label  = mobilenews_get_option('bottomnav_item5_label', 'Cari');

    // Default center → video archive
    if (empty($center_url)) {
        $center_url = function_exists('mobilenews_get_video_archive_url')
            ? mobilenews_get_video_archive_url()
            : home_url('/video/');
    }

    // Default item2 → sitemap/categories page
    if (empty($item2_url)) {
        $item2_url = '';  // empty = open search overlay (handled in JS)
    }
    if (empty($item4_url)) {
        $item4_url = add_query_arg('sort', 'popular', home_url('/'));
    }
?>
<nav id="mobile-bottom-nav" aria-label="Navigasi bawah" class="fixed bottom-0 left-0 right-0 z-[60] bg-white/95 dark:bg-zinc-900/95 backdrop-blur-md border-t border-gray-100 dark:border-white/5 xl:hidden shadow-[0_-4px_20px_-5px_rgba(0,0,0,0.1)] transition-transform duration-300">
    <div class="grid grid-cols-5 h-16 max-w-md mx-auto">
        <!-- 1. Beranda -->
        <a href="<?php echo esc_url(home_url('/')); ?>"
           class="mn-bnav-item <?php echo is_front_page() ? 'text-primary' : 'text-gray-400 dark:text-gray-500'; ?>"
           aria-label="<?php echo esc_attr($item1_label); ?>"
           <?php echo is_front_page() ? 'aria-current="page"' : ''; ?>>
            <span class="material-symbols-outlined text-[24px] mb-0.5 transition-transform group-active:scale-90" aria-hidden="true">home</span>
            <span class="text-[10px] font-bold uppercase tracking-tight"><?php echo esc_html($item1_label); ?></span>
        </a>

        <!-- 2. Kategori — buka category drawer atau link ke URL -->
        <?php if (!empty($item2_url)): ?>
        <a href="<?php echo esc_url($item2_url); ?>"
           class="mn-bnav-item text-gray-400 dark:text-gray-500"
           aria-label="<?php echo esc_attr($item2_label); ?>">
        <?php else: ?>
        <button type="button" id="mn-bnav-categories"
                class="mn-bnav-item text-gray-400 dark:text-gray-500"
                aria-label="<?php echo esc_attr($item2_label); ?>"
                aria-expanded="false"
                aria-controls="mn-category-drawer">
        <?php endif; ?>
            <span class="material-symbols-outlined text-[24px] mb-0.5 transition-transform group-active:scale-90" aria-hidden="true"><?php echo esc_html($item2_icon); ?></span>
            <span class="text-[10px] font-bold uppercase tracking-tight"><?php echo esc_html($item2_label); ?></span>
        <?php if (!empty($item2_url)): ?>
        </a>
        <?php else: ?>
        </button>
        <?php endif; ?>

        <!-- 3. Center Button (configurable) -->
        <div class="relative flex justify-center h-full">
            <a href="<?php echo esc_url($center_url); ?>"
               class="absolute -top-4 size-14 bg-primary text-white rounded-full flex items-center justify-center shadow-lg shadow-primary/30 active:scale-90 transition-all border-4 border-white dark:border-zinc-900"
               aria-label="<?php echo esc_attr($center_label); ?>">
                <span class="material-symbols-outlined text-[28px] animate-pulse" aria-hidden="true"><?php echo esc_html($center_icon); ?></span>
            </a>
            <div class="flex flex-col items-center justify-end h-full pb-1.5">
                <span class="text-[10px] font-bold uppercase tracking-tight text-primary"><?php echo esc_html($center_label); ?></span>
            </div>
        </div>

        <!-- 4. Trending (configurable) -->
        <a href="<?php echo esc_url($item4_url); ?>"
           class="mn-bnav-item text-gray-400 dark:text-gray-500"
           aria-label="<?php echo esc_attr($item4_label); ?>">
            <span class="material-symbols-outlined text-[24px] mb-0.5 transition-transform group-active:scale-90" aria-hidden="true"><?php echo esc_html($item4_icon); ?></span>
            <span class="text-[10px] font-bold uppercase tracking-tight"><?php echo esc_html($item4_label); ?></span>
        </a>

        <!-- 5. Search -->
        <button type="button"
            class="mn-bnav-item mobilenews-search-trigger text-gray-400 dark:text-gray-500"
            aria-label="<?php echo esc_attr($item5_label); ?>">
            <span class="material-symbols-outlined text-[24px] mb-0.5 transition-transform group-active:scale-90" aria-hidden="true">search</span>
            <span class="text-[10px] font-bold uppercase tracking-tight"><?php echo esc_html($item5_label); ?></span>
        </button>
    </div>
</nav>

<!-- Category Drawer (muncul dari bawah saat tombol Kategori ditekan) -->
<?php if (empty($item2_url)):
    $top_cats = get_categories(array(
        'number'     => 12,
        'orderby'    => 'count',
        'order'      => 'DESC',
        'hide_empty' => true,
    ));
    if (!empty($top_cats)):
?>
<div id="mn-category-drawer"
     role="dialog"
     aria-modal="true"
     aria-label="<?php esc_attr_e('Pilih Kategori', 'mobilenews'); ?>"
     aria-hidden="true"
     inert
     class="mn-cat-drawer xl:hidden">
    <!-- Backdrop -->
    <div class="mn-cat-drawer__backdrop" id="mn-cat-drawer-backdrop"></div>
    <!-- Sheet -->
    <div class="mn-cat-drawer__sheet">
        <div class="mn-cat-drawer__handle" aria-hidden="true"></div>
        <div class="mn-cat-drawer__header">
            <h2 class="mn-cat-drawer__title">
                <span class="material-symbols-outlined" aria-hidden="true">category</span>
                <?php esc_html_e('Kategori Berita', 'mobilenews'); ?>
            </h2>
            <button type="button" id="mn-cat-drawer-close" class="mn-cat-drawer__close" aria-label="<?php esc_attr_e('Tutup', 'mobilenews'); ?>">
                <span class="material-symbols-outlined" aria-hidden="true">close</span>
            </button>
        </div>
        <div class="mn-cat-drawer__body">
            <div class="mn-cat-drawer__grid">
                <?php foreach ($top_cats as $top_cat): ?>
                <a href="<?php echo esc_url(get_category_link($top_cat->term_id)); ?>"
                   class="mn-cat-drawer__item"
                   title="<?php echo esc_attr($top_cat->name); ?>">
                    <span class="mn-cat-drawer__icon" aria-hidden="true">
                        <span class="material-symbols-outlined">article</span>
                    </span>
                    <span class="mn-cat-drawer__name"><?php echo esc_html($top_cat->name); ?></span>
                    <span class="mn-cat-drawer__count"><?php echo absint($top_cat->count); ?></span>
                </a>
                <?php endforeach; ?>
            </div>
            <a href="<?php echo esc_url(home_url('/')); ?>"
               class="mn-cat-drawer__all">
                <?php esc_html_e('Semua Berita', 'mobilenews'); ?>
                <span class="material-symbols-outlined text-sm" aria-hidden="true">arrow_forward</span>
            </a>
        </div>
    </div>
</div>
<?php endif; endif; ?>
<?php endif; ?>

<a href="#" id="scroll-to-top" aria-label="Kembali ke atas"
    class="fixed bottom-20 right-4 bg-primary text-white w-10 h-10 rounded-full flex items-center justify-center shadow-lg z-[100] hover:-translate-y-1 transition-all duration-300 opacity-0 invisible translate-y-10"
    title="Kembali ke atas">
    <span class="material-symbols-outlined" aria-hidden="true">arrow_upward</span>
</a>

<?php get_template_part('template-parts/search-overlay'); ?>

<?php
// Sticky Footer Ad Logic
if (function_exists('mobilenews_render_ad')):
    $sticky_ad = mobilenews_render_ad('sticky_footer');
    if (!empty($sticky_ad)):
        ?>
        <div id="mobilenews-sticky-ad"
            class="fixed bottom-[60px] xl:bottom-0 left-0 right-0 z-50 bg-white dark:bg-zinc-900 border-t border-gray-200 dark:border-zinc-800 shadow-xl transition-transform duration-300 transform translate-y-0 text-center lg:hidden">
            <button type="button" id="close-sticky-ad" aria-label="Tutup iklan"
                class="absolute -top-6 right-2 bg-gray-200 dark:bg-zinc-700 text-gray-600 dark:text-gray-300 rounded-lg p-1 text-xs shadow-sm flex items-center gap-1 px-2 hover:bg-red-100 hover:text-red-500 transition-colors">
                <span class="material-symbols-outlined text-[14px]" aria-hidden="true">close</span> Tutup
            </button>
            <div class="p-2 flex justify-center sticky-ad-content">
                <?php echo $sticky_ad; // phpcs:ignore WordPress.Security.EscapeOutput -- admin-provided ad markup ?>
            </div>
        </div>
        <?php
    endif;
endif;
?>

<?php wp_footer(); ?>

<?php if (is_front_page()): ?>
</div> <!-- .page-boxed-wrapper -->
<?php endif; ?>

</body>

</html>
