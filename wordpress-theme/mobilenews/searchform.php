<?php
/**
 * Search form template with unique accessible input ID.
 *
 * @package MobileNews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$mn_search_id = function_exists( 'wp_unique_id' ) ? wp_unique_id( 'mn-search-' ) : 'mn-search-' . wp_rand( 100, 99999 );
?>
<form role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" class="flex gap-2">
	<label class="sr-only" for="<?php echo esc_attr( $mn_search_id ); ?>"><?php esc_html_e( 'Cari berita:', 'mobilenews' ); ?></label>
	<input id="<?php echo esc_attr( $mn_search_id ); ?>" type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'Cari berita...', 'mobilenews' ); ?>" class="min-w-0 flex-1 rounded-md border border-stone-300 dark:border-zinc-700 bg-stone-50 dark:bg-zinc-800 px-3 py-2 text-sm text-stone-900 dark:text-white">
	<button type="submit" class="px-4 py-2 bg-stone-900 dark:bg-primary text-white text-xs font-semibold rounded-md hover:opacity-90 shrink-0"><?php esc_html_e( 'Cari', 'mobilenews' ); ?></button>
</form>
