<?php
/**
 * Empty state template part.
 *
 * @package MobileNews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="p-10 rounded-xl bg-white dark:bg-zinc-900 border border-stone-200 dark:border-zinc-800 text-center space-y-4">
	<span class="material-symbols-outlined text-4xl text-stone-400" aria-hidden="true">newspaper</span>
	<h2 class="font-heading text-2xl font-bold text-stone-950 dark:text-white"><?php esc_html_e( 'Belum Ada Konten', 'mobilenews' ); ?></h2>
	<p class="text-sm text-stone-600 dark:text-zinc-400 max-w-md mx-auto">
		<?php esc_html_e( 'Tidak ada berita yang sesuai saat ini. Coba gunakan kata kunci lain atau kembali ke beranda.', 'mobilenews' ); ?>
	</p>
	<div class="max-w-sm mx-auto pt-2">
		<?php get_search_form(); ?>
	</div>
</div>
