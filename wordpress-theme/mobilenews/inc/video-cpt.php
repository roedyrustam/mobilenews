<?php
/**
 * Custom Post Type: Video Berita (mn_video).
 *
 * @package MobileNews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register mn_video CPT.
 */
function mobilenews_register_video_cpt() {
	register_post_type(
		'mn_video',
		array(
			'labels'       => array(
				'name'          => esc_html__( 'Video Berita', 'mobilenews' ),
				'singular_name' => esc_html__( 'Video', 'mobilenews' ),
				'add_new_item'  => esc_html__( 'Tambah Video Baru', 'mobilenews' ),
				'edit_item'     => esc_html__( 'Edit Video', 'mobilenews' ),
			),
			'public'       => true,
			'has_archive'  => true,
			'rewrite'      => array( 'slug' => 'video' ),
			'menu_icon'    => 'dashicons-video-alt3',
			'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'author' ),
			'show_in_rest' => true,
		)
	);
}
add_action( 'init', 'mobilenews_register_video_cpt' );

/**
 * Add meta box for video URL and duration.
 */
function mobilenews_video_meta_box() {
	add_meta_box(
		'mobilenews_video_details',
		esc_html__( 'Sumber & Durasi Video', 'mobilenews' ),
		'mobilenews_video_meta_box_cb',
		'mn_video',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'mobilenews_video_meta_box' );

/**
 * Render video meta box fields.
 *
 * @param WP_Post $post Current post object.
 */
function mobilenews_video_meta_box_cb( $post ) {
	wp_nonce_field( 'mobilenews_save_video_meta', 'mobilenews_video_nonce' );
	$url      = (string) get_post_meta( $post->ID, '_mn_video_url', true );
	$duration = (string) get_post_meta( $post->ID, '_mn_video_duration', true );
	?>
	<p>
		<label for="mn_video_url"><strong><?php esc_html_e( 'URL Video (YouTube, Vimeo, atau MP4):', 'mobilenews' ); ?></strong></label><br>
		<input type="url" id="mn_video_url" name="mn_video_url" value="<?php echo esc_attr( $url ); ?>" class="widefat" placeholder="https://www.youtube.com/watch?v=...">
	</p>
	<p>
		<label for="mn_video_duration"><strong><?php esc_html_e( 'Durasi (contoh 04:32):', 'mobilenews' ); ?></strong></label><br>
		<input type="text" id="mn_video_duration" name="mn_video_duration" value="<?php echo esc_attr( $duration ); ?>" class="regular-text" placeholder="04:32">
	</p>
	<?php
}

/**
 * Save video meta safely.
 *
 * @param int $post_id Post ID.
 */
function mobilenews_save_video_meta( $post_id ) {
	if ( ! isset( $_POST['mobilenews_video_nonce'] ) ) {
		return;
	}
	$nonce = sanitize_text_field( wp_unslash( $_POST['mobilenews_video_nonce'] ) );
	if ( ! wp_verify_nonce( $nonce, 'mobilenews_save_video_meta' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	if ( isset( $_POST['mn_video_url'] ) ) {
		update_post_meta( $post_id, '_mn_video_url', esc_url_raw( wp_unslash( $_POST['mn_video_url'] ) ) );
	}
	if ( isset( $_POST['mn_video_duration'] ) ) {
		update_post_meta( $post_id, '_mn_video_duration', sanitize_text_field( wp_unslash( $_POST['mn_video_duration'] ) ) );
	}
}
add_action( 'save_post_mn_video', 'mobilenews_save_video_meta' );

/**
 * Flush rewrite rules on theme activation so /video/ works immediately.
 */
function mobilenews_flush_rewrites_on_activate() {
	mobilenews_register_video_cpt();
	flush_rewrite_rules();
}
add_action( 'after_switch_theme', 'mobilenews_flush_rewrites_on_activate' );
