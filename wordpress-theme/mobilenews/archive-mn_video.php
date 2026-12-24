<?php
/**
 * Video Archive template (mn_video).
 *
 * @package MobileNews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<main id="main-content" class="max-w-[1440px] mx-auto px-4 lg:px-10 py-8 lg:py-10">
	<header class="pb-4 mb-8 border-b border-stone-900 dark:border-zinc-200">
		<h1 class="font-heading text-3xl font-bold text-stone-950 dark:text-white"><?php esc_html_e( 'Video Berita', 'mobilenews' ); ?></h1>
	</header>

	<?php if ( have_posts() ) : ?>
		<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
			<?php
			while ( have_posts() ) :
				the_post();
				$mn_dur = (string) get_post_meta( get_the_ID(), '_mn_video_duration', true );
				?>
				<article class="group flex flex-col">
					<a href="<?php the_permalink(); ?>" class="aspect-[16/9] rounded-lg overflow-hidden mb-3 relative bg-stone-900 block">
						<img src="<?php echo esc_url( mobilenews_post_thumb_url( get_the_ID(), 'mobilenews-card' ) ); ?>" alt="<?php echo esc_attr( get_the_title() ); ?>" class="w-full h-full object-cover opacity-90 group-hover:scale-105 transition-transform duration-500" loading="lazy">
						<span class="absolute inset-0 flex items-center justify-center bg-black/25">
							<span class="material-symbols-outlined text-white text-4xl" aria-hidden="true">play_circle</span>
						</span>
						<?php if ( $mn_dur ) : ?>
							<span class="absolute bottom-2 right-2 bg-black/80 text-white text-[10px] font-semibold px-2 py-0.5 rounded tabular-nums"><?php echo esc_html( $mn_dur ); ?></span>
						<?php endif; ?>
					</a>
					<h2 class="font-heading font-bold text-sm leading-snug text-stone-950 dark:text-white group-hover:text-primary transition-colors">
						<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
					</h2>
				</article>
			<?php endwhile; ?>
		</div>
		<?php the_posts_pagination(); ?>
	<?php else : ?>
		<?php get_template_part( 'template-parts/content', 'none' ); ?>
	<?php endif; ?>
</main>
<?php
get_footer();
