<?php
/**
 * 404 Not Found template with breadcrumbs, search, and latest stories.
 *
 * @package MobileNews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<main id="main-content" class="max-w-[1440px] mx-auto px-4 lg:px-10 py-10">
	<?php mobilenews_breadcrumbs(); ?>
	<div class="max-w-xl mx-auto text-center space-y-5 py-8">
		<p class="font-heading text-6xl font-bold text-primary tabular-nums">404</p>
		<h1 class="font-heading text-3xl font-bold text-stone-950 dark:text-white"><?php esc_html_e( 'Halaman Tidak Ditemukan', 'mobilenews' ); ?></h1>
		<p class="text-sm text-stone-600 dark:text-zinc-400 leading-relaxed">
			<?php esc_html_e( 'Maaf, halaman atau artikel yang Anda cari tidak tersedia atau telah dipindahkan.', 'mobilenews' ); ?>
		</p>
		<div class="max-w-md mx-auto pt-2">
			<?php get_search_form(); ?>
		</div>
		<div class="pt-4">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="inline-flex items-center gap-2 bg-stone-900 dark:bg-primary text-white text-xs font-semibold uppercase tracking-wider px-6 py-3 rounded-md hover:opacity-90">
				<?php esc_html_e( 'Kembali ke Beranda', 'mobilenews' ); ?>
			</a>
		</div>
	</div>

	<?php
	$mn_latest = new WP_Query(
		array(
			'post_type'      => 'post',
			'posts_per_page' => 4,
			'no_found_rows'  => true,
		)
	);
	if ( $mn_latest->have_posts() ) :
		?>
		<section class="mt-10 pt-10 border-t border-stone-200 dark:border-zinc-800">
			<h2 class="font-heading text-xl font-bold text-stone-950 dark:text-white mb-6"><?php esc_html_e( 'Berita Terbaru', 'mobilenews' ); ?></h2>
			<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
				<?php
				while ( $mn_latest->have_posts() ) :
					$mn_latest->the_post();
					get_template_part( 'template-parts/content', 'card' );
				endwhile;
				?>
			</div>
		</section>
		<?php
	endif;
	wp_reset_postdata();
	?>
</main>
<?php
get_footer();
