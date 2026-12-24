<?php
/**
 * Template Name: Siaran Langsung (Live Streaming)
 * Description: Halaman siaran langsung dengan embed YouTube, Vimeo, atau MP4 dari Customizer.
 *
 * @package MobileNews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$mn_live_active   = (bool) mobilenews_get_option( 'live_active', false );
$mn_live_title    = (string) mobilenews_get_option( 'live_title', 'Siaran Langsung Redaksi' );
$mn_live_url      = (string) mobilenews_get_option( 'live_url', '' );
$mn_live_schedule = (string) mobilenews_get_option( 'live_schedule', 'Setiap hari pukul 08.00 & 19.00 WIB' );
$mn_live_desc     = (string) mobilenews_get_option( 'live_description', 'Saksikan laporan langsung, wawancara khusus, dan diskusi redaksi terkini.' );
$mn_embed         = mobilenews_video_embed_html( $mn_live_url );
?>
<main id="main-content" class="max-w-[1440px] mx-auto px-4 lg:px-10 py-8 lg:py-10">
	<?php mobilenews_breadcrumbs(); ?>

	<div class="grid grid-cols-1 lg:grid-cols-12 gap-10">
		<div class="lg:col-span-8 xl:col-span-9 space-y-6">
			<div class="flex flex-wrap items-center gap-3 pb-4 border-b border-stone-200 dark:border-zinc-800">
				<?php if ( $mn_live_active ) : ?>
					<span class="inline-flex items-center gap-1.5 bg-red-600 text-white px-3 py-1 rounded-md text-xs font-bold uppercase tracking-wider">
						<span class="size-2 rounded-full bg-white animate-ping"></span>
						<?php esc_html_e( 'LIVE SEKARANG', 'mobilenews' ); ?>
					</span>
				<?php else : ?>
					<span class="inline-flex items-center gap-1.5 bg-stone-200 dark:bg-zinc-800 text-stone-700 dark:text-zinc-300 px-3 py-1 rounded-md text-xs font-semibold uppercase tracking-wider">
						<?php esc_html_e( 'OFFLINE', 'mobilenews' ); ?>
					</span>
				<?php endif; ?>
				<h1 class="font-heading text-2xl sm:text-3xl font-bold text-stone-950 dark:text-white">
					<?php echo esc_html( $mn_live_title ); ?>
				</h1>
			</div>

			<div class="aspect-[16/9] w-full rounded-xl overflow-hidden bg-stone-900 border border-stone-200 dark:border-zinc-800 flex items-center justify-center">
				<?php if ( $mn_embed ) : ?>
					<?php echo $mn_embed; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built safely with esc_url() in mobilenews_video_embed_html(). ?>
				<?php else : ?>
					<div class="text-center p-8 text-zinc-300 max-w-md">
						<span class="material-symbols-outlined text-5xl text-primary mb-3 block" aria-hidden="true">live_tv</span>
						<p class="font-heading text-xl font-bold text-white mb-2"><?php esc_html_e( 'Siaran Belum Dimulai', 'mobilenews' ); ?></p>
						<p class="text-sm leading-relaxed text-zinc-400">
							<?php esc_html_e( 'Atur URL siaran (YouTube, Vimeo, atau MP4) melalui Tampilan → Sesuaikan → Pengaturan Mobile News → Siaran Langsung.', 'mobilenews' ); ?>
						</p>
					</div>
				<?php endif; ?>
			</div>

			<div class="p-6 rounded-xl bg-white dark:bg-zinc-900 border border-stone-200 dark:border-zinc-800 space-y-3">
				<p class="text-xs font-semibold uppercase tracking-widest text-primary">
					<?php esc_html_e( 'Jadwal Siaran:', 'mobilenews' ); ?> <?php echo esc_html( $mn_live_schedule ); ?>
				</p>
				<p class="text-sm text-stone-700 dark:text-zinc-300 leading-relaxed"><?php echo esc_html( $mn_live_desc ); ?></p>
				<?php
				while ( have_posts() ) :
					the_post();
					if ( get_the_content() ) :
						?>
						<div class="mn-entry-content mn-size-md pt-4 border-t border-stone-200 dark:border-zinc-800 text-stone-800 dark:text-zinc-200">
							<?php the_content(); ?>
						</div>
						<?php
					endif;
				endwhile;
				?>
			</div>
		</div>

		<?php get_sidebar(); ?>
	</div>
</main>
<?php
get_footer();
