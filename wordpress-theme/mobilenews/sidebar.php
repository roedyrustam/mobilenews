<?php
/**
 * Sidebar template for Mobile News theme.
 *
 * @package MobileNews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<aside id="secondary" class="lg:col-span-4 xl:col-span-3 space-y-8" aria-label="<?php esc_attr_e( 'Sidebar', 'mobilenews' ); ?>">
	<?php
	if ( function_exists( 'mobilenews_render_ad_slot' ) ) {
		mobilenews_render_ad_slot( 'sidebar' );
	}
	?>
	<?php if ( is_active_sidebar( 'sidebar-1' ) ) : ?>
		<?php dynamic_sidebar( 'sidebar-1' ); ?>
	<?php else : ?>
		<section class="p-5 rounded-xl bg-white dark:bg-zinc-900 border border-stone-200 dark:border-zinc-800">
			<h3 class="font-heading text-base font-bold text-stone-950 dark:text-white pb-2.5 mb-4 border-b border-stone-900 dark:border-zinc-200">
				<?php esc_html_e( 'Berita Populer', 'mobilenews' ); ?>
			</h3>
			<?php
			$mn_pop = new WP_Query(
				array(
					'post_type'      => 'post',
					'posts_per_page' => 5,
					'orderby'        => 'comment_count',
					'order'          => 'DESC',
					'no_found_rows'  => true,
				)
			);
			$mn_i = 0;
			if ( $mn_pop->have_posts() ) :
				echo '<div class="divide-y divide-stone-100 dark:divide-zinc-800">';
				while ( $mn_pop->have_posts() ) :
					$mn_pop->the_post();
					$mn_i++;
					?>
					<article class="flex items-start gap-3 py-3 first:pt-0 last:pb-0 group">
						<span class="font-heading text-lg font-bold text-stone-300 dark:text-zinc-700 tabular-nums leading-none mt-0.5 shrink-0"><?php echo esc_html( sprintf( '%02d', $mn_i ) ); ?></span>
						<div class="min-w-0">
							<h4 class="font-heading text-sm font-bold leading-snug text-stone-900 dark:text-zinc-100 group-hover:text-primary transition-colors">
								<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
							</h4>
							<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>" class="text-[11px] text-stone-400 tabular-nums mt-1 block"><?php echo esc_html( get_the_date() ); ?></time>
						</div>
					</article>
					<?php
				endwhile;
				echo '</div>';
			endif;
			wp_reset_postdata();
			?>
		</section>

		<section class="p-5 rounded-xl bg-white dark:bg-zinc-900 border border-stone-200 dark:border-zinc-800">
			<h3 class="font-heading text-base font-bold text-stone-950 dark:text-white pb-2.5 mb-4 border-b border-stone-900 dark:border-zinc-200">
				<?php esc_html_e( 'Kanal Berita', 'mobilenews' ); ?>
			</h3>
			<ul class="divide-y divide-stone-100 dark:divide-zinc-800 text-sm">
				<?php
				$mn_side_cats = get_categories(
					array(
						'orderby'    => 'count',
						'order'      => 'DESC',
						'number'     => 8,
						'hide_empty' => false,
					)
				);
				foreach ( $mn_side_cats as $cat ) :
					?>
					<li class="py-2 first:pt-0 last:pb-0">
						<a href="<?php echo esc_url( get_category_link( $cat->term_id ) ); ?>" class="flex items-center justify-between text-stone-700 dark:text-zinc-300 hover:text-primary transition-colors">
							<span><?php echo esc_html( $cat->name ); ?></span>
							<span class="text-xs text-stone-400 tabular-nums"><?php echo esc_html( (string) $cat->count ); ?></span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif; ?>
</aside>
