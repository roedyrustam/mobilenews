<?php
/**
 * Header template for Mobile News theme.
 *
 * @package MobileNews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$mn_dark_default = mobilenews_get_option( 'dark_mode_default', 'light' );
$mn_sticky       = (bool) mobilenews_get_option( 'sticky_header', true );
$mn_show_ticker  = (bool) mobilenews_get_option( 'show_ticker', true );
$mn_ticker_title = (string) mobilenews_get_option( 'ticker_title', 'Terkini' );
$mn_show_prog    = (bool) mobilenews_get_option( 'show_progress_bar', true );
$mn_live_active  = (bool) mobilenews_get_option( 'live_active', false );
$mn_live_url     = mobilenews_get_page_url_by_template( 'template-livestream.php' );
$mn_submit_url   = mobilenews_get_page_url_by_template( 'template-submit-news.php' );
if ( $mn_live_active && ! $mn_live_url && post_type_exists( 'mn_video' ) ) {
	$mn_live_url = (string) get_post_type_archive_link( 'mn_video' );
}
?><!DOCTYPE html>
<html class="light" <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<script>
		(function () {
			var root = document.documentElement;
			var serverDefault = <?php echo wp_json_encode( $mn_dark_default ); ?>;
			var prefersDark = !!(window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
			var isDark = serverDefault === 'dark' ? true : (serverDefault === 'light' ? false : prefersDark);
			try {
				var stored = localStorage.getItem('theme');
				if (stored === 'dark' || stored === 'light') {
					isDark = stored === 'dark';
				}
			} catch (e) {}
			root.classList.toggle('dark', isDark);
			root.classList.toggle('light', !isDark);
			root.style.colorScheme = isDark ? 'dark' : 'light';
		})();
	</script>
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'bg-stone-50 dark:bg-zinc-950 text-stone-900 dark:text-zinc-100' ); ?>>
<?php wp_body_open(); ?>

<a href="#main-content" class="sr-only focus:not-sr-only focus:absolute focus:top-4 focus:left-4 z-[100] bg-primary text-white px-5 py-2.5 rounded-lg font-semibold shadow-lg">
	<?php esc_html_e( 'Lewati ke konten utama', 'mobilenews' ); ?>
</a>

<?php if ( is_singular( 'post' ) && $mn_show_prog ) : ?>
	<div id="reading-progress-container" class="fixed top-0 left-0 w-full h-[3px] z-[60] bg-transparent pointer-events-none">
		<div id="reading-progress-bar" class="h-full bg-primary w-0 transition-all duration-100 ease-out"></div>
	</div>
<?php endif; ?>

<div id="mobile-menu-overlay" class="fixed inset-0 bg-black/50 z-[65] opacity-0 pointer-events-none backdrop-blur-sm transition-all duration-300 xl:hidden"></div>

<header class="site-header z-50 bg-white/95 dark:bg-zinc-950/95 backdrop-blur-md border-b border-stone-200 dark:border-zinc-800 transition-colors duration-300 <?php echo $mn_sticky ? 'sticky top-0' : 'relative'; ?>">
	<!-- Desktop Masthead Row -->
	<div class="hidden xl:flex items-center justify-between gap-6 px-10 py-4 border-b border-stone-200/70 dark:border-zinc-800/80 max-w-[1440px] mx-auto w-full">
		<div class="flex items-center gap-4 text-xs text-stone-500 dark:text-zinc-400 min-w-0">
			<time datetime="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>" class="font-medium whitespace-nowrap tabular-nums">
				<?php echo esc_html( wp_date( 'l, j F Y' ) ); ?>
			</time>
			<?php if ( post_type_exists( 'mn_video' ) ) : ?>
				<span class="text-stone-300 dark:text-zinc-700" aria-hidden="true">|</span>
				<a href="<?php echo esc_url( get_post_type_archive_link( 'mn_video' ) ); ?>" class="hover:text-primary transition-colors whitespace-nowrap"><?php esc_html_e( 'Video', 'mobilenews' ); ?></a>
			<?php endif; ?>
			<?php if ( $mn_submit_url ) : ?>
				<span class="text-stone-300 dark:text-zinc-700" aria-hidden="true">|</span>
				<a href="<?php echo esc_url( $mn_submit_url ); ?>" class="hover:text-primary transition-colors whitespace-nowrap"><?php esc_html_e( 'Kirim Berita', 'mobilenews' ); ?></a>
			<?php endif; ?>
		</div>

		<div class="site-branding flex items-center justify-center shrink-0">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="flex items-center gap-3 group" rel="home">
				<?php if ( has_custom_logo() ) : ?>
					<?php the_custom_logo(); ?>
				<?php else : ?>
					<div class="size-9 text-primary shrink-0 transition-transform duration-300 group-hover:scale-105" aria-hidden="true">
						<svg fill="none" viewBox="0 0 48 48" xmlns="http://www.w3.org/2000/svg">
							<path d="M8.57829 8.57829C5.52816 11.6284 3.451 15.5145 2.60947 19.7452C1.76794 23.9758 2.19984 28.361 3.85056 32.3462C5.50128 36.3314 8.29667 39.7376 11.8832 42.134C15.4698 44.5305 19.6865 45.8096 24 45.8096C28.3135 45.8096 32.5302 44.5305 36.1168 42.134C39.7033 39.7375 42.4987 36.3314 44.1494 32.3462C45.8002 28.361 46.2321 23.9758 45.3905 19.7452C44.549 15.5145 42.4718 11.6284 39.4217 8.57829L24 24L8.57829 8.57829Z" fill="currentColor"></path>
						</svg>
					</div>
					<div class="flex flex-col leading-none">
						<span class="font-heading text-2xl font-bold tracking-tight text-stone-950 dark:text-white"><?php bloginfo( 'name' ); ?></span>
						<span class="text-[11px] text-stone-500 dark:text-zinc-400 tracking-wide mt-1"><?php bloginfo( 'description' ); ?></span>
					</div>
				<?php endif; ?>
			</a>
		</div>

		<div class="flex items-center justify-end gap-2.5 shrink-0">
			<?php if ( $mn_live_active && $mn_live_url ) : ?>
				<a href="<?php echo esc_url( $mn_live_url ); ?>" class="inline-flex items-center gap-1.5 bg-red-600 hover:bg-red-700 text-white px-3 py-1.5 rounded-md text-[11px] font-bold uppercase tracking-wider transition-colors whitespace-nowrap">
					<span class="size-2 rounded-full bg-white animate-ping" aria-hidden="true"></span>
					<?php esc_html_e( 'LIVE', 'mobilenews' ); ?>
				</a>
			<?php endif; ?>
			<button type="button" aria-label="<?php esc_attr_e( 'Buka pencarian', 'mobilenews' ); ?>" class="mobilenews-search-trigger inline-flex items-center gap-2 text-stone-600 dark:text-zinc-300 hover:text-primary px-3 py-2 rounded-lg text-xs font-medium transition-colors">
				<span class="material-symbols-outlined text-[18px]" aria-hidden="true">search</span>
				<span><?php esc_html_e( 'Cari', 'mobilenews' ); ?></span>
			</button>
			<button type="button" id="theme-toggle" aria-label="<?php esc_attr_e( 'Ganti mode gelap atau terang', 'mobilenews' ); ?>" aria-pressed="false" class="p-2 text-stone-600 dark:text-zinc-300 hover:text-primary rounded-lg transition-colors">
				<span class="material-symbols-outlined text-[19px] dark:hidden" aria-hidden="true">dark_mode</span>
				<span class="material-symbols-outlined text-[19px] hidden dark:block" aria-hidden="true">light_mode</span>
			</button>
		</div>
	</div>

	<!-- Desktop Nav Row -->
	<div id="site-nav-row" class="hidden xl:flex items-center justify-center px-10 h-11 max-w-[1440px] mx-auto w-full relative">
		<nav aria-label="<?php esc_attr_e( 'Navigasi utama', 'mobilenews' ); ?>" class="main-navigation flex items-center justify-center h-full w-full">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'menu_class'     => 'mn-wp-menu',
					'fallback_cb'    => 'mobilenews_fallback_primary_menu',
					'depth'          => 2,
				)
			);
			?>
		</nav>
	</div>

	<!-- Mobile Row -->
	<div class="relative flex xl:hidden items-center justify-between px-4 h-14">
		<button type="button" id="mobile-menu-toggle" aria-label="<?php esc_attr_e( 'Buka menu navigasi', 'mobilenews' ); ?>" aria-controls="mobile-menu-container" aria-expanded="false" class="text-stone-700 dark:text-zinc-200 p-2 -ml-2 relative z-20">
			<span class="material-symbols-outlined text-2xl" aria-hidden="true">menu</span>
		</button>
		<div class="site-branding absolute left-1/2 -translate-x-1/2">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="flex items-center gap-2 whitespace-nowrap">
				<div class="size-6 text-primary shrink-0" aria-hidden="true">
					<svg fill="none" viewBox="0 0 48 48" xmlns="http://www.w3.org/2000/svg">
						<path d="M8.57829 8.57829C5.52816 11.6284 3.451 15.5145 2.60947 19.7452C1.76794 23.9758 2.19984 28.361 3.85056 32.3462C5.50128 36.3314 8.29667 39.7376 11.8832 42.134C15.4698 44.5305 19.6865 45.8096 24 45.8096C28.3135 45.8096 32.5302 44.5305 36.1168 42.134C39.7033 39.7375 42.4987 36.3314 44.1494 32.3462C45.8002 28.361 46.2321 23.9758 45.3905 19.7452C44.549 15.5145 42.4718 11.6284 39.4217 8.57829L24 24L8.57829 8.57829Z" fill="currentColor"></path>
					</svg>
				</div>
				<span class="font-heading text-lg font-bold tracking-tight text-stone-950 dark:text-white"><?php bloginfo( 'name' ); ?></span>
			</a>
		</div>
		<div class="flex items-center gap-1">
			<?php if ( $mn_live_active && $mn_live_url ) : ?>
				<a href="<?php echo esc_url( $mn_live_url ); ?>" aria-label="<?php esc_attr_e( 'Siaran langsung', 'mobilenews' ); ?>" class="p-2 text-red-600 hover:text-red-700 transition-colors">
					<span class="material-symbols-outlined text-xl" aria-hidden="true">live_tv</span>
				</a>
			<?php endif; ?>
			<button type="button" aria-label="<?php esc_attr_e( 'Buka pencarian', 'mobilenews' ); ?>" class="mobilenews-search-trigger p-2 text-stone-600 dark:text-zinc-300 hover:text-primary transition-colors">
				<span class="material-symbols-outlined text-xl" aria-hidden="true">search</span>
			</button>
			<button type="button" id="theme-toggle-mobile" aria-label="<?php esc_attr_e( 'Ganti mode gelap atau terang', 'mobilenews' ); ?>" aria-pressed="false" class="p-2 text-stone-600 dark:text-zinc-300 hover:text-primary transition-colors">
				<span class="material-symbols-outlined text-xl dark:hidden" aria-hidden="true">dark_mode</span>
				<span class="material-symbols-outlined text-xl hidden dark:block" aria-hidden="true">light_mode</span>
			</button>
		</div>
	</div>
</header>

<!-- Mobile Drawer -->
<div id="mobile-menu-container" inert role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Menu navigasi', 'mobilenews' ); ?>" class="hidden xl:hidden bg-white dark:bg-zinc-900 fixed top-0 left-0 w-80 max-w-[85vw] h-full z-[70] shadow-2xl -translate-x-full border-r border-stone-200 dark:border-zinc-800 flex-col transition-transform duration-300">
	<div class="p-6 pt-8 pb-6 bg-stone-900 dark:bg-zinc-950 text-white shrink-0 border-b border-stone-800">
		<div class="flex items-center justify-between mb-3">
			<span class="font-heading text-xl font-bold tracking-tight"><?php bloginfo( 'name' ); ?></span>
			<button type="button" id="mobile-menu-close" aria-label="<?php esc_attr_e( 'Tutup menu', 'mobilenews' ); ?>" class="size-9 flex items-center justify-center rounded-lg text-zinc-300 hover:text-white hover:bg-white/10">
				<span class="material-symbols-outlined text-xl" aria-hidden="true">close</span>
			</button>
		</div>
		<p class="text-xs text-zinc-400 leading-relaxed"><?php bloginfo( 'description' ); ?></p>
	</div>
	<nav aria-label="<?php esc_attr_e( 'Navigasi mobile', 'mobilenews' ); ?>" class="w-full flex-1 overflow-y-auto p-4 space-y-5">
		<?php get_search_form(); ?>
		<?php
		wp_nav_menu(
			array(
				'theme_location' => 'primary',
				'container'      => false,
				'menu_class'     => 'mn-mobile-menu',
				'fallback_cb'    => 'mobilenews_fallback_primary_menu',
				'depth'          => 1,
			)
		);
		?>
	</nav>
	<div class="p-4 border-t border-stone-200 dark:border-zinc-800 bg-stone-50 dark:bg-zinc-950 shrink-0">
		<div class="flex items-center justify-between">
			<span class="text-xs font-medium text-stone-600 dark:text-zinc-300"><?php esc_html_e( 'Mode Gelap', 'mobilenews' ); ?></span>
			<button type="button" id="drawer-theme-toggle" role="switch" aria-checked="false" aria-label="<?php esc_attr_e( 'Mode gelap', 'mobilenews' ); ?>" class="relative inline-flex h-6 w-11 items-center rounded-full bg-stone-300 dark:bg-primary transition-colors">
				<span class="translate-x-1 inline-block h-4 w-4 transform rounded-full bg-white shadow-sm transition-transform duration-200 dark:translate-x-6"></span>
			</button>
		</div>
	</div>
</div>

<?php
if ( $mn_show_ticker ) :
	$mn_ticker_q = new WP_Query(
		array(
			'post_type'      => 'post',
			'posts_per_page' => 6,
			'no_found_rows'  => true,
		)
	);
	if ( $mn_ticker_q->have_posts() ) :
		?>
		<div class="mn-focus-hide bg-stone-900 dark:bg-zinc-900 text-stone-100 border-b border-stone-800 py-2 px-4 lg:px-10 overflow-hidden">
			<div class="max-w-[1440px] mx-auto flex items-center gap-4">
				<span class="text-[11px] font-bold uppercase tracking-widest text-amber-400 shrink-0 whitespace-nowrap"><?php echo esc_html( $mn_ticker_title ); ?></span>
				<span class="text-stone-600 shrink-0" aria-hidden="true">|</span>
				<div class="mobilenews-ticker-wrap flex-1 text-stone-200 text-xs sm:text-sm font-medium">
					<div class="mobilenews-ticker-move">
						<?php
						while ( $mn_ticker_q->have_posts() ) :
							$mn_ticker_q->the_post();
							?>
							<a href="<?php the_permalink(); ?>" class="mx-4 hover:text-amber-300 transition-colors"><?php the_title(); ?></a>
							<span class="text-stone-600" aria-hidden="true">&middot;</span>
						<?php endwhile; ?>
					</div>
				</div>
			</div>
		</div>
		<?php
	endif;
	wp_reset_postdata();
endif;

if ( function_exists( 'mobilenews_render_ad_slot' ) ) {
	mobilenews_render_ad_slot( 'header' );
}
?>
