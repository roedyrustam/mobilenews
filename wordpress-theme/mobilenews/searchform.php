<?php
/**
 * Search form template.
 *
 * @package MobileNews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<form role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" class="flex gap-2">
	<label class="sr-only" for="mn-search-field"><?php esc_html_e( 'Cari berita:', 'mobilenews' ); ?></label>
	<input id="mn-search-field" type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'Cari berita...', 'mobilenews' ); ?>" class="min-w-0 flex-1 rounded-md border border-stone-300 dark:border-zinc-700 bg-stone-50 dark:bg-zinc-800 px-3 py-2 text-sm text-stone-900 dark:text-white">
	<button type="submit" class="px-4 py-2 bg-stone-900 dark:bg-primary text-white text-xs font-semibold rounded-md hover:opacity-90 shrink-0"><?php esc_html_e( 'Cari', 'mobilenews' ); ?></button>
</form>
