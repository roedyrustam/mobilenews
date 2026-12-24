<?php
/**
 * Gutenberg block patterns + newsletter shortcode for the Mobile News theme.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Render a newsletter signup form anywhere (shortcode: [mobilenews_newsletter]).
 */
function mobilenews_newsletter_shortcode()
{
    $uid = wp_unique_id('mn-newsletter-');
    ob_start();
    ?>
    <form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post" class="flex flex-col sm:flex-row gap-3 max-w-xl">
        <input type="hidden" name="action" value="mobilenews_subscribe">
        <?php mobilenews_newsletter_nonce_field(); ?>
        <input type="text" name="website" value="" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">
        <label class="sr-only" for="<?php echo esc_attr($uid); ?>">Email Anda</label>
        <input id="<?php echo esc_attr($uid); ?>" name="newsletter_email" type="email" required placeholder="Email Anda..."
            class="flex-1 rounded-xl border border-gray-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 px-4 py-3 text-sm focus:ring-2 focus:ring-primary">
        <button type="submit" class="bg-primary text-white font-bold px-6 py-3 rounded-xl hover:brightness-110 transition-all whitespace-nowrap">
            Berlangganan
        </button>
    </form>
    <?php
    return ob_get_clean();
}
add_shortcode('mobilenews_newsletter', 'mobilenews_newsletter_shortcode');

/**
 * Register theme block patterns.
 */
function mobilenews_register_block_patterns()
{
    if (!function_exists('register_block_pattern')) {
        return;
    }

    register_block_pattern_category('mobilenews', array(
        'label' => __('Mobile News', 'mobilenews'),
    ));

    register_block_pattern('mobilenews/newsletter-cta', array(
        'title' => __('Newsletter CTA', 'mobilenews'),
        'description' => __('Kotak ajakan berlangganan newsletter dengan form yang sudah terhubung ke handler tema.', 'mobilenews'),
        'categories' => array('mobilenews'),
        'content' => <<<'HTML'
<!-- wp:group {"className":"bg-primary/10 border border-primary/20 rounded-2xl p-8 my-8","layout":{"type":"constrained"}} -->
<div class="wp-block-group bg-primary/10 border border-primary/20 rounded-2xl p-8 my-8"><!-- wp:heading {"level":3,"className":"text-2xl font-black mb-2"} -->
<h3 class="wp-block-heading text-2xl font-black mb-2">Morning Briefing</h3>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"text-gray-600 dark:text-gray-400 mb-6"} -->
<p class="text-gray-600 dark:text-gray-400 mb-6">Dapatkan ringkasan berita terpenting setiap pagi langsung di email Anda.</p>
<!-- /wp:paragraph -->

<!-- wp:shortcode -->
[mobilenews_newsletter]
<!-- /wp:shortcode --></div>
<!-- /wp:group -->
HTML
        ,
    ));

    register_block_pattern('mobilenews/key-points', array(
        'title' => __('Poin Penting Artikel', 'mobilenews'),
        'description' => __('Kotak ringkasan poin-poin penting untuk pembaca yang memindai cepat.', 'mobilenews'),
        'categories' => array('mobilenews'),
        'content' => <<<'HTML'
<!-- wp:group {"className":"bg-gray-50 dark:bg-zinc-900 border border-gray-100 dark:border-zinc-800 rounded-2xl p-6 my-8","layout":{"type":"constrained"}} -->
<div class="wp-block-group bg-gray-50 dark:bg-zinc-900 border border-gray-100 dark:border-zinc-800 rounded-2xl p-6 my-8"><!-- wp:heading {"level":3,"className":"text-lg font-black mb-4"} -->
<h3 class="wp-block-heading text-lg font-black mb-4">Poin Penting</h3>
<!-- /wp:heading -->

<!-- wp:list {"className":"space-y-2 text-sm leading-relaxed"} -->
<ul class="wp-block-list space-y-2 text-sm leading-relaxed"><!-- wp:list-item -->
<li>Poin pertama yang menjelaskan inti berita.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Poin kedua berisi data atau angka pendukung.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Poin ketiga berisi dampak atau langkah selanjutnya.</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:group -->
HTML
        ,
    ));

    register_block_pattern('mobilenews/quote-callout', array(
        'title' => __('Kutipan Redaksi', 'mobilenews'),
        'description' => __('Blok kutipan menonjol dengan garis aksen warna primer.', 'mobilenews'),
        'categories' => array('mobilenews'),
        'content' => <<<'HTML'
<!-- wp:quote {"className":"border-l-4 border-primary pl-6 my-8"} -->
<blockquote class="wp-block-quote border-l-4 border-primary pl-6 my-8"><!-- wp:paragraph {"className":"text-xl font-bold leading-relaxed"} -->
<p class="text-xl font-bold leading-relaxed">"Tulis kutipan narasumber atau pernyataan redaksi di sini."</p>
<!-- /wp:paragraph --><cite>Nama Narasumber, Jabatan</cite></blockquote>
<!-- /wp:quote -->
HTML
        ,
    ));
}
add_action('init', 'mobilenews_register_block_patterns');
