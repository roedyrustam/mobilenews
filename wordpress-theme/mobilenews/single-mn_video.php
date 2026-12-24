<?php
/**
 * Single Video Berita template (mn_video) with breadcrumbs, share, and related videos.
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
			<?php
			while ( have_posts() ) :
				the_post();
				$mn_video_url = (string) get_post_meta( get_the_ID(), '_mn_video_url', true );
				$mn_duration  = (string) get_post_meta( get_the_ID(), '_mn_video_duration', true );
				$mn_embed     = mobilenews_video_embed_html( $mn_video_url );
				$mn_share_url = get_permalink();
				?>
				<article <?php post_class( 'space-y-6' ); ?>>
					<header class="space-y-3">
						<div class="flex flex-wrap items-center gap-2 text-xs text-stone-500 dark:text-zinc-400">
							<span class="font-bold uppercase tracking-widest text-primary"><?php esc_html_e( 'Video Berita', 'mobilenews' ); ?></span>
							<?php if ( $mn_duration ) : ?>
								<span aria-hidden="true">&middot;</span>
								<span class="tabular-nums"><?php echo esc_html( $mn_duration ); ?></span>
							<?php endif; ?>
							<span aria-hidden="true">&middot;</span>
							<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>" class="tabular-nums"><?php echo esc_html( get_the_date() ); ?></time>
						</div>
						<h1 class="font-heading text-3xl sm:text-4xl font-bold text-stone-950 dark:text-white leading-tight"><?php the_title(); ?></h1>
					</header>

					<div class="aspect-[16/9] w-full rounded-xl overflow-hidden bg-stone-900 border border-stone-200 dark:border-zinc-800">
						<?php if ( $mn_embed ) : ?>
							<?php echo $mn_embed; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built with esc_url() in mobilenews_video_embed_html(). ?>
						<?php else : ?>
							<img src="<?php echo esc_url( mobilenews_post_thumb_url( get_the_ID(), 'large' ) ); ?>" alt="<?php echo esc_attr( get_the_title() ); ?>" class="w-full h-full object-cover">
						<?php endif; ?>
					</div>

					<div class="flex flex-wrap items-center justify-between gap-3 py-3 border-y border-stone-200 dark:border-zinc-800 text-xs">
						<span class="text-stone-600 dark:text-zinc-400"><?php esc_html_e( 'Oleh:', 'mobilenews' ); ?> <strong class="text-stone-900 dark:text-white"><?php the_author(); ?></strong></span>
						<button type="button" data-copy-link="<?php echo esc_url( $mn_share_url ); ?>" class="inline-flex items-center gap-1.5 border border-stone-300 dark:border-zinc-700 text-stone-700 dark:text-zinc-200 px-3 py-1.5 rounded-md font-semibold hover:border-primary hover:text-primary transition-colors">
							<span class="material-symbols-outlined text-[16px]" aria-hidden="true">link</span>
							<span data-copy-label><?php esc_html_e( 'Salin Tautan', 'mobilenews' ); ?></span>
						</button>
					</div>

					<div class="mn-entry-content mn-size-md text-stone-800 dark:text-zinc-200">
						<?php the_content(); ?>
					</div>
				</article>

				<?php
				$mn_rel_vid = new WP_Query(
					array(
						'post_type'      => 'mn_video',
						'posts_per_page' => 3,
						'post__not_in'   => array( get_the_ID() ),
						'no_found_rows'  => true,
					)
				);
				if ( $mn_rel_vid->have_posts() ) :
					?>
					<section class="mt-12 pt-8 border-t border-stone-200 dark:border-zinc-800">
						<h2 class="font-heading text-xl font-bold text-stone-950 dark:text-white mb-6"><?php esc_html_e( 'Video Lainnya', 'mobilenews' ); ?></h2>
						<div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
							<?php
							while ( $mn_rel_vid->have_posts() ) :
								$mn_rel_vid->the_post();
								$rv_dur = (string) get_post_meta( get_the_ID(), '_mn_video_duration', true );
								?>
								<article class="group">
									<a href="<?php the_permalink(); ?>" class="aspect-[16/9] rounded-lg overflow-hidden mb-2.5 relative bg-stone-900 block">
										<img src="<?php echo esc_url( mobilenews_post_thumb_url( get_the_ID(), 'mobilenews-card' ) ); ?>" alt="<?php echo esc_attr( get_the_title() ); ?>" class="w-full h-full object-cover opacity-90 group-hover:scale-105 transition-transform duration-500" loading="lazy">
										<span class="absolute inset-0 flex items-center justify-center bg-black/25">
											<span class="material-symbols-outlined text-white text-3xl" aria-hidden="true">play_circle</span>
										</span>
										<?php if ( $rv_dur ) : ?>
											<span class="absolute bottom-2 right-2 bg-black/80 text-white text-[10px] font-semibold px-2 py-0.5 rounded tabular-nums"><?php echo esc_html( $rv_dur ); ?></span>
										<?php endif; ?>
									</a>
									<h3 class="font-heading text-sm font-bold leading-snug text-stone-950 dark:text-white group-hover:text-primary transition-colors">
										<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
									</h3>
								</article>
							<?php endwhile; ?>
						</div>
					</section>
					<?php
				endif;
				wp_reset_postdata();
			endwhile;
			?>
		</div>

		<?php get_sidebar(); ?>
	</div>
</main>
<?php
get_footer();
