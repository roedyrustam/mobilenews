<?php
/**
 * Single Video Berita template (mn_video).
 *
 * @package MobileNews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<main id="main-content" class="max-w-[1440px] mx-auto px-4 lg:px-10 py-8 lg:py-10">
	<?php
	while ( have_posts() ) :
		the_post();
		$mn_video_url = (string) get_post_meta( get_the_ID(), '_mn_video_url', true );
		$mn_embed     = mobilenews_video_embed_html( $mn_video_url );
		?>
		<article <?php post_class( 'max-w-4xl mx-auto' ); ?>>
			<h1 class="font-heading text-3xl sm:text-4xl font-bold text-stone-950 dark:text-white mb-4"><?php the_title(); ?></h1>
			<p class="text-xs text-stone-500 dark:text-zinc-400 mb-6 tabular-nums"><?php echo esc_html( get_the_date() ); ?></p>

			<div class="aspect-[16/9] w-full rounded-xl overflow-hidden bg-stone-900 mb-8">
				<?php if ( $mn_embed ) : ?>
					<?php echo $mn_embed; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built with esc_url() in mobilenews_video_embed_html(). ?>
				<?php else : ?>
					<img src="<?php echo esc_url( mobilenews_post_thumb_url( get_the_ID(), 'large' ) ); ?>" alt="<?php echo esc_attr( get_the_title() ); ?>" class="w-full h-full object-cover">
				<?php endif; ?>
			</div>

			<div class="mn-entry-content mn-size-md text-stone-800 dark:text-zinc-200">
				<?php the_content(); ?>
			</div>
		</article>
	<?php endwhile; ?>
</main>
<?php
get_footer();
