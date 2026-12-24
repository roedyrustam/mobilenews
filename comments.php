<?php
/**
 * The template for displaying comments.
 *
 * @package MobileNews
 */

if (post_password_required()) {
    return;
}
?>

<div id="comments" class="comments-area mt-16 pt-12 border-t border-gray-100 dark:border-gray-800">

    <?php if (have_comments()) : ?>
        <div class="flex items-center gap-3 mb-10">
            <span class="material-symbols-outlined text-3xl text-primary" aria-hidden="true">forum</span>
            <h2 class="text-2xl font-black dark:text-white">
                <?php
                $mobilenews_comment_count = get_comments_number();
                if ('1' === $mobilenews_comment_count) {
                    printf(
                        /* translators: 1: post title */
                        esc_html__('Satu Komentar di &ldquo;%1$s&rdquo;', 'mobilenews'),
                        '<span>' . esc_html(get_the_title()) . '</span>'
                    );
                } else {
                    printf(
                        /* translators: 1: comment count, 2: post title */
                        esc_html(_nx('%1$s Komentar', '%1$s Komentar', $mobilenews_comment_count, 'comments title', 'mobilenews')),
                        esc_html(number_format_i18n($mobilenews_comment_count)),
                        '<span>' . esc_html(get_the_title()) . '</span>'
                    );
                }
                ?>
            </h2>
        </div>

        <ol class="space-y-10 mb-12">
            <?php
            wp_list_comments(array(
                'style'      => 'ol',
                'short_ping' => true,
                'avatar_size' => 48,
            ));
            ?>
        </ol>

        <?php
        the_comments_navigation(array(
            'prev_text' => '<span class="flex items-center gap-2">'
                . '<span class="material-symbols-outlined text-sm" aria-hidden="true">arrow_back</span>'
                . esc_html__('Komentar Lama', 'mobilenews') . '</span>',
            'next_text' => '<span class="flex items-center gap-2">'
                . esc_html__('Komentar Baru', 'mobilenews')
                . '<span class="material-symbols-outlined text-sm" aria-hidden="true">arrow_forward</span></span>',
        ));
        ?>

        <?php if (!comments_open()) : ?>
            <div class="bg-gray-50 dark:bg-gray-900 p-6 rounded-2xl text-gray-500 text-center font-medium border border-gray-100 dark:border-gray-800 flex items-center justify-center gap-2">
                <span class="material-symbols-outlined" aria-hidden="true">comments_disabled</span>
                <?php esc_html_e('Kolom komentar telah ditutup.', 'mobilenews'); ?>
            </div>
        <?php endif; ?>

    <?php endif; ?>

    <?php
    $commenter = wp_get_current_commenter();
    $req       = get_option('require_name_email');
    $req_mark  = $req ? ' <span class="text-primary" aria-hidden="true">*</span>' : '';

    comment_form(array(
        'title_reply_before' => '<div class="flex items-center gap-3 mb-8">'
            . '<span class="material-symbols-outlined text-2xl text-primary" aria-hidden="true">edit</span>'
            . '<h3 id="reply-title" class="comment-reply-title text-xl font-black dark:text-white">',
        'title_reply_after'  => '</h3></div>',

        'fields' => array(
            'author' =>
                '<div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">'
                . '<div>'
                . '<label for="author" class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">'
                . esc_html__('Nama Lengkap', 'mobilenews') . $req_mark . '</label>'
                . '<input id="author" name="author" type="text"'
                . ' value="' . esc_attr($commenter['comment_author']) . '"'
                . ' class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white focus:border-primary focus:ring-1 focus:ring-primary h-12 px-4 transition-all"'
                . ($req ? ' required aria-required="true"' : '')
                . ' placeholder="' . esc_attr__('Nama Anda', 'mobilenews') . '" />'
                . '</div>',

            'email' =>
                '<div>'
                . '<label for="email" class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">'
                . esc_html__('Alamat Email', 'mobilenews') . $req_mark . '</label>'
                . '<input id="email" name="email" type="email"'
                . ' value="' . esc_attr($commenter['comment_author_email']) . '"'
                . ' class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white focus:border-primary focus:ring-1 focus:ring-primary h-12 px-4 transition-all"'
                . ($req ? ' required aria-required="true"' : '')
                . ' placeholder="email@contoh.com" />'
                . '</div></div>',

            'url' =>
                '<div class="mb-6">'
                . '<label for="url" class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">'
                . esc_html__('Situs Web (opsional)', 'mobilenews') . '</label>'
                . '<input id="url" name="url" type="url"'
                . ' value="' . esc_attr($commenter['comment_author_url']) . '"'
                . ' class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white focus:border-primary focus:ring-1 focus:ring-primary h-12 px-4 transition-all"'
                . ' placeholder="https://" />'
                . '</div>',
        ),

        'comment_field' =>
            '<div class="mb-8">'
            . '<label for="comment" class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">'
            . esc_html__('Komentar Anda', 'mobilenews')
            . ' <span class="text-primary" aria-hidden="true">*</span></label>'
            . '<textarea id="comment" name="comment" cols="45" rows="6" required'
            . ' class="w-full rounded-2xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white focus:border-primary focus:ring-1 focus:ring-primary p-4 transition-all resize-y"'
            . ' placeholder="' . esc_attr__('Tuliskan pendapat Anda di sini…', 'mobilenews') . '"></textarea>'
            . '</div>',

        'submit_button' =>
            '<button name="%1$s" type="submit" id="%2$s" class="%3$s group inline-flex items-center gap-2 bg-primary text-white font-bold py-3.5 px-8 rounded-xl hover:brightness-110 transition-all shadow-lg shadow-primary/20">'
            . '<span>%4$s</span>'
            . '<span class="material-symbols-outlined text-lg group-hover:translate-x-1 transition-transform" aria-hidden="true">send</span>'
            . '</button>',

        'class_submit'  => 'submit',
        'label_submit'  => esc_html__('Kirim Komentar', 'mobilenews'),
    ));
    ?>

</div>
