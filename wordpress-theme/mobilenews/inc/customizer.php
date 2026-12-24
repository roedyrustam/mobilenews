<?php
/**
 * WordPress Customizer settings for Mobile News theme.
 *
 * @package MobileNews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sanitize checkbox value.
 *
 * @param mixed $checked Raw value.
 * @return bool
 */
function mobilenews_sanitize_checkbox( $checked ) {
	return ( isset( $checked ) && true === (bool) $checked );
}

/**
 * Sanitize heading/body font choice against allowlist.
 *
 * @param string $value Raw font name.
 * @return string
 */
function mobilenews_sanitize_font( $value ) {
	$allowed = array(
		'Lora',
		'Instrument Serif',
		'Merriweather',
		'Plus Jakarta Sans',
		'Inter',
		'Open Sans',
		'Roboto',
		'Noto Sans',
		'Epilogue',
	);
	return in_array( $value, $allowed, true ) ? $value : 'Plus Jakarta Sans';
}

/**
 * Sanitize dark mode default.
 *
 * @param string $value Raw value.
 * @return string
 */
function mobilenews_sanitize_dark_mode( $value ) {
	return in_array( $value, array( 'light', 'dark', 'auto' ), true ) ? $value : 'light';
}

/**
 * Register Customizer panels, sections, settings, and controls.
 *
 * @param WP_Customize_Manager $wp_customize Customizer object.
 */
