<?php
/**
 * Template helper functions for Mobile News theme.
 *
 * @package MobileNews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Retrieve theme_mod option with default.
 *
 * @param string $key     Option key.
 * @param mixed  $default Default value.
 * @return mixed
 */
function mobilenews_get_option( $key, $default = '' ) {
	return get_theme_mod( 'mobilenews_' . $key, $default );
}

/**
 * Convert HEX color to RGB triplet string.
 *
 * @param string $hex Hex color string.
 * @return string
 */
function mobilenews_hex_to_rgb( $hex ) {
	$hex = ltrim( trim( (string) $hex ), '#' );
	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}
	if ( ! preg_match( '/^[a-fA-F0-9]{6}$/', $hex ) ) {
		return '22, 128, 152';
	}
	return hexdec( substr( $hex, 0, 2 ) ) . ', ' . hexdec( substr( $hex, 2, 2 ) ) . ', ' . hexdec( substr( $hex, 4, 2 ) );
}

/**
 * Estimate reading time in Indonesian.
 *
 * @param int|null $post_id Optional post ID.
 * @return string
 */
function mobilenews_reading_time( $post_id = null ) {
	$post_id = $post_id ? absint( $post_id ) : get_the_ID();
	if ( ! $post_id ) {
		return '1 menit baca';
	}
	$content = wp_strip_all_tags( (string) get_post_field( 'post_content', $post_id ) );
	$words   = str_word_count( $content );
	$minutes = max( 1, (int) ceil( $words / 200 ) );
	return sprintf( '%d menit baca', $minutes );
}

/**
 * Get post view count.
 *
 * @param int|null $post_id Optional post ID.
 * @return int
 */
function mobilenews_get_views( $post_id = null ) {
	$post_id = $post_id ? absint( $post_id ) : get_the_ID();
	if ( ! $post_id ) {
		return 0;
	}
	return (int) get_post_meta( $post_id, '_mobilenews_views', true );
}

/**
 * Increment post view count on single post render.
 */
function mobilenews_track_views() {
	if ( is_admin() || is_preview() || ! is_singular( 'post' ) ) {
		return;
	}
	$post_id = get_queried_object_id();
	if ( ! $post_id ) {
		return;
	}
	$views = mobilenews_get_views( $post_id );
	update_post_meta( $post_id, '_mobilenews_views', $views + 1 );
}
add_action( 'template_redirect', 'mobilenews_track_views' );

/**
 * Return fallback editorial image URL.
 *
 * @return string
 */
function mobilenews_fallback_thumb() {
	return MOBILENEWS_URI . '/assets/images/fallback-news.jpg';
}

/**
 * Get post thumbnail URL with clean fallback.
 *
 * @param int|null $post_id Post ID.
 * @param string   $size    Image size.
 * @return string
 */
function mobilenews_post_thumb_url( $post_id = null, $size = 'large' ) {
	$post_id = $post_id ? absint( $post_id ) : get_the_ID();
	if ( $post_id && has_post_thumbnail( $post_id ) ) {
		$url = get_the_post_thumbnail_url( $post_id, $size );
		if ( $url ) {
			return esc_url( $url );
		}
	}
	return esc_url( mobilenews_fallback_thumb() );
}

/**
 * Primary category helper.
 *
 * @param int|null $post_id Post ID.
 * @return WP_Term|null
 */
function mobilenews_primary_category( $post_id = null ) {
	$post_id = $post_id ? absint( $post_id ) : get_the_ID();
	$cats    = get_the_category( $post_id );
	return ( ! empty( $cats ) && isset( $cats[0] ) ) ? $cats[0] : null;
}

/**
 * Locate published page URL assigned to a specific theme page template.
 *
 * @param string $template Template filename (e.g. template-livestream.php).
 * @return string URL or empty string if not created yet.
 */
function mobilenews_get_page_url_by_template( $template ) {
	$cache_key = 'mn_tpl_url_' . sanitize_key( $template );
	$cached    = wp_cache_get( $cache_key, 'mobilenews' );
	if ( false !== $cached ) {
		return (string) $cached;
	}
	$pages = get_pages(
		array(
			'meta_key'   => '_wp_page_template',
			'meta_value' => $template,
			'number'     => 1,
		)
	);
	$url = ( ! empty( $pages ) && isset( $pages[0]->ID ) ) ? (string) get_permalink( $pages[0]->ID ) : '';
	wp_cache_set( $cache_key, $url, 'mobilenews', 300 );
	return $url;
}

