<?php

if ( !defined('ABSPATH') ) {
    exit;
}

/**
 * Utility class with helper methods for validation and processing
 * Used throughout the plugin for consistent data handling
 * 
 * @author   Alobaidi
 * @since    2.0.0
 */

class Video_Popup_Utils {
    
    private static $instance = null;
    
    /**
     * Retrieves the singleton instance of this class
     * Creates a new instance if one doesn't exist yet
     * 
     * @return Video_Popup_Utils The single instance of this class
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * constructor - intentionally empty
     */
    private function __construct() {
        // No initialization here.
    }
    
    /**
     * Validates and standardizes checkbox value
     * 
     * @param mixed $input The input to validate
     * @return int 1 if checked, 0 if unchecked
     */
    public function validate_checkbox($input) {
        return (trim($input) == 1) ? 1 : 0;
    }

    /**
     * Normalizes the Public On-Page Load display locations
     *
     * "Entire Site (excluding WooCommerce pages)" (entire_ex_woo) is now "Entire Site" (entire)
     * plus the "Exclude WooCommerce pages" option (ex_woo), so old saved settings keep working
     * with no action from the user. If both were saved, plain "Entire Site" wins, as before.
     * The exclusions (ex_woo, ex_posts, ex_pages) work only with "Entire Site", so they are dropped without it.
     *
     * @since 2.5
     * @param array $locations Saved display locations
     * @return array Normalized display locations
     */
    public function normalize_display_locations($locations) {
        if ( !is_array($locations) ) {
            return array();
        }

        $has_entire = in_array('entire', $locations, true);

        if ( !$has_entire && in_array('entire_ex_woo', $locations, true) ) {
            $locations[] = 'entire';
            $locations[] = 'ex_woo';
            $has_entire  = true;
        }

        $exclusions = array('ex_woo', 'ex_posts', 'ex_pages');
        $normalized = array();

        foreach ( $locations as $location ) {
            if ( $location === 'entire_ex_woo' ) {
                continue;
            }

            if ( !$has_entire && in_array($location, $exclusions, true) ) {
                continue;
            }

            if ( !in_array($location, $normalized, true) ) {
                $normalized[] = $location;
            }
        }

        return $normalized;
    }

    /**
     * Checks if the current location is excluded from "Entire Site"
     * (the Exclude WooCommerce pages / posts / pages options under "Entire Site")
     *
     * @since 2.5
     * @param string $location Current location type (posts, pages, woocommerce_page, etc.)
     * @param array $locations Normalized display locations
     * @return bool True if the location is excluded
     */
    public function is_excluded_from_entire_site($location, $locations) {
        $location = strtolower( (string) $location );

        if ( !is_array($locations) ) {
            return false;
        }

        if ( $location === 'posts' && in_array('ex_posts', $locations, true) ) {
            return true;
        }

        if ( $location === 'pages' && in_array('ex_pages', $locations, true) ) {
            return true;
        }

        if ( in_array('ex_woo', $locations, true) && ( $location === 'woocommerce_page' || strpos($location, 'woo_') === 0 ) ) {
            return true;
        }

        return false;
    }

    /**
     * Validates numeric input for general numbers
     * 
     * @param mixed $input Value to validate
     * @param string|int $default_value Default value if invalid
     * @return int Valid integer or default
     */
    public function validate_number($input, $default_value = '') {
        $input = trim($input);
        
        if ( strpos($input, '-') !== false || !is_numeric($input) || !preg_match('/^(0|[1-9]\d*)$/', $input) ) {
            return $default_value;
        }
        
        $input = intval($input);
        
        return $input;
    }

    /**
     * Validates boolean values with various formats
     * 
     * @param mixed $value Value to validate
     * @param bool $default_value Default value if invalid
     * @return bool Normalized boolean value
     */
    public function validate_boolean($value, $default_value = false) {
        $v = strtolower(trim((string)$value));

        if ($v === '1' || $v === 'true' || $v === 'yes') return true;
        if ($v === '0' || $v === 'false' || $v === 'no') return false;

        return $default_value;
    }

    /**
     * Checks if URL is from YouTube
     * 
     * @param string $url URL to check
     * @return bool True if YouTube URL
     */
    public function is_youtube($url) {
        return preg_match('/youtube\.com|youtu\.be|youtube\-nocookie\.com/i', trim($url));
    }

    /**
     * Checks if URL is from Vimeo
     * 
     * @param string $url URL to check
     * @return bool True if Vimeo URL
     */
    public function is_vimeo($url) {
        return preg_match('/vimeo\.com/i', trim($url));
    }

    /**
     * Checks if URL is direct video file (MP4 or WebM)
     * 
     * @param string $url URL to check
     * @return bool True if direct video file
     */
    public function is_direct_video($url){
        return preg_match('/\.(mp4|webm)(\?.*)?$/i', trim($url));
    }

