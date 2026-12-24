<?php
/**
 * Static page template.
 *
 * @package MobileNews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<main id="main-content" class="max-w-[1440px] mx-auto px-4 lg:px-10 py-8 lg:py-10">
	<?php mobilenews_breadcrumbs(); ?>
	<?php
	while ( have_posts() ) :
		the_post();
		?>
		<article <?php post_class( 'max-w-3xl mx-auto' ); ?>>
			<h1 class="font-heading text-3xl sm:text-4xl font-bold text-stone-950 dark:text-white pb-5 mb-8 border-b border-stone-200 dark:border-zinc-800">
				<?php the_title(); ?>
			</h1>
			<div class="mn-entry-content mn-size-md text-stone-800 dark:text-zinc-200">
				<?php the_content(); ?>
				<?php wp_link_pages(); ?>
			</div>
			<?php
			if ( comments_open() || get_comments_number() ) {
				comments_template();
			}
			?>
		</article>
	<?php endwhile; ?>
</main>
<?php
get_footer();