/**
 * Render breadcrumb trail safely.
 */
function mobilenews_breadcrumbs() {
	echo '<nav aria-label="Breadcrumb" class="mn-focus-hide flex items-center gap-2 mb-6 text-xs text-stone-500 dark:text-zinc-400 overflow-hidden whitespace-nowrap">';
	echo '<a class="hover:text-primary transition-colors shrink-0" href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Beranda', 'mobilenews' ) . '</a>';
	if ( is_singular( 'mn_video' ) ) {
		$archive = get_post_type_archive_link( 'mn_video' );
		if ( $archive ) {
			echo '<span class="text-stone-300 dark:text-zinc-700 shrink-0" aria-hidden="true">/</span>';
			echo '<a class="hover:text-primary transition-colors shrink-0" href="' . esc_url( $archive ) . '">' . esc_html__( 'Video Berita', 'mobilenews' ) . '</a>';
		}
		echo '<span class="text-stone-300 dark:text-zinc-700 shrink-0" aria-hidden="true">/</span>';
		echo '<span class="truncate" aria-current="page">' . esc_html( get_the_title() ) . '</span>';
	} elseif ( is_singular( 'post' ) ) {
		$cat = mobilenews_primary_category();
		if ( $cat ) {
			echo '<span class="text-stone-300 dark:text-zinc-700 shrink-0" aria-hidden="true">/</span>';
			echo '<a class="hover:text-primary transition-colors shrink-0" href="' . esc_url( get_category_link( $cat->term_id ) ) . '">' . esc_html( $cat->name ) . '</a>';
		}
		echo '<span class="text-stone-300 dark:text-zinc-700 shrink-0" aria-hidden="true">/</span>';
		echo '<span class="truncate" aria-current="page">' . esc_html( get_the_title() ) . '</span>';
	} elseif ( is_post_type_archive( 'mn_video' ) ) {
		echo '<span class="text-stone-300 dark:text-zinc-700 shrink-0" aria-hidden="true">/</span>';
		echo '<span class="truncate" aria-current="page">' . esc_html__( 'Video Berita', 'mobilenews' ) . '</span>';
	} elseif ( is_author() ) {
		echo '<span class="text-stone-300 dark:text-zinc-700 shrink-0" aria-hidden="true">/</span>';
		echo '<span class="truncate" aria-current="page">' . esc_html( get_the_author() ) . '</span>';
	} elseif ( is_category() || is_tag() || is_archive() ) {
		echo '<span class="text-stone-300 dark:text-zinc-700 shrink-0" aria-hidden="true">/</span>';
		echo '<span class="truncate" aria-current="page">' . esc_html( wp_strip_all_tags( get_the_archive_title() ) ) . '</span>';
	} elseif ( is_search() ) {
		echo '<span class="text-stone-300 dark:text-zinc-700 shrink-0" aria-hidden="true">/</span>';
		echo '<span class="truncate" aria-current="page">' . esc_html__( 'Pencarian', 'mobilenews' ) . '</span>';
	} elseif ( is_page() ) {
		echo '<span class="text-stone-300 dark:text-zinc-700 shrink-0" aria-hidden="true">/</span>';
		echo '<span class="truncate" aria-current="page">' . esc_html( get_the_title() ) . '</span>';
	} elseif ( is_404() ) {
		echo '<span class="text-stone-300 dark:text-zinc-700 shrink-0" aria-hidden="true">/</span>';
		echo '<span class="truncate" aria-current="page">404</span>';
	}
	echo '</nav>';
}

/**
 * Custom editorial comment item renderer for wp_list_comments().
 *
 * @param WP_Comment $comment Comment object.
 * @param array      $args    Display args.
 * @param int        $depth   Nesting depth.
 */
