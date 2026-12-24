<?php
/**
 * Search Form
 *
 * Dipakai di widget, 404, content-none, dsb.
 * Submits ke WP search results (?s=…) dan juga
 * mempunyai opsi untuk membuka search overlay via JS
 * jika overlay ada di DOM.
 *
 * @package MobileNews
 */

if (!defined('ABSPATH')) {
    exit;
}

$field_id = 'search-field-' . wp_unique_id();
?>
<form role="search"
      method="get"
      class="mn-searchform"
      action="<?php echo esc_url(home_url('/')); ?>">

    <label for="<?php echo esc_attr($field_id); ?>" class="sr-only">
        <?php echo esc_html_x('Cari berita', 'search form label', 'mobilenews'); ?>
    </label>

    <div class="mn-searchform__wrap">
        <span class="mn-searchform__icon material-symbols-outlined" aria-hidden="true">search</span>

        <input type="search"
               id="<?php echo esc_attr($field_id); ?>"
               name="s"
               class="mn-searchform__input"
               value="<?php echo esc_attr(get_search_query()); ?>"
               placeholder="<?php echo esc_attr_x('Cari berita, topik…', 'search placeholder', 'mobilenews'); ?>"
               autocomplete="off"
               aria-label="<?php echo esc_attr_x('Kata kunci pencarian', 'aria label', 'mobilenews'); ?>" />

        <button type="submit"
                class="mn-searchform__btn"
                aria-label="<?php echo esc_attr_x('Cari', 'submit button', 'mobilenews'); ?>">
            <span class="material-symbols-outlined text-sm" aria-hidden="true">arrow_forward</span>
        </button>
    </div>
</form>
