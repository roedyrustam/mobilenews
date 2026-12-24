<?php
/**
 * Template Part: Social Share Buttons
 *
 * Variants (passed via get_template_part() args):
 *   - compact (default): icon-only circular buttons, no card wrapper — used
 *     inline next to the author byline / article header.
 *   - full: boxed horizontal buttons with labels.
 *
 * @package MobileNews
 */

$share_url = urlencode(get_permalink());
$share_title = urlencode(wp_strip_all_tags(get_the_title()));

$variant = (is_array($args) && !empty($args['variant'])) ? $args['variant'] : 'compact';
$extra_class = (is_array($args) && !empty($args['class'])) ? $args['class'] : '';

$networks = array(
    'facebook' => array(
        'label' => __('Facebook', 'mobilenews'),
        'url' => 'https://www.facebook.com/sharer/sharer.php?u=' . $share_url,
        'icon' => 'ri-facebook-fill',
        // Brand color: #1877F2
        'color' => 'bg-[#1877F2] text-white',
    ),
    'x' => array(
        'label' => __('X', 'mobilenews'),
        'url' => 'https://twitter.com/intent/tweet?text=' . $share_title . '&url=' . $share_url,
        'icon' => 'ri-twitter-x-fill',
        // Brand color: #000000 (inverted in dark mode for contrast)
        'color' => 'bg-black text-white dark:bg-white dark:text-black',
    ),
    'whatsapp' => array(
        'label' => __('WhatsApp', 'mobilenews'),
        'url' => 'https://api.whatsapp.com/send?text=' . $share_title . '%20' . $share_url,
        'icon' => 'ri-whatsapp-line',
        // Brand color: #25D366
        'color' => 'bg-[#25D366] text-white',
    ),
    'linkedin' => array(
        'label' => __('LinkedIn', 'mobilenews'),
        'url' => 'https://www.linkedin.com/shareArticle?mini=true&url=' . $share_url . '&title=' . $share_title,
        'icon' => 'ri-linkedin-fill',
        // Brand color: #0A66C2
        'color' => 'bg-[#0A66C2] text-white',
    ),
);
?>

<?php if ('full' === $variant): ?>
    <div class="static-social-share <?php echo esc_attr($extra_class ? $extra_class : 'mt-8 mb-12'); ?> p-6 bg-gray-50 dark:bg-white/5 rounded-2xl border border-gray-100 dark:border-white/5 flex flex-col sm:flex-row items-center justify-between gap-6 transition-colors duration-300">
        <div class="flex items-center gap-3">
            <div class="size-10 rounded-full bg-primary/10 flex items-center justify-center text-primary">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">share</span>
            </div>
            <div>
                <h4 class="text-sm font-black uppercase tracking-wider dark:text-white">Bagikan Berita</h4>
                <p class="text-[11px] text-gray-500 dark:text-gray-400 font-medium">Bantu sebarkan informasi bermanfaat ini.</p>
            </div>
        </div>

        <div class="flex items-center gap-2 w-full sm:w-auto">
            <?php foreach ($networks as $network):
                /* translators: %s: social network name (e.g. Facebook). */
                $share_label = sprintf(__('Bagikan ke %s', 'mobilenews'), $network['label']);
                ?>
                <a href="<?php echo esc_url($network['url']); ?>" target="_blank" rel="noopener noreferrer"
                    aria-label="<?php echo esc_attr($share_label); ?>"
                    title="<?php echo esc_attr($share_label); ?>"
                    class="flex-1 sm:flex-none h-11 px-4 flex items-center justify-center gap-2 rounded-xl <?php echo esc_attr($network['color']); ?> hover:brightness-110 active:scale-95 transition-all shadow-sm">
                    <i class="<?php echo esc_attr($network['icon']); ?> text-lg" aria-hidden="true"></i>
                    <span class="text-xs font-bold"><?php echo esc_html($network['label']); ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
<?php else: ?>
    <div class="static-social-share <?php echo esc_attr($extra_class); ?> inline-flex items-center gap-1.5" role="group" aria-label="<?php esc_attr_e('Bagikan artikel ini', 'mobilenews'); ?>">
        <?php foreach ($networks as $network):
            /* translators: %s: social network name (e.g. Facebook). */
            $share_label = sprintf(__('Bagikan ke %s', 'mobilenews'), $network['label']);
            ?>
            <a href="<?php echo esc_url($network['url']); ?>" target="_blank" rel="noopener noreferrer"
                aria-label="<?php echo esc_attr($share_label); ?>"
                title="<?php echo esc_attr($share_label); ?>"
                class="inline-flex size-9 items-center justify-center rounded-full shadow-sm hover:brightness-110 hover:-translate-y-0.5 transition-all <?php echo esc_attr($network['color']); ?>">
                <i class="<?php echo esc_attr($network['icon']); ?> text-base" aria-hidden="true"></i>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