function mobilenews_comment_item( $comment, $args, $depth ) {
	$tag = ( 'div' === $args['style'] ) ? 'div' : 'li';
	?>
	<<?php echo esc_attr( $tag ); ?> id="comment-<?php comment_ID(); ?>" <?php comment_class( 'py-5 first:pt-0' ); ?>>
		<article class="flex gap-3.5">
			<div class="shrink-0">
				<?php echo get_avatar( $comment, 40, '', '', array( 'class' => 'size-10 rounded-full object-cover' ) ); ?>
			</div>
			<div class="flex-1 min-w-0">
				<div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
					<span class="font-semibold text-sm text-stone-950 dark:text-white"><?php echo esc_html( get_comment_author( $comment ) ); ?></span>
					<time datetime="<?php echo esc_attr( get_comment_date( 'c', $comment ) ); ?>" class="text-xs text-stone-400 tabular-nums">
						<?php echo esc_html( get_comment_date( '', $comment ) ); ?>
					</time>
				</div>
				<?php if ( '0' === $comment->comment_approved ) : ?>
					<p class="text-xs text-amber-700 dark:text-amber-400 mb-2"><?php esc_html_e( 'Komentar Anda sedang menunggu moderasi redaksi.', 'mobilenews' ); ?></p>
				<?php endif; ?>
				<div class="text-sm text-stone-700 dark:text-zinc-300 leading-relaxed">
					<?php comment_text(); ?>
				</div>
				<div class="mt-2 text-xs font-semibold text-primary">
					<?php
					comment_reply_link(
						array_merge(
							$args,
							array(
								'depth'     => $depth,
								'max_depth' => $args['max_depth'],
							)
						)
					);
					?>
				</div>
			</div>
		</article>
	<?php
}

/**
 * Fallback menu using top categories when no WordPress menu is assigned.
 */
function mobilenews_fallback_primary_menu() {
	$cats = get_categories(
		array(
			'orderby'    => 'count',
			'order'      => 'DESC',
			'number'     => 7,
			'hide_empty' => false,
		)
	);
	echo '<ul class="mn-wp-menu">';
	echo '<li class="' . ( is_front_page() ? 'current-menu-item' : '' ) . '"><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Beranda', 'mobilenews' ) . '</a></li>';
	foreach ( $cats as $cat ) {
		if ( 'uncategorized' === $cat->slug ) {
			continue;
		}
		echo '<li><a href="' . esc_url( get_category_link( $cat->term_id ) ) . '">' . esc_html( $cat->name ) . '</a></li>';
	}
	if ( post_type_exists( 'mn_video' ) ) {
		echo '<li><a href="' . esc_url( get_post_type_archive_link( 'mn_video' ) ) . '">' . esc_html__( 'Video', 'mobilenews' ) . '</a></li>';
	}
	echo '</ul>';
}

/**
 * Safely render YouTube, Vimeo, or direct MP4 video embed.
 *
 * @param string $raw_url Video URL.
 * @return string Safe HTML or empty string.
 */
function mobilenews_video_embed_html( $raw_url ) {
	$url = esc_url_raw( trim( (string) $raw_url ) );
	if ( empty( $url ) ) {
		return '';
	}
	$scheme = wp_parse_url( $url, PHP_URL_SCHEME );
	if ( ! in_array( $scheme, array( 'https', 'http' ), true ) ) {
		return '';
	}

	if ( preg_match( '~(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $m ) ) {
		$embed = 'https://www.youtube-nocookie.com/embed/' . $m[1];
		return '<iframe src="' . esc_url( $embed ) . '" class="w-full h-full border-0" loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen title="Pemutar Video"></iframe>';
	}

	if ( preg_match( '~vimeo\.com/(?:video/)?(\d+)~', $url, $m ) ) {
		$embed = 'https://player.vimeo.com/video/' . $m[1];
		return '<iframe src="' . esc_url( $embed ) . '" class="w-full h-full border-0" loading="lazy" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen title="Pemutar Video"></iframe>';
	}

	if ( preg_match( '~\.(mp4|webm)(\?.*)?$~i', $url ) ) {
		return '<video controls playsinline class="w-full h-full object-cover"><source src="' . esc_url( $url ) . '"></video>';
	}

	return '';
}
