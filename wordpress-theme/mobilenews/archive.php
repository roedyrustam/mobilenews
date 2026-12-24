<?php
/**
 * Archive template (category, tag, author, date).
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
	<div class="grid grid-cols-1 lg:grid-cols-12 gap-10">
		<div class="lg:col-span-8 xl:col-span-9">
			<header class="pb-4 mb-8 border-b border-stone-900 dark:border-zinc-200">
				<h1 class="font-heading text-3xl font-bold text-stone-950 dark:text-white"><?php the_archive_title(); ?></h1>
				<?php the_archive_description( '<div class="text-sm text-stone-600 dark:text-zinc-400 mt-2">', '</div>' ); ?>
			</header>

			<?php if ( have_posts() ) : ?>
				<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-6 gap-y-8">
					<?php
					while ( have_posts() ) :
						the_post();
						get_template_part( 'template-parts/content', 'card' );
					endwhile;
					?>
				</div>
				<?php the_posts_pagination(); ?>
			<?php else : ?>
				<?php get_template_part( 'template-parts/content', 'none' ); ?>
			<?php endif; ?>
		</div>

		<?php get_sidebar(); ?>
	</div>
</main>
<?php
get_footer();
