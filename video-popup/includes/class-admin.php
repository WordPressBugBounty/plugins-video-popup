<?php

if ( !defined('ABSPATH') ) {
    exit;
}

/**
 * Handles all WordPress admin functionality including menu pages, settings registration,
 * field display, and settings validation. Creates a centralized control panel for all
 * plugin configuration options with proper sanitization and error handling.
 * Uses singleton pattern to ensure single instance throughout the application.
 * 
 * @author   Alobaidi
 * @since    2.0.0
 */

class Video_Popup_Admin {

    private static $instance = null;
    
    /**
     * Retrieves the singleton instance of this class
     * Creates a new instance if one doesn't exist yet
     * 
     * @return Video_Popup_Admin The single instance of this class
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * constructor - intentionally empty
     * Initialization happens in the run() method instead for better control
     */
    private function __construct() {
        // No initialization here.
    }

    /**
     * Helper to get plugin constants from core class
     * Normalizes the key by trimming and converting to lowercase
     * 
     * @param string $key The constant key to retrieve
     * @return mixed|null The constant value or null if not found
     */
    private function get_const($key){
        $key = strtolower(trim($key));
        return Video_Popup_Core::plugin_consts($key) ?? null;
    }

    /**
     * Gets the utils class instance for validation helpers
     * 
     * @return Video_Popup_Utils The utils class instance
     */
    private function get_utils() {
        $utils = Video_Popup_Utils::get_instance();
        return $utils;
    }
    
