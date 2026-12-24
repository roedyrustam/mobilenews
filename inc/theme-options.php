<?php
/**
 * Mobile News Theme Options
 */

// 1. Register Settings
if (!defined('ABSPATH')) {
    exit;
}

function mobilenews_theme_settings_init()
{
    // Check if Settings API is available
    if (!function_exists('is_admin') || !is_admin() || !function_exists('add_settings_section') || !function_exists('register_setting') || !function_exists('add_settings_field') || !function_exists('get_option')) {
        return;
    }

    register_setting('mobilenews_theme_options', 'mobilenews_theme_options', 'mobilenews_theme_options_sanitize');

    // --- Section: API Settings ---
    add_settings_section('mobilenews_theme_section_api', 'API Settings', 'mobilenews_theme_section_api_cb', 'mobilenews_theme_options');
    add_settings_field('google_maps_api_key', 'Google Maps API Key', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_api', ['label_for' => 'google_maps_api_key']);
    add_settings_field('weather_api_key', 'OpenWeatherMap API Key', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_api', ['label_for' => 'weather_api_key']);
    add_settings_field('recaptcha_site_key', 'ReCaptcha Site Key', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_api', ['label_for' => 'recaptcha_site_key']);
    add_settings_field('recaptcha_secret_key', 'ReCaptcha Secret Key', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_api', ['label_for' => 'recaptcha_secret_key']);

    // --- Section: Analytics ---
    add_settings_section('mobilenews_theme_section_analytics', 'Analytics & Scripts', 'mobilenews_theme_section_analytics_cb', 'mobilenews_theme_options');
    add_settings_field('header_scripts', 'Header Scripts', 'mobilenews_theme_field_textarea_code_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_analytics', ['label_for' => 'header_scripts']);
    add_settings_field('footer_scripts', 'Footer Scripts', 'mobilenews_theme_field_textarea_code_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_analytics', ['label_for' => 'footer_scripts']);

    // --- Section: Privacy & Cookie Consent ---
    add_settings_section('mobilenews_theme_section_privacy', 'Privacy & Cookie Consent', 'mobilenews_theme_section_privacy_cb', 'mobilenews_theme_options');
    add_settings_field('consent_enable', 'Enable Cookie Consent Banner', 'mobilenews_theme_field_checkbox_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_privacy', ['label_for' => 'consent_enable', 'default' => true]);
    add_settings_field('consent_google_mode', 'Google Consent Mode v2 (default denied)', 'mobilenews_theme_field_checkbox_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_privacy', ['label_for' => 'consent_google_mode', 'default' => true]);
    add_settings_field('consent_gate_scripts', 'Gate Header/Footer Scripts Until Consent', 'mobilenews_theme_field_checkbox_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_privacy', ['label_for' => 'consent_gate_scripts', 'default' => true]);
    add_settings_field('consent_require_geo', 'Require Functional Consent for Location/Weather', 'mobilenews_theme_field_checkbox_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_privacy', ['label_for' => 'consent_require_geo', 'default' => true]);
    add_settings_field('consent_log_enable', 'Log Consent Decisions (privacy-safe, capped)', 'mobilenews_theme_field_checkbox_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_privacy', ['label_for' => 'consent_log_enable', 'default' => true]);
    add_settings_field('consent_title', 'Banner Title', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_privacy', ['label_for' => 'consent_title']);
    add_settings_field('consent_text', 'Banner Text', 'mobilenews_theme_field_textarea_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_privacy', ['label_for' => 'consent_text']);
    add_settings_field('consent_disclosure', 'Third-Party Data Sharing Disclosure (leave blank for default)', 'mobilenews_theme_field_textarea_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_privacy', ['label_for' => 'consent_disclosure']);
    add_settings_field('consent_privacy_url', 'Consent Privacy Policy URL (falls back to Footer Privacy Policy URL)', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_privacy', ['label_for' => 'consent_privacy_url']);
    add_settings_field('consent_accept_label', 'Accept All Button Label', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_privacy', ['label_for' => 'consent_accept_label']);
    add_settings_field('consent_reject_label', 'Reject Non-Essential Button Label', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_privacy', ['label_for' => 'consent_reject_label']);
    add_settings_field('consent_save_label', 'Save Choices Button Label', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_privacy', ['label_for' => 'consent_save_label']);

    // --- Section: Feature Management ---
    add_settings_section('mobilenews_theme_section_features', 'Feature Management', 'mobilenews_theme_section_features_cb', 'mobilenews_theme_options');
    add_settings_field('enable_live_streaming', 'Enable Live Streaming Button', 'mobilenews_theme_field_checkbox_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_features', ['label_for' => 'enable_live_streaming', 'default' => true]);
    add_settings_field('live_streaming_url', 'Live Streaming Page URL', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_features', ['label_for' => 'live_streaming_url']);
    add_settings_field('enable_citizen_news', 'Enable Citizen News Button', 'mobilenews_theme_field_checkbox_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_features', ['label_for' => 'enable_citizen_news', 'default' => false]);
    add_settings_field('citizen_news_url', 'Citizen News Page URL', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_features', ['label_for' => 'citizen_news_url']);
    add_settings_field('header_show_subscribe', 'Show Subscribe Button in Header', 'mobilenews_theme_field_checkbox_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_features', ['label_for' => 'header_show_subscribe', 'default' => true]);
    add_settings_field('subscribe_url', 'Subscribe Button URL', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_features', ['label_for' => 'subscribe_url']);
    add_settings_field('subscribe_label', 'Subscribe Button Label', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_features', ['label_for' => 'subscribe_label']);

    // --- Section: Social Media ---
    add_settings_section('mobilenews_theme_section_social', 'Social Media Links', 'mobilenews_theme_section_social_cb', 'mobilenews_theme_options');
    $socials = ['facebook', 'twitter', 'instagram', 'youtube', 'tiktok'];
    foreach ($socials as $social) {
        add_settings_field('social_' . $social, ucfirst($social) . ' URL', 'mobilenews_theme_field_social_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_social', ['label_for' => 'social_' . $social]);
    }

    // --- Section: Contact Info ---
    add_settings_section('mobilenews_theme_section_contact', 'Contact Information', 'mobilenews_theme_section_contact_cb', 'mobilenews_theme_options');
    add_settings_field('contact_email', 'Email Address', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_contact', ['label_for' => 'contact_email']);
    add_settings_field('contact_phone', 'Phone Number', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_contact', ['label_for' => 'contact_phone']);
    add_settings_field('contact_address', 'Office Address', 'mobilenews_theme_field_textarea_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_contact', ['label_for' => 'contact_address']);

    // --- Section: Footer & Legal ---
    add_settings_section('mobilenews_theme_section_footer', 'Footer & Legal Settings', 'mobilenews_theme_section_footer_cb', 'mobilenews_theme_options');

    add_settings_field('footer_about', 'About Us Text', 'mobilenews_theme_field_textarea_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_footer', ['label_for' => 'footer_about']);
    add_settings_field('footer_show_newsletter', 'Show Footer Newsletter Form', 'mobilenews_theme_field_checkbox_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_footer', ['label_for' => 'footer_show_newsletter', 'default' => true]);
    add_settings_field('footer_copyright', 'Copyright Text', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_footer', ['label_for' => 'footer_copyright']);
    add_settings_field('privacy_policy_url', 'Privacy Policy URL', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_footer', ['label_for' => 'privacy_policy_url']);
    add_settings_field('terms_url', 'Terms of Service URL', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_footer', ['label_for' => 'terms_url']);
    add_settings_field('delete_account_url', 'Data Deletion Page URL', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_footer', ['label_for' => 'delete_account_url']);

    // --- Section: General ---
    add_settings_section('mobilenews_theme_section_general', 'General Settings', 'mobilenews_theme_section_general_cb', 'mobilenews_theme_options');

    add_settings_field('sticky_header', 'Enable Sticky Header', 'mobilenews_theme_field_checkbox_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_general', ['label_for' => 'sticky_header', 'default' => true]);
    add_settings_field('enable_pwa', 'Enable PWA (Manifest & Service Worker)', 'mobilenews_theme_field_checkbox_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_general', ['label_for' => 'enable_pwa', 'default' => true]);
    add_settings_field('header_show_date', 'Show Today\'s Date in Header', 'mobilenews_theme_field_checkbox_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_general', ['label_for' => 'header_show_date', 'default' => true]);
    add_settings_field('dark_mode_default', 'Default Color Scheme', 'mobilenews_theme_field_select_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_general', [
        'label_for' => 'dark_mode_default',
        'default' => 'auto',
        'options' => ['auto' => 'Follow system preference', 'light' => 'Light mode', 'dark' => 'Dark mode'],
    ]);

    // --- Section: Visual Style ---
    add_settings_section('mobilenews_theme_section_style', 'Visual Style', 'mobilenews_theme_section_style_cb', 'mobilenews_theme_options');
    add_settings_field('primary_color', 'Primary Color', 'mobilenews_theme_field_color_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_style', ['label_for' => 'primary_color', 'default_color' => '#168098']);
    add_settings_field('secondary_color', 'Secondary Color', 'mobilenews_theme_field_color_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_style', ['label_for' => 'secondary_color', 'default_color' => '#1e293b']);
    add_settings_field('header_bg', 'Header Background', 'mobilenews_theme_field_color_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_style', ['label_for' => 'header_bg', 'default_color' => '#ffffff']);
    add_settings_field('body_bg', 'Body Background', 'mobilenews_theme_field_color_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_style', ['label_for' => 'body_bg', 'default_color' => '#f3f4f6']);
    add_settings_field('border_radius', 'Border Radius (rem)', 'mobilenews_theme_field_numeric_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_style', ['label_for' => 'border_radius', 'min' => '0', 'max' => '2', 'step' => '0.05', 'default' => '0.4']);
    add_settings_field('site_width', 'Site Max Width (px)', 'mobilenews_theme_field_numeric_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_style', ['label_for' => 'site_width', 'min' => '960', 'max' => '1920', 'step' => '10', 'default' => '1280']);
    add_settings_field('heading_font', 'Heading Font', 'mobilenews_theme_field_font_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_style', ['label_for' => 'heading_font', 'default' => 'Epilogue']);
    add_settings_field('body_font', 'Body Font', 'mobilenews_theme_field_font_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_style', ['label_for' => 'body_font', 'default' => 'Noto Sans']);

    // --- Section: News Ticker ---
    add_settings_section('mobilenews_theme_section_ticker', 'Breaking News Ticker', 'mobilenews_theme_section_ticker_cb', 'mobilenews_theme_options');
    add_settings_field('ticker_enable', 'Enable Ticker', 'mobilenews_theme_field_checkbox_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_ticker', ['label_for' => 'ticker_enable', 'default' => false]);
    add_settings_field('ticker_title', 'Ticker Title', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_ticker', ['label_for' => 'ticker_title']);
    add_settings_field('ticker_category', 'Filter by Category', 'mobilenews_theme_field_category_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_ticker', ['label_for' => 'ticker_category']);
    add_settings_field('ticker_count', 'Number of Posts', 'mobilenews_theme_field_number_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_ticker', ['label_for' => 'ticker_count', 'default' => 5]);

    // --- Section: SEO Settings ---
    add_settings_section('mobilenews_theme_section_seo', 'SEO & OpenGraph', 'mobilenews_theme_section_seo_cb', 'mobilenews_theme_options');
    add_settings_field('default_og_image', 'Default OG Image (URL)', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_seo', ['label_for' => 'default_og_image']);
    add_settings_field('publisher_logo_url', 'Publisher Logo URL (Schema.org)', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_seo', ['label_for' => 'publisher_logo_url']);
    add_settings_field('twitter_site', 'Twitter/X Handle (@handle)', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_seo', ['label_for' => 'twitter_site']);

    // --- Section: Geo Targeting ---
    add_settings_section('mobilenews_theme_section_geo', 'Geo Targeting & Regional News', 'mobilenews_theme_section_geo_cb', 'mobilenews_theme_options');
    add_settings_field('geo_enable', 'Enable Geo Targeting', 'mobilenews_theme_field_checkbox_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_geo', ['label_for' => 'geo_enable', 'default' => true]);
    add_settings_field('geo_auto_detect', 'Auto-Detect Visitor Region (IP)', 'mobilenews_theme_field_checkbox_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_geo', ['label_for' => 'geo_auto_detect', 'default' => true]);
    add_settings_field('geo_auto_tag', 'Auto-Classify Posts by Region', 'mobilenews_theme_field_checkbox_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_geo', ['label_for' => 'geo_auto_tag', 'default' => true]);
    $geo_region_options = array('' => '— None (show all regions) —');
    if (function_exists('mobilenews_get_geo_region_choices')) {
        foreach (mobilenews_get_geo_region_choices() as $geo_region_key => $geo_region_label) {
            $geo_region_options[$geo_region_key] = $geo_region_label;
        }
    }
    add_settings_field('geo_default_region', 'Default Region Fallback', 'mobilenews_theme_field_select_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_geo', [
        'label_for' => 'geo_default_region',
        'default' => '',
        'options' => $geo_region_options,
    ]);
    add_settings_field('geo_regions', 'Region Coverage List (one per line)', 'mobilenews_theme_field_textarea_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_geo', ['label_for' => 'geo_regions']);
    add_settings_field('geo_default_city', 'Default City (Fallback)', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_geo', ['label_for' => 'geo_default_city']);
    add_settings_field('geo_local_news_count', 'Local News Count (AJAX section)', 'mobilenews_theme_field_numeric_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_geo', ['label_for' => 'geo_local_news_count', 'min' => '1', 'max' => '12', 'step' => '1', 'default' => '4']);
    add_settings_field('geo_regional_posts_per_page', 'Regional Page Posts Per Page', 'mobilenews_theme_field_numeric_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_geo', ['label_for' => 'geo_regional_posts_per_page', 'min' => '1', 'max' => '30', 'step' => '1', 'default' => '10']);

    // --- Section: Trending Settings ---
    add_settings_section('mobilenews_theme_section_trending', 'Trending Settings', 'mobilenews_theme_section_trending_cb', 'mobilenews_theme_options');
    add_settings_field('trending_category_id', 'Trending Category', 'mobilenews_theme_field_category_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_trending', ['label_for' => 'trending_category_id']);

    // --- Section: Single Post Settings ---
    add_settings_section('mobilenews_theme_section_single', 'Single Post Settings', 'mobilenews_theme_section_single_cb', 'mobilenews_theme_options');
    add_settings_field('single_show_progress_bar', 'Show Reading Progress Bar', 'mobilenews_theme_field_checkbox_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_single', ['label_for' => 'single_show_progress_bar', 'default' => true]);
    add_settings_field('single_show_author_meta', 'Show Author Meta', 'mobilenews_theme_field_checkbox_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_single', ['label_for' => 'single_show_author_meta', 'default' => true]);
    add_settings_field('single_show_reading_time', 'Show Estimated Reading Time', 'mobilenews_theme_field_checkbox_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_single', ['label_for' => 'single_show_reading_time', 'default' => true]);
    add_settings_field('single_show_views', 'Show View Count in Meta Row', 'mobilenews_theme_field_checkbox_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_single', ['label_for' => 'single_show_views', 'default' => false]);
    add_settings_field('enable_views', 'Enable View Tracking (Popular Sort & Trending)', 'mobilenews_theme_field_checkbox_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_single', ['label_for' => 'enable_views', 'default' => true]);
    add_settings_field('single_show_related_posts', 'Show Related Posts', 'mobilenews_theme_field_checkbox_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_single', ['label_for' => 'single_show_related_posts', 'default' => true]);
    add_settings_field('single_related_posts_count', 'Related Posts Count', 'mobilenews_theme_field_number_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_single', ['label_for' => 'single_related_posts_count', 'default' => 3]);
    add_settings_field('single_related_title', 'Related Posts Title', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_single', ['label_for' => 'single_related_title']);
    add_settings_field('single_show_share', 'Show Social Share Buttons', 'mobilenews_theme_field_checkbox_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_single', ['label_for' => 'single_show_share', 'default' => true]);
    add_settings_field('single_share_variant', 'Social Share Style', 'mobilenews_theme_field_select_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_single', [
        'label_for' => 'single_share_variant',
        'default' => 'compact',
        'options' => ['compact' => 'Compact (icon buttons)', 'full' => 'Full (labelled box)'],
    ]);
    add_settings_field('single_share_position', 'Social Share Position', 'mobilenews_theme_field_select_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_single', [
        'label_for' => 'single_share_position',
        'default' => 'top',
        'options' => ['top' => 'Top (after title/meta)', 'bottom' => 'Bottom (after article)', 'both' => 'Both top and bottom'],
    ]);
    add_settings_field('single_show_tags', 'Show Post Tags', 'mobilenews_theme_field_checkbox_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_single', ['label_for' => 'single_show_tags', 'default' => true]);
    add_settings_field('single_show_author_bio', 'Show Author Bio Box', 'mobilenews_theme_field_checkbox_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_single', ['label_for' => 'single_show_author_bio', 'default' => true]);
    add_settings_field('single_show_newsletter', 'Show Newsletter CTA Box', 'mobilenews_theme_field_checkbox_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_single', ['label_for' => 'single_show_newsletter', 'default' => true]);
    add_settings_field('single_newsletter_title', 'Newsletter CTA Title', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_single', ['label_for' => 'single_newsletter_title']);
    add_settings_field('single_newsletter_text', 'Newsletter CTA Text', 'mobilenews_theme_field_textarea_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_single', ['label_for' => 'single_newsletter_text']);

    // --- Section: Archive Settings ---
    add_settings_section('mobilenews_theme_section_archive', 'Archive Settings', 'mobilenews_theme_section_archive_cb', 'mobilenews_theme_options');
    // --- Section: Video Settings ---
    add_settings_section('mobilenews_theme_section_video', 'Video Berita Settings', 'mobilenews_theme_section_video_cb', 'mobilenews_theme_options');
    add_settings_field('video_homepage_enable', 'Show Video Section on Homepage', 'mobilenews_theme_field_checkbox_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_video', ['label_for' => 'video_homepage_enable', 'default' => true]);
    add_settings_field('video_homepage_count', 'Videos on Homepage', 'mobilenews_theme_field_number_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_video', ['label_for' => 'video_homepage_count', 'default' => 4]);
    add_settings_field('video_homepage_title', 'Homepage Section Title', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_video', ['label_for' => 'video_homepage_title']);
    add_settings_field('video_archive_posts_per_page', 'Videos Per Page (Archive)', 'mobilenews_theme_field_numeric_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_video', ['label_for' => 'video_archive_posts_per_page', 'min' => '4', 'max' => '48', 'step' => '4', 'default' => '12']);
    // --- Section: Livestream Settings ---
    add_settings_section('mobilenews_theme_section_livestream', 'Livestream & Real-time Settings', 'mobilenews_theme_section_livestream_cb', 'mobilenews_theme_options');
    add_settings_field('livestream_is_active', 'Status Live Global', 'mobilenews_theme_field_checkbox_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_livestream', ['label_for' => 'livestream_is_active', 'default' => false]);
    add_settings_field('livestream_badge_text', 'Teks Badge Live', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_livestream', ['label_for' => 'livestream_badge_text']);
    add_settings_field('livestream_embed', 'Video Embed Code (Youtube/Twitch)', 'mobilenews_theme_field_textarea_code_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_livestream', ['label_for' => 'livestream_embed']);
    add_settings_field('livestream_chat_embed', 'Chat Embed Code / Iframe', 'mobilenews_theme_field_textarea_code_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_livestream', ['label_for' => 'livestream_chat_embed']);
    add_settings_field('youtube_api_key', 'YouTube API Key', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_livestream', ['label_for' => 'youtube_api_key', 'description' => 'Gunakan untuk otomasi fitur YouTube.']);
    add_settings_field('youtube_channel_id', 'YouTube Channel ID', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_livestream', ['label_for' => 'youtube_channel_id', 'description' => 'ID Channel Anda (misal: UC...).']);
    add_settings_field('archive_layout', 'Archive Layout', 'mobilenews_theme_field_select_layout_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_archive', ['label_for' => 'archive_layout']);
    add_settings_field('archive_show_excerpt', 'Show Post Excerpt', 'mobilenews_theme_field_checkbox_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_archive', ['label_for' => 'archive_show_excerpt', 'default' => true]);
    add_settings_field('archive_posts_per_page', 'Posts Per Page (Archives)', 'mobilenews_theme_field_numeric_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_archive', ['label_for' => 'archive_posts_per_page', 'min' => '1', 'max' => '50', 'step' => '1', 'default' => '10']);

    // --- Section: GitHub Update ---
    add_settings_section('mobilenews_theme_section_update', 'GitHub Update Settings', 'mobilenews_theme_section_update_cb', 'mobilenews_theme_options');
    add_settings_field('github_repo', 'GitHub Repository', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_update', ['label_for' => 'github_repo']);
    add_settings_field('github_token', 'GitHub Access Token', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_update', ['label_for' => 'github_token']);

    // --- Section: Homepage Settings ---
    add_settings_section('mobilenews_theme_section_homepage', 'Homepage Customization', 'mobilenews_theme_section_homepage_cb', 'mobilenews_theme_options');
    add_settings_field('homepage_hero_enable', 'Enable Hero Grid', 'mobilenews_theme_field_checkbox_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_homepage', ['label_for' => 'homepage_hero_enable', 'default' => true]);
    add_settings_field('homepage_hero_category', 'Hero Grid Category', 'mobilenews_theme_field_category_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_homepage', ['label_for' => 'homepage_hero_category']);
    add_settings_field('homepage_spotlight_enable', 'Enable Category Spotlight', 'mobilenews_theme_field_checkbox_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_homepage', ['label_for' => 'homepage_spotlight_enable', 'default' => true]);
    add_settings_field('homepage_spotlight_cat1', 'Spotlight Category 1', 'mobilenews_theme_field_category_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_homepage', ['label_for' => 'homepage_spotlight_cat1']);
    add_settings_field('homepage_spotlight_cat2', 'Spotlight Category 2', 'mobilenews_theme_field_category_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_homepage', ['label_for' => 'homepage_spotlight_cat2']);
    add_settings_field('homepage_local_news_enable', 'Enable Local News (Sekitarmu)', 'mobilenews_theme_field_checkbox_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_homepage', ['label_for' => 'homepage_local_news_enable', 'default' => true]);
    add_settings_field('homepage_local_news_title', 'Local News Title Prefix', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_homepage', ['label_for' => 'homepage_local_news_title']);
    add_settings_field('homepage_editors_pick_enable', 'Enable Editor\'s Picks', 'mobilenews_theme_field_checkbox_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_homepage', ['label_for' => 'homepage_editors_pick_enable', 'default' => true]);
    add_settings_field('homepage_editors_pick_title', 'Editor\'s Picks Title', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_homepage', ['label_for' => 'homepage_editors_pick_title']);
    add_settings_field('homepage_editors_pick_category', 'Editor\'s Picks Category', 'mobilenews_theme_field_category_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_homepage', ['label_for' => 'homepage_editors_pick_category']);
    add_settings_field('homepage_editors_pick_count', 'Editor\'s Picks Count', 'mobilenews_theme_field_numeric_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_homepage', ['label_for' => 'homepage_editors_pick_count', 'min' => '1', 'max' => '12', 'step' => '1', 'default' => '4']);
    add_settings_field('homepage_quick_read_enable', 'Enable Quick Read (Sekilas Info)', 'mobilenews_theme_field_checkbox_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_homepage', ['label_for' => 'homepage_quick_read_enable', 'default' => true]);
    add_settings_field('homepage_quick_read_title', 'Quick Read Title', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_homepage', ['label_for' => 'homepage_quick_read_title']);
    add_settings_field('homepage_quick_read_count', 'Quick Read Count', 'mobilenews_theme_field_numeric_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_homepage', ['label_for' => 'homepage_quick_read_count', 'min' => '1', 'max' => '12', 'step' => '1', 'default' => '6']);
    add_settings_field('homepage_quick_read_offset', 'Quick Read Offset (skip posts)', 'mobilenews_theme_field_numeric_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_homepage', ['label_for' => 'homepage_quick_read_offset', 'min' => '0', 'max' => '100', 'step' => '1', 'default' => '9']);
    add_settings_field('homepage_latest_enable', 'Enable Latest News Stream', 'mobilenews_theme_field_checkbox_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_homepage', ['label_for' => 'homepage_latest_enable', 'default' => true]);
    add_settings_field('homepage_latest_title', 'Latest News Stream Title', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_homepage', ['label_for' => 'homepage_latest_title']);
    add_settings_field('homepage_latest_count', 'Latest News Stream Count', 'mobilenews_theme_field_numeric_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_homepage', ['label_for' => 'homepage_latest_count', 'min' => '1', 'max' => '20', 'step' => '1', 'default' => '5']);
    add_settings_field('homepage_latest_offset', 'Latest News Stream Offset (skip posts)', 'mobilenews_theme_field_numeric_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_homepage', ['label_for' => 'homepage_latest_offset', 'min' => '0', 'max' => '100', 'step' => '1', 'default' => '15']);
    add_settings_field('homepage_newsletter_enable', 'Enable Homepage Newsletter Box', 'mobilenews_theme_field_checkbox_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_homepage', ['label_for' => 'homepage_newsletter_enable', 'default' => true]);
    add_settings_field('homepage_newsletter_title', 'Homepage Newsletter Title', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_homepage', ['label_for' => 'homepage_newsletter_title']);
    add_settings_field('homepage_newsletter_text', 'Homepage Newsletter Text', 'mobilenews_theme_field_textarea_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_homepage', ['label_for' => 'homepage_newsletter_text']);

    // --- Section: Ads Management ---
    add_settings_section('mobilenews_theme_section_ads', 'Advertisement Management', 'mobilenews_theme_section_ads_cb', 'mobilenews_theme_options');
    
    add_settings_field('ads_enable_mock', 'Enable Ad Placeholders (Mock Ads)', 'mobilenews_theme_field_checkbox_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_ads', [
        'label_for' => 'ads_enable_mock'
    ]);

    $ad_slots = [
        'header' => 'Header Ad',
        'below_ticker' => 'Below Ticker Ad',
        'sidebar' => 'Sidebar Ad',
        'after_title' => 'After Title Ad',
        'after_content' => 'After Content Ad',
        'in_article' => 'In-Article Ad',
        'homepage_mid' => 'Homepage Mid-Section Ad',
        'sticky_footer' => 'Sticky Footer Ad'
    ];

    foreach ($ad_slots as $slot => $label) {
        // 1. Ad Type (Code / Image / Google AdSense)
        add_settings_field("ads_{$slot}_type", "{$label} Type", 'mobilenews_theme_field_radio_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_ads', [
            'label_for' => "ads_{$slot}_type",
            'options' => ['code' => 'HTML/JS Code', 'image' => 'Banner Image', 'adsense' => 'Google AdSense']
        ]);

        // 2. Ad Code
        add_settings_field("ads_{$slot}", "{$label} Code", 'mobilenews_theme_field_textarea_code_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_ads', [
            'label_for' => "ads_{$slot}",
            'class' => "ad-code-field ad-slot-{$slot}"
        ]);

        // 3. Ad Image
        add_settings_field("ads_{$slot}_image", "{$label} Image", 'mobilenews_theme_field_image_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_ads', [
            'label_for' => "ads_{$slot}_image",
            'class' => "ad-image-field ad-slot-{$slot}"
        ]);

        // 4. Ad URL
        add_settings_field("ads_{$slot}_url", "{$label} Destination URL", 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_ads', [
            'label_for' => "ads_{$slot}_url",
            'class' => "ad-url-field ad-slot-{$slot}"
        ]);

        // 5. Google AdSense Slot ID (digits only, from AdSense > Ads > By ad unit)
        add_settings_field("ads_{$slot}_adsense_slot", "{$label} AdSense Slot ID", 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_ads', [
            'label_for' => "ads_{$slot}_adsense_slot",
            'class' => "ad-adsense-field ad-slot-{$slot}"
        ]);

        // 6. Google AdSense Format
        add_settings_field("ads_{$slot}_adsense_format", "{$label} AdSense Format", 'mobilenews_theme_field_select_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_ads', [
            'label_for' => "ads_{$slot}_adsense_format",
            'class' => "ad-adsense-field ad-slot-{$slot}",
            'options' => ['auto' => 'Responsive (Auto)', 'horizontal' => 'Horizontal', 'rectangle' => 'Rectangle', 'vertical' => 'Vertical']
        ]);
    }

    add_settings_field("ads_in_article_paragraph", "In-Article Ad Paragraph Frequency", 'mobilenews_theme_field_number_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_ads', [
        'label_for' => "ads_in_article_paragraph",
        'class' => "ad-frequency-field ad-slot-in_article"
    ]);

    // --- Section: Google AdSense / Google Ads ---
    add_settings_section('mobilenews_theme_section_google_ads', 'Google AdSense / Google Ads', 'mobilenews_theme_section_google_ads_cb', 'mobilenews_theme_options');

    add_settings_field('google_ads_client_id', 'AdSense Publisher ID', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_google_ads', [
        'label_for' => 'google_ads_client_id',
    ]);
    add_settings_field('google_ads_auto_ads', 'Enable Auto Ads (page-level)', 'mobilenews_theme_field_checkbox_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_google_ads', [
        'label_for' => 'google_ads_auto_ads',
        'default' => false,
    ]);
    add_settings_field('google_ads_ads_txt', 'Serve virtual ads.txt', 'mobilenews_theme_field_checkbox_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_google_ads', [
        'label_for' => 'google_ads_ads_txt',
        'default' => true,
    ]);

    // --- Section: Bottom Navigation ---
    add_settings_section('mobilenews_theme_section_bottomnav', 'Bottom Navigation', 'mobilenews_theme_section_bottomnav_cb', 'mobilenews_theme_options');

    add_settings_field('bottomnav_enable', 'Enable Bottom Navigation', 'mobilenews_theme_field_checkbox_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_bottomnav', [
        'label_for' => 'bottomnav_enable',
        'default' => true,
    ]);
    add_settings_field('bottom_nav_autohide', 'Hide Bottom Navigation on Scroll', 'mobilenews_theme_field_checkbox_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_bottomnav', [
        'label_for' => 'bottom_nav_autohide',
        'default' => true,
    ]);
    add_settings_field('bottomnav_item1_label', 'Item 1 Label (Home)', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_bottomnav', [
        'label_for' => 'bottomnav_item1_label'
    ]);
    add_settings_field('bottomnav_item2_label', 'Item 2 Label (Explore)', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_bottomnav', [
        'label_for' => 'bottomnav_item2_label'
    ]);
    add_settings_field('bottomnav_item2_icon', 'Item 2 Icon (Material Symbol name)', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_bottomnav', [
        'label_for' => 'bottomnav_item2_icon'
    ]);
    add_settings_field('bottomnav_item2_url', 'Item 2 URL (Explore)', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_bottomnav', [
        'label_for' => 'bottomnav_item2_url'
    ]);
    add_settings_field('bottomnav_center_label', 'Center Button Label', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_bottomnav', [
        'label_for' => 'bottomnav_center_label'
    ]);
    add_settings_field('bottomnav_center_url', 'Center Button URL', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_bottomnav', [
        'label_for' => 'bottomnav_center_url'
    ]);
    add_settings_field('bottomnav_center_icon', 'Center Button Icon (Material Symbol name)', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_bottomnav', [
        'label_for' => 'bottomnav_center_icon'
    ]);
    add_settings_field('bottomnav_item4_label', 'Item 4 Label (Trending)', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_bottomnav', [
        'label_for' => 'bottomnav_item4_label'
    ]);
    add_settings_field('bottomnav_item4_icon', 'Item 4 Icon (Material Symbol name)', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_bottomnav', [
        'label_for' => 'bottomnav_item4_icon'
    ]);
    add_settings_field('bottomnav_item4_url', 'Item 4 URL (Trending)', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_bottomnav', [
        'label_for' => 'bottomnav_item4_url'
    ]);
    add_settings_field('bottomnav_item5_label', 'Item 5 Label (Account)', 'mobilenews_theme_field_text_cb', 'mobilenews_theme_options', 'mobilenews_theme_section_bottomnav', [
        'label_for' => 'bottomnav_item5_label'
    ]);

}
add_action('admin_init', 'mobilenews_theme_settings_init');

/**
 * Enqueue Admin Scripts & Styles
 */
function mobilenews_admin_scripts($hook)
{
    // Load on all Mobile News admin screens (theme options, RSS import, newsletter).
    if (false === strpos((string) $hook, 'mobilenews')) {
        return;
    }

    // Enqueue Google Fonts
    wp_enqueue_style('mobilenews-admin-fonts', 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap', array(), null);

    // Enqueue Color Picker
    wp_enqueue_style('wp-color-picker');

    // Enqueue Admin CSS & JS
    wp_enqueue_style('mobilenews-admin-css', get_theme_file_uri('/assets/css/admin.css'), array(), filemtime(get_theme_file_path('/assets/css/admin.css')));
    wp_enqueue_script('mobilenews-admin-js', get_theme_file_uri('/assets/js/admin.js'), array('jquery', 'wp-color-picker'), filemtime(get_theme_file_path('/assets/js/admin.js')), true);

    // WordPress Media Uploader
    wp_enqueue_media();
}
add_action('admin_enqueue_scripts', 'mobilenews_admin_scripts');

// 2. Callbacks
function mobilenews_theme_section_social_cb()
{
    echo '<p class="description">Enter your social media profile URLs.</p>';
}
function mobilenews_theme_section_api_cb()
{
    echo '<p class="description">Configure external API keys for widget integrations.</p>';
}
function mobilenews_theme_section_analytics_cb()
{
    echo '<p class="description">Insert tracking codes (Google Analytics, GTM) or custom JavaScript here.</p>';
}
function mobilenews_theme_section_video_cb()
{
    echo '<p class="description">Settings for the Video Berita (mn_video) post type. The center button on the mobile bottom nav automatically links to the video archive. Flush permalinks after changing archive settings (Settings &rarr; Permalinks &rarr; Save).</p>';
}
function mobilenews_theme_section_privacy_cb()
{
    echo '<p class="description">Cookie consent banner, Google Consent Mode v2 signals, script gating and privacy tools. Third parties that may receive visitor data: ipwho.is (server-side region lookup), ipapi.co (browser location fallback), api.open-meteo.com and api.openweathermap.org (weather), Google (Analytics/AdSense). WordPress Tools &gt; Export/Erase Personal Data and the suggested Privacy Policy content are registered automatically.</p>';
}
function mobilenews_theme_section_features_cb()
{
    echo '<p class="description">Toggle special theme features and manage their links.</p>';
}
function mobilenews_theme_section_contact_cb()
{
    echo '<p class="description">Details for the Contact page and Header/Footer.</p>';
}
function mobilenews_theme_section_footer_cb()
{
    echo '<p class="description">Customize your footer content.</p>';
}
function mobilenews_theme_section_general_cb()
{
    echo '<p class="description">General styling and behavior options.</p>';
}
function mobilenews_theme_section_style_cb()
{
    echo '<p class="description">Customize the visual appearance of your theme.</p>';
}
function mobilenews_theme_section_ticker_cb()
{
    echo '<p class="description">Configure the Breaking News ticker in the header.</p>';
}
function mobilenews_theme_section_seo_cb()
{
    echo '<p class="description">Global settings for SEO and social sharing fallbacks. Every article automatically uses its featured image for OpenGraph and Twitter cards; the default image below is only a fallback for pages without one.</p>';
}
function mobilenews_theme_section_geo_cb()
{
    echo '<p class="description">Geo targeting adds automatic province detection for the Regional News page, geo meta tags, region-aware schema, and automatic post classification. Leave the coverage list empty to use all 38 Indonesian provinces (default fallback city: Jakarta).</p>';
}
function mobilenews_theme_section_trending_cb()
{
    echo '<p class="description">Select the category to use for trending links.</p>';
}
function mobilenews_theme_section_single_cb()
{
    echo '<p class="description">Control elements visible on single article pages.</p>';
}
function mobilenews_theme_section_archive_cb() { echo '<p>Tune the look of your category and tag pages.</p>'; }
function mobilenews_theme_section_livestream_cb() { echo '<p>Manage your live streaming content and real-time status indicators.</p>'; }
function mobilenews_theme_section_update_cb()
{
    echo '<p class="description">Configure GitHub repository for automatic theme updates.</p>';
}
function mobilenews_theme_section_homepage_cb()
{
    echo '<p class="description">Manage sections and categories displayed on your homepage.</p>';
}
function mobilenews_theme_section_ads_cb() { echo '<p>Manage advertisement slots across the theme. Each slot can show <strong>HTML/JS Code</strong> (paste any ad network snippet), a <strong>Banner Image</strong>, or a native <strong>Google AdSense</strong> unit (requires Publisher ID in the Google Ads tab).</p>'; }
function mobilenews_theme_section_google_ads_cb()
{
    echo '<p>Enter your AdSense publisher ID (format <code>ca-pub-XXXXXXXXXXXXXXXX</code>). The AdSense loader script is added automatically on the frontend when the ID is valid.</p>';
    echo '<p>To show AdSense units in ad slots: open the <strong>Ads</strong> tab, set a slot type to <strong>Google AdSense</strong>, paste the numeric <em>data-ad-slot</em> ID from AdSense → Ads → By ad unit, and choose a format.</p>';
    echo '<p><strong>Auto Ads</strong> adds the page-level Auto Ads tag (enable Auto Ads in your AdSense dashboard too). <strong>Virtual ads.txt</strong> serves <code>/ads.txt</code> with your publisher ID unless a physical ads.txt file exists at the site root.</p>';
}
function mobilenews_theme_field_select_cb($args)
{
    if (!function_exists('get_option')) {
        return;
    }
    $options = get_option('mobilenews_theme_options');
    $default = isset($args['default']) ? $args['default'] : '';
    $val = (is_array($options) && isset($options[$args['label_for']]) && '' !== $options[$args['label_for']]) ? $options[$args['label_for']] : $default;
    $choices = isset($args['options']) && is_array($args['options']) ? $args['options'] : array();
    echo '<select name="mobilenews_theme_options[' . esc_attr($args['label_for']) . ']">';
    foreach ($choices as $key => $label) {
        echo '<option value="' . esc_attr($key) . '" ' . selected($val, $key, false) . '>' . esc_html($label) . '</option>';
    }
    echo '</select>';
}
function mobilenews_theme_section_bottomnav_cb() { echo '<p>Configure the mobile bottom navigation bar displayed on small screens. Item 1 (Beranda) always links to home. Item 5 (Akun) always links to the user profile/login.</p>'; }


// Field Callbacks
function mobilenews_theme_field_social_cb($args)
{
    if (!function_exists('get_option')) {
        return;
    }
    $options = get_option('mobilenews_theme_options');
    $val = isset($options[$args['label_for']]) ? $options[$args['label_for']] : '';
    echo '<input type="url" name="mobilenews_theme_options[' . esc_attr($args['label_for']) . ']" value="' . esc_attr($val) . '" class="regular-text" placeholder="https://...">';
}
function mobilenews_theme_field_text_cb($args)
{
    if (!function_exists('get_option')) {
        return;
    }
    $options = get_option('mobilenews_theme_options');
    $val = isset($options[$args['label_for']]) ? $options[$args['label_for']] : '';
    echo '<input type="text" name="mobilenews_theme_options[' . esc_attr($args['label_for']) . ']" value="' . esc_attr($val) . '" class="regular-text">';
}
function mobilenews_theme_field_textarea_cb($args)
{
    if (!function_exists('get_option')) {
        return;
    }
    $options = get_option('mobilenews_theme_options');
    $val = isset($options[$args['label_for']]) ? $options[$args['label_for']] : '';
    echo '<textarea name="mobilenews_theme_options[' . esc_attr($args['label_for']) . ']" rows="5" cols="50" class="large-text">' . esc_textarea($val) . '</textarea>';
}
function mobilenews_theme_field_textarea_code_cb($args)
{
    if (!function_exists('get_option')) {
        return;
    }
    $options = get_option('mobilenews_theme_options');
    $val = isset($options[$args['label_for']]) ? $options[$args['label_for']] : '';
    echo '<textarea name="mobilenews_theme_options[' . esc_attr($args['label_for']) . ']" rows="8" cols="50" class="large-text code" placeholder="<script>...</script>">' . esc_textarea($val) . '</textarea>';
    echo '<p class="description">Code will be output exactly as entered.</p>';
}
function mobilenews_theme_field_checkbox_cb($args)
{
    if (!function_exists('get_option')) {
        return;
    }
    $options = get_option('mobilenews_theme_options');
    $key = $args['label_for'];
    $default = isset($args['default']) ? (bool) $args['default'] : false;
    $val = (is_array($options) && array_key_exists($key, $options)) ? (bool) $options[$key] : $default;
    echo '<input type="hidden" name="mobilenews_theme_options[' . esc_attr($key) . ']" value="0">';
    echo '<input type="checkbox" name="mobilenews_theme_options[' . esc_attr($key) . ']" value="1" ' . checked(true, $val, false) . '>';
}
function mobilenews_theme_field_number_cb($args)
{
    if (!function_exists('get_option')) {
        return;
    }
    $options = get_option('mobilenews_theme_options');
    $key = $args['label_for'];
    $default = isset($args['default']) ? $args['default'] : '5';
    $val = (is_array($options) && isset($options[$key]) && '' !== $options[$key]) ? $options[$key] : $default;
    echo '<input type="number" name="mobilenews_theme_options[' . esc_attr($key) . ']" value="' . esc_attr($val) . '" class="small-text" min="1" max="20">';
}
function mobilenews_theme_field_numeric_cb($args)
{
    if (!function_exists('get_option')) {
        return;
    }
    $options = get_option('mobilenews_theme_options');
    $key = $args['label_for'];
    $default = isset($args['default']) ? $args['default'] : '';
    $val = (is_array($options) && isset($options[$key]) && $options[$key] !== '') ? $options[$key] : $default;
    $min = isset($args['min']) ? $args['min'] : '0';
    $max = isset($args['max']) ? $args['max'] : '100';
    $step = isset($args['step']) ? $args['step'] : '1';
    echo '<input type="number" name="mobilenews_theme_options[' . esc_attr($key) . ']" value="' . esc_attr($val) . '" class="small-text" min="' . esc_attr($min) . '" max="' . esc_attr($max) . '" step="' . esc_attr($step) . '">';
}
function mobilenews_theme_field_category_cb($args)
{
    if (!function_exists('get_option') || !function_exists('get_categories')) {
        return;
    }
    $options = get_option('mobilenews_theme_options');
    $val = isset($options[$args['label_for']]) ? $options[$args['label_for']] : '';
    $cats = get_categories();
    echo '<select name="mobilenews_theme_options[' . esc_attr($args['label_for']) . ']">';
    echo '<option value="">-- All Categories --</option>';
    foreach ($cats as $cat) {
        echo '<option value="' . esc_attr($cat->term_id) . '" ' . selected($val, $cat->term_id, false) . '>' . esc_html($cat->name) . '</option>';
    }
    echo '</select>';
}
function mobilenews_theme_field_color_cb($args)
{
    if (!function_exists('get_option')) {
        return;
    }
    $options = get_option('mobilenews_theme_options');
    $default = isset($args['default_color']) ? $args['default_color'] : '#168098';
    $val = isset($options[$args['label_for']]) ? $options[$args['label_for']] : $default;
    if ('' === $val) {
        $val = $default;
    }
    echo '<input type="text" name="mobilenews_theme_options[' . esc_attr($args['label_for']) . ']" value="' . esc_attr($val) . '" class="mobilenews-color-picker" data-default-color="' . esc_attr($default) . '">';
}
function mobilenews_theme_field_font_cb($args)
{
    if (!function_exists('get_option')) {
        return;
    }
    $options = get_option('mobilenews_theme_options');
    $default = isset($args['default']) ? $args['default'] : 'Epilogue';
    $val = (is_array($options) && isset($options[$args['label_for']]) && '' !== $options[$args['label_for']]) ? $options[$args['label_for']] : $default;
    $fonts = ['Epilogue', 'Inter', 'Noto Sans', 'Lora', 'Roboto', 'Open Sans', 'Merriweather'];
    echo '<select name="mobilenews_theme_options[' . esc_attr($args['label_for']) . ']">';
    foreach ($fonts as $font) {
        echo '<option value="' . esc_attr($font) . '" ' . selected($val, $font, false) . '>' . esc_html($font) . '</option>';
    }
    echo '</select>';
}
function mobilenews_theme_field_radio_cb($args)
{
    if (!function_exists('get_option')) {
        return;
    }
    $options = get_option('mobilenews_theme_options');
    $val = isset($options[$args['label_for']]) ? $options[$args['label_for']] : array_key_first($args['options']);
    
    echo '<div class="mobilenews-radio-group">';
    foreach ($args['options'] as $key => $label) {
        echo '<label class="mobilenews-radio-item">';
        echo '<input type="radio" name="mobilenews_theme_options[' . esc_attr($args['label_for']) . ']" value="' . esc_attr($key) . '" ' . checked($val, $key, false) . '>';
        echo '<span>' . esc_html($label) . '</span>';
        echo '</label>';
    }
    echo '</div>';
}
function mobilenews_theme_field_image_cb($args)
{
    if (!function_exists('get_option')) {
        return;
    }
    $options = get_option('mobilenews_theme_options');
    $val = isset($options[$args['label_for']]) ? $options[$args['label_for']] : '';
    
    echo '<div class="mobilenews-media-control">';
    echo '<div class="mobilenews-media-preview">';
    if (!empty($val)) {
        $image_attributes = wp_get_attachment_image_src($val, 'medium');
        if ($image_attributes) {
            echo '<img src="' . esc_url($image_attributes[0]) . '" style="max-width:200px; display:block; margin-bottom:10px; border-radius:8px; border:1px solid #ddd;">';
        }
    }
    echo '</div>';
    echo '<input type="hidden" name="mobilenews_theme_options[' . esc_attr($args['label_for']) . ']" value="' . esc_attr($val) . '" class="mobilenews-media-id-input">';
    echo '<button type="button" class="button mobilenews-image-upload-btn">Select Image</button> ';
    echo '<button type="button" class="button mobilenews-image-remove-btn text-red-500">Remove</button>';
    echo '</div>';
}
function mobilenews_theme_field_select_layout_cb($args)
{
    if (!function_exists('get_option')) {
        return;
    }
    $options = get_option('mobilenews_theme_options');
    $val = isset($options[$args['label_for']]) ? $options[$args['label_for']] : 'list';
    echo '<select name="mobilenews_theme_options[' . esc_attr($args['label_for']) . ']">';
    echo '<option value="list" ' . selected($val, 'list', false) . '>List View</option>';
    echo '<option value="grid" ' . selected($val, 'grid', false) . '>Grid View</option>';
    echo '</select>';
}

// 3. Admin Menu
function mobilenews_theme_options_page()
{
    if (!function_exists('add_menu_page')) {
        return;
    }
    add_menu_page('Mobile News', 'Mobile News', 'manage_options', 'mobilenews_theme_options', 'mobilenews_theme_options_page_html', 'dashicons-layout', 2);
    add_submenu_page('mobilenews_theme_options', 'General Settings', 'General Settings', 'manage_options', 'mobilenews_theme_options', 'mobilenews_theme_options_page_html');
}
add_action('admin_menu', 'mobilenews_theme_options_page');

// 4. Render Page (Tabbed Interface)
function mobilenews_theme_options_page_html()
{
    if (!current_user_can('manage_options')) {
        return;
    }

    // Defensive check: Ensure Settings API functions are available
    if (!function_exists('settings_fields') || !function_exists('do_settings_sections')) {
        return;
    }
    ?>
    <div class="wrap mobilenews-admin-wrap">
        <?php settings_errors(); ?>
        <div class="mobilenews-admin-header">
            <h1><?php echo esc_html__('Mobile News Settings', 'mobilenews'); ?></h1>
            <span class="version">v2.13.0</span>
        </div>


        <div class="mobilenews-admin-main">
            <div class="mobilenews-admin-sidebar">
                <div class="mobilenews-admin-tabs">
                    <button type="button" class="mobilenews-tab-link active" data-tab="general"><span class="dashicons dashicons-admin-generic"></span> General</button>
                    <button type="button" class="mobilenews-tab-link" data-tab="homepage"><span class="dashicons dashicons-admin-home"></span> Homepage</button>

                    <button type="button" class="mobilenews-tab-link" data-tab="style"><span class="dashicons dashicons-admin-appearance"></span> Style</button>
                    <button type="button" class="mobilenews-tab-link" data-tab="seo"><span class="dashicons dashicons-search"></span> SEO</button>
                    <button type="button" class="mobilenews-tab-link" data-tab="geo"><span class="dashicons dashicons-location"></span> Geo</button>
                    <button type="button" class="mobilenews-tab-link" data-tab="single"><span class="dashicons dashicons-media-text"></span> Single Post</button>
                    <button type="button" class="mobilenews-tab-link" data-tab="archive"><span class="dashicons dashicons-layout"></span> Archive</button>
                    <button type="button" class="mobilenews-tab-link" data-tab="trending"><span class="dashicons dashicons-chart-line"></span> Trending</button>
                    <button type="button" class="mobilenews-tab-link" data-tab="ads"><span class="dashicons dashicons-megaphone"></span> Ads</button>
                    <button type="button" class="mobilenews-tab-link" data-tab="googleads"><span class="dashicons dashicons-google"></span> Google Ads</button>
                    <button type="button" class="mobilenews-tab-link" data-tab="ticker"><span class="dashicons dashicons-sos"></span> Ticker</button>
                    <button type="button" class="mobilenews-tab-link" data-tab="features"><span class="dashicons dashicons-star-filled"></span> Features</button>
                    <button type="button" class="mobilenews-tab-link" data-tab="social"><span class="dashicons dashicons-share"></span> Social</button>
                    <button type="button" class="mobilenews-tab-link" data-tab="contact"><span class="dashicons dashicons-email"></span> Contact</button>
                    <button type="button" class="mobilenews-tab-link" data-tab="footer"><span class="dashicons dashicons-editor-insertmore"></span> Footer</button>
                    <button type="button" class="mobilenews-tab-link" data-tab="livestream"><span class="dashicons dashicons-video-alt3"></span> Livestream</button>
                    <button type="button" class="mobilenews-tab-link" data-tab="api"><span class="dashicons dashicons-admin-network"></span> API</button>
                    <button type="button" class="mobilenews-tab-link" data-tab="analytics"><span class="dashicons dashicons-chart-bar"></span> Analytics</button>
                    <button type="button" class="mobilenews-tab-link" data-tab="privacy"><span class="dashicons dashicons-privacy"></span> Privacy</button>
                    <button type="button" class="mobilenews-tab-link" data-tab="updates"><span class="dashicons dashicons-update"></span> Updates</button>
                    <button type="button" class="mobilenews-tab-link" data-tab="bottomnav"><span class="dashicons dashicons-menu-alt"></span> Bottom Nav</button>
                </div>

            </div>

            <div class="mobilenews-admin-content">
                <!-- Main Settings Form -->
                <form action="options.php" method="post" id="mobilenews-theme-form">
                    <?php settings_fields('mobilenews_theme_options'); ?>

                    <!-- General Tab -->
                    <div id="general" class="mobilenews-tab-content active">
                        <?php mobilenews_do_settings_section('mobilenews_theme_options', 'mobilenews_theme_section_general'); ?>
                    </div>

                    <!-- Homepage Tab -->
                    <div id="homepage" class="mobilenews-tab-content">
                        <?php mobilenews_do_settings_section('mobilenews_theme_options', 'mobilenews_theme_section_homepage'); ?>
                    </div>

                    <!-- Visual Style Tab -->
                    <div id="style" class="mobilenews-tab-content">
                        <?php mobilenews_do_settings_section('mobilenews_theme_options', 'mobilenews_theme_section_style'); ?>
                    </div>

                    <!-- SEO Tab -->
                    <div id="seo" class="mobilenews-tab-content">
                        <?php mobilenews_do_settings_section('mobilenews_theme_options', 'mobilenews_theme_section_seo'); ?>
                    </div>

                    <!-- Geo Tab -->
                    <div id="geo" class="mobilenews-tab-content">
                        <?php mobilenews_do_settings_section('mobilenews_theme_options', 'mobilenews_theme_section_geo'); ?>
                    </div>

                    <!-- Single Post Tab -->
                    <div id="single" class="mobilenews-tab-content">
                        <?php mobilenews_do_settings_section('mobilenews_theme_options', 'mobilenews_theme_section_single'); ?>
                    </div>

                    <!-- Archive Layout Tab -->
                    <div id="archive" class="mobilenews-tab-content">
                        <?php mobilenews_do_settings_section('mobilenews_theme_options', 'mobilenews_theme_section_archive'); ?>
                    </div>

                    <!-- Livestream Tab -->
                    <div id="livestream" class="mobilenews-tab-content">
                        <?php mobilenews_do_settings_section('mobilenews_theme_options', 'mobilenews_theme_section_livestream'); ?>
                    </div>

                    <!-- Trending Tab -->
                    <div id="trending" class="mobilenews-tab-content">
                        <?php mobilenews_do_settings_section('mobilenews_theme_options', 'mobilenews_theme_section_trending'); ?>
                    </div>

                    <!-- News Ticker Tab -->
                    <div id="ticker" class="mobilenews-tab-content">
                        <?php mobilenews_do_settings_section('mobilenews_theme_options', 'mobilenews_theme_section_ticker'); ?>
                    </div>

                    <!-- Features Tab -->
                    <div id="features" class="mobilenews-tab-content">
                        <?php mobilenews_do_settings_section('mobilenews_theme_options', 'mobilenews_theme_section_features'); ?>
                    </div>

                    <!-- Social Media Tab -->
                    <div id="social" class="mobilenews-tab-content">
                        <?php mobilenews_do_settings_section('mobilenews_theme_options', 'mobilenews_theme_section_social'); ?>
                    </div>

                    <!-- Contact Tab -->
                    <div id="contact" class="mobilenews-tab-content">
                        <?php mobilenews_do_settings_section('mobilenews_theme_options', 'mobilenews_theme_section_contact'); ?>
                    </div>

                    <!-- Footer Tab -->
                    <div id="footer" class="mobilenews-tab-content">
                        <?php mobilenews_do_settings_section('mobilenews_theme_options', 'mobilenews_theme_section_footer'); ?>
                    </div>

                    <!-- API Tab -->
                    <div id="api" class="mobilenews-tab-content">
                        <?php mobilenews_do_settings_section('mobilenews_theme_options', 'mobilenews_theme_section_api'); ?>
                    </div>

                    <!-- Analytics Tab -->
                    <div id="analytics" class="mobilenews-tab-content">
                        <?php mobilenews_do_settings_section('mobilenews_theme_options', 'mobilenews_theme_section_analytics'); ?>
                    </div>

                    <!-- Privacy & Consent Tab -->
                    <div id="privacy" class="mobilenews-tab-content">
                        <?php mobilenews_do_settings_section('mobilenews_theme_options', 'mobilenews_theme_section_privacy'); ?>
                    </div>

                    <!-- Ads Tab (Moved inside form) -->
                    <div id="ads" class="mobilenews-tab-content">
                        <?php mobilenews_do_settings_section('mobilenews_theme_options', 'mobilenews_theme_section_ads'); ?>
                    </div>

                    <!-- Google Ads Tab -->
                    <div id="googleads" class="mobilenews-tab-content">
                        <?php mobilenews_do_settings_section('mobilenews_theme_options', 'mobilenews_theme_section_google_ads'); ?>
                    </div>

                    <!-- Bottom Navigation Tab -->
                    <div id="bottomnav" class="mobilenews-tab-content">
                        <?php mobilenews_do_settings_section('mobilenews_theme_options', 'mobilenews_theme_section_bottomnav'); ?>
                    </div>
                </form>

                <!-- Updates Tab (Separate action for checking updates) -->
                <div id="updates" class="mobilenews-tab-content">
                    <h2><?php echo esc_html__('Theme Updates', 'mobilenews'); ?></h2>
                    <div class="mobilenews-update-card">
                        <p>
                            <?php echo esc_html__('Check for new versions of the Mobile News theme directly from the GitHub repository.', 'mobilenews'); ?>
                        </p>
                        <p>
                            <strong><?php echo esc_html__('Current Repository:', 'mobilenews'); ?></strong>
                            <code>https://github.com/roedyrustam/mobilenews</code>
                        </p>
                        
                        <form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
                            <?php wp_nonce_field('mobilenews_check_updates_nonce'); ?>
                            <input type="hidden" name="action" value="mobilenews_check_updates">
                            <button type="submit" class="button button-primary button-large">
                                <span class="dashicons dashicons-update-alt" style="vertical-align: middle; margin-right: 5px;"></span>
                                <?php echo esc_html__('Check for Updates Now', 'mobilenews'); ?>
                            </button>
                        </form>

                        <?php if (isset($_GET['update_check']) && sanitize_key(wp_unslash($_GET['update_check'])) === 'done'): ?>
                            <div class="notice notice-success is-dismissible">
                                <p><?php echo esc_html__('Update check completed. If a new version is available, you will see a notice in the standard WordPress updates area (Dashboard > Updates).', 'mobilenews'); ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            </div>
        </div>

        <!-- Global Save Bar -->
        <div class="mobilenews-admin-save-bar">
            <div class="save-bar-info">
                <span class="dashicons dashicons-info"></span>
                <p><?php echo esc_html__('Remember to save your changes after modifying settings.', 'mobilenews'); ?></p>
            </div>
            <div class="save-bar-actions">
                <!-- Use JS to submit the correct form based on active tab, but primary focus is mobilenews-theme-form -->
                <button type="submit" form="mobilenews-theme-form" class="button button-primary button-large"><?php echo esc_html__('Save Theme Settings', 'mobilenews'); ?></button>
            </div>
        </div>
    </div>
    <?php
}

/**
 * Custom Helper to render a specific settings section
 */
function mobilenews_do_settings_section($page, $section_id)
{
    global $wp_settings_sections, $wp_settings_fields;

    if (!isset($wp_settings_sections[$page][$section_id]))
        return;

    $section = $wp_settings_sections[$page][$section_id];

    if ($section['title'])
        echo "<h2>{$section['title']}</h2>\n";

    if ($section['callback'])
        call_user_func($section['callback'], $section);

    if (!isset($wp_settings_fields[$page][$section_id]))
        return;

    echo '<table class="form-table" role="presentation">';
    do_settings_fields($page, $section['id']);
    echo '</table>';
}

/**
 * Sanitize all theme options
 */
function mobilenews_theme_options_sanitize($input)
{
    $output = array();
    if (!is_array($input)) {
        return $output;
    }

    // Keys whose values are raw HTML/JS code (trusted admins only).
    $code_keys = array(
        'header_scripts',
        'footer_scripts',
        'livestream_embed',
        'livestream_chat_embed',
    );

    foreach ($input as $key => $value) {
        $key = sanitize_key($key);
        if (empty($key)) {
            continue;
        }

        $is_ad_code = (0 === strpos($key, 'ads_'))
            && !in_array($key, array('ads_enable_mock', 'ads_in_article_paragraph'), true)
            && !preg_match('/_(type|image|url|adsense_slot|adsense_format)$/', $key);

        if ('google_ads_client_id' === $key) {
            $output[$key] = function_exists('mobilenews_normalize_adsense_client')
                ? mobilenews_normalize_adsense_client($value)
                : sanitize_text_field($value);
        } elseif (preg_match('/^ads_.+_adsense_slot$/', $key)) {
            $output[$key] = preg_replace('/\D+/', '', (string) $value);
        } elseif (preg_match('/^ads_.+_adsense_format$/', $key)) {
            $allowed_formats = array('auto', 'horizontal', 'rectangle', 'vertical');
            $output[$key] = in_array($value, $allowed_formats, true) ? $value : 'auto';
        } elseif (in_array($key, $code_keys, true) || $is_ad_code) {
            // Only users allowed to post unfiltered HTML may store raw scripts.
            $output[$key] = current_user_can('unfiltered_html') ? $value : wp_kses_post($value);
        } elseif (in_array($key, array('ads_enable_mock', 'google_ads_auto_ads', 'google_ads_ads_txt', 'sticky_header', 'enable_pwa', 'header_show_date', 'header_show_subscribe', 'enable_live_streaming', 'enable_citizen_news', 'livestream_is_active', 'ticker_enable', 'enable_views', 'single_show_progress_bar', 'single_show_author_meta', 'single_show_reading_time', 'single_show_related_posts', 'single_show_share', 'single_show_tags', 'single_show_author_bio', 'single_show_views', 'single_show_newsletter', 'archive_show_excerpt', 'homepage_hero_enable', 'homepage_spotlight_enable', 'homepage_local_news_enable', 'homepage_editors_pick_enable', 'homepage_quick_read_enable', 'homepage_latest_enable', 'homepage_newsletter_enable', 'footer_show_newsletter', 'bottomnav_enable', 'bottom_nav_autohide', 'geo_enable', 'geo_auto_detect', 'geo_auto_tag', 'consent_enable', 'consent_google_mode', 'consent_gate_scripts', 'consent_require_geo', 'consent_log_enable'), true)) {
            $output[$key] = empty($value) ? 0 : 1;
        } elseif ('geo_local_news_count' === $key) {
            $output[$key] = max(1, min(12, absint($value)));
        } elseif ('geo_regional_posts_per_page' === $key) {
            $output[$key] = max(1, min(30, absint($value)));
        } elseif ('geo_regions' === $key) {
            $lines = preg_split('/\r\n|\r|\n/', (string) $value);
            $clean_regions = array();
            foreach ((array) $lines as $line) {
                $line = trim(sanitize_text_field($line));
                if ('' !== $line && !in_array($line, $clean_regions, true)) {
                    $clean_regions[] = $line;
                }
                if (count($clean_regions) >= 60) {
                    break;
                }
            }
            $output[$key] = implode("\n", $clean_regions);
        } elseif ('geo_default_region' === $key) {
            $output[$key] = sanitize_text_field($value);
        } elseif ('border_radius' === $key) {
            $output[$key] = number_format(max(0, min(2, (float) $value)), 2, '.', '');
        } elseif ('archive_posts_per_page' === $key) {
            $output[$key] = max(1, min(50, absint($value)));
        } elseif ('site_width' === $key) {
            $output[$key] = max(960, min(1920, absint($value)));
        } elseif (in_array($key, array('ticker_count', 'single_related_posts_count', 'ads_in_article_paragraph', 'ticker_category', 'trending_category_id', 'homepage_hero_category', 'homepage_spotlight_cat1', 'homepage_spotlight_cat2', 'homepage_editors_pick_category', 'homepage_editors_pick_count', 'homepage_quick_read_count', 'homepage_quick_read_offset', 'homepage_latest_count', 'homepage_latest_offset'), true)) {
            $output[$key] = absint($value);
        } elseif ('dark_mode_default' === $key) {
            $output[$key] = in_array($value, array('auto', 'light', 'dark'), true) ? $value : 'auto';
        } elseif ('single_share_variant' === $key) {
            $output[$key] = in_array($value, array('compact', 'full'), true) ? $value : 'compact';
        } elseif ('single_share_position' === $key) {
            $output[$key] = in_array($value, array('top', 'bottom', 'both'), true) ? $value : 'top';
        } elseif (strpos($key, 'color') !== false || in_array($key, array('header_bg', 'body_bg'), true)) {
            $color = sanitize_hex_color($value);
            $output[$key] = $color ? $color : '';
        } elseif (in_array($key, array('single_newsletter_text', 'homepage_newsletter_text', 'footer_about', 'contact_address', 'consent_text', 'consent_disclosure'), true)) {
            $output[$key] = sanitize_textarea_field($value);
        } elseif (strpos($key, 'url') !== false) {
            $output[$key] = esc_url_raw($value);
        } elseif (in_array($key, array('heading_font', 'body_font'), true)) {
            $allowed_fonts = array('Epilogue', 'Inter', 'Noto Sans', 'Lora', 'Roboto', 'Open Sans', 'Merriweather');
            $output[$key] = in_array($value, $allowed_fonts, true) ? $value : 'Epilogue';
        } else {
            $output[$key] = sanitize_text_field($value);
        }
    }
    return $output;
}

/**
 * Detect whether a dedicated SEO plugin is active so the theme can avoid
 * emitting duplicate meta tags and JSON-LD.
 */
function mobilenews_seo_plugin_active()
{
    return defined('WPSEO_VERSION')
        || defined('RANK_MATH_VERSION')
        || defined('AIOSEO_VERSION')
        || defined('SEOPRESS_VERSION')
        || class_exists('The_SEO_Framework\\Load');
}

// 5. Helper Function
function mobilenews_get_option($key, $default = '')
{
    if (!function_exists('get_option')) {
        return $default;
    }
    $options = get_option('mobilenews_theme_options');
    
    // Check if key is explicitly saved in DB
    if (is_array($options) && isset($options[$key]) && $options[$key] !== '') {
        return $options[$key];
    }

    // Fallback to get_theme_mod for legacy settings
    if (function_exists('get_theme_mod')) {
        $mod1 = get_theme_mod('mobilenews_' . $key, '');
        if ($mod1 !== '') {
            return $mod1;
        }
        $mod2 = get_theme_mod($key, '');
        if ($mod2 !== '') {
            return $mod2;
        }
    }

    return $default;
}


