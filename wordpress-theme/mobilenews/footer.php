<?php
/**
 * Footer template for Mobile News theme.
 *
 * @package MobileNews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$mn_footer_about     = (string) mobilenews_get_option( 'footer_about', 'Portal berita independen dengan liputan nasional, ekonomi, teknologi, dan regional Indonesia.' );
$mn_footer_copyright = (string) mobilenews_get_option( 'footer_copyright', 'Seluruh hak cipta dilindungi.' );
$mn_consent_enable   = (bool) mobilenews_get_option( 'consent_enable', true );
$mn_socials          = array(
	'facebook'  => array( 'Facebook', 'ri-facebook-fill' ),
	'twitter'   => array( 'X', 'ri-twitter-x-fill' ),
	'instagram' => array( 'Instagram', 'ri-instagram-line' ),
	'youtube'   => array( 'YouTube', 'ri-youtube-fill' ),
);
if ( function_exists( 'mobilenews_render_ad_slot' ) ) {
	mobilenews_render_ad_slot( 'footer' );
}
?>
<footer id="newsletter-footer" class="bg-white dark:bg-zinc-900 pt-16 pb-16 border-t border-stone-200 dark:border-zinc-800 transition-colors duration-300">
	<div class="max-w-[1440px] mx-auto px-4 lg:px-10">
		<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-12 lg:gap-8 mb-12">
			<div class="space-y-4">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="flex items-center gap-3">
					<div class="size-8 text-primary" aria-hidden="true">
						<svg fill="none" viewBox="0 0 48 48" xmlns="http://www.w3.org/2000/svg">
							<path d="M8.57829 8.57829C5.52816 11.6284 3.451 15.5145 2.60947 19.7452C1.76794 23.9758 2.19984 28.361 3.85056 32.3462C5.50128 36.3314 8.29667 39.7376 11.8832 42.134C15.4698 44.5305 19.6865 45.8096 24 45.8096C28.3135 45.8096 32.5302 44.5305 36.1168 42.134C39.7033 39.7375 42.4987 36.3314 44.1494 32.3462C45.8002 28.361 46.2321 23.9758 45.3905 19.7452C44.549 15.5145 42.4718 11.6284 39.4217 8.57829L24 24L8.57829 8.57829Z" fill="currentColor"></path>
						</svg>
					</div>
					<span class="font-heading text-xl font-bold tracking-tight dark:text-white"><?php bloginfo( 'name' ); ?></span>
				</a>
				<p class="text-stone-600 dark:text-zinc-400 text-sm leading-relaxed max-w-xs"><?php echo esc_html( $mn_footer_about ); ?></p>
				<div class="flex items-center gap-2.5">
					<?php
					foreach ( $mn_socials as $net => $meta ) :
						$url = (string) mobilenews_get_option( 'social_' . $net, '' );
						if ( empty( $url ) ) {
							continue;
						}
						?>
						<a href="<?php echo esc_url( $url ); ?>" aria-label="<?php echo esc_attr( $meta[0] ); ?>" target="_blank" rel="noopener noreferrer" class="size-9 rounded-md border border-stone-200 dark:border-zinc-700 flex items-center justify-center text-stone-600 dark:text-zinc-300 hover:border-primary hover:text-primary transition-colors">
							<i class="<?php echo esc_attr( $meta[1] ); ?> text-base" aria-hidden="true"></i>
						</a>
					<?php endforeach; ?>
				</div>
			</div>

			<div class="space-y-4">
				<h4 class="text-xs font-bold uppercase tracking-widest text-stone-900 dark:text-white"><?php esc_html_e( 'Kategori', 'mobilenews' ); ?></h4>
				<ul class="space-y-2.5 text-sm text-stone-600 dark:text-zinc-400">
					<?php
					$mn_cats = get_categories(
						array(
							'orderby'    => 'count',
							'order'      => 'DESC',
							'number'     => 6,
							'hide_empty' => false,
						)
					);
					foreach ( $mn_cats as $cat ) :
						?>
						<li>
							<a href="<?php echo esc_url( get_category_link( $cat->term_id ) ); ?>" class="hover:text-primary transition-colors flex items-center justify-between max-w-[190px]">
								<span><?php echo esc_html( $cat->name ); ?></span>
								<span class="text-xs text-stone-400 tabular-nums"><?php echo esc_html( (string) $cat->count ); ?></span>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>

			<div class="space-y-4">
				<h4 class="text-xs font-bold uppercase tracking-widest text-stone-900 dark:text-white"><?php esc_html_e( 'Navigasi', 'mobilenews' ); ?></h4>
				<?php
				if ( has_nav_menu( 'footer' ) ) {
					wp_nav_menu(
						array(
							'theme_location' => 'footer',
							'container'      => false,
							'menu_class'     => 'space-y-2.5 text-sm text-stone-600 dark:text-zinc-400',
							'depth'          => 1,
						)
					);
				} else {
					?>
					<ul class="space-y-2.5 text-sm text-stone-600 dark:text-zinc-400">
						<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="hover:text-primary transition-colors"><?php esc_html_e( 'Beranda', 'mobilenews' ); ?></a></li>
						<?php if ( post_type_exists( 'mn_video' ) ) : ?>
							<li><a href="<?php echo esc_url( get_post_type_archive_link( 'mn_video' ) ); ?>" class="hover:text-primary transition-colors"><?php esc_html_e( 'Video Berita', 'mobilenews' ); ?></a></li>
						<?php endif; ?>
						<?php
						$mn_f_live   = mobilenews_get_page_url_by_template( 'template-livestream.php' );
						$mn_f_submit = mobilenews_get_page_url_by_template( 'template-submit-news.php' );
						if ( $mn_f_live ) :
							?>
							<li><a href="<?php echo esc_url( $mn_f_live ); ?>" class="hover:text-primary transition-colors"><?php esc_html_e( 'Siaran Langsung', 'mobilenews' ); ?></a></li>
						<?php endif; ?>
						<?php if ( $mn_f_submit ) : ?>
							<li><a href="<?php echo esc_url( $mn_f_submit ); ?>" class="hover:text-primary transition-colors"><?php esc_html_e( 'Kirim Berita Warga', 'mobilenews' ); ?></a></li>
						<?php endif; ?>
						<li><a href="<?php echo esc_url( get_feed_link() ); ?>" class="hover:text-primary transition-colors"><?php esc_html_e( 'RSS Feed', 'mobilenews' ); ?></a></li>
					</ul>
					<?php
				}
				?>
			</div>

			<div class="space-y-4">
				<h4 class="text-xs font-bold uppercase tracking-widest text-stone-900 dark:text-white"><?php esc_html_e( 'Pencarian Cepat', 'mobilenews' ); ?></h4>
				<p class="text-sm text-stone-600 dark:text-zinc-400 leading-relaxed"><?php esc_html_e( 'Temukan berita terbaru, arsip, dan topik pilihan dari redaksi kami.', 'mobilenews' ); ?></p>
				<?php get_search_form(); ?>
			</div>
		</div>

		<div class="pt-7 border-t border-stone-200 dark:border-zinc-800 flex flex-col md:flex-row items-center justify-between gap-4">
			<p class="text-xs text-stone-500 dark:text-zinc-400">
				&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?>. <?php echo esc_html( $mn_footer_copyright ); ?>
			</p>
			<div class="flex flex-wrap items-center justify-center gap-x-6 gap-y-2 text-xs text-stone-500 dark:text-zinc-400">
				<a href="<?php echo esc_url( get_feed_link() ); ?>" class="hover:text-primary transition-colors"><?php esc_html_e( 'RSS Feed', 'mobilenews' ); ?></a>
				<?php if ( $mn_consent_enable ) : ?>
					<button type="button" data-mobilenews-consent-open class="hover:text-primary transition-colors underline underline-offset-4">
						<?php esc_html_e( 'Pengaturan Cookie', 'mobilenews' ); ?>
					</button>
				<?php endif; ?>
			</div>
		</div>
	</div>
</footer>

<!-- Search Overlay -->
<div id="search-overlay" aria-hidden="true" class="fixed inset-0 z-[90] bg-black/60 backdrop-blur-sm opacity-0 pointer-events-none transition-opacity duration-200 flex items-start justify-center pt-24 px-4">
	<div class="w-full max-w-2xl bg-white dark:bg-zinc-900 border border-stone-200 dark:border-zinc-800 rounded-xl shadow-2xl p-6">
		<div class="flex items-center justify-between mb-4">
			<h2 class="font-heading text-lg font-bold text-stone-950 dark:text-white"><?php esc_html_e( 'Cari Berita', 'mobilenews' ); ?></h2>
			<button type="button" id="search-overlay-close" aria-label="<?php esc_attr_e( 'Tutup pencarian', 'mobilenews' ); ?>" class="p-1.5 text-stone-500 hover:text-stone-900 dark:hover:text-white">
				<span class="material-symbols-outlined text-xl" aria-hidden="true">close</span>
			</button>
		</div>
		<form role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" class="flex gap-2">
			<label for="search-overlay-input" class="sr-only"><?php esc_html_e( 'Kata kunci pencarian', 'mobilenews' ); ?></label>
			<input id="search-overlay-input" type="search" name="s" autocomplete="off" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'Ketik minimal 2 huruf untuk mencari...', 'mobilenews' ); ?>" class="flex-1 rounded-md border border-stone-300 dark:border-zinc-700 bg-stone-50 dark:bg-zinc-800 px-4 py-2.5 text-sm text-stone-900 dark:text-white">
			<button type="submit" class="bg-primary text-white text-xs font-semibold uppercase tracking-wider px-5 py-2.5 rounded-md hover:brightness-110 shrink-0"><?php esc_html_e( 'Cari', 'mobilenews' ); ?></button>
		</form>
		<div id="mn-live-search-status" class="text-xs text-stone-500 dark:text-zinc-400 mt-3 empty:hidden" aria-live="polite"></div>
		<div id="mn-live-search-results" class="mt-3 divide-y divide-stone-100 dark:divide-zinc-800 max-h-80 overflow-y-auto"></div>
	</div>
</div>

<?php if ( $mn_consent_enable ) : ?>
<div id="mn-consent-banner" role="dialog" aria-label="<?php esc_attr_e( 'Preferensi Cookie', 'mobilenews' ); ?>" class="hidden fixed bottom-4 inset-x-4 max-w-2xl mx-auto z-[95] bg-white dark:bg-zinc-900 border border-stone-200 dark:border-zinc-700 rounded-xl shadow-2xl p-5">
	<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
		<div class="text-xs text-stone-600 dark:text-zinc-300 leading-relaxed">
			<p class="font-bold text-stone-950 dark:text-white mb-1"><?php esc_html_e( 'Pengaturan Privasi & Cookie', 'mobilenews' ); ?></p>
			<p><?php esc_html_e( 'Kami menggunakan cookie esensial untuk kenyamanan membaca dan penyimpanan preferensi tampilan.', 'mobilenews' ); ?></p>
		</div>
		<div class="flex items-center gap-2 shrink-0">
			<button type="button" id="mn-consent-reject" class="px-3.5 py-2 rounded-md border border-stone-300 dark:border-zinc-700 text-xs font-semibold text-stone-700 dark:text-zinc-200 hover:bg-stone-100 dark:hover:bg-zinc-800"><?php esc_html_e( 'Esensial Saja', 'mobilenews' ); ?></button>
			<button type="button" id="mn-consent-accept" class="px-3.5 py-2 rounded-md bg-primary text-white text-xs font-semibold hover:brightness-110"><?php esc_html_e( 'Terima Semua', 'mobilenews' ); ?></button>
		</div>
	</div>
</div>
<?php endif; ?>

<a href="#" id="scroll-to-top" aria-label="<?php esc_attr_e( 'Kembali ke atas', 'mobilenews' ); ?>" class="fixed bottom-6 right-5 bg-stone-900 dark:bg-primary text-white w-10 h-10 rounded-full flex items-center justify-center shadow-lg z-[80] transition-all duration-300 opacity-0 invisible translate-y-10">
	<span class="material-symbols-outlined text-xl" aria-hidden="true">arrow_upward</span>
</a>

<?php wp_footer(); ?>
</body>
</html>
