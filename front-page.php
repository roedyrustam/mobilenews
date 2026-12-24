<?php
/**
 * The template for displaying the front page.
 *
 * Uses static page content when "Your homepage displays" is set to a page with
 * content; otherwise renders the dynamic news layout with a screen-reader H1.
 *
 * @package MobileNews
 */

get_header();

$show_dynamic_layout = true;

if ('page' === get_option('show_on_front')) {
    $front_page_id = (int) get_option('page_on_front');
    $front_content = $front_page_id ? get_post_field('post_content', $front_page_id) : '';
    if ('' !== trim((string) $front_content)) {
        $show_dynamic_layout = false;
    }
}
?>

<main id="main-content" class="site-main">
    <?php if (!$show_dynamic_layout): ?>
        <?php while (have_posts()): the_post(); ?>
            <article id="post-<?php the_ID(); ?>" <?php post_class('page-builder-content'); ?>>
                <?php the_content(); ?>
            </article>
        <?php endwhile; ?>
    <?php else: ?>
        <h1 class="sr-only">
            <?php
            echo esc_html(
                get_bloginfo('description')
                    ? sprintf('%s — %s', get_bloginfo('name'), get_bloginfo('description'))
                    : sprintf('%s — Berita Terbaru', get_bloginfo('name'))
            );
            ?>
        </h1>
        <?php get_template_part('template-parts/home/content', 'dynamic'); ?>
    <?php endif; ?>
</main><!-- #main -->

<?php
get_footer();
