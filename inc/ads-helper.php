<?php
/**
 * Ad Rendering Helper Functions
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Render an ad slot based on theme options
 */
function mobilenews_render_ad($slot) {
    if (!function_exists('mobilenews_get_option')) {
        return '';
    }

    $type = mobilenews_get_option("ads_{$slot}_type", 'code');
    $html = "";
    $has_ad = false;
    
    if ($type === 'adsense') {
        // Google AdSense unit rendered by inc/google-ads.php
        $adsense = function_exists('mobilenews_render_adsense_unit') ? mobilenews_render_adsense_unit($slot) : '';
        if (!empty($adsense)) {
            $has_ad = true;
            $html .= $adsense;
        }
    } elseif ($type === 'image') {
        $image_id = mobilenews_get_option("ads_{$slot}_image");
        $url = mobilenews_get_option("ads_{$slot}_url");

        if (!empty($image_id)) {
            $image_src = wp_get_attachment_image_src($image_id, 'full');
            if ($image_src) {
                $has_ad = true;
                $html .= '<div class="mn-slot-image mn-slot-' . esc_attr($slot) . ' flex justify-center w-full my-4">';
                if (!empty($url)) {
                    $html .= '<a href="' . esc_url($url) . '" target="_blank" rel="nofollow noopener">';
                }

                $width_attr = !empty($image_src[1]) ? ' width="' . esc_attr((string) absint($image_src[1])) . '"' : '';
                $height_attr = !empty($image_src[2]) ? ' height="' . esc_attr((string) absint($image_src[2])) . '"' : '';
                $html .= '<img src="' . esc_url($image_src[0]) . '"' . $width_attr . $height_attr . ' alt="' . esc_attr__('Advertisement', 'mobilenews') . '" loading="lazy" decoding="async" class="max-w-full h-auto rounded-lg shadow-sm hover:opacity-90 transition-opacity">';

                if (!empty($url)) {
                    $html .= '</a>';
                }
                $html .= '</div>';
            }
        }
    } else {
        // Code Ad (supports AdSense/DoubleClick/Ad Manager snippets pasted manually)
        $code = mobilenews_get_option("ads_{$slot}");
        if (!empty(trim($code))) {
            $has_ad = true;
            $html .= '<div class="mn-slot-code mn-slot-' . esc_attr($slot) . ' flex justify-center w-full my-4 overflow-hidden">' . do_shortcode($code) . '</div>';
        }
    }

    // Dynamic Mock Ad Fallback
    if (!$has_ad && mobilenews_get_option('ads_enable_mock', false)) {
        $html .= mobilenews_render_mock_ad($slot);
    }

    return $html;
}

/**
 * Render a realistic-looking dummy/placeholder ad for a given slot.
 * Used when ads_enable_mock is enabled and no real ad is configured.
 *
 * Visual design: clean editorial style — gradient background, fake brand logo,
 * CTA button, "Advertisement" label. Each slot has correct IAB dimensions.
 *
 * @param string $slot  Ad slot key.
 * @return string       HTML string.
 */
