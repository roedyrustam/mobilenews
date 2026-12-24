<?php
/**
 * Single article template with text-size controls and focused reading mode.
 *
 * @package MobileNews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$mn_show_views = (bool) mobilenews_get_option( 'show_views', true );
$mn_show_bio   = (bool) mobilenews_get_option( 'show_author_bio', true );
$mn_drop_cap   = (bool) mobilenews_get_option( 'show_drop_cap', true );
?>
<main id="main-content" class="max-w-[1440px] mx-auto px-4 lg:px-10 py-8 lg:py-10">
	<?php
	while ( have_posts() ) :
		the_post();
		$mn_cat       = mobilenews_primary_category();
		$mn_share_url = get_permalink();
		$mn_title     = get_the_title();
		?>
		<?php mobilenews_breadcrumbs(); ?>

		<div class="mn-article-layout grid grid-cols-1 lg:grid-cols-12 gap-12">
			<article <?php post_class( 'mn-article-col lg:col-span-8 xl:col-span-9' ); ?>>
				<?php if ( $mn_cat ) : ?>
					<div class="flex flex-wrap items-center gap-2 text-xs mb-3">
						<a href="<?php echo esc_url( get_category_link( $mn_cat->term_id ) ); ?>" class="font-bold uppercase tracking-widest text-primary hover:underline"><?php echo esc_html( $mn_cat->name ); ?></a>
					</div>
				<?php endif; ?>

				<h1 class="font-heading text-3xl sm:text-4xl lg:text-[2.75rem] font-bold text-stone-950 dark:text-white leading-[1.15] tracking-tight mb-4 max-w-4xl">
					<?php the_title(); ?>
				</h1>

				<?php if ( has_excerpt() ) : ?>
					<p class="text-lg sm:text-xl text-stone-600 dark:text-zinc-300 leading-relaxed mb-7 max-w-3xl">
						<?php echo esc_html( wp_strip_all_tags( get_the_excerpt() ) ); ?>
					</p>
				<?php endif; ?>

				<div class="flex flex-wrap items-center justify-between gap-4 border-y border-stone-200 dark:border-zinc-800 py-5 mb-8">
					<div class="flex items-center gap-3.5">
						<?php echo get_avatar( get_the_author_meta( 'ID' ), 44, '', '', array( 'class' => 'size-11 rounded-full object-cover shrink-0' ) ); ?>
						<div>
							<p class="font-semibold text-sm text-stone-950 dark:text-white">
								<a href="<?php echo esc_url( get_author_posts_url( get_the_author_meta( 'ID' ) ) ); ?>" class="hover:text-primary"><?php the_author(); ?></a>
							</p>
							<div class="text-xs text-stone-500 dark:text-zinc-400 flex flex-wrap items-center gap-x-2 gap-y-1">
								<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>" class="tabular-nums"><?php echo esc_html( get_the_date() ); ?></time>
								<span aria-hidden="true">&middot;</span>
								<span><?php echo esc_html( mobilenews_reading_time() ); ?></span>
								<?php if ( $mn_show_views ) : ?>
									<span aria-hidden="true">&middot;</span>
									<span class="inline-flex items-center gap-1 tabular-nums">
										<span class="material-symbols-outlined text-[14px]" aria-hidden="true">visibility</span>
										<?php echo esc_html( number_format_i18n( mobilenews_get_views() ) ); ?> <?php esc_html_e( 'dibaca', 'mobilenews' ); ?>
									</span>
								<?php endif; ?>
							</div>
						</div>
					</div>
					<div class="flex flex-wrap items-center gap-2">
						<button type="button" data-copy-link="<?php echo esc_url( $mn_share_url ); ?>" class="inline-flex items-center gap-1.5 border border-stone-300 dark:border-zinc-700 text-stone-700 dark:text-zinc-200 px-3 py-1.5 rounded-md text-xs font-semibold hover:border-primary hover:text-primary transition-colors">
							<span class="material-symbols-outlined text-[16px]" aria-hidden="true">link</span>
							<span data-copy-label><?php esc_html_e( 'Salin Tautan', 'mobilenews' ); ?></span>
						</button>
						<button type="button" id="mn-save-article-btn" data-post-id="<?php echo esc_attr( (string) get_the_ID() ); ?>" aria-pressed="false" class="inline-flex items-center gap-1.5 border border-stone-300 dark:border-zinc-700 text-stone-700 dark:text-zinc-200 px-3 py-1.5 rounded-md text-xs font-semibold hover:border-primary hover:text-primary transition-colors">
							<span class="material-symbols-outlined text-[16px]" aria-hidden="true" id="mn-save-article-icon">bookmark_add</span>
							<span id="mn-save-article-label"><?php esc_html_e( 'Simpan', 'mobilenews' ); ?></span>
						</button>
					</div>
				</div>

				<?php if ( has_post_thumbnail() ) : ?>
					<figure class="mb-10">
						<div class="aspect-[16/9] w-full bg-stone-100 dark:bg-zinc-800 rounded-xl overflow-hidden mb-3">
							<?php the_post_thumbnail( 'large', array( 'class' => 'w-full h-full object-cover', 'loading' => 'eager' ) ); ?>
						</div>
						<?php $mn_caption = get_the_post_thumbnail_caption(); ?>
						<?php if ( $mn_caption ) : ?>
							<figcaption class="text-xs text-stone-500 dark:text-zinc-400 leading-relaxed border-b border-stone-100 dark:border-zinc-800/80 pb-3"><?php echo esc_html( $mn_caption ); ?></figcaption>
						<?php endif; ?>
					</figure>
				<?php endif; ?>

				<!-- Reader Controls -->
				<div class="mn-focus-hide mn-reader-toolbar max-w-prose mx-auto mb-6 flex flex-wrap items-center justify-between gap-3 py-2.5 border-b border-stone-200 dark:border-zinc-800 text-xs">
					<div class="inline-flex items-center gap-1" role="group" aria-label="<?php esc_attr_e( 'Ukuran teks artikel', 'mobilenews' ); ?>">
						<span class="text-stone-500 dark:text-zinc-400 mr-1.5"><?php esc_html_e( 'Ukuran Teks', 'mobilenews' ); ?></span>
						<button type="button" data-font-size="sm" class="px-2.5 py-1 rounded border border-stone-300 dark:border-zinc-700 font-semibold text-stone-700 dark:text-zinc-200 hover:border-primary transition-colors">A&minus;</button>
						<button type="button" data-font-size="md" class="px-2.5 py-1 rounded border border-stone-300 dark:border-zinc-700 font-semibold text-stone-700 dark:text-zinc-200 hover:border-primary transition-colors">A</button>
						<button type="button" data-font-size="lg" class="px-2.5 py-1 rounded border border-stone-300 dark:border-zinc-700 font-semibold text-stone-700 dark:text-zinc-200 hover:border-primary transition-colors">A+</button>
					</div>
					<div class="flex flex-wrap items-center gap-1.5">
						<button type="button" id="mn-tts-toggle" aria-pressed="false" class="inline-flex items-center gap-1.5 px-3 py-1 rounded border border-stone-300 dark:border-zinc-700 font-semibold text-stone-700 dark:text-zinc-200 hover:border-primary hover:text-primary transition-colors">
							<span class="material-symbols-outlined text-[15px]" aria-hidden="true" id="mn-tts-icon">volume_up</span>
							<span id="mn-tts-label"><?php esc_html_e( 'Dengarkan', 'mobilenews' ); ?></span>
						</button>
						<button type="button" id="mn-print-btn" class="inline-flex items-center gap-1.5 px-3 py-1 rounded border border-stone-300 dark:border-zinc-700 font-semibold text-stone-700 dark:text-zinc-200 hover:border-primary hover:text-primary transition-colors">
							<span class="material-symbols-outlined text-[15px]" aria-hidden="true">print</span>
							<span><?php esc_html_e( 'Cetak', 'mobilenews' ); ?></span>
						</button>
						<button type="button" id="mn-focus-toggle" aria-pressed="false" class="inline-flex items-center gap-1.5 px-3 py-1 rounded border border-stone-300 dark:border-zinc-700 font-semibold text-stone-700 dark:text-zinc-200 hover:border-primary hover:text-primary transition-colors">
							<span class="material-symbols-outlined text-[15px]" aria-hidden="true">menu_book</span>
							<span><?php esc_html_e( 'Mode Fokus', 'mobilenews' ); ?></span>
						</button>
					</div>
				</div>

				<button type="button" id="mn-exit-focus" hidden class="fixed top-5 right-5 z-[95] hidden items-center gap-1.5 px-4 py-2 rounded-md bg-stone-900 dark:bg-zinc-100 text-white dark:text-stone-900 text-xs font-semibold shadow-xl hover:opacity-90">
					<span class="material-symbols-outlined text-base" aria-hidden="true">close_fullscreen</span>
					<span><?php esc_html_e( 'Keluar Mode Fokus', 'mobilenews' ); ?></span>
				</button>

				<div id="mn-article-body" class="mn-entry-content mn-size-md max-w-prose mx-auto text-stone-800 dark:text-zinc-200 <?php echo $mn_drop_cap ? 'mn-dropcap' : ''; ?>">
					<?php the_content(); ?>
					<?php wp_link_pages(); ?>
				</div>

				<?php
				if ( function_exists( 'mobilenews_render_ad_slot' ) ) {
					echo '<div class="max-w-prose mx-auto">';
					mobilenews_render_ad_slot( 'in_article' );
					echo '</div>';
				}
				?>

				<?php $mn_tags = get_the_tags(); ?>
				<?php if ( $mn_tags ) : ?>
					<div class="max-w-prose mx-auto flex flex-wrap items-center gap-x-4 gap-y-2 mt-10 pt-6 border-t border-stone-200 dark:border-zinc-800 text-xs">
						<span class="font-semibold uppercase tracking-widest text-stone-400"><?php esc_html_e( 'Topik:', 'mobilenews' ); ?></span>
						<?php foreach ( $mn_tags as $tag ) : ?>
							<a class="text-stone-700 dark:text-zinc-300 hover:text-primary font-medium underline decoration-stone-300 dark:decoration-zinc-700 underline-offset-4" href="<?php echo esc_url( get_tag_link( $tag->term_id ) ); ?>">#<?php echo esc_html( $tag->name ); ?></a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

				<!-- Share Links -->
				<div class="mn-focus-hide max-w-prose mx-auto mt-8 flex flex-wrap items-center gap-2 text-xs">
					<span class="font-semibold uppercase tracking-widest text-stone-400 mr-2"><?php esc_html_e( 'Bagikan:', 'mobilenews' ); ?></span>
					<a target="_blank" rel="noopener noreferrer" href="<?php echo esc_url( 'https://api.whatsapp.com/send?text=' . rawurlencode( $mn_title . ' ' . $mn_share_url ) ); ?>" class="px-3 py-1.5 rounded-md border border-stone-300 dark:border-zinc-700 hover:border-primary hover:text-primary font-semibold">WhatsApp</a>
					<a target="_blank" rel="noopener noreferrer" href="<?php echo esc_url( 'https://twitter.com/intent/tweet?text=' . rawurlencode( $mn_title ) . '&url=' . rawurlencode( $mn_share_url ) ); ?>" class="px-3 py-1.5 rounded-md border border-stone-300 dark:border-zinc-700 hover:border-primary hover:text-primary font-semibold">X</a>
					<a target="_blank" rel="noopener noreferrer" href="<?php echo esc_url( 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $mn_share_url ) ); ?>" class="px-3 py-1.5 rounded-md border border-stone-300 dark:border-zinc-700 hover:border-primary hover:text-primary font-semibold">Facebook</a>
				</div>

				<?php if ( $mn_show_bio ) : ?>
					<div class="mn-focus-hide max-w-prose mx-auto mt-10 p-6 bg-white dark:bg-zinc-900 border border-stone-200 dark:border-zinc-800 rounded-xl flex flex-col sm:flex-row gap-5 items-center sm:items-start text-center sm:text-left">
						<?php echo get_avatar( get_the_author_meta( 'ID' ), 64, '', '', array( 'class' => 'size-16 shrink-0 rounded-full object-cover' ) ); ?>
						<div class="flex-1">
							<h4 class="font-heading text-lg font-bold mb-1.5 text-stone-950 dark:text-white"><a href="<?php echo esc_url( get_author_posts_url( get_the_author_meta( 'ID' ) ) ); ?>" class="hover:text-primary"><?php the_author(); ?></a></h4>
							<p class="text-stone-600 dark:text-zinc-400 text-sm leading-relaxed"><?php echo esc_html( get_the_author_meta( 'description' ) ); ?></p>
						</div>
					</div>
				<?php endif; ?>

				<?php
				$mn_prev = get_previous_post();
				$mn_next = get_next_post();
				if ( $mn_prev || $mn_next ) :
					?>
					<nav class="mn-focus-hide max-w-prose mx-auto mt-10 pt-6 border-t border-stone-200 dark:border-zinc-800 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm" aria-label="<?php esc_attr_e( 'Navigasi artikel', 'mobilenews' ); ?>">
						<div>
							<?php if ( $mn_prev ) : ?>
								<span class="block text-[11px] uppercase tracking-wider text-stone-400 mb-1">&larr; <?php esc_html_e( 'Sebelumnya', 'mobilenews' ); ?></span>
								<a href="<?php echo esc_url( get_permalink( $mn_prev->ID ) ); ?>" class="font-heading font-bold text-stone-900 dark:text-zinc-100 hover:text-primary transition-colors line-clamp-2"><?php echo esc_html( get_the_title( $mn_prev->ID ) ); ?></a>
							<?php endif; ?>
						</div>
						<div class="sm:text-right">
							<?php if ( $mn_next ) : ?>
								<span class="block text-[11px] uppercase tracking-wider text-stone-400 mb-1"><?php esc_html_e( 'Selanjutnya', 'mobilenews' ); ?> &rarr;</span>
								<a href="<?php echo esc_url( get_permalink( $mn_next->ID ) ); ?>" class="font-heading font-bold text-stone-900 dark:text-zinc-100 hover:text-primary transition-colors line-clamp-2"><?php echo esc_html( get_the_title( $mn_next->ID ) ); ?></a>
							<?php endif; ?>
						</div>
					</nav>
				<?php endif; ?>

				<?php
				if ( comments_open() || get_comments_number() ) {
					comments_template();
				}
				?>
			</article>

			<?php get_sidebar(); ?>
		</div>

		<?php
		// Related posts.
		$mn_rel_args = array(
			'post_type'      => 'post',
			'posts_per_page' => 4,
			'post__not_in'   => array( get_the_ID() ),
			'no_found_rows'  => true,
		);
		if ( $mn_cat ) {
			$mn_rel_args['cat'] = $mn_cat->term_id;
		}
		$mn_rel = new WP_Query( $mn_rel_args );
		if ( $mn_rel->have_posts() ) :
			?>
			<section class="mt-16 border-t border-stone-200 dark:border-zinc-800 pt-10 pb-8" aria-label="<?php esc_attr_e( 'Berita Terkait', 'mobilenews' ); ?>">
				<h3 class="font-heading text-xl font-bold text-stone-950 dark:text-white pb-3 mb-7 border-b border-stone-900 dark:border-zinc-200"><?php esc_html_e( 'Berita Terkait', 'mobilenews' ); ?></h3>
				<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
					<?php
					while ( $mn_rel->have_posts() ) :
						$mn_rel->the_post();
						get_template_part( 'template-parts/content', 'card' );
					endwhile;
					?>
				</div>
			</section>
			<?php
		endif;
		wp_reset_postdata();
	endwhile;
	?>
</main>
<?php
get_footer();
