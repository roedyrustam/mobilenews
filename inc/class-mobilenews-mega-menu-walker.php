<?php
if (!defined('ABSPATH')) {
    exit;
}

class MobileNews_Mega_Menu_Walker extends Walker_Nav_Menu
{
    public function start_lvl(&$output, $depth = 0, $args = null)
    {
        $indent = str_repeat("\t", $depth);
        $output .= "\n$indent<div class=\"mega-menu-dropdown absolute left-0 top-full w-full bg-white dark:bg-gray-900 border-t border-gray-200 dark:border-gray-800 shadow-xl opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-300 z-50\">\n";
        $output .= "<div class=\"max-w-[1440px] mx-auto px-6 py-6\">\n";
        $output .= "<ul class=\"grid grid-cols-4 gap-6\">\n";
    }

    public function end_lvl(&$output, $depth = 0, $args = null)
    {
        $indent = str_repeat("\t", $depth);
        $output .= "$indent</ul>\n";
        $output .= "</div>\n";
        $output .= "</div>\n";
    }

    public function start_el(&$output, $item, $depth = 0, $args = null, $id = 0)
    {
        $indent = ($depth) ? str_repeat("\t", $depth) : '';

        $classes = empty($item->classes) ? array() : (array) $item->classes;
        $classes[] = 'menu-item-' . $item->ID;

        if (0 === $depth) {
            $classes[] = 'group h-full flex items-center relative';
        }

        $is_current = in_array('current-menu-item', $classes, true)
            || in_array('current_page_item', $classes, true)
            || in_array('current-menu-ancestor', $classes, true);

        $class_names = join(' ', apply_filters('nav_menu_css_class', array_filter($classes), $item, $args, $depth));
        $class_names = $class_names ? ' class="' . esc_attr($class_names) . '"' : '';

        $output .= $indent . '<li' . $class_names . '>';

        $atts = array();
        $atts['title'] = !empty($item->attr_title) ? $item->attr_title : '';
        $atts['target'] = !empty($item->target) ? $item->target : '';
        $atts['rel'] = !empty($item->xfn) ? $item->xfn : '';
        $atts['href'] = !empty($item->url) ? $item->url : '';
        $atts['aria-current'] = $is_current ? 'page' : '';

        $link_class = 'block px-4 py-2 text-sm font-bold text-gray-700 dark:text-gray-300 hover:text-primary transition-colors';
        if (0 === $depth) {
            $link_class = 'h-full flex items-center gap-1 text-sm font-bold text-gray-900 dark:text-gray-100 hover:text-primary px-3 transition-colors';
        }
        $atts['class'] = $link_class;

        $attributes = '';
        foreach ($atts as $attr => $value) {
            if (!empty($value)) {
                $value = ('href' === $attr) ? esc_url($value) : esc_attr($value);
                $attributes .= ' ' . $attr . '="' . $value . '"';
            }
        }

        $title = wp_strip_all_tags(apply_filters('the_title', $item->title, $item->ID));

        $item_output = isset($args->before) ? $args->before : '';
        $item_output .= '<a' . $attributes . '>';
        $item_output .= (isset($args->link_before) ? $args->link_before : '') . esc_html($title) . (isset($args->link_after) ? $args->link_after : '');

        if (!empty($args->walker->has_children) && 0 === $depth) {
            $item_output .= '<span class="material-symbols-outlined text-[18px]" aria-hidden="true">keyboard_arrow_down</span>';
        }

        $item_output .= '</a>';

        // Mega menu content for top-level category items.
        if (0 === $depth && isset($item->object, $item->object_id) && 'category' === $item->object) {
            $mega_query = new WP_Query(array(
                'cat' => (int) $item->object_id,
                'posts_per_page' => 4,
                'no_found_rows' => true,
                'post_status' => 'publish',
                'ignore_sticky_posts' => true,
            ));

            if ($mega_query->have_posts()) {
                $item_output .= '<div class="mega-menu-posts absolute left-0 top-full w-screen -ml-[calc((100vw-1440px)/2+20px)] bg-white dark:bg-gray-900 border-t border-primary border-t-4 shadow-xl opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-300 z-50 overflow-hidden">';
                $item_output .= '<div class="max-w-[1440px] mx-auto px-6 py-6 grid grid-cols-4 gap-6">';

                while ($mega_query->have_posts()):
                    $mega_query->the_post();
                    $permalink = get_permalink();
                    $item_output .= '<div class="mega-post-card group/card">';
                    if (has_post_thumbnail()) {
                        $item_output .= '<a href="' . esc_url($permalink) . '" class="block aspect-video mb-3 overflow-hidden rounded-lg">';
                        $item_output .= get_the_post_thumbnail(get_the_ID(), 'medium', array(
                            'class' => 'w-full h-full object-cover transition-transform duration-500 group-hover/card:scale-105',
                            'sizes' => '(max-width: 768px) 100vw, 240px',
                        ));
                        $item_output .= '</a>';
                    }
                    $item_output .= '<h4 class="font-bold text-sm leading-snug mb-1 text-gray-900 dark:text-gray-100"><a href="' . esc_url($permalink) . '" class="hover:text-primary transition-colors">' . esc_html(wp_strip_all_tags(get_the_title())) . '</a></h4>';
                    $item_output .= '<span class="text-xs text-gray-500">' . esc_html(get_the_date()) . '</span>';
                    $item_output .= '</div>';
                endwhile;
                wp_reset_postdata();

                $item_output .= '</div>';
                $item_output .= '</div>';
            }
        }

        $item_output .= isset($args->after) ? $args->after : '';

        $output .= apply_filters('walker_nav_menu_start_el', $item_output, $item, $depth, $args);
    }
}