function mobilenews_render_mock_ad($slot)
{
    // IAB standard sizes per slot.
    $sizes = array(
        'header'        => array('w' => 728, 'h' => 90,  'label' => 'Leaderboard 728×90'),
        'below_ticker'  => array('w' => 728, 'h' => 90,  'label' => 'Leaderboard 728×90'),
        'sidebar'       => array('w' => 300, 'h' => 250, 'label' => 'Medium Rectangle 300×250'),
        'after_title'   => array('w' => 728, 'h' => 90,  'label' => 'Leaderboard 728×90'),
        'after_content' => array('w' => 728, 'h' => 90,  'label' => 'Leaderboard 728×90'),
        'in_article'    => array('w' => 468, 'h' => 60,  'label' => 'Banner 468×60'),
        'homepage_mid'  => array('w' => 970, 'h' => 250, 'label' => 'Billboard 970×250'),
        'sticky_footer' => array('w' => 320, 'h' => 50,  'label' => 'Mobile Banner 320×50'),
    );

    $cfg = isset($sizes[$slot]) ? $sizes[$slot] : array('w' => 728, 'h' => 90, 'label' => 'Banner');

    // Rotating colour palettes so slots look distinct.
    $palettes = array(
        'header'        => array('from' => '#0f172a', 'to' => '#1e3a5f', 'accent' => '#38bdf8'),
        'below_ticker'  => array('from' => '#14532d', 'to' => '#166534', 'accent' => '#4ade80'),
        'sidebar'       => array('from' => '#581c87', 'to' => '#7e22ce', 'accent' => '#e879f9'),
        'after_title'   => array('from' => '#7c2d12', 'to' => '#9a3412', 'accent' => '#fb923c'),
        'after_content' => array('from' => '#1e3a5f', 'to' => '#1e40af', 'accent' => '#60a5fa'),
        'in_article'    => array('from' => '#064e3b', 'to' => '#065f46', 'accent' => '#34d399'),
        'homepage_mid'  => array('from' => '#0f172a', 'to' => '#312e81', 'accent' => '#a78bfa'),
        'sticky_footer' => array('from' => '#1c1917', 'to' => '#292524', 'accent' => '#fbbf24'),
    );
    $p = isset($palettes[$slot]) ? $palettes[$slot] : $palettes['after_content'];

    $is_tall    = $cfg['h'] >= 200;
    $is_short   = $cfg['h'] <= 60;
    $aspect_css = 'aspect-ratio:' . $cfg['w'] . '/' . $cfg['h'];

    // Fake brand names for variety.
    $brands = array('NexaBrand', 'VeloStore', 'CloudDesk', 'PrimePay', 'UrbanFit', 'MediaKit', 'SwiftAds');
    $brand  = $brands[crc32($slot) % count($brands)];

    $tag_lines = array(
        'Solusi bisnis terpercaya untuk Anda',
        'Transformasi digital dimulai di sini',
        'Tingkatkan produktivitas tanpa batas',
        'Layanan premium, harga terjangkau',
        'Ratusan ribu pengguna aktif',
        'Coba gratis selama 30 hari',
    );
    $tagline = $tag_lines[crc32($slot . 'tag') % count($tag_lines)];

    ob_start();
    ?>
    <div class="mn-mock-ad mn-mock-ad--<?php echo esc_attr($slot); ?>"
         role="img"
         aria-label="<?php esc_attr_e('Advertisement placeholder', 'mobilenews'); ?>"
         style="
            display:flex; align-items:center; justify-content:center;
            width:100%; max-width:<?php echo absint($cfg['w']); ?>px;
            <?php echo esc_attr($aspect_css); ?>;
            background: linear-gradient(135deg, <?php echo esc_attr($p['from']); ?> 0%, <?php echo esc_attr($p['to']); ?> 100%);
            border-radius:0.5rem;
            overflow:hidden;
            position:relative;
            margin:0 auto;
            font-family: 'Plus Jakarta Sans', 'Inter', system-ui, sans-serif;
         ">

        <!-- Decorative circles -->
        <div style="position:absolute;top:-20%;right:-5%;width:50%;padding-bottom:50%;border-radius:9999px;background:<?php echo esc_attr($p['accent']); ?>;opacity:0.08;"></div>
        <div style="position:absolute;bottom:-30%;left:-8%;width:60%;padding-bottom:60%;border-radius:9999px;background:<?php echo esc_attr($p['accent']); ?>;opacity:0.06;"></div>

        <?php if ($is_tall): ?>
        <!-- Tall slot (sidebar / billboard) -->
        <div style="position:relative;z-index:1;padding:1.5rem;text-align:center;width:100%;">
            <div style="display:inline-flex;align-items:center;justify-content:center;width:3rem;height:3rem;border-radius:0.75rem;background:<?php echo esc_attr($p['accent']); ?>;margin-bottom:0.75rem;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
            <div style="color:#fff;font-weight:800;font-size:1.125rem;line-height:1.2;letter-spacing:-0.02em;margin-bottom:0.375rem;">
                <?php echo esc_html($brand); ?>
            </div>
            <div style="color:<?php echo esc_attr($p['accent']); ?>;font-size:0.75rem;font-weight:600;line-height:1.4;margin-bottom:1rem;opacity:0.9;">
                <?php echo esc_html($tagline); ?>
            </div>
            <div style="display:inline-block;padding:0.5rem 1.25rem;background:<?php echo esc_attr($p['accent']); ?>;color:#fff;font-weight:700;font-size:0.75rem;border-radius:0.375rem;letter-spacing:0.03em;text-transform:uppercase;">
                <?php esc_html_e('Pelajari Lebih', 'mobilenews'); ?>
            </div>
        </div>
        <?php elseif ($is_short): ?>
        <!-- Short slot (mobile banner / in-article) -->
        <div style="position:relative;z-index:1;padding:0 1rem;display:flex;align-items:center;gap:0.75rem;width:100%;">
            <div style="width:1.75rem;height:1.75rem;border-radius:0.375rem;background:<?php echo esc_attr($p['accent']); ?>;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none"><path d="M12 2L2 7l10 5 10-5-10-5z" stroke="#fff" stroke-width="2.5" stroke-linejoin="round"/></svg>
            </div>
            <div style="flex:1;min-width:0;">
                <span style="color:#fff;font-weight:800;font-size:0.8125rem;"><?php echo esc_html($brand); ?></span>
                <span style="color:<?php echo esc_attr($p['accent']); ?>;font-size:0.75rem;font-weight:500;margin-left:0.5rem;opacity:0.85;"><?php echo esc_html($tagline); ?></span>
            </div>
            <div style="flex-shrink:0;padding:0.3rem 0.875rem;background:<?php echo esc_attr($p['accent']); ?>;color:#fff;font-weight:700;font-size:0.6875rem;border-radius:0.25rem;white-space:nowrap;text-transform:uppercase;letter-spacing:0.04em;">
                <?php esc_html_e('Lihat', 'mobilenews'); ?>
            </div>
        </div>
        <?php else: ?>
        <!-- Standard leaderboard -->
        <div style="position:relative;z-index:1;padding:0 1.5rem;display:flex;align-items:center;gap:1.25rem;width:100%;">
            <div style="width:2.5rem;height:2.5rem;border-radius:0.625rem;background:<?php echo esc_attr($p['accent']); ?>;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none"><path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </div>
            <div style="flex:1;min-width:0;">
                <div style="color:#fff;font-weight:800;font-size:0.9375rem;letter-spacing:-0.01em;line-height:1.2;"><?php echo esc_html($brand); ?></div>
                <div style="color:<?php echo esc_attr($p['accent']); ?>;font-size:0.75rem;font-weight:500;opacity:0.85;margin-top:0.125rem;"><?php echo esc_html($tagline); ?></div>
            </div>
            <div style="flex-shrink:0;padding:0.5rem 1.25rem;background:<?php echo esc_attr($p['accent']); ?>;color:#fff;font-weight:700;font-size:0.75rem;border-radius:0.375rem;white-space:nowrap;text-transform:uppercase;letter-spacing:0.04em;">
                <?php esc_html_e('Selengkapnya', 'mobilenews'); ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- "Advertisement" label -->
        <span style="
            position:absolute; bottom:4px; right:8px;
            font-size:9px; font-weight:600; letter-spacing:0.06em;
            color:rgba(255,255,255,0.35); text-transform:uppercase;
            pointer-events:none; user-select:none;
        ">Advertisement · <?php echo esc_html($cfg['label']); ?></span>
    </div>
    <?php
    return ob_get_clean();
}

