<?php
/**
 * Search results template.
 *
 * @package MobileNews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
global $wp_query;
?>
<main id="main-content" class="max-w-[1440px] mx-auto px-4 lg:px-10 py-8 lg:py-10">
	<?php mobilenews_breadcrumbs(); ?>
	<div class="grid grid-cols-1 lg:grid-cols-12 gap-10">
		<div class="lg:col-span-8 xl:col-span-9">
			<header class="pb-4 mb-8 border-b border-stone-900 dark:border-zinc-200 space-y-3">
				<h1 class="font-heading text-2xl sm:text-3xl font-bold text-stone-950 dark:text-white">
					<?php
					printf(
						/* translators: %s: search query */
						esc_html__( 'Hasil Pencarian: %s', 'mobilenews' ),
						esc_html( get_search_query() )
					);
					?>
				</h1>
				<p class="text-xs text-stone-500 dark:text-zinc-400 tabular-nums">
					<?php echo esc_html( sprintf( '%d berita ditemukan', (int) $wp_query->found_posts ) ); ?>
				</p>
			</header>

			<?php if ( have_posts() ) : ?>
				<div class="grid grid-cols-1 gap-6">
					<?php
					while ( have_posts() ) :
						the_post();
						get_template_part( 'template-parts/content', 'stream' );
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
