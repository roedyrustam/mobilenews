<?php
/**
 * Customizer-managed Advertisement & Banner Slot renderer.
 *
 * @package MobileNews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared allowlist for optional banner markup used by both Customizer and renderer.
 *
 * @return array
 */
function mobilenews_allowed_ad_html() {
	return array(
		'a'      => array(
			'href'   => true,
			'target' => true,
			'rel'    => true,
			'class'  => true,
		),
		'img'    => array(
			'src'     => true,
			'alt'     => true,
			'width'   => true,
			'height'  => true,
			'class'   => true,
			'loading' => true,
		),
		'div'    => array(
			'class' => true,
			'style' => true,
		),
		'span'   => array(
			'class' => true,
		),
		'ins'    => array(
			'class'                     => true,
			'style'                     => true,
			'data-ad-client'            => true,
			'data-ad-slot'              => true,
			'data-ad-format'            => true,
			'data-full-width-responsive'=> true,
		),
		'iframe' => array(
			'src'         => true,
			'width'       => true,
			'height'      => true,
			'loading'     => true,
			'frameborder' => true,
			'title'       => true,
			'sandbox'     => true,
		),
	);
}

/**
 * Sanitize optional banner HTML markup safely, enforcing HTTP(S) URLs on iframe sources.
 *
 * @param string $raw Raw markup.
 * @return string
 */
function mobilenews_sanitize_ad_html( $raw ) {
	$clean = wp_kses( (string) $raw, mobilenews_allowed_ad_html(), array( 'http', 'https' ) );
	return $clean;
}

/**
 * Render an advertisement slot configured in the Customizer.
 *
 * @param string $slot Slot identifier: header, in_article, sidebar, or footer.
 */
function mobilenews_render_ad_slot( $slot ) {
	$allowed_slots = array( 'header', 'in_article', 'sidebar', 'footer' );
	if ( ! in_array( $slot, $allowed_slots, true ) ) {
		return;
	}
	if ( ! mobilenews_get_option( 'ads_enable', false ) ) {
		return;
	}

	$img_url  = esc_url( (string) mobilenews_get_option( 'ad_' . $slot . '_image', '' ) );
	$link_url = esc_url( (string) mobilenews_get_option( 'ad_' . $slot . '_link', '' ) );
	$label    = sanitize_text_field( (string) mobilenews_get_option( 'ad_' . $slot . '_alt', 'Iklan' ) );
	$raw_code = (string) mobilenews_get_option( 'ad_' . $slot . '_code', '' );

	if ( empty( $img_url ) && empty( trim( $raw_code ) ) ) {
		return;
	}

	$wrap_classes = 'mn-focus-hide mn-ad-slot mn-ad-slot--' . esc_attr( $slot ) . ' my-6 text-center';
	if ( 'header' === $slot ) {
		$wrap_classes = 'mn-focus-hide mn-ad-slot mn-ad-slot--header max-w-[1440px] mx-auto px-4 lg:px-10 pt-5 text-center';
	} elseif ( 'sidebar' === $slot ) {
		$wrap_classes = 'mn-focus-hide mn-ad-slot mn-ad-slot--sidebar p-4 rounded-xl bg-white dark:bg-zinc-900 border border-stone-200 dark:border-zinc-800 text-center';
	} elseif ( 'footer' === $slot ) {
		$wrap_classes = 'mn-focus-hide mn-ad-slot mn-ad-slot--footer max-w-[1440px] mx-auto px-4 lg:px-10 pb-6 text-center';
	}

	echo '<aside class="' . $wrap_classes . '" aria-label="' . esc_attr__( 'Ruang Iklan', 'mobilenews' ) . '">';
	echo '<span class="block text-[10px] uppercase tracking-widest text-stone-400 mb-2">' . esc_html__( 'Iklan', 'mobilenews' ) . '</span>';

	if ( ! empty( $img_url ) ) {
		if ( ! empty( $link_url ) ) {
			echo '<a href="' . $link_url . '" target="_blank" rel="sponsored noopener noreferrer" class="inline-block rounded-lg overflow-hidden border border-stone-200 dark:border-zinc-800">';
		}
		echo '<img src="' . $img_url . '" alt="' . esc_attr( $label ) . '" class="max-w-full h-auto mx-auto block" loading="lazy">';
		if ( ! empty( $link_url ) ) {
			echo '</a>';
		}
	} elseif ( ! empty( trim( $raw_code ) ) ) {
		echo mobilenews_sanitize_ad_html( $raw_code ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Filtered through wp_kses with HTTP(S) allowlist.
	}

	echo '</aside>';
}
