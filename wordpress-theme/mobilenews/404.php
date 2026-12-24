<?php
/**
 * 404 Not Found template.
 *
 * @package MobileNews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<main id="main-content" class="max-w-[1440px] mx-auto px-4 lg:px-10 py-16">
	<div class="max-w-xl mx-auto text-center space-y-5">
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
</main>
<?php
get_footer();
