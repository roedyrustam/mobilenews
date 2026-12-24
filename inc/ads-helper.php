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
        $slot_labels = [
            'header'        => 'Header Ad',
            'below_ticker'  => 'Below Ticker Ad',
            'sidebar'       => 'Sidebar Ad',
            'after_title'   => 'After Title Ad',
            'after_content' => 'After Content Ad',
            'in_article'    => 'In-Article Ad',
            'homepage_mid'  => 'Homepage Mid Ad',
            'sticky_footer' => 'Sticky Footer Ad',
        ];
        $label = isset($slot_labels[$slot]) ? $slot_labels[$slot] : ucwords(str_replace('_', ' ', $slot)) . ' Ad';
        
        // Responsive mock logic: Mobile first sizing, then desktop
        $mock_classes = "flex flex-col items-center justify-center bg-gray-50 dark:bg-gray-800 border border-dashed border-gray-300 dark:border-gray-600 rounded-lg text-gray-400 font-bold p-4 text-center transition-all mx-auto my-4 w-full ";
        
        if ($slot === 'sidebar') {
            $mock_classes .= "max-w-[300px] min-h-[250px]";
        } elseif ($slot === 'sticky_footer') {
            $mock_classes .= "max-w-[320px] min-h-[50px] !my-0";
        } else {
            // Horizontal banners
            $mock_classes .= "max-w-[728px] min-h-[90px] text-xs sm:text-base";
        }

        $html .= '<div class="' . esc_attr($mock_classes) . '">';
        $html .= '<span class="uppercase tracking-wider">' . esc_html($label) . '</span>';
        $html .= '<span class="block text-[10px] sm:text-xs font-normal mt-1 opacity-70">Advertisement Space (Responsive)</span>';
        $html .= '</div>';
    }

    return $html;
}

