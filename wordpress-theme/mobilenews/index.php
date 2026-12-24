<?php
/**
 * Main fallback template required by WordPress.
 *
 * @package MobileNews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<main id="main-content" class="max-w-[1440px] mx-auto px-4 lg:px-10 py-8 lg:py-10">
	<div class="grid grid-cols-1 lg:grid-cols-12 gap-10">
		<div class="lg:col-span-8 xl:col-span-9">
			<div class="flex items-end justify-between pb-3 mb-7 border-b border-stone-900 dark:border-zinc-200">
				<h1 class="font-heading text-2xl sm:text-3xl font-bold text-stone-950 dark:text-white">
					<?php echo is_home() && ! is_front_page() ? esc_html( single_post_title( '', false ) ) : esc_html__( 'Berita Terbaru', 'mobilenews' ); ?>
				</h1>
			</div>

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