function mobilenews_customize_register( $wp_customize ) {
	$wp_customize->add_panel(
		'mobilenews_panel',
		array(
			'title'    => esc_html__( 'Pengaturan Mobile News', 'mobilenews' ),
			'priority' => 25,
		)
	);

	// Section: Warna & Tipografi.
	$wp_customize->add_section(
		'mobilenews_design',
		array(
			'title' => esc_html__( 'Warna & Tipografi', 'mobilenews' ),
			'panel' => 'mobilenews_panel',
		)
	);

	$wp_customize->add_setting(
		'mobilenews_primary_color',
		array(
			'default'           => '#168098',
			'sanitize_callback' => 'sanitize_hex_color',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'mobilenews_primary_color',
			array(
				'label'   => esc_html__( 'Warna Aksen Utama', 'mobilenews' ),
				'section' => 'mobilenews_design',
			)
		)
	);

	$wp_customize->add_setting(
		'mobilenews_secondary_color',
		array(
			'default'           => '#0f172a',
			'sanitize_callback' => 'sanitize_hex_color',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'mobilenews_secondary_color',
			array(
				'label'   => esc_html__( 'Warna Sekunder', 'mobilenews' ),
				'section' => 'mobilenews_design',
			)
		)
	);

	$font_choices = array(
		'Lora'              => 'Lora (Serif Editorial)',
		'Instrument Serif'  => 'Instrument Serif',
		'Merriweather'      => 'Merriweather',
		'Plus Jakarta Sans' => 'Plus Jakarta Sans',
		'Inter'             => 'Inter',
		'Open Sans'         => 'Open Sans',
		'Roboto'            => 'Roboto',
		'Noto Sans'         => 'Noto Sans',
		'Epilogue'          => 'Epilogue',
	);

	$wp_customize->add_setting(
		'mobilenews_heading_font',
		array(
			'default'           => 'Lora',
			'sanitize_callback' => 'mobilenews_sanitize_font',
		)
	);
	$wp_customize->add_control(
		'mobilenews_heading_font',
		array(
			'label'   => esc_html__( 'Font Judul', 'mobilenews' ),
			'section' => 'mobilenews_design',
			'type'    => 'select',
			'choices' => $font_choices,
		)
	);

	$wp_customize->add_setting(
		'mobilenews_body_font',
		array(
			'default'           => 'Plus Jakarta Sans',
			'sanitize_callback' => 'mobilenews_sanitize_font',
		)
	);
	$wp_customize->add_control(
		'mobilenews_body_font',
		array(
			'label'   => esc_html__( 'Font Teks Isi', 'mobilenews' ),
			'section' => 'mobilenews_design',
			'type'    => 'select',
			'choices' => $font_choices,
		)
	);

	$wp_customize->add_setting(
		'mobilenews_dark_mode_default',
		array(
			'default'           => 'light',
			'sanitize_callback' => 'mobilenews_sanitize_dark_mode',
		)
	);
	$wp_customize->add_control(
		'mobilenews_dark_mode_default',
		array(
			'label'   => esc_html__( 'Mode Tampilan Awal', 'mobilenews' ),
			'section' => 'mobilenews_design',
			'type'    => 'select',
			'choices' => array(
				'light' => esc_html__( 'Terang', 'mobilenews' ),
				'dark'  => esc_html__( 'Gelap', 'mobilenews' ),
				'auto'  => esc_html__( 'Ikuti Sistem', 'mobilenews' ),
			),
		)
	);

	// Section: Header & Beranda.
	$wp_customize->add_section(
		'mobilenews_layout',
		array(
			'title' => esc_html__( 'Header, Ticker & Beranda', 'mobilenews' ),
			'panel' => 'mobilenews_panel',
		)
	);

	$toggles = array(
		'sticky_header'      => array( __( 'Header Tetap di Atas (Sticky)', 'mobilenews' ), true ),
		'show_ticker'        => array( __( 'Tampilkan Breaking News Ticker', 'mobilenews' ), true ),
		'show_hero'          => array( __( 'Tampilkan Hero Grid di Beranda', 'mobilenews' ), true ),
		'show_editors_picks' => array( __( 'Tampilkan Pilihan Redaksi', 'mobilenews' ), true ),
		'show_progress_bar'  => array( __( 'Tampilkan Bilah Progres Baca', 'mobilenews' ), true ),
		'show_author_bio'    => array( __( 'Tampilkan Profil Penulis', 'mobilenews' ), true ),
		'show_views'         => array( __( 'Tampilkan Jumlah Dibaca', 'mobilenews' ), true ),
		'show_drop_cap'      => array( __( 'Huruf Awal Besar (Drop Cap)', 'mobilenews' ), true ),
		'consent_enable'     => array( __( 'Tampilkan Banner Persetujuan Cookie', 'mobilenews' ), true ),
	);

	foreach ( $toggles as $key => $cfg ) {
		$wp_customize->add_setting(
			'mobilenews_' . $key,
			array(
				'default'           => $cfg[1],
				'sanitize_callback' => 'mobilenews_sanitize_checkbox',
			)
		);
		$wp_customize->add_control(
			'mobilenews_' . $key,
			array(
				'label'   => esc_html( $cfg[0] ),
				'section' => 'mobilenews_layout',
				'type'    => 'checkbox',
			)
		);
	}

	$wp_customize->add_setting(
		'mobilenews_ticker_title',
		array(
			'default'           => 'Terkini',
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'mobilenews_ticker_title',
		array(
			'label'   => esc_html__( 'Label Ticker Berita', 'mobilenews' ),
			'section' => 'mobilenews_layout',
			'type'    => 'text',
		)
	);

	// Section: Footer & Sosial Media.
	$wp_customize->add_section(
		'mobilenews_footer',
		array(
			'title' => esc_html__( 'Footer & Media Sosial', 'mobilenews' ),
			'panel' => 'mobilenews_panel',
		)
	);

	$wp_customize->add_setting(
		'mobilenews_footer_about',
		array(
			'default'           => 'Portal berita independen dengan liputan nasional, ekonomi, teknologi, dan regional Indonesia.',
			'sanitize_callback' => 'sanitize_textarea_field',
		)
	);
	$wp_customize->add_control(
		'mobilenews_footer_about',
		array(
			'label'   => esc_html__( 'Deskripsi Redaksi di Footer', 'mobilenews' ),
			'section' => 'mobilenews_footer',
			'type'    => 'textarea',
		)
	);

	$wp_customize->add_setting(
		'mobilenews_footer_copyright',
		array(
			'default'           => 'Seluruh hak cipta dilindungi.',
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'mobilenews_footer_copyright',
		array(
			'label'   => esc_html__( 'Teks Hak Cipta', 'mobilenews' ),
			'section' => 'mobilenews_footer',
			'type'    => 'text',
		)
	);

	foreach ( array( 'facebook' => 'Facebook', 'twitter' => 'X / Twitter', 'instagram' => 'Instagram', 'youtube' => 'YouTube' ) as $net => $label ) {
		$wp_customize->add_setting(
			'mobilenews_social_' . $net,
			array(
				'default'           => '',
				'sanitize_callback' => 'esc_url_raw',
			)
		);
		$wp_customize->add_control(
			'mobilenews_social_' . $net,
			array(
				'label'   => esc_html( $label . ' URL' ),
				'section' => 'mobilenews_footer',
				'type'    => 'url',
			)
		);
	}

	// Section: Siaran Langsung (Live Streaming).
	$wp_customize->add_section(
		'mobilenews_livestream',
		array(
			'title' => esc_html__( 'Siaran Langsung', 'mobilenews' ),
			'panel' => 'mobilenews_panel',
		)
	);

	$wp_customize->add_setting(
		'mobilenews_live_active',
		array(
			'default'           => false,
			'sanitize_callback' => 'mobilenews_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'mobilenews_live_active',
		array(
			'label'   => esc_html__( 'Status Sedang LIVE (tampilkan lencana merah)', 'mobilenews' ),
			'section' => 'mobilenews_livestream',
			'type'    => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'mobilenews_live_title',
		array(
			'default'           => 'Siaran Langsung Redaksi',
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'mobilenews_live_title',
		array(
			'label'   => esc_html__( 'Judul Siaran Langsung', 'mobilenews' ),
			'section' => 'mobilenews_livestream',
			'type'    => 'text',
		)
	);

	$wp_customize->add_setting(
		'mobilenews_live_url',
		array(
			'default'           => '',
			'sanitize_callback' => 'esc_url_raw',
		)
	);
	$wp_customize->add_control(
		'mobilenews_live_url',
		array(
			'label'   => esc_html__( 'URL Stream (YouTube, Vimeo, atau MP4)', 'mobilenews' ),
			'section' => 'mobilenews_livestream',
			'type'    => 'url',
		)
	);

	$wp_customize->add_setting(
		'mobilenews_live_schedule',
		array(
			'default'           => 'Setiap hari pukul 08.00 & 19.00 WIB',
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'mobilenews_live_schedule',
		array(
			'label'   => esc_html__( 'Jadwal Siaran', 'mobilenews' ),
			'section' => 'mobilenews_livestream',
			'type'    => 'text',
		)
	);

	$wp_customize->add_setting(
		'mobilenews_live_description',
		array(
			'default'           => 'Saksikan laporan langsung, wawancara khusus, dan diskusi redaksi terkini.',
			'sanitize_callback' => 'sanitize_textarea_field',
		)
	);
	$wp_customize->add_control(
		'mobilenews_live_description',
		array(
			'label'   => esc_html__( 'Deskripsi Siaran', 'mobilenews' ),
			'section' => 'mobilenews_livestream',
			'type'    => 'textarea',
		)
	);

	// Section: Iklan & Banner.
	$wp_customize->add_section(
		'mobilenews_ads',
		array(
			'title' => esc_html__( 'Iklan & Banner', 'mobilenews' ),
			'panel' => 'mobilenews_panel',
		)
	);

	$wp_customize->add_setting(
		'mobilenews_ads_enable',
		array(
			'default'           => false,
			'sanitize_callback' => 'mobilenews_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'mobilenews_ads_enable',
		array(
			'label'   => esc_html__( 'Aktifkan Slot Iklan & Banner', 'mobilenews' ),
			'section' => 'mobilenews_ads',
			'type'    => 'checkbox',
		)
	);

	$ad_slots = array(
		'header'     => __( 'Banner Atas (Header)', 'mobilenews' ),
		'in_article' => __( 'Di Dalam Artikel', 'mobilenews' ),
		'sidebar'    => __( 'Sidebar', 'mobilenews' ),
		'footer'     => __( 'Atas Footer', 'mobilenews' ),
	);

	foreach ( $ad_slots as $slot_key => $slot_label ) {
		$wp_customize->add_setting(
			'mobilenews_ad_' . $slot_key . '_image',
			array(
				'default'           => '',
				'sanitize_callback' => 'esc_url_raw',
			)
		);
		$wp_customize->add_control(
			'mobilenews_ad_' . $slot_key . '_image',
			array(
				'label'   => esc_html( $slot_label . ' — URL Gambar' ),
				'section' => 'mobilenews_ads',
				'type'    => 'url',
			)
		);

		$wp_customize->add_setting(
			'mobilenews_ad_' . $slot_key . '_link',
			array(
				'default'           => '',
				'sanitize_callback' => 'esc_url_raw',
			)
		);
		$wp_customize->add_control(
			'mobilenews_ad_' . $slot_key . '_link',
			array(
				'label'   => esc_html( $slot_label . ' — Tautan Tujuan' ),
				'section' => 'mobilenews_ads',
				'type'    => 'url',
			)
		);

		$wp_customize->add_setting(
			'mobilenews_ad_' . $slot_key . '_alt',
			array(
				'default'           => 'Iklan',
				'sanitize_callback' => 'sanitize_text_field',
			)
		);
		$wp_customize->add_control(
			'mobilenews_ad_' . $slot_key . '_alt',
			array(
				'label'   => esc_html( $slot_label . ' — Teks Alt' ),
				'section' => 'mobilenews_ads',
				'type'    => 'text',
			)
		);

		$wp_customize->add_setting(
			'mobilenews_ad_' . $slot_key . '_code',
			array(
				'default'           => '',
				'sanitize_callback' => 'mobilenews_sanitize_ad_html',
			)
		);
		$wp_customize->add_control(
			'mobilenews_ad_' . $slot_key . '_code',
			array(
				'label'       => esc_html( $slot_label . ' — HTML Banner Opsional' ),
				'description' => esc_html__( 'Opsional jika tidak memakai URL gambar (hanya elemen HTML banner yang aman).', 'mobilenews' ),
				'section'     => 'mobilenews_ads',
				'type'        => 'textarea',
			)
		);
	}
}
add_action( 'customize_register', 'mobilenews_customize_register' );
