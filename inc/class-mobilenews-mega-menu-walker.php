<?php
/**
 * Mega Menu Walker for Mobile News theme.
 *
 * Layout contract:
 * - The nav bar lives inside a `position:relative` container that spans the
 *   full viewport width at the bottom of the header.
 * - Each top-level <li> gets `position:relative` so its mega panel anchors
 *   to the nav bar's bottom edge, NOT to individual li items.
 * - The mega panel uses `position:fixed` anchored via JS-free CSS trick:
 *   left:0; width:100vw positioned relative to the nearest positioned
 *   ancestor (the full-width nav row div), so it always fills edge-to-edge
 *   regardless of which nav item is hovered.
 * - Posts inside the panel are a 4-column grid with uniform card heights
 *   via CSS grid, not arbitrary heights.
 *
 * @package MobileNews
 */

if (!defined('ABSPATH')) {
    exit;
}

class MobileNews_Mega_Menu_Walker extends Walker_Nav_Menu
{
    /**
     * Open the sub-menu container for items added via Appearance > Menus
     * (i.e. child menu items, not the category-posts mega panel).
     */
    public function start_lvl(&$output, $depth = 0, $args = null)
    {
        // Only depth-0 children get the mega panel treatment here.
        if (0 === $depth) {
            $output .= '<div class="mega-dropdown" role="region">';
            $output .= '<div class="mega-dropdown__inner">';
            $output .= '<ul class="mega-dropdown__links">';
        }
    }

    public function end_lvl(&$output, $depth = 0, $args = null)
    {
        if (0 === $depth) {
            $output .= '</ul>';
            $output .= '</div>';
            $output .= '</div>';
        }
    }

    public function start_el(&$output, $item, $depth = 0, $args = null, $id = 0)
    {
        $classes   = empty($item->classes) ? array() : (array) $item->classes;
        $classes[] = 'menu-item-' . $item->ID;

        $has_children = in_array('menu-item-has-children', $classes, true);
        $is_current   = in_array('current-menu-item', $classes, true)
                     || in_array('current_page_item', $classes, true)
                     || in_array('current-menu-ancestor', $classes, true);

        // Top-level items: full-height flex cell, relative so panel anchors here.
        if (0 === $depth) {
            $classes[] = 'mn-nav-item';
            if ($has_children || ('category' === ($item->object ?? ''))) {
                $classes[] = 'mn-nav-item--has-mega';
            }
        }

        $class_str = esc_attr(implode(' ', apply_filters('nav_menu_css_class', array_filter($classes), $item, $args, $depth)));
        $output   .= '<li class="' . $class_str . '">';

        // Build anchor attributes.
        $atts = array(
            'href'         => !empty($item->url)        ? $item->url        : '#',
            'title'        => !empty($item->attr_title) ? $item->attr_title : '',
            'target'       => !empty($item->target)     ? $item->target     : '',
            'rel'          => !empty($item->xfn)        ? $item->xfn        : '',
            'aria-current' => $is_current               ? 'page'            : '',
        );

        $attr_str = '';
        foreach ($atts as $key => $val) {
            if ('' !== $val) {
                $val       = ('href' === $key) ? esc_url($val) : esc_attr($val);
                $attr_str .= ' ' . $key . '="' . $val . '"';
            }
        }

        // Link classes vary by depth.
        if (0 === $depth) {
            $link_cls  = 'mn-nav-link';
            $link_cls .= $is_current ? ' mn-nav-link--active' : '';
        } else {
            $link_cls = 'mn-sub-link';
        }

        $title    = esc_html(wp_strip_all_tags(apply_filters('the_title', $item->title, $item->ID)));
        $before   = isset($args->before)      ? $args->before      : '';
        $after    = isset($args->after)       ? $args->after        : '';
        $l_before = isset($args->link_before) ? $args->link_before : '';
        $l_after  = isset($args->link_after)  ? $args->link_after  : '';

        $item_output  = $before;
        $item_output .= '<a class="' . esc_attr($link_cls) . '"' . $attr_str . '>';
        $item_output .= $l_before . $title . $l_after;

        // Chevron only on top-level items with children.
        if (0 === $depth && ($has_children || 'category' === ($item->object ?? ''))) {
            $item_output .= '<span class="mn-nav-chevron material-symbols-outlined" aria-hidden="true">keyboard_arrow_down</span>';
        }

        $item_output .= '</a>';

        // ── Category mega panel (posts grid) ────────────────────────────────
        if (0 === $depth && 'category' === ($item->object ?? '') && !empty($item->object_id)) {
            $mega_query = new WP_Query(array(
                'cat'              => (int) $item->object_id,
                'posts_per_page'   => 4,
                'no_found_rows'    => true,
                'post_status'      => 'publish',
                'ignore_sticky_posts' => true,
            ));

            if ($mega_query->have_posts()) {
                $cat_link = get_category_link((int) $item->object_id);

                $item_output .= '<div class="mega-panel" role="region" aria-label="' . esc_attr($title) . '">';
                $item_output .= '<div class="mega-panel__inner">';

                // "See all" header row.
                $item_output .= '<div class="mega-panel__header">';
                $item_output .= '<span class="mega-panel__section-title">' . esc_html($title) . '</span>';
                $item_output .= '<a href="' . esc_url($cat_link) . '" class="mega-panel__see-all">'
                    . esc_html__('Lihat Semua', 'mobilenews')
                    . '<span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>'
                    . '</a>';
                $item_output .= '</div>';

                // Posts grid.
                $item_output .= '<div class="mega-panel__grid">';

                while ($mega_query->have_posts()) :
                    $mega_query->the_post();
                    $permalink = get_permalink();
                    $has_thumb = has_post_thumbnail();

                    $item_output .= '<article class="mega-card">';

                    if ($has_thumb) {
                        $item_output .= '<a href="' . esc_url($permalink) . '" class="mega-card__thumb" tabindex="-1" aria-hidden="true">';
                        $item_output .= get_the_post_thumbnail(get_the_ID(), 'medium', array(
                            'class' => 'mega-card__img',
                            'sizes' => '(max-width: 1280px) 25vw, 300px',
                            'loading' => 'lazy',
                            'decoding' => 'async',
                        ));
                        $item_output .= '</a>';
                    } else {
                        $item_output .= '<div class="mega-card__thumb mega-card__thumb--placeholder" aria-hidden="true"></div>';
                    }

                    $item_output .= '<div class="mega-card__body">';
                    $item_output .= '<h4 class="mega-card__title"><a href="' . esc_url($permalink) . '">'
                        . esc_html(wp_strip_all_tags(get_the_title()))
                        . '</a></h4>';
                    $item_output .= '<time class="mega-card__date" datetime="' . esc_attr(get_the_date('c')) . '">'
                        . esc_html(get_the_date())
                        . '</time>';
                    $item_output .= '</div>';

                    $item_output .= '</article>';
                endwhile;
                wp_reset_postdata();

                $item_output .= '</div>'; // .mega-panel__grid
                $item_output .= '</div>'; // .mega-panel__inner
                $item_output .= '</div>'; // .mega-panel
            }
        }

        $item_output .= $after;

        $output .= apply_filters('walker_nav_menu_start_el', $item_output, $item, $depth, $args);
    }

    public function end_el(&$output, $item, $depth = 0, $args = null)
    {
        $output .= '</li>';
    }
}
