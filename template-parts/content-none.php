<?php
/**
 * Template part for displaying a "no content" state.
 *
 * @package MobileNews
 */
?>
<section class="text-center py-20 bg-gray-50 dark:bg-gray-900 rounded-3xl" aria-label="Tidak ada konten">
    <div class="size-24 bg-white dark:bg-gray-800 rounded-full flex items-center justify-center mx-auto mb-6 shadow-xl">
        <span class="material-symbols-outlined text-4xl text-gray-300" aria-hidden="true">article</span>
    </div>
    <h2 class="text-2xl font-black mb-4 dark:text-white"><?php esc_html_e('Belum ada konten', 'mobilenews'); ?></h2>
    <p class="text-gray-500 max-w-md mx-auto mb-8">
        <?php esc_html_e('Tidak ada artikel yang cocok di sini. Coba cari dengan kata kunci lain.', 'mobilenews'); ?>
    </p>
    <div class="max-w-md mx-auto">
        <?php get_search_form(); ?>
    </div>
</section>
