<?php
/**
 * Editorial front page template for Mobile News theme.
 *
 * @package MobileNews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$mn_show_hero  = (bool) mobilenews_get_option( 'show_hero', true );
$mn_show_picks = (bool) mobilenews_get_option( 'show_editors_picks', true );
$mn_exclude    = array();
?>
<main id="main-content" class="site-main">
	<h1 class="sr-only"><?php bloginfo( 'name' ); ?> &mdash; <?php bloginfo( 'description' ); ?></h1>

	<div class="max-w-[1440px] mx-auto px-4 lg:px-10 py-8 lg:py-10">
		<?php
		// Hero Grid Section.
		if ( $mn_show_hero ) :
			$mn_hero_q = new WP_Query(
				array(
					'post_type'           => 'post',
					'posts_per_page'      => 5,
					'ignore_sticky_posts' => false,
					'no_found_rows'       => true,
				)
			);
			if ( $mn_hero_q->have_posts() ) :
				$mn_hero_posts = $mn_hero_q->posts;
				foreach ( $mn_hero_posts as $hp ) {
					$mn_exclude[] = (int) $hp->ID;
				}
				$mn_main = $mn_hero_posts[0];
				$mn_side = array_slice( $mn_hero_posts, 1, 4 );
				$mn_mcat = mobilenews_primary_category( $mn_main->ID );
				?>
				<section class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-6 mb-14 pb-12 border-b border-stone-200 dark:border-zinc-800">
					<article class="lg:col-span-7 hero-grid-main group relative min-h-[420px] lg:min-h-[540px] rounded-xl overflow-hidden bg-stone-900">
						<a href="<?php echo esc_url( get_permalink( $mn_main->ID ) ); ?>" class="absolute inset-0 z-0 overflow-hidden block" tabindex="-1" aria-hidden="true">
							<img src="<?php echo esc_url( mobilenews_post_thumb_url( $mn_main->ID, 'large' ) ); ?>" alt="<?php echo esc_attr( get_the_title( $mn_main->ID ) ); ?>" class="w-full h-full object-cover group-hover:scale-[1.03] transition-transform duration-700" loading="eager">
							<div class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/45 to-black/10"></div>
						</a>
						<div class="absolute inset-x-0 bottom-0 p-6 lg:p-9 z-10 flex flex-col justify-end">
							<div class="flex items-center gap-2 text-xs text-stone-200 mb-3">
								<?php if ( $mn_mcat ) : ?>
									<a href="<?php echo esc_url( get_category_link( $mn_mcat->term_id ) ); ?>" class="font-bold uppercase tracking-widest text-amber-300 hover:underline"><?php echo esc_html( $mn_mcat->name ); ?></a>
									<span class="text-white/40" aria-hidden="true">&middot;</span>
								<?php endif; ?>
								<time datetime="<?php echo esc_attr( get_the_date( 'c', $mn_main->ID ) ); ?>" class="tabular-nums"><?php echo esc_html( get_the_date( '', $mn_main->ID ) ); ?></time>
								<span class="text-white/40 hidden sm:inline" aria-hidden="true">&middot;</span>
								<span class="hidden sm:inline"><?php echo esc_html( mobilenews_reading_time( $mn_main->ID ) ); ?></span>
							</div>
							<h2 class="font-heading text-white text-2xl sm:text-3xl lg:text-4xl font-bold leading-[1.12] tracking-tight mb-3">
								<a href="<?php echo esc_url( get_permalink( $mn_main->ID ) ); ?>" class="hover:text-amber-200 transition-colors"><?php echo esc_html( get_the_title( $mn_main->ID ) ); ?></a>
							</h2>
							<p class="text-stone-200/90 line-clamp-2 max-w-2xl text-sm lg:text-base leading-relaxed"><?php echo esc_html( wp_trim_words( wp_strip_all_tags( get_the_excerpt( $mn_main->ID ) ), 24, '...' ) ); ?></p>
						</div>
					</article>

					<div class="lg:col-span-5 grid grid-cols-1 sm:grid-cols-2 gap-4 lg:gap-5">
						<?php
						foreach ( $mn_side as $sp ) :
							$sp_cat = mobilenews_primary_category( $sp->ID );
							?>
							<article class="relative h-[220px] lg:h-[260px] rounded-xl overflow-hidden group bg-stone-900">
								<a href="<?php echo esc_url( get_permalink( $sp->ID ) ); ?>" class="absolute inset-0 z-0 overflow-hidden block" tabindex="-1" aria-hidden="true">
									<img src="<?php echo esc_url( mobilenews_post_thumb_url( $sp->ID, 'mobilenews-card' ) ); ?>" alt="<?php echo esc_attr( get_the_title( $sp->ID ) ); ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700" loading="eager">
									<div class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/35 to-transparent"></div>
								</a>
								<div class="absolute inset-0 p-4 flex flex-col justify-end z-10">
									<div class="flex items-center gap-1.5 text-[11px] text-stone-200 mb-1.5">
										<?php if ( $sp_cat ) : ?>
											<span class="font-bold uppercase tracking-wider text-amber-300"><?php echo esc_html( $sp_cat->name ); ?></span>
											<span class="text-white/40" aria-hidden="true">&middot;</span>
										<?php endif; ?>
										<time datetime="<?php echo esc_attr( get_the_date( 'c', $sp->ID ) ); ?>" class="tabular-nums"><?php echo esc_html( get_the_date( '', $sp->ID ) ); ?></time>
									</div>
									<h3 class="font-heading text-white text-[15px] xl:text-base font-bold leading-snug line-clamp-2">
										<a href="<?php echo esc_url( get_permalink( $sp->ID ) ); ?>" class="hover:text-amber-200 transition-colors"><?php echo esc_html( get_the_title( $sp->ID ) ); ?></a>
									</h3>
								</div>
							</article>
						<?php endforeach; ?>
					</div>
				</section>
				<?php
			endif;
			wp_reset_postdata();
		endif;

		// Editor's Picks Section.
		if ( $mn_show_picks ) :
			$mn_picks_q = new WP_Query(
				array(
					'post_type'      => 'post',
					'posts_per_page' => 4,
					'post__not_in'   => $mn_exclude,
					'no_found_rows'  => true,
				)
			);
			if ( $mn_picks_q->have_posts() ) :
				?>
				<section class="mb-14 pb-12 border-b border-stone-200 dark:border-zinc-800">
					<div class="flex items-end justify-between pb-3 mb-7 border-b border-stone-900 dark:border-zinc-200">
						<h2 class="font-heading text-2xl font-bold text-stone-950 dark:text-white tracking-tight"><?php esc_html_e( 'Pilihan Redaksi', 'mobilenews' ); ?></h2>
					</div>
					<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-x-6 gap-y-8">
						<?php
						while ( $mn_picks_q->have_posts() ) :
							$mn_picks_q->the_post();
							$mn_exclude[] = (int) get_the_ID();
							get_template_part( 'template-parts/content', 'card' );
						endwhile;
						?>
					</div>
				</section>
				<?php
			endif;
			wp_reset_postdata();
		endif;

		// Video Berita Section (if any mn_video exists).
		if ( post_type_exists( 'mn_video' ) ) :
			$mn_vid_q = new WP_Query(
				array(
					'post_type'      => 'mn_video',
					'posts_per_page' => 4,
					'no_found_rows'  => true,
				)
			);
			if ( $mn_vid_q->have_posts() ) :
				?>
				<section class="mb-14 pb-12 border-b border-stone-200 dark:border-zinc-800">
					<div class="flex items-end justify-between pb-3 mb-7 border-b border-stone-900 dark:border-zinc-200 gap-4">
						<h2 class="font-heading text-2xl font-bold text-stone-950 dark:text-white tracking-tight flex items-center gap-2.5">
							<span class="material-symbols-outlined text-primary text-2xl" aria-hidden="true">play_circle</span>
							<?php esc_html_e( 'Video Berita', 'mobilenews' ); ?>
						</h2>
						<a href="<?php echo esc_url( get_post_type_archive_link( 'mn_video' ) ); ?>" class="text-xs font-semibold uppercase tracking-wider text-stone-600 dark:text-zinc-400 hover:text-primary"><?php esc_html_e( 'Lihat Semua', 'mobilenews' ); ?> &rarr;</a>
					</div>
					<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
						<?php
						while ( $mn_vid_q->have_posts() ) :
							$mn_vid_q->the_post();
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
								<h3 class="font-heading font-bold text-sm leading-snug text-stone-950 dark:text-white group-hover:text-primary transition-colors">
									<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
								</h3>
							</article>
						<?php endwhile; ?>
					</div>
				</section>
				<?php
			endif;
			wp_reset_postdata();
		endif;
		?>

		<!-- Latest News Stream + Sidebar -->
		<div class="grid grid-cols-1 lg:grid-cols-12 gap-10">
			<div class="lg:col-span-8 xl:col-span-9">
				<div class="flex items-end justify-between pb-3 mb-7 border-b border-stone-900 dark:border-zinc-200">
					<h2 class="font-heading text-2xl font-bold tracking-tight text-stone-950 dark:text-white"><?php esc_html_e( 'Berita Terbaru', 'mobilenews' ); ?></h2>
				</div>

				<?php
				$mn_paged  = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
				$mn_stream = new WP_Query(
					array(
						'post_type'      => 'post',
						'posts_per_page' => 8,
						'paged'          => $mn_paged,
						'post__not_in'   => ( 1 === $mn_paged ) ? $mn_exclude : array(),
					)
				);
				if ( $mn_stream->have_posts() ) :
					echo '<div class="grid grid-cols-1 gap-6">';
					while ( $mn_stream->have_posts() ) :
						$mn_stream->the_post();
						get_template_part( 'template-parts/content', 'stream' );
					endwhile;
					echo '</div>';
					$mn_links = paginate_links(
						array(
							'total'   => $mn_stream->max_num_pages,
							'current' => $mn_paged,
						)
					);
					if ( is_string( $mn_links ) && '' !== $mn_links ) {
						echo '<nav class="navigation pagination mt-10" aria-label="' . esc_attr__( 'Halaman berita', 'mobilenews' ) . '"><div class="nav-links">';
						echo wp_kses_post( $mn_links );
						echo '</div></nav>';
					}
				elseif ( empty( $mn_exclude ) ) :
					get_template_part( 'template-parts/content', 'none' );
				else :
					$mn_all = new WP_Query(
						array(
							'post_type'      => 'post',
							'posts_per_page' => 6,
							'no_found_rows'  => true,
						)
					);
					echo '<div class="grid grid-cols-1 gap-6">';
					while ( $mn_all->have_posts() ) :
						$mn_all->the_post();
						get_template_part( 'template-parts/content', 'stream' );
					endwhile;
					echo '</div>';
					wp_reset_postdata();
				endif;
				wp_reset_postdata();
				?>
			</div>

			<?php get_sidebar(); ?>
		</div>
	</div>
</main>
<?php
get_footer();