    /**
     * Validates video URL for supported formats
     * 
     * @param string $url URL to validate
     * @return string|false Valid escaped URL or false if invalid
     */
    public function validate_url($url) {
        $url = trim($url);

        if ( empty($url) || !$url ) return false;

        if ( filter_var($url, FILTER_VALIDATE_URL) ) {

            if ( !$this->is_youtube($url) && !$this->is_vimeo($url) && !$this->is_direct_video($url) ) {
                return false;
            }

            $url = rtrim($url, '/');
            return esc_url_raw($url);
        }

        return false;
    }

    /**
     * Extracts video ID from YouTube or Vimeo URL
     * 
     * @param string $url Video URL
     * @param string $video_type Type of video (youtube or vimeo)
     * @return string|false Video ID or false if not found
     */
    public function get_video_id($url, $video_type = 'youtube') {
        if ( $this->validate_url($url) ) {
            
            if ( strtolower($video_type) == 'youtube' && $this->is_youtube($url) ) {
                if ( preg_match('/(?:youtube\.com\/(?:watch\?v=|embed\/|v\/|shorts\/)|youtu\.be\/|youtube-nocookie\.com\/(?:watch\?v=|embed\/|v\/)|m\.youtube\.com\/watch\?v=)([^&\n?#]+)/', $url, $matches) ) {
                    return $matches[1] ? trim($matches[1]) : false;
                }
            }

            if ( strtolower($video_type) == 'vimeo' && $this->is_vimeo($url) ) {
                if ( preg_match('/vimeo\.com\/(?:channels\/[^\/]+\/|video\/)?(\d+)(?:\/|\?|$)/', $url, $matches) ) {
                    return $matches[1] ? trim($matches[1]) : false;
                }
            }

        }

        return false;
    }

    /**
     * Renders the Minimize / Expand button of a Premium promo row (the same look as the CTA card button)
     * Prints the button markup directly. The state of each row is saved in a cookie by includes/js/vp-cta.js.
     *
     * @return void
     */
    public function get_promo_toggle(){
        ?>
            <button type="button" class="vp-promo-toggle" aria-expanded="true" data-label-min="<?php esc_attr_e('Minimize', 'video-popup'); ?>" data-label-max="<?php esc_attr_e('Expand', 'video-popup'); ?>" title="<?php esc_attr_e('Minimize', 'video-popup'); ?>" aria-label="<?php esc_attr_e('Minimize', 'video-popup'); ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 15l6-6 6 6"/></svg>
            </button>
        <?php
    }

