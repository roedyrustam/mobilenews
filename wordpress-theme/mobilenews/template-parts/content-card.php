<?php
/**
 * Reusable editorial card template part.
 *
 * @package MobileNews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$mn_cat = mobilenews_primary_category();
?>
<article <?php post_class( 'group flex flex-col' ); ?>>
	<a href="<?php the_permalink(); ?>" class="aspect-[4/3] rounded-lg overflow-hidden mb-3.5 relative bg-stone-100 dark:bg-zinc-800 block" tabindex="-1" aria-hidden="true">
		<img src="<?php echo esc_url( mobilenews_post_thumb_url( get_the_ID(), 'mobilenews-card' ) ); ?>" alt="<?php echo esc_attr( get_the_title() ); ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" loading="lazy">
	</a>
	<div class="flex items-center gap-2 text-[11px] mb-1.5">
		<?php if ( $mn_cat ) : ?>
			<a href="<?php echo esc_url( get_category_link( $mn_cat->term_id ) ); ?>" class="font-semibold uppercase tracking-wider text-primary hover:underline"><?php echo esc_html( $mn_cat->name ); ?></a>
			<span class="text-stone-300 dark:text-zinc-700" aria-hidden="true">&middot;</span>
		<?php endif; ?>
		<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>" class="text-stone-500 dark:text-zinc-400 tabular-nums"><?php echo esc_html( get_the_date() ); ?></time>
	</div>
	<h3 class="font-heading font-bold text-base leading-snug text-stone-950 dark:text-white group-hover:text-primary transition-colors mb-1.5">
		<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
	</h3>
	<p class="text-xs text-stone-600 dark:text-zinc-400 line-clamp-2 leading-relaxed"><?php echo esc_html( wp_strip_all_tags( get_the_excerpt() ) ); ?></p>
</article>