    /**
     * Run the admin functionality by registering hooks
     * Sets up admin menu, registers settings and fields, and enqueues scripts
     */
    public function run() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_init', array($this, 'register_settings_fields'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_script'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_global_admin_assets'));
    }

    /**
     * Enqueues admin styles only on the plugin's settings pages
     * Checks current page and GET parameters before loading assets
     */
    public function enqueue_admin_script() {
        global $pagenow;
        if ( $pagenow != 'admin.php' ) {
            return;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reason: only checking $_GET['page'] value to verify current admin page, no data processing.
        if ( !isset($_GET['page']) || isset($_GET['page']) && $_GET['page'] != $this->get_const('plugin_id') ) {
            return;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reason: This check only reads a harmless GET flag (vp_note_got_it) to update an internal option, no sensitive or user-submitted data is processed.
        if ( isset($_GET['vp_note_got_it']) ) {
            $pending = $this->get_pending_notice();
            if ( $pending ) {
                update_option( $this->get_const('settings_key') . '_notified_version', $pending['version'] );
            }
            if ( !get_option($this->get_const('settings_key') . '_first_use') ) {
                update_option($this->get_const('settings_key') . '_first_use', 'used');
            }
        }

        wp_enqueue_style(
            $this->get_const('plugin_id') . '_vp-tooltip',
            $this->get_const('plugin_url') . 'includes/css/vp-tooltip.css',
            array(),
            $this->get_const('plugin_version')
        );

        wp_enqueue_style(
            $this->get_const('plugin_id') . '_vp-admin-style',
            $this->get_const('plugin_url') . 'includes/css/vp-admin-general-new.css',
            array(),
            $this->get_const('plugin_version')
        );

        wp_enqueue_style(
            $this->get_const('plugin_id') . '_vp-cta',
            $this->get_const('plugin_url') . 'includes/css/vp-cta.css',
            array(),
            $this->get_const('plugin_version')
        );

        // Premium CTA card "Minimize" button (loads in the head, so the minimized state shows without a flash)
        wp_enqueue_script(
            $this->get_const('plugin_id') . '_vp-cta',
            $this->get_const('plugin_url') . 'includes/js/vp-cta.js',
            array(),
            $this->get_const('plugin_version'),
            false
        );
    }
    
    /**
     * Registers admin menu and submenu pages
     */
    public function add_admin_menu() {
        $svg_icon = '<svg width="256" height="256" viewBox="7.5 6 36 36" xmlns="http://www.w3.org/2000/svg" fill="none"><defs><clipPath id="vp-menu-icon-clip"><path d="M12 11 L12 37 Q12 41 15.45 38.98 L37.55 26.02 Q41 24 37.55 21.98 L15.45 9.02 Q12 7 12 11 Z"/></clipPath></defs><g clip-path="url(#vp-menu-icon-clip)"><rect x="0" y="0" width="48" height="22.6" fill="#A7AAAD"/><rect x="0" y="25.4" width="48" height="22.6" fill="#A7AAAD"/><rect x="31" y="22" width="17" height="4" fill="#A7AAAD"/></g></svg>';

        $menu_icon = 'data:image/svg+xml;base64,' . base64_encode($svg_icon);

        add_menu_page(
            esc_html__('General Settings - Video Popup', 'video-popup'),
            esc_html__('Video Popup', 'video-popup'),
            'manage_options',
            $this->get_const('plugin_id'),
            '',
            $menu_icon
        );

        add_submenu_page(
            $this->get_const('plugin_id'),
            esc_html__('General Settings - Video Popup', 'video-popup'),
            esc_html__('General Settings', 'video-popup'),
            'manage_options',
            $this->get_const('plugin_id'),
            array($this, 'render_page')
        );
    }

    /**
     * Returns all admin notices indexed by version.
     * Each version contains two messages: one for new users and one for existing users.
     * To add a notice for a new release, replace the current entry with the new version and messages.
     *
     * @return array<string, array{new_user: string, existing: string}>
     */
    private function get_notices() {
        $general_settings_url = admin_url('admin.php?page=' . $this->get_const('plugin_id'));
        $opl_settings_url     = admin_url('admin.php?page=' . $this->get_const('plugin_id') . '_onpage_load');
        $reference_url        = admin_url('admin.php?page=' . $this->get_const('plugin_id') . '_shortcode');
        $display_locations_url = admin_url('admin.php?page=' . $this->get_const('plugin_id') . '_onpage_load' . '#vp_input_display_locations');
        return [
            '2.5' => [
                'new_user' => __('Welcome to Video Popup!<br>If you use a caching plugin, please clear your cache once to load the plugin script and style correctly.<br>All your existing popups will continue to work without any edits.', 'video-popup'),
                'existing' => sprintf(
                    // translators: %1$s, %3$s, %5$s and %6$s are opening link tags, %2$s is the closing link tag, %4$s is a line break
                    __('v2.5 is here! What\'s new:%4$s• Redesigned settings pages: the %1$sGeneral Settings%2$s page is now split into clear sections, and the %3$sPublic On-Page Load%2$s page has new sections with a "Jump to" menu.%4$s• %6$sDisplay Locations%2$s: "Entire Site" in the Public On-Page Load can now exclude WooCommerce pages, posts, or pages.%4$s• A new %5$sShortcode Reference%2$s page, with a "Jump to" menu and examples you can copy in one click.%4$s• Fixed: video links added to the page after it loads now open in the popup.%4$s• Fixed: a title with quotes (") no longer breaks the link created by the Video Popup Builder.%4$s• Bug fixes and improvements.%4$s%4$sAll your popups and settings are kept. Please clear your site\'s cache if you\'re using a caching plugin, so the update works correctly.', 'video-popup'),
                    '<a href="' . esc_url($general_settings_url) . '">',
                    '</a>',
                    '<a href="' . esc_url($opl_settings_url) . '">',
                    '<br>',
                    '<a href="' . esc_url($reference_url) . '">',
                    '<a href="' . esc_url($display_locations_url) . '">'
                ),
            ],
        ];
    }

    /**
     * Returns the first pending notice the user has not seen yet.
     * Determines if the user is new based on the absence of the first_use option.
     * Compares _notified_version against the notices array to find the pending notice.
     *
     * @return array{version: string, message: string}|null
     */
    private function get_pending_notice() {
        $is_new = !get_option($this->get_const('settings_key') . '_first_use');

        $notified = get_option( $this->get_const('settings_key') . '_notified_version', '0.0.0' );

        foreach ( $this->get_notices() as $version => $messages ) {
            if ( version_compare( $notified, $version, '<' ) ) {
                return [
                    'version' => $version,
                    'message' => $is_new ? $messages['new_user'] : $messages['existing'],
                ];
            }
        }
        return null;
    }

    /**
     * Enqueues the assets loaded on every admin page:
     * admin menu styles, the "Premium Version" submenu link, the update notice badge,
     * and the extra links on the Plugins page.
     *
     * @since 2.5
     * @return void
     */
    public function enqueue_global_admin_assets() {
        wp_enqueue_style(
            $this->get_const('plugin_id') . '_vp-admin-global',
            $this->get_const('plugin_url') . 'includes/css/vp-admin-global.css',
            array(),
            $this->get_const('plugin_version')
        );

        wp_enqueue_script(
            $this->get_const('plugin_id') . '_vp-admin-global',
            $this->get_const('plugin_url') . 'includes/js/vp-admin-global.js',
            array(),
            $this->get_const('plugin_version'),
            true
        );

        // Shows the "1" badge in the menu while there is an update notice the user has not seen yet
        wp_localize_script($this->get_const('plugin_id') . '_vp-admin-global', 'vpAdminGlobal', array(
            'showBadge' => $this->get_pending_notice() ? '1' : '',
        ));
    }

    /**
     * Returns default settings for the plugin
     * Used when initializing settings and as fallback values
     * 
     * @return array Default settings with their initial values
     */
    public function get_default_settings() {
        return array(
            'wrap_close' => 0,
            'no_cookie' => 0,
            'enable_js_debug' => 0,
            'editor_style' => 1
        );
    }
    
    /**
     * Registers plugin settings with WordPress
     * Creates settings if they don't exist with default values
     */
    public function register_settings() {
        $default_settings = $this->get_default_settings();
        $version_key = $this->get_const('settings_key') . '_version';
        $plugin_version = $this->get_const('plugin_version');
        
        if ( !get_option($this->get_const('settings_key')) ) {
            add_option($this->get_const('settings_key'), $default_settings);
            add_option($version_key, $plugin_version);
        } else {
            $current_settings = get_option($this->get_const('settings_key'));
            $saved_version = get_option($version_key, '0.0.0');
            if ( version_compare($saved_version, $plugin_version, '<') || count($current_settings) !== count($default_settings) ) {
                $merged_settings = wp_parse_args($current_settings, $default_settings);
                $cleaned_settings = array_intersect_key($merged_settings, $default_settings);
                update_option($this->get_const('settings_key'), $cleaned_settings);
                update_option($version_key, $plugin_version);
            }
        }

        register_setting(
            $this->get_const('settings_group'),
            $this->get_const('settings_key'),
            array(
                'sanitize_callback' => array($this, 'sanitize_settings')
            )
        );
    }

    /**
     * Registers settings fields and sections
     * Groups related settings in sections with descriptive text
     */
    public function register_settings_fields() {
        // Popup Options section: the free options first, then one promo row for each group of Premium options
        add_settings_section(
            'behavior_section',
            esc_html__('Popup Options', 'video-popup'),
            function() {
                echo '<p class="vp-settings-section-description">' . esc_html__('These options control the default behavior and privacy mode of your video popups.', 'video-popup') . '</p>';
            },
            $this->get_const('plugin_id') . '_general_behavior_settings_section'
        );

        // The free options come first
        add_settings_field(
            'wrap_close',
            esc_html__('Disable Outside Click Close', 'video-popup'),
            array($this, 'field_wrap_close_callback'),
            $this->get_const('plugin_id') . '_general_behavior_settings_section',
            'behavior_section',
            array('label_for' => 'vp_input_wrap_close', 'class' => 'vp-table-tr-custom-class')
        );

        add_settings_field(
            'no_cookie',
            esc_html__('Privacy Mode', 'video-popup'),
            array($this, 'field_no_cookie_callback'),
            $this->get_const('plugin_id') . '_general_behavior_settings_section',
            'behavior_section',
            array('label_for' => 'vp_input_no_cookie', 'class' => 'vp-table-tr-custom-class')
        );

        // Behavior (Premium): one promo row that lists the Premium behavior options, no locked fields
        add_settings_field(
            'behavior_promo',
            esc_html__('More Control Over Every Popup.', 'video-popup'),
            array($this, 'field_behavior_promo_callback'),
            $this->get_const('plugin_id') . '_general_behavior_settings_section',
            'behavior_section',
            array('label_for' => 'vp_input_behavior_promo', 'class' => 'vp-table-tr-custom-class vp-table-tr-star vp-table-tr-star-pm')
        );

        // Watermark (Premium): a promo row only, no locked fields (same design as the Promo Mode row)
        add_settings_field(
            'watermark_promo',
            esc_html__('Your Logo on Every Video. Your Brand Everywhere.', 'video-popup'),
            array($this, 'field_watermark_promo_callback'),
            $this->get_const('plugin_id') . '_general_behavior_settings_section',
            'behavior_section',
            array('label_for' => 'vp_input_watermark_promo', 'class' => 'vp-table-tr-custom-class vp-table-tr-star vp-table-tr-star-pm')
        );

        // VP Max Player (Premium): a promo row only, no locked fields (same design as the Watermark row)
        add_settings_field(
            'max_player_promo',
            esc_html__('VP Max Player. Your Brand Color on Every Video.', 'video-popup'),
            array($this, 'field_max_player_promo_callback'),
            $this->get_const('plugin_id') . '_general_behavior_settings_section',
            'behavior_section',
            array('label_for' => 'vp_input_max_player_promo', 'class' => 'vp-table-tr-custom-class vp-table-tr-star vp-table-tr-star-pm')
        );

        // Appearance (Premium): one promo row that lists the Premium appearance options, no locked fields
        add_settings_field(
            'appearance_promo',
            esc_html__('Your Popups, Your Look.', 'video-popup'),
            array($this, 'field_appearance_promo_callback'),
            $this->get_const('plugin_id') . '_general_behavior_settings_section',
            'behavior_section',
            array('label_for' => 'vp_input_appearance_promo', 'class' => 'vp-table-tr-custom-class vp-table-tr-star vp-table-tr-star-pm')
        );

        // Product Video for WooCommerce (Premium): a promo row only, no locked fields (same design as the Watermark row)
        add_settings_field(
            'product_video_promo',
            esc_html__('Product Video for WooCommerce. Right Under the Add to Cart Button.', 'video-popup'),
            array($this, 'field_product_video_promo_callback'),
            $this->get_const('plugin_id') . '_general_behavior_settings_section',
            'behavior_section',
            array('label_for' => 'vp_input_product_video_promo', 'class' => 'vp-table-tr-custom-class vp-table-tr-star vp-table-tr-star-pm')
        );

        // Utility section
        add_settings_section(
            'utility_section',
            esc_html__('Utility', 'video-popup'),
            function() {
                echo '<p class="vp-settings-section-description">' . esc_html__('Enable or disable JavaScript debug mode and the editor style.', 'video-popup') . '</p>';
            },
            $this->get_const('plugin_id') . '_general_utility_settings_section'
        );

        // JS debug checkbox
        add_settings_field(
            'enable_js_debug',
            esc_html__('Enable JS Debug Mode', 'video-popup'),
            array($this, 'field_enable_js_debug_callback'),
            $this->get_const('plugin_id') . '_general_utility_settings_section',
            'utility_section',
            array('label_for' => 'vp_input_enable_js_debug', 'class' => 'vp-table-tr-custom-class')
        );

        // Enable editor style checkbox
        add_settings_field(
            'editor_style',
            esc_html__('Enable Editor Style', 'video-popup'),
            array($this, 'field_editor_style_callback'),
            $this->get_const('plugin_id') . '_general_utility_settings_section',
            'utility_section',
            array('label_for' => 'vp_input_editor_style', 'class' => 'vp-table-tr-custom-class')
        );
    }

    /**
     * Sanitizes and validates submitted settings
     * Ensures all values meet expected formats and constraints
     * 
     * @param array $input Raw settings input from form submission
     * @return array Sanitized settings with defaults applied for missing values
     */
    public function sanitize_settings($input) {
        $sanitized = array();
        $defaults = $this->get_default_settings();

        $utils = $this->get_utils();

        // Verify nonce
        if ( !isset($_POST[$this->get_const('settings_nonce')]) || 
            !wp_verify_nonce(
                sanitize_key($_POST[$this->get_const('settings_nonce')]), 
                $this->get_const('settings_action')
            )) {
            add_settings_error(
                $this->get_const('settings_key'),
                'settings_error',
                esc_html__('Security check failed. Please try saving the settings again. If the problem persists, log out then log back in and try again.', 'video-popup'),
                'error'
            );
            return get_option($this->get_const('settings_key'), $defaults);
        }
        
        $sanitized['wrap_close'] = isset($input['wrap_close']) ? $utils->validate_checkbox($input['wrap_close']) : 0;
        $sanitized['no_cookie'] = isset($input['no_cookie']) ? $utils->validate_checkbox($input['no_cookie']) : 0;

        $sanitized['enable_js_debug'] = isset($input['enable_js_debug']) ? $utils->validate_checkbox($input['enable_js_debug']) : 0;
        $sanitized['editor_style'] = isset($input['editor_style']) ? $utils->validate_checkbox($input['editor_style']) : 0;

        add_settings_error(
            $this->get_const('settings_key'),
            'settings_updated',
            esc_html__('Settings saved! If changes are not showing on your site, please clear your cache.', 'video-popup'),
            'updated'
        );

        return wp_parse_args($sanitized, $defaults);
    }

    /**
     * Appearance (Premium): one promo row that lists the Premium appearance options
     * (the same design as the Watermark row), instead of four locked fields.
     */
    public function field_appearance_promo_callback($args) {
        ?>
        <div class="vp-promo-mode-preview" id="vp_input_appearance_promo">
            <?php $this->get_utils()->get_promo_toggle(); ?>
            <p class="vp-option-tagline"><strong><?php esc_html_e('With the Premium Version, you can make every popup match your site:', 'video-popup'); ?></strong></p>
            <p class="vp-option-tagline" id="vp_input_width_size"><strong><span class="vp-pm-hl"><?php esc_html_e('Width Size:', 'video-popup'); ?></span> <?php esc_html_e('a custom popup width in pixels (px), percentages (%), or viewport width (vw).', 'video-popup'); ?></strong></p>
            <p class="vp-option-tagline" id="vp_input_height_size"><strong><span class="vp-pm-hl"><?php esc_html_e('Height Size:', 'video-popup'); ?></span> <?php esc_html_e('a custom popup height in pixels (px), percentages (%), or viewport height (vh), or a 16:9 aspect ratio.', 'video-popup'); ?></strong></p>
            <p class="vp-option-tagline" id="vp_input_overlay_color"><strong><span class="vp-pm-hl"><?php esc_html_e('Overlay Color:', 'video-popup'); ?></span> <?php esc_html_e('any color for the background behind the popup.', 'video-popup'); ?></strong></p>
            <p class="vp-option-tagline" id="vp_input_overlay_opacity"><strong><span class="vp-pm-hl"><?php esc_html_e('Overlay Opacity:', 'video-popup'); ?></span> <?php esc_html_e('from 0 (fully transparent) to 100 (fully opaque), and a blur backdrop effect with a low opacity.', 'video-popup'); ?></strong></p>

            <div class="vp-promo-unlock-wrap">
                <a href="https://videopopup.net/?utm_source=plugin&utm_medium=ap_unlock_link&utm_campaign=general_settings_page#get-premium" target="_blank" class="vp-promo-unlock">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 9.9-1"/></svg>
                    <?php esc_html_e('Unlock All Premium Features', 'video-popup'); ?>
                </a>
                <a href="https://videopopup.net/try-premium/" target="_blank" class="vp-promo-demos"><?php esc_html_e('Try Premium for Free!', 'video-popup'); ?></a>
            </div>
        </div>
        <?php
    }

    /**
     * Product Video for WooCommerce (Premium): a promo row only, no locked fields, and no code of the feature
     * (the same design as the Watermark row). The text is the same as the landing page Final CTA.
     */
    public function field_product_video_promo_callback($args) {
        ?>
        <div class="vp-promo-mode-preview" id="vp_input_product_video_promo">
            <?php $this->get_utils()->get_promo_toggle(); ?>
            <p class="vp-option-tagline">
                <strong><?php
                    printf(
                        /* translators: %1$s: "Product Video for WooCommerce", %2$s: "CTA button" (each highlighted), %3$s: opening screenshot link tag, %4$s: closing link tag */
                        esc_html__('Your WooCommerce shopper is one video away from buying. Show them your product video right under the Add to Cart button with %1$s (%3$ssee a screenshot%4$s). Then let them act without leaving the video: a %2$s that copies their coupon code, opens a WhatsApp chat for that last question, or takes them to a special offer.', 'video-popup'),
                        '<span class="vp-pm-hl">' . esc_html__('Product Video for WooCommerce', 'video-popup') . '</span>',
                        '<span class="vp-pm-hl">' . esc_html__('CTA button', 'video-popup') . '</span>',
                        '<a href="' . esc_url($this->get_const('plugin_url') . 'includes/images/screenshots/product-video-for-woocommerce.png') . '" target="_blank">',
                        '</a>'
                    );
                ?></strong>
            </p>

            <div class="vp-promo-unlock-wrap">
                <a href="https://videopopup.net/?utm_source=plugin&utm_medium=pv_unlock_link&utm_campaign=general_settings_page#get-premium" target="_blank" class="vp-promo-unlock">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 9.9-1"/></svg>
                    <?php esc_html_e('Unlock Product Video & All Premium Features', 'video-popup'); ?>
                </a>
                <a href="https://videopopup.net/try-premium/" target="_blank" class="vp-promo-demos"><?php esc_html_e('Try Product Video for Free!', 'video-popup'); ?></a>
                <a href="https://wp-time.com/product-video-for-woocommerce/" target="_blank" class="vp-promo-demos"><?php esc_html_e('Live Demo', 'video-popup'); ?></a>
            </div>
        </div>
        <?php
    }

    public function field_watermark_promo_callback($args) {
        ?>
        <div class="vp-promo-mode-preview" id="vp_input_watermark_promo">
            <?php $this->get_utils()->get_promo_toggle(); ?>
            <p class="vp-option-tagline">
                <strong><?php esc_html_e('Add your logo as a watermark on MP4 and WebM videos. Choose the image from the Media Library, the corner where it appears, and its opacity. The watermark shows on all your video popups, and you can turn it off for a specific video.', 'video-popup'); ?></strong>
            </p>

            <div class="vp-promo-unlock-wrap">
                <a href="https://videopopup.net/?utm_source=plugin&utm_medium=wm_unlock_link&utm_campaign=general_settings_page#get-premium" target="_blank" class="vp-promo-unlock">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 9.9-1"/></svg>
                    <?php esc_html_e('Unlock Watermark & All Premium Features', 'video-popup'); ?>
                </a>
                <a href="https://videopopup.net/try-premium/" target="_blank" class="vp-promo-demos"><?php esc_html_e('Try Watermark for Free!', 'video-popup'); ?></a>
                <a href="https://wp-time.com/video-popup-plugin-for-wordpress/#watermark" target="_blank" class="vp-promo-demos"><?php esc_html_e('Live Demo', 'video-popup'); ?></a>
            </div>
        </div>
        <?php
    }

    public function field_max_player_promo_callback($args) {
        ?>
        <div class="vp-promo-mode-preview" id="vp_input_max_player_promo">
            <?php $this->get_utils()->get_promo_toggle(); ?>
            <p class="vp-option-tagline">
                <strong><?php esc_html_e('Play your MP4 and WebM videos in the VP Max Player, the custom video player made for Video Popup, with three designs (Glass, Cinema, and Flat) and your own accent color. It applies to all your video popups, and you can choose a different design or color for a specific video.', 'video-popup'); ?></strong>
            </p>

            <div class="vp-promo-unlock-wrap">
                <a href="https://videopopup.net/?utm_source=plugin&utm_medium=mp_unlock_link&utm_campaign=general_settings_page#get-premium" target="_blank" class="vp-promo-unlock">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 9.9-1"/></svg>
                    <?php esc_html_e('Unlock VP Max Player & All Premium Features', 'video-popup'); ?>
                </a>
                <a href="https://videopopup.net/try-premium/" target="_blank" class="vp-promo-demos"><?php esc_html_e('Try VP Max Player for Free!', 'video-popup'); ?></a>
                <a href="https://wp-time.com/video-popup-plugin-for-wordpress/#vp-max-player" target="_blank" class="vp-promo-demos"><?php esc_html_e('Live Demo', 'video-popup'); ?></a>
            </div>
        </div>
        <?php
    }

    /**
     * Behavior (Premium): one promo row that lists the Premium behavior options
     * (the same design as the Watermark row), instead of four locked fields.
     */
    public function field_behavior_promo_callback($args) {
        ?>
        <div class="vp-promo-mode-preview" id="vp_input_behavior_promo">
            <?php $this->get_utils()->get_promo_toggle(); ?>
            <p class="vp-option-tagline"><strong><?php esc_html_e('With the Premium Version, you also get:', 'video-popup'); ?></strong></p>
            <p class="vp-option-tagline" id="vp_input_convert_video_links"><strong><span class="vp-pm-hl"><?php esc_html_e('Convert All Video Links to Video Popups:', 'video-popup'); ?></span> <?php esc_html_e('turns the video links (YouTube, Vimeo, MP4, or WebM) in your content into video popups, including old ones, with no shortcodes or manual edits.', 'video-popup'); ?></strong></p>
            <p class="vp-option-tagline" id="vp_input_dis_right_click"><strong><span class="vp-pm-hl"><?php esc_html_e('Prevent Right-Click on MP4/WebM:', 'video-popup'); ?></span> <?php esc_html_e('stops visitors from copying the direct video URL or downloading the video from the right-click menu.', 'video-popup'); ?></strong></p>
            <p class="vp-option-tagline" id="vp_input_force_mob_banner_opl"><strong><span class="vp-pm-hl"><?php esc_html_e('Banner Design on Mobile:', 'video-popup'); ?></span> <?php
                printf(
                    // translators: %1$s is opening live demo link tag, %2$s is closing link tag
                    esc_html__('turns all your On-Page Load Shortcode popups on mobile into a slim strip at the bottom of the screen, in one click (%1$slive demo%2$s).', 'video-popup'),
                    '<a href="https://wp-time.com/on-page-load-video-popup-banner-design-on-mobile-live-demo/" target="_blank">',
                    '</a>'
                );
            ?></strong></p>
            <p class="vp-option-tagline" id="vp_input_apply_aam"><strong><span class="vp-pm-hl"><?php esc_html_e('Apply Autoplay & Mute:', 'video-popup'); ?></span> <?php esc_html_e('to all your video popups at once, and turn it off anytime to return them to how they were.', 'video-popup'); ?></strong></p>

            <div class="vp-promo-unlock-wrap">
                <a href="https://videopopup.net/?utm_source=plugin&utm_medium=bh_unlock_link&utm_campaign=general_settings_page#get-premium" target="_blank" class="vp-promo-unlock">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 9.9-1"/></svg>
                    <?php esc_html_e('Unlock All Premium Features', 'video-popup'); ?>
                </a>
                <a href="https://videopopup.net/try-premium/" target="_blank" class="vp-promo-demos"><?php esc_html_e('Try Premium for Free!', 'video-popup'); ?></a>
            </div>
        </div>
        <?php
    }

    /**
     * Renders wrap close toggle switch
     * Controls outside click behavior
     * @param array $args Field arguments
     */
    public function field_wrap_close_callback($args) {
        $defaults = $this->get_default_settings();
        $options = get_option($this->get_const('settings_key'), $defaults);

        $input_id = $args && isset($args['label_for']) ? $args['label_for'] : '';

        if ( !isset($options['wrap_close']) ) {
            $options['wrap_close'] = $defaults['wrap_close'];
        }

        ?>
            <label class="vp-switch-container">
                <input class="vp-switch-input" type="checkbox" id="<?php echo esc_attr($input_id); ?>" name="<?php echo esc_attr($this->get_const('settings_key')); ?>[wrap_close]" value="1" <?php checked(1, $options['wrap_close']); ?>>
                <span class="vp-switch-slider"></span>
            </label>
            <p class="vp-option-tagline"><?php esc_html_e('Prevents popup from closing when clicking outside the video area (overlay background).', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('When this option is enabled, users must use the close button or ESC key to close the popup.', 'video-popup'); ?>">?</span>

                <br>

                <?php esc_html_e('If this option is enabled, you can override it in the basic shortcode using wc="0" (0 = disable, 1 = enable).', 'video-popup'); ?>
            </p>
        <?php
    }

    /**
     * Renders no-cookie mode toggle for GDPR compliance
     * @param array $args Field arguments
     */
    public function field_no_cookie_callback($args) {
        $defaults = $this->get_default_settings();
        $options = get_option($this->get_const('settings_key'), $defaults);

        $input_id = $args && isset($args['label_for']) ? $args['label_for'] : '';

        if ( !isset($options['no_cookie']) ) {
            $options['no_cookie'] = $defaults['no_cookie'];
        }

        ?>
            <label class="vp-switch-container">
                <input class="vp-switch-input" type="checkbox" id="<?php echo esc_attr($input_id); ?>" name="<?php echo esc_attr($this->get_const('settings_key')); ?>[no_cookie]" value="1" <?php checked(1, $options['no_cookie']); ?>>
                <span class="vp-switch-slider"></span>
            </label>
            <p class="vp-option-tagline"><?php esc_html_e('Loads YouTube and Vimeo in their privacy-enhanced mode, which reduces the cookies stored in the visitor\'s browser. Helpful for privacy laws such as GDPR. This option is for YouTube and Vimeo only.', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Direct video formats such as MP4 and WebM will not be affected by enabling or disabling this option.', 'video-popup'); ?>">?</span>

                <br>

                <?php esc_html_e('If this option is enabled, you can override it in the basic shortcode using nc="0" (0 = disable, 1 = enable).', 'video-popup'); ?>
            </p>
        <?php
    }

    /**
     * Renders JavaScript debug mode toggle
     * @param array $args Field arguments
     */
    public function field_enable_js_debug_callback($args) {
        $defaults = $this->get_default_settings();
        $options = get_option($this->get_const('settings_key'), $defaults);

        $input_id = $args && isset($args['label_for']) ? $args['label_for'] : '';

        if ( !isset($options['enable_js_debug']) ) {
            $options['enable_js_debug'] = $defaults['enable_js_debug'];
        }

        ?>
            <label class="vp-switch-container">
                <input class="vp-switch-input" type="checkbox" id="<?php echo esc_attr($input_id); ?>" name="<?php echo esc_attr($this->get_const('settings_key')); ?>[enable_js_debug]" value="1" <?php checked(1, $options['enable_js_debug']); ?>>
                <span class="vp-switch-slider"></span>
            </label>
            <p class="vp-option-tagline"><?php esc_html_e('Enable this option to show debug logs in the browser console. Logs are visible only after opening a video popup link, and you must be logged in. To view them, step by step: Open your site > Click on any video popup link in your content or the one with the issue > Press F12 > Check the Console tab.', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('We recommend using Google Chrome while debugging. Note: This option does not apply to the Public On-Page Load, which has its own debug option.', 'video-popup'); ?>">?</span></p>
        <?php
    }

    /**
     * Renders editor style toggle for classic editor
     * @param array $args Field arguments
     */
    public function field_editor_style_callback($args) {
        $defaults = $this->get_default_settings();
        $options = get_option($this->get_const('settings_key'), $defaults);

        $input_id = $args && isset($args['label_for']) ? $args['label_for'] : '';

        if ( !isset($options['editor_style']) ) {
            $options['editor_style'] = $defaults['editor_style'];
        }

        ?>
            <label class="vp-switch-container">
                <input class="vp-switch-input" type="checkbox" id="<?php echo esc_attr($input_id); ?>" name="<?php echo esc_attr($this->get_const('settings_key')); ?>[editor_style]" value="1" <?php checked(1, $options['editor_style']); ?>>
                <span class="vp-switch-slider"></span>
            </label>
            <p class="vp-option-tagline"><?php esc_html_e('Enable or disable the custom editor style for video popup links in the Classic Editor.', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('When this option is enabled, video popup links will appear styled in the Classic Editor to make them easier to recognize inside your content. For example: red background for YouTube popup links, blue for Vimeo, gray for MP4, and purple for WebM.', 'video-popup'); ?>">?</span></p>
        <?php
    }
    
    /**
     * Renders the admin settings page
     * Creates form with all registered settings sections and fields
     */
    public function render_page() {
        $utils = $this->get_utils();

        $opl_settings_url = admin_url('admin.php?page=' . $this->get_const('plugin_id') . '_onpage_load');
        $vp_builder_guide_url = admin_url('admin.php?page=' . $this->get_const('plugin_id') . '_builder');
        $opl_shortcode_url = admin_url('admin.php?page=' . $this->get_const('plugin_id') . '_shortcode#vp-opl-shortcode');

        $pending = $this->get_pending_notice();
        if ( $pending ) {
            $got_it_link = admin_url(
                'admin.php?page=' . $this->get_const('plugin_id') . '&vp_note_got_it=true'
            );
            $note_message = $pending['message'] . sprintf(
                '<div class="vp-got-it-note"><a href="%1$s" class="button-vp">%2$s</a></div>',
                esc_url( $got_it_link ),
                esc_html__('Got it', 'video-popup')
            );
            add_settings_error(
                $this->get_const('settings_key'),
                'settings_notice_' . $pending['version'],
                $note_message,
                'info'
            );
        }
        ?>
            <div class="wrap vp-settings-form vp-general-settings-form vp-g-settings-form">
                <?php $utils->get_cta('general_settings_page'); ?>
            </div>

            <div class="wrap vp-settings-form vp-general-settings-form vp-g-settings-form">

                <div class="vp-settings-header">
                    <h1><?php esc_html_e('General Settings', 'video-popup'); ?></h1>

                    <?php settings_errors($this->get_const('settings_key')); ?>
                    
                    <p><?php esc_html_e('Set up the default appearance and behavior for your video popups.', 'video-popup'); ?></p>

                    <p class="vp-settings-note">
                        <?php
                            printf(
                                // translators: %1$s, %3$s and %4$s are opening link tags, %2$s is the closing link tag
                                esc_html__('Note: These settings apply to all existing and future video popups created via the %1$sVideo Popup Builder%2$s, Basic Shortcode [video_popup], and any click-triggered popup. They do not apply to the %3$sPublic On-Page Load%2$s or %4$sOn-Page Load Shortcode%2$s, except where noted.', 'video-popup'),
                                '<a href="' . esc_url($vp_builder_guide_url) . '">',
                                '</a>',
                                '<a href="' . esc_url($opl_settings_url) . '">',
                                '<a href="' . esc_url($opl_shortcode_url) . '">'
                            );
                        ?>
                    </p>
                </div>

                <form method="post" action="options.php">
                    <?php settings_fields($this->get_const('settings_group')); ?>

                    <?php wp_nonce_field($this->get_const('settings_action'), $this->get_const('settings_nonce')); ?>

                    <div class="vp-settings-section">
                        <?php do_settings_sections($this->get_const('plugin_id') . '_general_behavior_settings_section'); ?>
                    </div>

                    <div class="vp-settings-section">
                        <?php do_settings_sections($this->get_const('plugin_id') . '_general_utility_settings_section'); ?>
                    </div>

                    <div id="vp-submit" class="vp-form-btns">
                        <div><input type="submit" name="submit" id="submit" class="button button-primary" value="<?php echo esc_attr__('Save Changes', 'video-popup'); ?>"></div>
                        <div class="vp-premium-btn">
                            <a href="https://videopopup.net/?utm_source=plugin&utm_medium=button&utm_campaign=general_settings_page#get-premium" target="_blank" class="vp-get-premium vp-button-tooltip">
                                <?php esc_html_e('Get Premium Version', 'video-popup'); ?>
                                <span class="vp-button-tooltip-text"><?php esc_html_e('Unlock every premium feature while all your existing popups keep working seamlessly. No reconfiguration. One-Time Payment. 14-Day Money Back Guarantee.', 'video-popup'); ?></span>
                            </a>
                        </div>
                    </div>

                </form>
            </div>
        <?php
    }

}
