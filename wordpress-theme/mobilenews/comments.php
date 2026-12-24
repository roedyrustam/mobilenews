<?php
/**
 * Comments template for Mobile News theme.
 *
 * @package MobileNews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( post_password_required() ) {
	return;
}
?>
<section id="comments" class="mn-focus-hide max-w-prose mx-auto mt-14 pt-10 border-t border-stone-200 dark:border-zinc-800">
	<h3 class="font-heading text-2xl font-bold mb-6 text-stone-950 dark:text-white">
		<?php esc_html_e( 'Komentar', 'mobilenews' ); ?>
		<span class="text-stone-400 font-normal tabular-nums">(<?php echo esc_html( (string) get_comments_number() ); ?>)</span>
	</h3>

	<?php if ( have_comments() ) : ?>
		<ol class="mn-comment-list divide-y divide-stone-200 dark:divide-zinc-800 mb-8">
			<?php
			wp_list_comments(
				array(
					'style'       => 'ol',
					'short_ping'  => true,
					'avatar_size' => 40,
					'callback'    => 'mobilenews_comment_item',
				)
			);
			?>
		</ol>
		<?php the_comments_pagination(); ?>
	<?php endif; ?>

	<?php
	if ( comments_open() ) {
		comment_form(
			array(
				'class_container' => 'p-6 rounded-xl bg-white dark:bg-zinc-900 border border-stone-200 dark:border-zinc-800',
				'title_reply'     => esc_html__( 'Tulis Komentar', 'mobilenews' ),
				'label_submit'    => esc_html__( 'Kirim Komentar', 'mobilenews' ),
			)
		);
	}
	?>
</section>
