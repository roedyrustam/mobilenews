<?php
/**
 * Template Name: Kirim Berita Warga
 * Description: Formulir pengiriman berita warga yang otomatis masuk ke antrean Menunggu Tinjauan (pending).
 *
 * @package MobileNews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$mn_status = isset( $_GET['mn_submit'] ) ? sanitize_key( wp_unslash( $_GET['mn_submit'] ) ) : '';
$mn_cats   = get_categories(
	array(
		'hide_empty' => false,
		'orderby'    => 'name',
		'order'      => 'ASC',
	)
);
?>
<main id="main-content" class="max-w-[1440px] mx-auto px-4 lg:px-10 py-8 lg:py-10">
	<?php mobilenews_breadcrumbs(); ?>

	<div class="grid grid-cols-1 lg:grid-cols-12 gap-10">
		<div class="lg:col-span-8 xl:col-span-9">
			<header class="pb-5 mb-8 border-b border-stone-200 dark:border-zinc-800">
				<h1 class="font-heading text-3xl sm:text-4xl font-bold text-stone-950 dark:text-white mb-2">
					<?php the_title(); ?>
				</h1>
				<p class="text-sm text-stone-600 dark:text-zinc-400 leading-relaxed max-w-2xl">
					<?php esc_html_e( 'Kirimkan laporan lapangan, peristiwa daerah, atau informasi penting di sekitar Anda. Setiap kiriman akan ditinjau redaksi sebelum diterbitkan.', 'mobilenews' ); ?>
				</p>
			</header>

			<?php if ( 'success' === $mn_status ) : ?>
				<div class="mb-6 p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-sm font-medium" role="status">
					<?php esc_html_e( 'Terima kasih! Laporan Anda telah diterima dan masuk antrean peninjauan redaksi.', 'mobilenews' ); ?>
				</div>
			<?php elseif ( 'missing' === $mn_status ) : ?>
				<div class="mb-6 p-4 rounded-xl bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800 text-red-800 dark:text-red-300 text-sm font-medium" role="alert">
					<?php esc_html_e( 'Mohon lengkapi nama, email valid, judul (minimal 6 karakter), dan isi berita (minimal 40 karakter).', 'mobilenews' ); ?>
				</div>
			<?php elseif ( 'rate_limit' === $mn_status ) : ?>
				<div class="mb-6 p-4 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-300 text-sm font-medium" role="alert">
					<?php esc_html_e( 'Terlalu banyak kiriman dalam waktu singkat. Silakan coba kembali beberapa menit lagi.', 'mobilenews' ); ?>
				</div>
			<?php elseif ( in_array( $mn_status, array( 'invalid', 'error' ), true ) ) : ?>
				<div class="mb-6 p-4 rounded-xl bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800 text-red-800 dark:text-red-300 text-sm font-medium" role="alert">
					<?php esc_html_e( 'Terjadi kendala saat mengirim laporan. Silakan muat ulang halaman dan coba lagi.', 'mobilenews' ); ?>
				</div>
			<?php endif; ?>

			<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" class="p-6 sm:p-8 rounded-xl bg-white dark:bg-zinc-900 border border-stone-200 dark:border-zinc-800 space-y-5">
				<input type="hidden" name="action" value="mobilenews_citizen_submit">
				<?php wp_nonce_field( 'mobilenews_citizen_submit', 'mobilenews_submit_nonce' ); ?>
				<input type="text" name="website_url" value="" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">

				<div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
					<div>
						<label for="reporter_name" class="block text-xs font-semibold uppercase tracking-wider text-stone-600 dark:text-zinc-300 mb-1.5"><?php esc_html_e( 'Nama Pengirim *', 'mobilenews' ); ?></label>
						<input id="reporter_name" name="reporter_name" type="text" required maxlength="100" class="w-full rounded-md border border-stone-300 dark:border-zinc-700 bg-stone-50 dark:bg-zinc-800 px-3.5 py-2.5 text-sm text-stone-900 dark:text-white">
					</div>
					<div>
						<label for="reporter_email" class="block text-xs font-semibold uppercase tracking-wider text-stone-600 dark:text-zinc-300 mb-1.5"><?php esc_html_e( 'Email Pengirim *', 'mobilenews' ); ?></label>
						<input id="reporter_email" name="reporter_email" type="email" required maxlength="120" class="w-full rounded-md border border-stone-300 dark:border-zinc-700 bg-stone-50 dark:bg-zinc-800 px-3.5 py-2.5 text-sm text-stone-900 dark:text-white">
					</div>
				</div>

				<div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
					<div>
						<label for="news_category" class="block text-xs font-semibold uppercase tracking-wider text-stone-600 dark:text-zinc-300 mb-1.5"><?php esc_html_e( 'Kategori', 'mobilenews' ); ?></label>
						<select id="news_category" name="news_category" class="w-full rounded-md border border-stone-300 dark:border-zinc-700 bg-stone-50 dark:bg-zinc-800 px-3.5 py-2.5 text-sm text-stone-900 dark:text-white">
							<?php foreach ( $mn_cats as $cat ) : ?>
								<option value="<?php echo esc_attr( (string) $cat->term_id ); ?>"><?php echo esc_html( $cat->name ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div>
						<label for="news_location" class="block text-xs font-semibold uppercase tracking-wider text-stone-600 dark:text-zinc-300 mb-1.5"><?php esc_html_e( 'Kota / Lokasi Kejadian', 'mobilenews' ); ?></label>
						<input id="news_location" name="news_location" type="text" maxlength="100" placeholder="Jakarta Selatan" class="w-full rounded-md border border-stone-300 dark:border-zinc-700 bg-stone-50 dark:bg-zinc-800 px-3.5 py-2.5 text-sm text-stone-900 dark:text-white">
					</div>
				</div>

				<div>
					<label for="news_title" class="block text-xs font-semibold uppercase tracking-wider text-stone-600 dark:text-zinc-300 mb-1.5"><?php esc_html_e( 'Judul Berita *', 'mobilenews' ); ?></label>
					<input id="news_title" name="news_title" type="text" required minlength="6" maxlength="180" class="w-full rounded-md border border-stone-300 dark:border-zinc-700 bg-stone-50 dark:bg-zinc-800 px-3.5 py-2.5 text-sm text-stone-900 dark:text-white">
				</div>

				<div>
					<label for="news_content" class="block text-xs font-semibold uppercase tracking-wider text-stone-600 dark:text-zinc-300 mb-1.5"><?php esc_html_e( 'Isi Laporan *', 'mobilenews' ); ?></label>
					<textarea id="news_content" name="news_content" rows="8" required minlength="40" maxlength="10000" placeholder="<?php esc_attr_e( 'Tuliskan kronologi, waktu, lokasi, dan detail penting lainnya...', 'mobilenews' ); ?>" class="w-full rounded-md border border-stone-300 dark:border-zinc-700 bg-stone-50 dark:bg-zinc-800 px-3.5 py-2.5 text-sm text-stone-900 dark:text-white"></textarea>
				</div>

				<button type="submit" class="inline-flex items-center gap-2 bg-primary text-white text-xs font-semibold uppercase tracking-wider px-6 py-3 rounded-md hover:brightness-110 transition-all">
					<span class="material-symbols-outlined text-base" aria-hidden="true">send</span>
					<?php esc_html_e( 'Kirim ke Redaksi', 'mobilenews' ); ?>
				</button>
			</form>
		</div>

		<?php get_sidebar(); ?>
	</div>
</main>
<?php
get_footer();