    /**
     * Renders the Premium Version call-to-action (CTA) card
     * Prints the card markup directly (no return value) with links to purchase,
     * the free demo, Promo Mode live demos, and the FAQ on videopopup.net / wp-time.com
     *
     * @param string $page Identifier of the admin page showing the CTA. Used as the
     *                     utm_campaign value in the purchase and FAQ links
     *                     (e.g. 'guide_builder_page'). Default 'video_popup'.
     * @return void
     */
    public function get_cta($page = 'video_popup'){
        // Two versions of the card text (a simple A/B test): the WooCommerce version (the same text as the
        // landing page Final CTA) on the Builder Guide and Shortcode Reference pages, and the general version
        // on the General Settings and Public On-Page Load pages. The links already carry the page name (utm_campaign) to compare them.
        $woo_version = in_array($page, array('guide_builder_page', 'shortcode_rf_page'), true);
        ?>
            <div class="vp-cta">
                    <div class="vp-cta-card">

                        <button type="button" class="vp-cta-toggle" aria-expanded="true" data-label-min="<?php esc_attr_e('Minimize', 'video-popup'); ?>" data-label-max="<?php esc_attr_e('Expand', 'video-popup'); ?>" title="<?php esc_attr_e('Minimize', 'video-popup'); ?>" aria-label="<?php esc_attr_e('Minimize', 'video-popup'); ?>">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 15l6-6 6 6"/></svg>
                        </button>

                        <div class="vp-cta-main">
                            <div class="vp-cta-head">
                                <div class="vp-cta-logo">
                                    <svg viewBox="4 4 40 40" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                        <defs>
                                            <clipPath id="vpCtaClip"><path d="M12 11 L12 37 Q12 41 15.45 38.98 L37.55 26.02 Q41 24 37.55 21.98 L15.45 9.02 Q12 7 12 11 Z"/></clipPath>
                                        </defs>
                                        <g clip-path="url(#vpCtaClip)">
                                            <polygon points="0,0 48,0 48,24 0,24" fill="#0A72EE"/>
                                            <polygon points="0,24 48,24 48,48 0,48" fill="#8BC1FF"/>
                                        </g>
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="vp-cta-title"><?php esc_html_e('Video Popup', 'video-popup'); ?> <span><?php esc_html_e('Premium', 'video-popup'); ?></span></h3>
                                    <p class="vp-cta-sub"><?php esc_html_e('Turn Viewers Into Customers.', 'video-popup'); ?></p>
                                </div>
                            </div>

                            <div class="vp-cta-offer">
                                <?php if ( $woo_version ) : ?>
                                <span><?php esc_html_e('Your Product Photos Start the Story. Let Video Close the Sale.', 'video-popup'); ?></span>
                                <?php else : ?>
                                <span><?php esc_html_e('Your videos already get views. Premium turns them into sales, leads, and WhatsApp orders.', 'video-popup'); ?></span>
                                <?php endif; ?>
                            </div>

                            <p class="vp-cta-note">
                                <?php
                                if ( $woo_version ) {
                                    // The WooCommerce version: the same text as the landing page Final CTA
                                    printf(
                                        /* translators: %1$s: "Product Video for WooCommerce", %2$s: "CTA button" (each highlighted), %3$s: opening screenshot link tag, %4$s: closing link tag */
                                        esc_html__('Your WooCommerce shopper is one video away from buying. Show them your product video right under the Add to Cart button with %1$s (%3$ssee a screenshot%4$s). Then let them act without leaving the video: a %2$s that copies their coupon code, opens a WhatsApp chat for that last question, or takes them to a special offer.', 'video-popup'),
                                        '<b class="vp-cta-hl">' . esc_html__('Product Video for WooCommerce', 'video-popup') . '</b>',
                                        '<b class="vp-cta-hl">' . esc_html__('CTA button', 'video-popup') . '</b>',
                                        '<a href="' . esc_url(Video_Popup_Core::plugin_consts('plugin_url') . 'includes/images/screenshots/product-video-for-woocommerce.png') . '" target="_blank">',
                                        '</a>'
                                    );
                                } else {
                                    // The general version
                                    printf(
                                        /* translators: %1$s: "CTA button", %2$s: "Watermark", %3$s: "Promo Mode", %4$s: "coupon code", %5$s: "on scroll", %6$s: "custom video player", %7$s: "Product Video" (each highlighted) */
                                        esc_html__('Add a %1$s to any video popup, on click or on page load, that opens a link, a WhatsApp chat, a phone call, or an email, or copies a %4$s. Show a page load video that closes on its own when it ends, or turn it into a video ad with %3$s. Play MP4 and WebM in a %6$s with your brand color, and add your logo with a %2$s. Open the popup %5$s, with the Fullscreen, Minimized, or mobile Banner design. Show a %7$s under the Add to Cart button.', 'video-popup'),
                                        '<b class="vp-cta-hl">' . esc_html__('CTA button', 'video-popup') . '</b>',
                                        '<b class="vp-cta-hl">' . esc_html__('Watermark', 'video-popup') . '</b>',
                                        '<b class="vp-cta-hl">' . esc_html__('Promo Mode', 'video-popup') . '</b>',
                                        '<b class="vp-cta-hl">' . esc_html__('coupon code', 'video-popup') . '</b>',
                                        '<b class="vp-cta-hl">' . esc_html__('on scroll', 'video-popup') . '</b>',
                                        '<b class="vp-cta-hl">' . esc_html__('custom video player', 'video-popup') . '</b>',
                                        '<b class="vp-cta-hl">' . esc_html__('Product Video', 'video-popup') . '</b>'
                                    );
                                }
                                ?><br>
                                <strong><?php esc_html_e('Every popup you built with the free version keeps working after the upgrade, with no edits needed!', 'video-popup'); ?></strong>
                            </p>

                            <div class="vp-cta-feats">
                                <span><?php esc_html_e('Instant Download', 'video-popup'); ?></span>
                                <span><?php esc_html_e('One-Time Payment', 'video-popup'); ?></span>
                                <span><?php esc_html_e('Trusted Since 2016', 'video-popup'); ?></span>
                            </div>
                        </div>

                        <div class="vp-cta-actions">
                            <a class="vp-cta-btn vp-cta-btn-main" href="https://videopopup.net/?utm_source=plugin&utm_medium=cta&utm_campaign=<?php echo esc_attr( sanitize_key( $page ) ); ?>#get-premium" target="_blank">
                                <?php esc_html_e('Purchase & Download', 'video-popup'); ?>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                            </a>
                            <a class="vp-cta-btn vp-cta-btn-alt vp-cta-btn-green" href="https://videopopup.net/try-premium/" target="_blank"><?php esc_html_e('Try Premium for Free!', 'video-popup'); ?></a>
                            <a class="vp-cta-btn vp-cta-btn-video" href="https://wp-time.com/video-popup-plugin-for-wordpress/#all-live-demos" target="_blank"><?php esc_html_e('Live Demos', 'video-popup'); ?></a>
                            <a class="vp-cta-btn vp-cta-btn-alt" href="https://videopopup.net/?utm_source=plugin&utm_medium=cta&utm_campaign=<?php echo esc_attr( sanitize_key( $page ) ); ?>#comparison" target="_blank"><?php esc_html_e('Free vs Premium', 'video-popup'); ?></a>
                            <a class="vp-cta-btn vp-cta-btn-alt" href="https://videopopup.net/?utm_source=plugin&utm_medium=cta&utm_campaign=<?php echo esc_attr( sanitize_key( $page ) ); ?>#faq" target="_blank"><?php esc_html_e('FAQ', 'video-popup'); ?></a>
                        </div>

                    </div>
                </div>
        <?php
    }
    
}