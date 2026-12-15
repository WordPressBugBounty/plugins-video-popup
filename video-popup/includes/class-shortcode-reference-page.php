<?php

if ( !defined('ABSPATH') ) {
    exit;
}

/**
 * Creates a dedicated admin page displaying comprehensive shortcode documentation
 * Provides examples, attribute descriptions, and usage instructions for plugin shortcodes
 * 
 * @author   Alobaidi
 * @since    2.0.0
 */

class Video_Popup_Shortcode_Reference_Page {

    private static $instance = null;
    
    /**
     * Retrieves the singleton instance of this class
     * Creates a new instance if one doesn't exist yet
     * 
     * @return Video_Popup_Shortcode_Reference_Page The single instance of this class
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * constructor - intentionally empty
     * Initialization happens in the run() method instead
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
     * Run the shortcode reference page functionality
     * Registers necessary hooks for admin menu and styles
     */
    public function run() {
        add_action('admin_menu', array($this, 'add_admin_submenu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_script'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_promo_box_assets'));
        add_action('admin_footer', array($this, 'print_promo_box'));
        add_action('wp_ajax_vp_dismiss_promo_box', array($this, 'ajax_dismiss_promo_box'));
    }

    /**
     * Adds shortcode reference submenu page to plugin menu
     * Creates documentation page accessible to users with manage_options capability
     */
    public function add_admin_submenu() {
        add_submenu_page(
            $this->get_const('plugin_id'),
            esc_html__('Shortcode Reference - Video Popup', 'video-popup'),
            esc_html__('Shortcode Reference', 'video-popup'),
            'manage_options',
            $this->get_const('plugin_id') . '_shortcode',
            array($this, 'render_page')
        );

        if ( current_user_can( 'manage_options' ) ) {
            global $submenu;
            $parent = $this->get_const('plugin_id');

            $submenu[$parent][] = array(
                '<span class="dashicons dashicons-star-filled"></span> ' . esc_html__('Promo Mode', 'video-popup'),
                'manage_options',
                admin_url('admin.php?page=' . $parent . '_onpage_load#vp-sec-promo'),
                '',
                'vp-promo-menu-item'
            );

            $submenu[$parent][] = array(
                '<span class="dashicons dashicons-star-filled"></span> ' . esc_html__('Premium Version', 'video-popup'),
                'manage_options',
                'https://videopopup.net/?utm_source=plugin&utm_medium=admin-menu&utm_campaign=submenu#get-premium',
                '',
                'vp-premium-menu-item'
            );
        }
    }

    /**
     * Enqueues CSS styles for shortcode reference page
     * Loads tooltip and custom styling only on the plugin's reference page
     */
    public function enqueue_admin_script() {
        global $pagenow;
        if ( $pagenow != 'admin.php' ) {
            return;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reason: only checking $_GET['page'] value to verify current admin page, no data processing.
        if ( !isset($_GET['page']) || isset($_GET['page']) && $_GET['page'] != $this->get_const('plugin_id') . '_shortcode' ) {
            return;
        }

        wp_enqueue_style(
            $this->get_const('plugin_id') . '_vp-tooltip-shortcode-page',
            $this->get_const('plugin_url') . 'includes/css/vp-tooltip.css',
            array(),
            $this->get_const('plugin_version')
        );

        wp_enqueue_style(
            $this->get_const('plugin_id') . '_vp-shortcode-page-style',
            $this->get_const('plugin_url') . 'includes/css/shortcode-page-style.css',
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

        wp_enqueue_script(
            $this->get_const('plugin_id') . '_vp-shortcode-page-script',
            $this->get_const('plugin_url') . 'includes/js/shortcode-page.js',
            array(),
            $this->get_const('plugin_version'),
            true
        );

        // The sticky "Jump to" bar (the same script as the On-Page Load settings page)
        wp_enqueue_script(
            $this->get_const('plugin_id') . '_vp-shortcode-page-jump-to',
            $this->get_const('plugin_url') . 'includes/js/opl-nav-jump-to.js',
            array(),
            $this->get_const('plugin_version'),
            true
        );

        add_thickbox();
    }

    /**
     * Check whether the global admin promo box should be displayed.
     *
     * The box is shown only to users who can manage options. When a user closes
     * it, the closing time is saved in user meta, and the box stays hidden for
     * that user for 180 days.
     *
     * @since 2.5
     * @return bool
     */
    private function should_show_promo_box() {
        if ( !current_user_can('manage_options') ) {
            return false;
        }

        // Not on the plugin's own 4 pages, since they already show the Premium CTA card
        $plugin_id = $this->get_const('plugin_id');
        $plugin_pages = array(
            $plugin_id,                     // General Settings
            $plugin_id . '_builder',        // Popup Builder Guide
            $plugin_id . '_onpage_load',    // Public On-Page Load
            $plugin_id . '_shortcode',      // Shortcode Reference
        );

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reason: only reading $_GET['page'] to check the current admin page, no data processing.
        $current_page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';

        if ( $current_page && in_array($current_page, $plugin_pages, true) ) {
            return false;
        }

        $closed_at = (int) get_user_meta(get_current_user_id(), 'vp_promo_box_closed_at', true);

        if ( $closed_at && ( time() - $closed_at ) < 180 * 86400 ) {
            return false;
        }

        return true;
    }

    /**
     * Enqueue the global admin promo box assets.
     *
     * Loaded on every admin page so the box appears across the whole
     * WordPress dashboard.
     *
     * @since 2.5
     * @return void
     */
    public function enqueue_promo_box_assets() {
        if ( !$this->should_show_promo_box() ) {
            return;
        }

        wp_enqueue_style(
            $this->get_const('plugin_id') . '_vp-admin-promo-box',
            $this->get_const('plugin_url') . 'includes/css/vp-admin-promo-box.css',
            array(),
            $this->get_const('plugin_version')
        );

        wp_enqueue_script(
            $this->get_const('plugin_id') . '_vp-admin-promo-box',
            $this->get_const('plugin_url') . 'includes/js/vp-admin-promo-box.js',
            array(),
            $this->get_const('plugin_version'),
            true
        );

        wp_localize_script(
            $this->get_const('plugin_id') . '_vp-admin-promo-box',
            'vpPromoBox',
            array(
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce'   => wp_create_nonce('vp_promo_box_dismiss'),
            )
        );
    }

    /**
     * Save the time the current user closed the global admin promo box.
     *
     * Hooked to "wp_ajax_vp_dismiss_promo_box". The closing time is stored in
     * user meta, so the box stays hidden for this user across all browsers.
     *
     * @since 2.5
     * @return void
     */
    public function ajax_dismiss_promo_box() {
        check_ajax_referer('vp_promo_box_dismiss', 'nonce');

        if ( !current_user_can('manage_options') ) {
            wp_send_json_error(null, 403);
        }

        update_user_meta(get_current_user_id(), 'vp_promo_box_closed_at', time());
        wp_send_json_success();
    }

    /**
     * Print the global admin promo box markup.
     *
     * Promotes the Premium Version and its features. Hooked to "admin_footer".
     *
     * @since 2.5
     * @return void
     */
    public function print_promo_box() {
        if ( !$this->should_show_promo_box() ) {
            return;
        }
        ?>
        <div id="vp-promo-box" class="vp-promo-box" role="complementary" aria-label="<?php esc_attr_e('Video Popup Premium', 'video-popup'); ?>">
            <button type="button" class="vp-promo-box__close" aria-label="<?php esc_attr_e('Close', 'video-popup'); ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
            <span class="vp-promo-box__eyebrow"><?php esc_html_e('Available in Premium', 'video-popup'); ?></span>
            <h3 class="vp-promo-box__title"><?php esc_html_e('Turn Every Video View Into a Sale', 'video-popup'); ?></h3>
            <p class="vp-promo-box__text">
                <?php
                printf(
                    /* translators: %1$s: "CTA button", %2$s: "Watermark", %3$s: "Promo Mode", %4$s: "custom video player", %5$s: "Product Video" (each highlighted) */
                    esc_html__('Add a %1$s to any video popup, on click or on page load. Show a page load video that closes on its own when it ends, or turn it into a video ad with %3$s. Play MP4 and WebM in a %4$s with your brand color, and add your logo with a %2$s. Show a %5$s under the Add to Cart button.', 'video-popup'),
                    '<b class="vp-promo-box__hl">' . esc_html__('CTA button', 'video-popup') . '</b>',
                    '<b class="vp-promo-box__hl">' . esc_html__('Watermark', 'video-popup') . '</b>',
                    '<b class="vp-promo-box__hl">' . esc_html__('Promo Mode', 'video-popup') . '</b>',
                    '<b class="vp-promo-box__hl">' . esc_html__('custom video player', 'video-popup') . '</b>',
                    '<b class="vp-promo-box__hl">' . esc_html__('Product Video', 'video-popup') . '</b>'
                );
                ?>
            </p>
            <div class="vp-promo-box__actions">
                <!-- Live Demos: the fire gradient look, with no video icon -->
                <a class="vp-promo-box__btn vp-promo-box__btn--video" href="https://wp-time.com/video-popup-plugin-for-wordpress/#all-live-demos" target="_blank" rel="noopener noreferrer">
                    <span><?php esc_html_e('Live Demos', 'video-popup'); ?></span>
                </a>
                <a class="vp-promo-box__btn vp-promo-box__btn--green" href="https://videopopup.net/try-premium/" target="_blank" rel="noopener noreferrer">
                    <span><?php esc_html_e('Try Premium for Free!', 'video-popup'); ?></span>
                </a>
                <a class="vp-promo-box__btn" href="https://videopopup.net/?utm_source=plugin&utm_medium=admin_promo_box&utm_campaign=wp_admin#get-premium" target="_blank" rel="noopener noreferrer">
                    <span><?php esc_html_e('Get Premium', 'video-popup'); ?></span>
                </a>
            </div>
        </div>
        <?php
    }

    /**
     * Renders the shortcode reference page content
     * Displays formatted documentation with examples and tooltips
     */
    public function render_page() {
        $general_settings_url = admin_url('admin.php?page=' . $this->get_const('plugin_id'));

        $general_settings = sprintf(
            // translators: %1$s is opening link tag, %2$s is closing link tag
            esc_html__('(or value you set in %1$sgeneral settings%2$s for basic shortcode and builder)', 'video-popup'),
            '<a href="' . esc_url($general_settings_url) . '" target="_blank">',
            '</a>'
        );

        $mob_design_override_settings = sprintf(
            // translators: %1$s is opening link tag, %2$s is closing link tag
            esc_html__('(can be overridden by %1$sgeneral settings%2$s)', 'video-popup'),
            '<a href="' . esc_url($general_settings_url) . '#vp_input_force_mob_banner_opl" target="_blank">',
            '</a>'
        );

        $opl_settings_url = admin_url('admin.php?page=' . $this->get_const('plugin_id') . '_onpage_load');

        $extendlink_plugin_url = admin_url('plugin-install.php?tab=plugin-information&plugin=extend-link&TB_iframe=true&width=772&height=600');
        $preloader_plugin_url = admin_url('plugin-install.php?tab=plugin-information&plugin=the-preloader&TB_iframe=true&width=772&height=600');

        $utils = $this->get_utils();
        ?>
        <div class="wrap vp-shortcode-page" data-vp-copy="<?php esc_attr_e('Copy', 'video-popup'); ?>" data-vp-copied="<?php esc_attr_e('Copied!', 'video-popup'); ?>">

            <h1><?php esc_html_e('Shortcode Reference', 'video-popup'); ?></h1>

            <p class="vp-page-intro">
                <?php
                    printf(
                        // translators: %1$s is opening link tag, %2$s is closing link tag
                        esc_html__('On this page, you will find an explanation of the shortcode features and attributes, along with examples and their outputs. You can also find more %1$slive demos%2$s.', 'video-popup'),
                            '<a href="https://wp-time.com/video-popup-plugin-for-wordpress/#all-live-demos" target="_blank">',
                            '</a>'
                    );
                ?>
            </p>

            <!-- Table of Contents: a "Jump to" bar that sticks to the top while scrolling (js/opl-nav-jump-to.js) -->
            <nav id="vp-toc" class="vp-toc vp-ref-toc" aria-label="<?php echo esc_attr__('Table of Contents', 'video-popup'); ?>">
                <h2><?php esc_html_e('Table of Contents', 'video-popup'); ?></h2>
                <ol class="vp-toc-list">
                    <li><a href="#vp-supported-video"><?php esc_html_e('Supported Video Sources', 'video-popup'); ?></a></li>
                    <li><a href="#vp-basic-shortcode"><?php esc_html_e('Basic Shortcode', 'video-popup'); ?></a></li>
                    <li><a href="#vp-basic-attributes"><?php esc_html_e('Basic Attributes', 'video-popup'); ?></a></li>
                    <li><a href="#vp-additional-attributes"><?php esc_html_e('Additional Attributes', 'video-popup'); ?></a></li>
                    <li><strong><a href="#vp-advanced-attributes"><?php esc_html_e('Advanced Attributes', 'video-popup'); ?> <span class="vp-badge-premium"><?php esc_html_e('Premium', 'video-popup'); ?></span></a></strong></li>
                    <li><strong><a href="#vp-product-video"><?php esc_html_e('Product Video for WooCommerce', 'video-popup'); ?> <span class="vp-badge-premium"><?php esc_html_e('Premium', 'video-popup'); ?></span></a></strong></li>
                    <li><strong><a href="#vp-opl-shortcode"><?php esc_html_e('On-Page Load Shortcode', 'video-popup'); ?> <span class="vp-badge-premium"><?php esc_html_e('Premium', 'video-popup'); ?></span></a></strong></li>
                    <li><strong><a href="#vp-promo-mode"><?php esc_html_e('Promo Mode Attributes for On-Page Load Shortcode', 'video-popup'); ?> <span class="vp-badge-premium"><?php esc_html_e('Premium', 'video-popup'); ?></span></a></strong></li>
                    <li><a href="#vp-common-mistakes"><?php esc_html_e('Common Mistakes in Shortcode Usage', 'video-popup'); ?></a></li>
                    <li><a href="#vp-more-plugins"><?php esc_html_e('You May Also Like – From Our Plugins', 'video-popup'); ?></a></li>
                </ol>
            </nav>

            <!-- Supported Video Sources -->
            <div id="vp-supported-video" class="vp-section">
                <h2><?php esc_html_e('Supported Video Sources', 'video-popup'); ?></h2>
                <div class="vp-table-wrapper">
                    <table class="vp-list-table">
                        <tr>
                            <th><?php esc_html_e('Platform', 'video-popup'); ?></th>
                            <th><?php esc_html_e('Supported URL Formats', 'video-popup'); ?></th>
                        </tr>
                        <tr>
                            <td>YouTube</td>
                            <td><code class="vp-mb-8">https://www.youtube.com/watch?v=VIDEO_ID</code><br><code class="vp-mb-8">https://youtu.be/VIDEO_ID</code><br><code>https://www.youtube.com/shorts/VIDEO_ID</code></td>
                        </tr>
                        <tr>
                            <td>Vimeo</td>
                            <td><code class="vp-mb-8">https://vimeo.com/VIDEO_ID</code><br><code>https://vimeo.com/channels/channelName/VIDEO_ID</code></td>
                        </tr>
                        <tr>
                            <td><?php esc_html_e('Direct Video (MP4 or WebM only)', 'video-popup'); ?></td>
                            <td><code class="vp-mb-8">https://example.com/my-video.mp4</code><br><code>https://example.com/my-video.webm</code></td>
                        </tr>
                    </table>

                    <p><em><?php esc_html_e('For YouTube and Vimeo, it doesn\'t matter if your URL contains extra content after the video ID; anything after the ID will be ignored automatically. This rule and the formats explained above apply to the entire Video Popup plugin, not just to shortcodes.', 'video-popup'); ?></em></p>
                </div>
            </div>

            <!-- Basic Usage -->
            <div id="vp-basic-shortcode" class="vp-section">
                <h2><?php esc_html_e('Basic Shortcode', 'video-popup'); ?></h2>

                <p><?php esc_html_e('The basic shortcode allows you to create video popup links, just like the ones created by the Video Popup Builder in the Classic Editor. It serves as an alternative solution for websites that do not support the Classic Editor, and it is a perfect solution for Gutenberg and page builders.', 'video-popup'); ?></p>

                <p><strong><?php esc_html_e('Basic Usage:', 'video-popup'); ?></strong></p>
                <textarea class="vp-code-sample vp-code-h45" readonly data-vp-select>[video_popup url="https://www.youtube.com/watch?v=VIDEO_ID" text="Watch My Video"]</textarea>

                <p><strong><?php esc_html_e('Example:', 'video-popup'); ?></strong></p>
                <textarea class="vp-code-sample vp-code-h45 vp-mb-15" readonly data-vp-select>[video_popup url="https://www.youtube.com/watch?v=LKr45mThAJU" text="Watch My Video" title="This is my first video!"]</textarea>
                <p><strong><?php esc_html_e('Output:', 'video-popup'); ?></strong> <?php esc_html_e('a clickable link', 'video-popup'); ?></p>
                <textarea class="vp-code-sample vp-code-h45 vp-mb-0" readonly data-vp-select><?php echo esc_attr('<a href="https://www.youtube.com/watch?v=LKr45mThAJU" class="vp-a" title="This is my first video!">Watch My Video</a>'); ?></textarea>
            </div>

            <!-- Basic Attributes -->
            <div id="vp-basic-attributes" class="vp-section">
                <h2><?php esc_html_e('Basic Attributes', 'video-popup'); ?></h2>
                <div class="vp-table-wrapper">
                    <table class="vp-list-table">
                        <thead>
                            <tr>
                                <th><?php esc_html_e('Attribute', 'video-popup'); ?></th>
                                <th><?php esc_html_e('Description', 'video-popup'); ?></th>
                                <th><?php esc_html_e('Value Type', 'video-popup'); ?></th>
                                <th><?php esc_html_e('Usage Method', 'video-popup'); ?></th>
                                <th><?php esc_html_e('Default Value', 'video-popup'); ?></th>
                                <th><?php esc_html_e('Example', 'video-popup'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><code>url</code></td>
                                <td><?php esc_html_e('Your video URL', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('YouTube, Vimeo, or direct video URL (MP4 or WebM only). YouTube Shorts links are also supported.', 'video-popup'); ?>">?</span></td>
                                <td><code>URL</code></td>
                                <td><?php esc_html_e('Enter an URL', 'video-popup'); ?></td>
                                <td><?php esc_html_e('Empty', 'video-popup') ?></td>
                                <td><code>url="https://www.youtube.com/watch?v=VIDEO_ID"</code></td>
                            </tr>
                            <tr>
                                <td><code>text</code></td>
                                <td><?php esc_html_e('Link text to display', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('The clickable text', 'video-popup'); ?>">?</span></td>
                                <td><code>text</code></td>
                                <td><?php esc_html_e('Enter any text', 'video-popup'); ?></td>
                                <td><code>Video</code></td>
                                <td><code>text="Click to watch"</code></td>
                            </tr>
                            <tr>
                                <td><code>auto</code></td>
                                <td><?php esc_html_e('Autoplay control', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Video starts playing automatically when the popup opens. Please note, autoplay may not work unless the mute option is enabled. However, on mobile phones and tablets, autoplay may not work even when the mute option is enabled, or it may behave inconsistently, working sometimes and failing at other times, due to browser autoplay policies.', 'video-popup'); ?>">?</span></td>
                                <td><code>number</code></td>
                                <td><?php esc_html_e('1 = disable, and 2 = enable', 'video-popup'); ?></td>
                                <td><code>2</code> <?php esc_html_e('(autoplay)', 'video-popup'); ?></td>
                                <td><code class="vp-mb-5">auto="1"</code> <?php esc_html_e('(disabling autoplay)', 'video-popup'); ?><br><code>auto="2"</code> <?php esc_html_e('(enabling autoplay)', 'video-popup'); ?></td>
                            </tr>
                            <tr>
                                <td><code>mute</code></td>
                                <td><?php esc_html_e('Mute video sound', 'video-popup'); ?></td>
                                <td><code>number</code></td>
                                <td><?php esc_html_e('0 = disable, and 1 = enable', 'video-popup'); ?></td>
                                <td><code>0</code> <?php esc_html_e('(unmuted)', 'video-popup'); ?></td>
                                <td><code>mute="1"</code> <?php esc_html_e('(muted)', 'video-popup'); ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Additional Attributes -->
            <div id="vp-additional-attributes" class="vp-section">
                <h2><?php esc_html_e('Additional Attributes', 'video-popup'); ?></h2>
                <div class="vp-table-wrapper">
                    <table class="vp-list-table">
                        <thead>
                            <tr>
                                <th><?php esc_html_e('Attribute', 'video-popup'); ?></th>
                                <th><?php esc_html_e('Description', 'video-popup'); ?></th>
                                <th><?php esc_html_e('Value Type', 'video-popup'); ?></th>
                                <th><?php esc_html_e('Usage Method', 'video-popup'); ?></th>
                                <th><?php esc_html_e('Default Value', 'video-popup'); ?></th>
                                <th><?php esc_html_e('Example', 'video-popup'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><code>nc</code></td>
                                <td><?php esc_html_e('Enable privacy mode', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Loads YouTube and Vimeo in their privacy-enhanced mode, which reduces the cookies stored in the visitor\'s browser. Helpful for privacy laws such as GDPR. This option is for YouTube and Vimeo only.', 'video-popup'); ?>">?</span></td>
                                <td><code>number</code></td>
                                <td><?php esc_html_e('0 = disable, and 1 = enable', 'video-popup'); ?></td>
                                <?php
                                // Variable is already properly escaped, no need to escape again.
                                // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
                                ?>
                                <td><code>0</code> <?php echo $general_settings; ?></td>
                                <?php
                                // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
                                ?>
                                <td><code>nc="1"</code></td>
                            </tr>
                            <tr>
                                <td><code>wc</code></td>
                                <td><?php esc_html_e('Disable Outside Click Close', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Prevents popup from closing when clicking outside the video area (overlay background). When this option is enabled, users must use the close button or ESC key to close the popup.', 'video-popup'); ?>">?</span></td>
                                <td><code>number</code></td>
                                <td><?php esc_html_e('0 = disable, and 1 = enable', 'video-popup'); ?></td>
                                <?php
                                // Variable is already properly escaped, no need to escape again.
                                // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
                                ?>
                                <td><code>0</code> <?php echo $general_settings; ?></td>
                                <?php
                                // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
                                ?>
                                <td><code>wc="1"</code></td>
                            </tr>
                            <tr>
                                <td><code>video_image</code></td>
                                <td><?php esc_html_e('Display YouTube Video Preview Image', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Displays the YouTube video preview image as the clickable element instead of text. This option is for YouTube only. Note: If the image does not appear or a default placeholder is shown, it means the video was deleted or the image is no longer available. Additionally, if the video owner changes the image in the future, the new image may appear.', 'video-popup'); ?>">?</span></td>
                                <td><code>number</code></td>
                                <td><?php esc_html_e('0 = disable, and 1 = enable', 'video-popup'); ?></td>
                                <td><code>0</code></td>
                                <td><code>video_image="1"</code></td>
                            </tr>
                            <tr>
                                <td><code>img</code></td>
                                <td><?php esc_html_e('Custom video preview image', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Displays custom video preview image as the clickable element instead of text.', 'video-popup'); ?>">?</span></td>
                                <td><code>URL</code></td>
                                <td><?php esc_html_e('Enter an image URL', 'video-popup'); ?></td>
                                <td><?php esc_html_e('Empty', 'video-popup') ?></td>
                                <td><code>img="https://example.com/thumb.jpg"</code></td>
                            </tr>
                            <tr>
                                <td><code>title</code></td>
                                <td><?php esc_html_e('Link title attribute', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Tooltip text that appears when you hover over the link.', 'video-popup'); ?>">?</span></td>
                                <td><code>text</code></td>
                                <td><?php esc_html_e('Enter any text', 'video-popup'); ?></td>
                                <td><?php esc_html_e('Empty', 'video-popup') ?></td>
                                <td><code>title="Watch full video"</code></td>
                            </tr>
                            <tr>
                                <td><code>n</code></td>
                                <td><?php esc_html_e('Add nofollow attribute', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Adds rel="nofollow" attribute to the link.', 'video-popup'); ?>">?</span></td>
                                <td><code>number</code></td>
                                <td><?php esc_html_e('0 = disable, and 1 = enable', 'video-popup'); ?></td>
                                <td><code>0</code></td>
                                <td><code>n="1"</code></td>
                            </tr>
                            <tr>
                                <td><code>p</code></td>
                                <td><?php esc_html_e('Wrap in paragraph tag', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Wraps the link in <p>.', 'video-popup'); ?>">?</span></td>
                                <td><code>number</code></td>
                                <td><?php esc_html_e('0 = disable, and 1 = enable', 'video-popup'); ?></td>
                                <td><code>0</code></td>
                                <td><code>p="1"</code></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Premium Features -->
            <div id="vp-advanced-attributes" class="vp-section">
                <h2><?php esc_html_e('Advanced Attributes', 'video-popup'); ?> <span class="vp-badge-premium"><?php esc_html_e('Premium', 'video-popup'); ?></span></h2>
                <div class="vp-table-wrapper">

                    <p><strong><?php esc_html_e('Example:', 'video-popup'); ?></strong></p>

                    <textarea class="vp-code-sample vp-code-h45" readonly data-vp-select>[video_popup url="https://www.youtube.com/watch?v=X_wyipq71s0" co="#eeeeee" op="0" minimize="left" start="02:15" video_image="1" p="1"]</textarea>

                    <p><strong><?php esc_html_e('Output:', 'video-popup'); ?></strong></p>
                    <p class="vp-mb-20"><?php esc_html_e('A clickable link with a YouTube preview image instead of text, because we used the attribute video_image="1", and the content will be wrapped in a paragraph (<p></p>) tag because we used the attribute p="1".', 'video-popup'); ?></p>
                    <?php
                    // This output is a static code example for users only. No external requests here.
                    // phpcs:disable PluginCheck.CodeAnalysis.Offloading.OffloadedContent
                    ?>
                    <textarea class="vp-code-sample vp-code-h120 vp-mb-20" readonly data-vp-select>
<?php echo esc_attr('<p class="vp-paragraph-tag">
    <a href="https://www.youtube.com/watch?v=X_wyipq71s0" class="vp-a" data-time="02:15" data-overlay="#EEEEEE" data-overlay-op="0" data-minimize="left">
        <img class="vp-img vp-yt-img" src="https://img.youtube.com/vi/X_wyipq71s0/sddefault.jpg">
    </a>
</p>'); ?></textarea>

                    <?php
                    // phpcs:enable PluginCheck.CodeAnalysis.Offloading.OffloadedContent
                    ?>

                    <p><strong><?php esc_html_e('Attributes:', 'video-popup'); ?></strong></p>
                    <table class="vp-list-table">
                        <thead>
                            <tr>
                                <th><?php esc_html_e('Attribute', 'video-popup'); ?></th>
                                <th><?php esc_html_e('Description', 'video-popup'); ?></th>
                                <th><?php esc_html_e('Value Type', 'video-popup'); ?></th>
                                <th><?php esc_html_e('Usage Method', 'video-popup'); ?></th>
                                <th><?php esc_html_e('Default Value', 'video-popup'); ?></th>
                                <th><?php esc_html_e('Example', 'video-popup'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><code>w</code></td>
                                <td><?php esc_html_e('Popup width size', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Custom popup width. Supports: pixels (e.g., 1200 or 1200px), viewport width (e.g., 80vw), and percentage (e.g., 90%). Numbers without unit default to pixels. Default width is "960px". Note: If you set a width larger than your screen width, it will be automatically resized to fit your screen width, and the larger width will appear on screens that support it. Also, if you set the width to "100%" or "100vw", the popup will not take the full screen width, it will leave appropriate spacing on the left and right sides. Min width is "150px".', 'video-popup'); ?>">?</span></td>
                                <td><code>size</code></td>
                                <td><?php esc_html_e('px, vw, or %', 'video-popup'); ?></td>
                                <?php
                                // Variable is already properly escaped, no need to escape again.
                                // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
                                ?>
                                <td><code>960px</code><br><?php echo $general_settings; ?></td>
                                <?php
                                // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
                                ?>
                                <td><code>w="1200px"</code></td>
                            </tr>
                            <tr>
                                <td><code>h</code></td>
                                <td><?php esc_html_e('Popup height size', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Custom popup height. Supports: pixels (e.g., 675 or 675px), viewport height (e.g., 80vh), and percentage (e.g., 90%). Numbers without unit default to pixels. Default height is "540px". Note: If you set a height larger than your screen height, it will be automatically resized to fit your screen height, and the larger height will appear on screens that support it. Also, If you set the height to "100%" or "100vh", the popup will not take the full screen height, it will leave appropriate spacing at the top and bottom. Min height is "84.38px".', 'video-popup'); ?>">?</span></td>
                                <td><code>size</code></td>
                                <td><?php esc_html_e('px, vh, % or 16:9', 'video-popup'); ?><br><?php esc_html_e('Read the note* below.', 'video-popup'); ?></td>
                                <?php
                                // Variable is already properly escaped, no need to escape again.
                                // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
                                ?>
                                <td><code>540px</code><br><?php echo $general_settings; ?></td>
                                <?php
                                // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
                                ?>
                                <td><code class="vp-mb-5">h="675px"</code> <?php esc_html_e('or:', 'video-popup'); ?><br><code>h="16:9"</code></td>
                            </tr>
                            <tr>
                                <td><code>co</code></td>
                                <td><?php esc_html_e('Overlay color', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Overlay color in HEX format. Examples: #000000 for black, #FFFFFF for white. Default is #000000. Note: RGB and RGBA formats cannot be used in this attribute, but the HEX color will be automatically converted to RGBA format with transparency controlled via the Overlay Opacity attribute. The close button color will automatically adjust to complement the overlay color.', 'video-popup'); ?>">?</span></td>
                                <td><code>HEX</code></td>
                                <td><?php esc_html_e('HEX color code', 'video-popup'); ?></td>
                                <?php
                                // Variable is already properly escaped, no need to escape again.
                                // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
                                ?>
                                <td><code>#000000</code><br><?php echo $general_settings; ?></td>
                                <?php
                                // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
                                ?>
                                <td><code>co="#ffffff"</code></td>
                            </tr>
                            <tr>
                                <td><code>op</code></td>
                                <td><?php esc_html_e('Overlay opacity', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Overlay transparency level: 0 = fully transparent, 100 = completely opaque. Default is 80 for semi-transparent. Only whole numbers from 0 to 100 are allowed. Decimal values like 49.50 are not allowed. Trick: For a blur backdrop effect, set overlay color to #FFFFFF (for light blur effect) or #000000 (for dark blur effect) and opacity to "20".', 'video-popup'); ?>">?</span></td>
                                <td><code>number</code></td>
                                <td><?php esc_html_e('Number between 0-100', 'video-popup'); ?></td>
                                <?php
                                // Variable is already properly escaped, no need to escape again.
                                // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
                                ?>
                                <td><code>80</code><br><?php echo $general_settings; ?></td>
                                <?php
                                // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
                                ?>
                                <td><code>op="50"</code></td>
                            </tr>
                            <tr>
                                <td><code>minimize</code></td>
                                <td><?php esc_html_e('Minimized design on the left or the right side', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Set the alignment of the minimized design. Choosing "left" or "right" applies a fixed-size layout, and any custom width (w="") or height (h="") set via attributes will be ignored. The Overlay Color (co="") will be used as the border color, and Overlay Opacity (op="") controls its transparency. You can set op="0" to hide the border completely. Other attributes, such as overlay color and opacity, will remain applied; only the layout changes. Note: On mobile phones and tablets, the minimized design will automatically switch to the Basic Design (in the On-Page Load Shortcode, to the design set via mob_design="").', 'video-popup'); ?>">?</span></td>
                                <td><code>string</code></td>
                                <td><?php esc_html_e('"left", "right", or "none"', 'video-popup'); ?></td>
                                <td><code>none</code> <?php esc_html_e('(basic design)', 'video-popup'); ?></td>
                                <td><code>minimize="left"</code></td>
                            </tr>
                            <tr>
                                <td><code>fs</code></td>
                                <td><?php
                                    printf(
                                        // translators: %1$s is opening link tag, %2$s is closing link tag
                                        esc_html__('Fullscreen Design (see a %1$slive demo%2$s)', 'video-popup'),
                                        '<a href="https://wp-time.com/on-page-load-video-popup-fullscreen-design-live-demo/" target="_blank">',
                                        '</a>'
                                    );
                                ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Displays the popup in the fullscreen design. When enabled, it overrides the minimize attribute, and any custom width (w="") or height (h="") is ignored. Note: On mobile phones and tablets, the fullscreen design will automatically switch to the Basic Design (in the On-Page Load Shortcode, to the design set via mob_design="").', 'video-popup'); ?>">?</span></td>
                                <td><code>number</code></td>
                                <td><?php esc_html_e('0 = disable, and 1 = enable', 'video-popup'); ?></td>
                                <td><code>0</code></td>
                                <td><code>fs="1"</code></td>
                            </tr>
                            <tr>
                                <td><code>dc</code></td>
                                <td><?php esc_html_e('Hide Player Controls', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Hides the player controls on YouTube, Vimeo, and supported direct video formats.', 'video-popup'); ?>">?</span></td>
                                <td><code>number</code></td>
                                <td><?php esc_html_e('0 = disable, and 1 = enable', 'video-popup'); ?></td>
                                <td><code>0</code></td>
                                <td><code>dc="1"</code></td>
                            </tr>
                            <tr>
                                <td><code>rv</code></td>
                                <td><?php esc_html_e('Limit YouTube Related Videos', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Limits related videos to show only videos from the same channel instead of all YouTube videos. Note: YouTube no longer allows completely hiding related videos since September 2018, but this option helps keep viewers within the same channel content. This option is for YouTube only.', 'video-popup'); ?>">?</span></td>
                                <td><code>number</code></td>
                                <td><?php esc_html_e('0 = disable, and 1 = enable', 'video-popup'); ?></td>
                                <td><code>0</code></td>
                                <td><code>rv="1"</code></td>
                            </tr>
                            <tr>
                                <td><code>start</code></td>
                                <td><?php esc_html_e('Start Time', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Start the video at a specific time. Supported formats: Seconds (e.g. 90), Time format (MM:SS, e.g. 01:30 or HH:MM:SS, e.g. 01:15:45), Duration format (e.g. 1m, 1m30s, 1h, 1h30s, 1h40m, or 1h15m45s). Start Time attribute now supports all video types (YouTube, Vimeo, MP4, and WebM).', 'video-popup'); ?>">?</span></td>
                                <td><code>time</code></td>
                                <td><?php esc_html_e('Seconds (e.g. 90), Time (e.g. 01:30), or Duration (e.g. 1m30s)', 'video-popup'); ?></td>
                                <td><?php esc_html_e('Empty', 'video-popup') ?></td>
                                <td><code>start="05:30"</code></td>
                            </tr>
                            <tr>
                                <td><code>end</code></td>
                                <td><?php esc_html_e('End Time', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Stop the video at a specific time. Supported formats: Seconds (e.g. 300), Time format (MM:SS, e.g. 05:00 or HH:MM:SS, e.g. 02:30:00), Duration format (e.g. 5m, 5m20s, 2h, 2h15s, 2h30m, or 2h30m10s). End Time attribute now supports all video types (YouTube, MP4, and WebM) except Vimeo, since Vimeo does not provide this feature.', 'video-popup'); ?>">?</span></td>
                                <td><code>time</code></td>
                                <td><?php esc_html_e('Seconds (e.g. 100), Time (e.g. 01:40), or Duration (e.g. 1m40s)', 'video-popup'); ?></td>
                                <td><?php esc_html_e('Empty', 'video-popup') ?></td>
                                <td><code>end="06:00"</code></td>
                            </tr>
                            <tr id="vp-click-cta-attributes">
                                <td><code>cta_text</code></td>
                                <td><?php esc_html_e('CTA button text', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Shows a call-to-action button in the popup (e.g. "Shop Now"). The button needs cta_text, plus cta_url, cta_coupon, or both. Note: in [video_popup_opl], the CTA attributes are part of Promo Mode and need promo="1" and cta="1".', 'video-popup'); ?>">?</span></td>
                                <td><code>text</code></td>
                                <td><?php esc_html_e('Any text', 'video-popup'); ?></td>
                                <td><?php esc_html_e('Empty', 'video-popup'); ?></td>
                                <td><code>cta_text="Shop Now"</code></td>
                            </tr>
                            <tr>
                                <td><code>cta_url</code></td>
                                <td><?php esc_html_e('CTA button URL', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Where the button takes the viewer. Leave it empty if the button only copies a coupon code. A full link (https://...) opens in a new tab. An anchor on the same page (e.g. #buy-now) closes the popup and jumps to that section. A phone link (tel:+966500000000) or an email link (mailto:name@example.com) opens in the same tab.', 'video-popup'); ?>">?</span></td>
                                <td><code>URL</code></td>
                                <td><?php esc_html_e('https://..., #section, tel:, or mailto:', 'video-popup'); ?></td>
                                <td><?php esc_html_e('Empty', 'video-popup'); ?></td>
                                <td><code>cta_url="#buy-now"</code></td>
                            </tr>
                            <tr>
                                <td><code>cta_coupon</code></td>
                                <td><?php esc_html_e('Coupon code the CTA button copies on click', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('The button copies this code to the clipboard and shows "Copied!". With cta_url too, the button copies the code first, then opens the link, in one click. Without cta_url, the button only copies the code.', 'video-popup'); ?>">?</span></td>
                                <td><code>text</code></td>
                                <td><?php esc_html_e('Any text (e.g. SAVE15)', 'video-popup'); ?></td>
                                <td><?php esc_html_e('Empty', 'video-popup'); ?></td>
                                <td><code>cta_coupon="SAVE15"</code></td>
                            </tr>
                            <tr>
                                <td><code>cta_time</code></td>
                                <td><?php esc_html_e('Show the CTA button after (in seconds)', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Leave empty or set it to 0 to show the button right away. Note: the countdown starts when the popup opens, not when the video starts playing, so if the viewer pauses the video, the countdown keeps going. The time is approximate.', 'video-popup'); ?>">?</span></td>
                                <td><code>number</code></td>
                                <td><?php esc_html_e('Seconds (e.g. 5)', 'video-popup'); ?></td>
                                <td><code>0</code></td>
                                <td><code>cta_time="5"</code></td>
                            </tr>
                            <tr>
                                <td><code>cta_icon</code></td>
                                <td><?php esc_html_e('CTA button icon', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('The small icon shown next to the button text. Use "none" for a plain button with no icon. The "bag" icon (shopping bag) is great for Amazon affiliate links and any online store, and the "play" icon is great for a button like "Continue watching on YouTube".', 'video-popup'); ?>">?</span></td>
                                <td><code>text</code></td>
                                <td><?php esc_html_e('external, internal, cart, whatsapp, coupon, copy, download, phone, calendar, gift, arrow, email, telegram, play, play_alt, user, star, bag, or none', 'video-popup'); ?></td>
                                <td><code>external</code></td>
                                <td><code>cta_icon="bag"</code></td>
                            </tr>
                            <tr id="vp-no-wm-attribute">
                                <td><code>no_wm</code></td>
                                <td><?php esc_html_e('Hide the watermark for this video (MP4 and WebM only)', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('The watermark is the logo you set in General Settings > Watermark, and it shows on all your MP4 and WebM video popups. Use no_wm="1" to hide it on this video only, while it keeps showing on your other videos. Works in both [video_popup] and [video_popup_opl]. For MP4 and WebM videos only.', 'video-popup'); ?>">?</span></td>
                                <td><code>number</code></td>
                                <td><?php esc_html_e('1 = hide the watermark, and 0 = show it (if you set a watermark in general settings)', 'video-popup'); ?></td>
                                <td><code>0</code><br><?php
                                    printf(
                                        // translators: %1$s is opening link tag, %2$s is closing link tag
                                        esc_html__('(shows the watermark you set in %1$sgeneral settings%2$s)', 'video-popup'),
                                        '<a href="' . esc_url($general_settings_url . '#vp_input_watermark_promo') . '" target="_blank">',
                                        '</a>'
                                    );
                                ?></td>
                                <td><code>no_wm="1"</code></td>
                            </tr>
                            <tr id="vp-player-attribute">
                                <td><code>player</code></td>
                                <td><?php esc_html_e('The VP Max Player design for this video (MP4 and WebM only)', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Use glass, cinema, or flat to show this video with the VP Max Player in that design, even if the Player Design is Default in the General Settings. Use default to show this video with the browser\'s player. Without this attribute, the video follows General Settings > VP Max Player. Works in both [video_popup] and [video_popup_opl]. YouTube and Vimeo videos keep their own players. If the player controls are hidden (dc="1"), the video shows no controls at all.', 'video-popup'); ?>">?</span></td>
                                <td><code>text</code></td>
                                <td><?php esc_html_e('glass, cinema, flat, or default (the browser\'s player)', 'video-popup'); ?></td>
                                <td><?php
                                    printf(
                                        // translators: %1$s is opening link tag, %2$s is closing link tag
                                        esc_html__('(the design you set in %1$sgeneral settings%2$s)', 'video-popup'),
                                        '<a href="' . esc_url($general_settings_url . '#vp_input_max_player_promo') . '" target="_blank">',
                                        '</a>'
                                    );
                                ?></td>
                                <td><code>player="cinema"</code></td>
                            </tr>
                            <tr id="vp-player-color-attribute">
                                <td><code>player_color</code></td>
                                <td><?php esc_html_e('The VP Max Player accent color for this video (MP4 and WebM only)', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('The accent color of the VP Max Player, for this video only. It has no effect when the video shows the browser\'s player. Works in both [video_popup] and [video_popup_opl].', 'video-popup'); ?>">?</span></td>
                                <td><code>HEX</code></td>
                                <td><?php esc_html_e('HEX color code', 'video-popup'); ?></td>
                                <td><?php
                                    printf(
                                        // translators: %1$s is opening link tag, %2$s is closing link tag
                                        esc_html__('(the accent color you set in %1$sgeneral settings%2$s)', 'video-popup'),
                                        '<a href="' . esc_url($general_settings_url . '#vp_input_max_player_promo') . '" target="_blank">',
                                        '</a>'
                                    );
                                ?></td>
                                <td><code>player_color="#0A72EE"</code></td>
                            </tr>
                            <tr id="vp-play-attribute">
                                <td><code>play_icon</code></td>
                                <td><?php esc_html_e('Show a play icon on the video image', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Adds a dark layer with a play icon on top of the image, so visitors know it is a video. Works with a custom image (img="") or the YouTube video preview image (video_image="1"). Without an image, this attribute is ignored.', 'video-popup'); ?>">?</span></td>
                                <td><code>number</code></td>
                                <td><?php esc_html_e('0 = disable, and 1 = enable', 'video-popup'); ?></td>
                                <td><code>0</code></td>
                                <td><code>play_icon="1"</code></td>
                            </tr>
                        </tbody>
                    </table>

                    <p class="vp-mt-15"><strong><?php esc_html_e('*Note:', 'video-popup'); ?></strong> <?php esc_html_e('To apply a 16:9 aspect ratio, enter "16:9" for the height attribute and a pixel value for the width attribute (e.g. 1200px). The height will be calculated automatically based on the width value.', 'video-popup'); ?></p>

                    <p class="vp-mt-15"><strong><?php esc_html_e('CTA Button Example:', 'video-popup'); ?></strong> <?php esc_html_e('An MP4 video with a "Continue on YouTube" button that shows 5 seconds after the popup opens. The countdown starts when the popup opens, not when the video starts playing, so the time is approximate.', 'video-popup'); ?></p>
                    <textarea class="vp-code-sample vp-code-h65" readonly data-vp-select>[video_popup url="https://wp-time.com/wp-content/uploads/2026/11/Preloader-Premium-Promo.mp4" mute="1" text="Watch the video" cta_text="Continue on YouTube" cta_url="https://www.youtube.com/watch?v=X_wyipq71s0" cta_time="5" cta_icon="play"]</textarea>

                    <p class="vp-mt-15"><strong><?php esc_html_e('CTA Button With a Coupon Example:', 'video-popup'); ?></strong> <?php esc_html_e('A "Get 15% Off" button that copies the coupon code SAVE15, then opens the shop page, in one click. To only copy the code, remove cta_url.', 'video-popup'); ?></p>
                    <textarea class="vp-code-sample vp-code-h65" readonly data-vp-select>[video_popup url="https://www.youtube.com/watch?v=LKr45mThAJU" mute="1" text="Watch the video" cta_text="Get 15% Off" cta_url="https://example.com/shop" cta_coupon="SAVE15" cta_icon="copy"]</textarea>

                    <p class="vp-mt-15"><strong><?php esc_html_e('Play Icon Example:', 'video-popup'); ?></strong> <?php esc_html_e('The YouTube video preview image with a dark layer and a play icon on top, so visitors know it is a video. It also works with a custom image (img="").', 'video-popup'); ?></p>
                    <textarea class="vp-code-sample vp-code-h65" readonly data-vp-select>[video_popup url="https://www.youtube.com/watch?v=LKr45mThAJU" video_image="1" play_icon="1"]</textarea>

                    <p class="vp-mt-15"><strong><?php esc_html_e('Note:', 'video-popup'); ?></strong> <?php
                        printf(
                            // translators: %1$s is opening code tag, %2$s is closing code tag
                            esc_html__('The %1$sfs="1"%2$s attribute shows the Fullscreen Design. The %1$sstart=""%2$s attribute now supports all video types (YouTube, Vimeo, MP4, and WebM), and the %1$send=""%2$s attribute now supports all of them except Vimeo, since Vimeo does not provide this feature.', 'video-popup'),
                            '<code>', '</code>'
                        );
                    ?></p>

                    <p class="vp-premium-note"><?php esc_html_e('These attributes are available in Premium.', 'video-popup'); ?> <a href="https://videopopup.net/try-premium/" target="_blank"><?php esc_html_e('Try it free', 'video-popup'); ?></a> <span aria-hidden="true">&middot;</span> <a href="https://videopopup.net/?utm_source=plugin&utm_medium=link&utm_campaign=shortcode_rf_page#get-premium" target="_blank"><?php esc_html_e('Get Premium', 'video-popup'); ?></a></p>
                </div>
            </div>

            <!-- Product Video for WooCommerce (Premium: the "Product Video" tab in the product edit screen) -->
            <div id="vp-product-video" class="vp-section">
                <h2><?php esc_html_e('Product Video for WooCommerce', 'video-popup'); ?> <span class="vp-badge-premium"><?php esc_html_e('Premium', 'video-popup'); ?></span></h2>
                <div class="vp-table-wrapper">
                    <p><?php esc_html_e('Show a video under the Add to Cart button of any WooCommerce product, with no shortcode. A button or an image opens the video in a popup, and your product images and gallery stay as they are.', 'video-popup'); ?></p>

                    <p class="vp-mt-15"><strong><?php esc_html_e('How to use it:', 'video-popup'); ?></strong> <?php
                        printf(
                            /* translators: %1$s: opening screenshot link tag, %2$s: closing link tag */
                            esc_html__('Open a product, go to the "Product Video" tab (%1$ssee a screenshot%2$s) in the Product data box, check Enable, and add a Video URL. That is all you need. Everything else is optional.', 'video-popup'),
                            '<a href="' . esc_url($this->get_const('plugin_url') . 'includes/images/screenshots/product-video-for-woocommerce.png') . '" target="_blank">',
                            '</a>'
                        );
                    ?></p>

                    <p class="vp-mt-15"><strong><?php esc_html_e('Options:', 'video-popup'); ?></strong> <?php esc_html_e('a button or an image (your own image or the YouTube video image) with a play icon, the popup design, size, and overlay, the VP Max Player and the watermark, the video start and end time, YouTube related videos, and a CTA button inside the video.', 'video-popup'); ?></p>

                    <p class="vp-mt-15"><strong><?php esc_html_e('Live Demo:', 'video-popup'); ?></strong> <a href="https://wp-time.com/product-video-for-woocommerce/" target="_blank"><?php esc_html_e('Product Video for WooCommerce Live Demo', 'video-popup'); ?></a></p>

                    <p class="vp-premium-note"><?php esc_html_e('This feature is available in Premium.', 'video-popup'); ?> <a href="https://videopopup.net/try-premium/" target="_blank"><?php esc_html_e('Try it free', 'video-popup'); ?></a> <span aria-hidden="true">&middot;</span> <a href="https://videopopup.net/?utm_source=plugin&utm_medium=link&utm_campaign=shortcode_rf_page#get-premium" target="_blank"><?php esc_html_e('Get Premium', 'video-popup'); ?></a></p>
                </div>
            </div>

            <!-- On-Page Load Shortcode -->
            <div id="vp-opl-shortcode" class="vp-section">
                <h2><?php esc_html_e('On-Page Load Shortcode', 'video-popup'); ?> <span class="vp-badge-premium"><?php esc_html_e('Premium', 'video-popup'); ?></span></h2>
                <div class="vp-table-wrapper">
                    <p>
                        <?php
                                printf(
                                    // translators: %1$s and %3$s is opening link tag, %2$s and %4$s is closing link tag
                                    esc_html__('With the %1$sPublic On-Page Load%2$s, you can set up a video to automatically show as a popup on multiple locations at once, like all posts or all pages. With the %3$sOn-Page Load Shortcode%4$s, you can show a different popup with a different video on a specific page or post. It works independently from the Public On-Page Load, giving you more flexibility to show multiple popups with different videos!', 'video-popup'),
                                    '<a href="' . esc_url($opl_settings_url) . '">',
                                    '</a>',
                                    '<a href="https://videopopup.net/documentation/#opl-shortcode" target="_blank">',
                                    '</a>'
                                );
                            ?>
                    </p>

                    <p><strong><?php esc_html_e('Live Demos:', 'video-popup'); ?></strong></p>
                    <p>
                        <?php
                                printf(
                                    // translators: %1$s is opening link tag, %2$s is closing link tag
                                    esc_html__('%1$sDemo for Single, Double, and Triple On-Page Load Video Popups%2$s', 'video-popup'),
                                    '<a href="https://wp-time.com/video-popup-plugin-for-wordpress/#s-opl-live-demos" target="_blank">',
                                    '</a>'
                                );
                            ?>
                    </p>

                    <p><strong><?php esc_html_e('Basic Usage:', 'video-popup'); ?></strong></p>
                    <textarea class="vp-code-sample vp-code-h45" readonly data-vp-select>[video_popup_opl url="https://www.youtube.com/watch?v=VIDEO_ID" mute="1"]</textarea>
                    
                    <p><strong><?php esc_html_e('Example #1:', 'video-popup'); ?></strong></p>
                    <textarea class="vp-code-sample vp-code-h45" readonly data-vp-select>[video_popup_opl url="https://www.youtube.com/watch?v=LKr45mThAJU" mute="1" co="#633941" op="75" w="1200px" h="16:9" start="26"]</textarea>
                    <p><strong><?php esc_html_e('Output #1:', 'video-popup'); ?></strong></p>
                    <p class="vp-mb-15"><?php esc_html_e('JavaScript code that shows video popup automatically.', 'video-popup'); ?></p>

                    <p><strong><?php esc_html_e('Example #2:', 'video-popup'); ?></strong></p>
                    <textarea class="vp-code-sample vp-code-h65" readonly data-vp-select>[video_popup_opl url="https://www.youtube.com/watch?v=LKr45mThAJU" mute="1" co="#633941" op="75" minimize="right" start="26" dbs="4" text="My video will show 4 seconds after the page has finished loading." p="1"]</textarea>
                    <p><strong><?php esc_html_e('Output #2:', 'video-popup'); ?></strong></p>
                    <p><?php esc_html_e('In Example #2, using the text="My video..... etc" and p="1" attributes outputs a paragraph with the text and JavaScript code that shows video popup automatically', 'video-popup'); ?></p>
                    <textarea class="vp-code-sample vp-code-h45" readonly><?php echo esc_attr('<p>My video will show 4 seconds after the page has finished loading.<script>//JavaScript code will be here...</script></p>'); ?></textarea>

                    <p><strong><?php esc_html_e('Example #3:', 'video-popup'); ?></strong></p>
                    <textarea class="vp-code-sample vp-code-h45" readonly data-vp-select>[video_popup_opl url="https://www.youtube.com/watch?v=LKr45mThAJU" mute="1" co="#633941" op="75" start="26" minimize="left" once="1"]</textarea>
                    <p><strong><?php esc_html_e('Output #3:', 'video-popup'); ?></strong></p>
                    <p><?php esc_html_e('In Example #3, using the once="1" attribute makes the popup show only once, then show it again after 1 day. You can also use the unc="1" attribute to show the popup again for you only while logged in, allowing you to test without waiting.', 'video-popup'); ?></p>

                    <p><strong><?php esc_html_e('Example #4:', 'video-popup'); ?></strong></p>
                    <textarea class="vp-code-sample vp-code-h45" readonly data-vp-select>[video_popup_opl url="https://www.youtube.com/watch?v=LKr45mThAJU" mute="1" minimize="right" scroll="37"]</textarea>
                    <p><strong><?php esc_html_e('Output #4:', 'video-popup'); ?></strong></p>
                    <p><?php esc_html_e('In Example #4, using the scroll="37" attribute makes the popup show when the visitor scrolls down to 37% of the page. When scroll="" is set to more than 0, the dbs="" attribute will be set to 0 automatically, so the popup shows right when the visitor reaches the set scroll point.', 'video-popup'); ?></p>
                    
                    <p class="vp-mt-20"><strong><?php esc_html_e('Attributes:', 'video-popup'); ?></strong></p>

                    <p><?php esc_html_e('The [video_popup_opl] shortcode also supports all attributes of the basic [video_popup] shortcode, such as auto="", mute="", w="", h="", minimize="", etc. However, it does not support title="", n="", img="", video_image="", or play_icon="" since the output is not a clickable link. In addition, it has 10 unique attributes of its own, which are listed in this table:', 'video-popup'); ?></p>
                    <table class="vp-list-table">
                        <thead>
                            <tr>
                                <th><?php esc_html_e('Attribute', 'video-popup'); ?></th>
                                <th><?php esc_html_e('Description', 'video-popup'); ?></th>
                                <th><?php esc_html_e('Value Type', 'video-popup'); ?></th>
                                <th><?php esc_html_e('Usage Method', 'video-popup'); ?></th>
                                <th><?php esc_html_e('Default Value', 'video-popup'); ?></th>
                                <th><?php esc_html_e('Example', 'video-popup'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><code>dtr</code></td>
                                <td><?php esc_html_e('Device Targeting', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Select which devices the video popup should appear on. Value examples: Use "any_mobile" to target iPhone, iPad, and Android devices only. Use "iphone" to target iPhone only, "ipad" to target iPad only, or "android" to target Android devices only. Use "apple_mob" to target iPhone and iPad only. Use "except_mobile" to target any device except mobile (will not appear on iPhone, iPad, and Android devices). Default value is "any_device".', 'video-popup'); ?>">?</span></td>
                                <td><code>string</code></td>
                                <td><?php esc_html_e('any_device | any_mobile | except_mobile | iphone | ipad | android | apple_mob', 'video-popup'); ?></td>
                                <td><code>any_device</code></td>
                                <td><code>dtr="any_mobile"</code></td>
                            </tr>
                            <tr>
                                <td><code>dbs</code></td>
                                <td><?php esc_html_e('Delay Before Show', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Set a delay in seconds before showing the video popup. Only whole numbers are allowed. If you don\'t want any delay, enter "0". Default is 1 second. Note: The delay countdown starts right after your page finishes loading. For example, if you set a 4-second delay and your page requires 5 seconds to load, the popup will show after a total of 9 seconds. If the scroll attribute is set to more than 0, dbs will be set to 0 automatically.', 'video-popup'); ?>">?</span></td>
                                <td><code>number</code></td>
                                <td><?php esc_html_e('Seconds (e.g. 5)', 'video-popup'); ?></td>
                                <td><code>1</code></td>
                                <td><code>dbs="5"</code></td>
                            </tr>
                            <tr>
                                <td><code>scroll</code></td>
                                <td><?php esc_html_e('Show on Scroll Depth', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Show the video popup when the visitor scrolls down to a set percentage of the page. The value is a percentage of the full page height, for example scroll="37" means 37% of the page. Only whole numbers from 0 to 100 are allowed, and the % sign is optional (it will be removed automatically). Set it to "0" to disable this option. Note: When this attribute is set to more than 0, the dbs attribute will be set to 0 automatically. On short pages that can\'t be scrolled, the popup will show on page load. Also, if the page opens at a scroll position that is already at or past the set percentage, for any reason, the popup will show right after the page loads. For example, when the visitor refreshes the page while in the middle of it, or opens a link that goes to a section in the middle of the page.', 'video-popup'); ?>">?</span></td>
                                <td><code>number</code></td>
                                <td><?php esc_html_e('Percentage from 0 to 100 (e.g. 37 = 37%)', 'video-popup'); ?></td>
                                <td><code>0</code></td>
                                <td><code>scroll="37"</code></td>
                            </tr>
                            <tr>
                                <td><code>fcs</code></td>
                                <td><?php esc_html_e('Apply Custom Size on Mobile', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('By default, mobile devices use an optimized size for the popup, while the custom width and height are applied on other devices. Enable this option to apply the width (w="") and height (h="") exactly as defined on all devices, including mobile. If black bars appear on the sides or top/bottom, this is caused by the size you set and the screen’s aspect ratio. This cannot be fixed automatically.', 'video-popup'); ?>">?</span></td>
                                <td><code>number</code></td>
                                <td><?php esc_html_e('0 = disable, and 1 = enable', 'video-popup'); ?></td>
                                <td><code>0</code></td>
                                <td><code>fcs="1"</code></td>
                            </tr>
                            <tr>
                                <td><code>mob_design</code></td>
                                <td><?php
                                    printf(
                                        // translators: %1$s is opening link tag, %2$s is closing link tag
                                        esc_html__('Popup Design for Mobile (see a %1$slive demo%2$s)', 'video-popup'),
                                        '<a href="https://wp-time.com/on-page-load-video-popup-banner-design-on-mobile-live-demo/" target="_blank">',
                                        '</a>'
                                    );
                                ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Controls how the popup appears on mobile phones and tablets. Use "banner" to display the video as a compact banner fixed at the bottom of the screen, keeping the rest of the page content visible and scrollable. Use "basic" to cover the screen center. This attribute also determines the fallback design when minimize="left", minimize="right", or the fullscreen design is used, since those designs are not available on mobile phones and tablets.', 'video-popup'); ?>">?</span></td>
                                <td><code>string</code></td>
                                <td><?php esc_html_e('banner | basic', 'video-popup'); ?></td>
                                <?php
                                // Variable is already properly escaped, no need to escape again.
                                // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
                                ?>
                                <td><code>basic</code> <?php echo $mob_design_override_settings; ?></td>
                                <?php
                                // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
                                ?>
                                <td><code>mob_design="banner"</code></td>
                            </tr>
                            <tr>
                                <td><code>once</code></td>
                                <td><?php esc_html_e('Show once every specified number of days', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Shows the video popup once per visitor or user based on the number of days set in the once attribute, using a cookie. For example, setting once="2" will show the popup again after 2 days for the same visitor/user. This cookie only stores whether the video popup has been shown, and does not collect any personal data.', 'video-popup'); ?>">?</span></td>
                                <td><code>number</code></td>
                                <td><?php esc_html_e('Days (e.g. 2)', 'video-popup'); ?></td>
                                <td><code>0</code></td>
                                <td><code>once="2"</code></td>
                            </tr>
                            <tr>
                                <td><code>unc</code></td>
                                <td><?php esc_html_e('Delete Cookie (useful for testing)', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('The unc attribute works together with once. It allows you to delete the saved cookie and show the popup again immediately for testing purposes. This helps confirm your settings without waiting for the set number of days. This attribute works only for administrators, editors, and authors, and does not affect other users/visitors during testing.', 'video-popup'); ?>">?</span></td>
                                <td><code>number</code></td>
                                <td><?php esc_html_e('0 = disable, and 1 = enable', 'video-popup'); ?></td>
                                <td><code>0</code></td>
                                <td><code>unc="1"</code></td>
                            </tr>
                            <tr>
                                <td><code>out</code></td>
                                <td><?php esc_html_e('Shows Outside Singular', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('By default, on-page load popups only show on singular pages (posts, pages, products, etc). Enable this to allow showing on non-singular pages if needed.', 'video-popup'); ?>">?</span></td>
                                <td><code>number</code></td>
                                <td><?php esc_html_e('0 = disable, and 1 = enable', 'video-popup'); ?></td>
                                <td><code>0</code></td>
                                <td><code>out="1"</code></td>
                            </tr>
                            <tr>
                                <td><code>msw</code></td>
                                <td><?php esc_html_e('Hide on Specific Screen Width', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Enter a screen width (in pixels) to hide the video popup on. For example: setting value to "960" will hide the video popup on screens that width or smaller. Enter "0" to show the video popup on all screen sizes. Only whole or decimal numbers allowed, without "px". Common screen widths: Small laptops & large tablets (1024px), Most tablets (768px), Mobile phones (480px). Recommended value: "960" to hide on most tablets and all phones.', 'video-popup'); ?>">?</span></td>
                                <td><code>number</code></td>
                                <td><?php esc_html_e('Pixels (e.g. 768)', 'video-popup'); ?></td>
                                <td><code>0</code></td>
                                <td><code>msw="768"</code></td>
                            </tr>
                            <tr>
                                <td><code>debug</code></td>
                                <td><?php esc_html_e('Enable JS Debug Mode', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Enable this option to show debug logs in the browser console. Logs are visible only after the popup opens, and you must be logged in. To view them, step by step: Open the page with the [video_popup_opl] shortcode > Press F12 > Check the Console tab. We recommend using Google Chrome while debugging.', 'video-popup'); ?>">?</span></td>
                                <td><code>number</code></td>
                                <td><?php esc_html_e('0 = disable, and 1 = enable', 'video-popup'); ?></td>
                                <td><code>0</code></td>
                                <td><code>debug="1"</code></td>
                            </tr>
                        </tbody>
                    </table>

                    <div id="vp-opl-faq" class="vp-settings-section vp-opl-faq-section">
                        <h2><?php esc_html_e('FAQ:', 'video-popup'); ?></h2>

                        <h3><?php esc_html_e('Question #1: Why does the On-Page Load popup only show after the page has finished loading, and not while loading?', 'video-popup'); ?></h3>

                        <p><?php esc_html_e('To ensure the Video Popup Modal is ready, as showing it while the page is loading could sometimes cause errors.', 'video-popup'); ?></p>

                        <h3><?php esc_html_e('Question #2: Can I use more than one On-Page Load Shortcode on the same post or page?', 'video-popup'); ?></h3>

                        <p><?php esc_html_e('If you want to use two, there won\'t be any conflict or errors, but the second one will be shown first. If you want the first one to show first, you can set it with no delay and the second with a delay, for example 60 seconds, using the attribute dbs="60". An example:', 'video-popup'); ?></p>

                        <textarea class="vp-code-sample vp-code-h120" readonly>[video_popup_opl url="https://www.youtube.com/watch?v=LKr45mThAJU" mute="1" minimize="left" dbs="0"] <?php esc_attr_e('// Without delay.', 'video-popup'); ?>

[video_popup_opl url="https://www.youtube.com/watch?v=LKr45mThAJU" mute="1" minimize="left" dbs="60"] <?php esc_attr_e('// a 60-second delay', 'video-popup'); ?>


<?php esc_attr_e('Note: The delay countdown starts right after your page finishes loading, not after the first popup opens. For example, if you set a 60-second delay and your page requires 5 seconds to load, the second popup will show after a total of 65 seconds.', 'video-popup'); ?></textarea>

                        <h3><?php esc_html_e('Question #3: I set up the Public On-Page Load video popup to target all posts, but at the same time I used [video_popup_opl] on a specific post to display a different video popup. Will this cause any errors or conflicts?', 'video-popup'); ?></h3>

                        <p><?php esc_html_e('There will be no errors or conflicts. Our video popup plugin is smart and designed to be flexible. The Public On-Page Load popup will show normally across all posts, but if a post also contains an On-Page Load shortcode, the faster one will be shown. For example, let’s say you configured a Public On-Page Load video for "iPhone 17 Air unboxing" and targeted all posts through Display Locations, but you also have a post with ID 5668 that contains a [video_popup_opl] shortcode with a video for "iPhone 17 Pro unboxing". When a user visits that post, only one popup video will show—the faster one, which could be either the iPhone 17 Air or iPhone 17 Pro video. If you want to ensure that the shortcode video always shows on that post (e.g. 5668), you can either set a delay for the shortcode or exclude the post ID (e.g. 5668) from the Public On-Page Load using the Never show on these IDs field, located under: Public On-Page Load > Display Settings.', 'video-popup'); ?></p>


                        <h3><?php esc_html_e('Question #4: Can I switch from [video_popup_opl] to [video_popup] or vice versa?', 'video-popup'); ?></h3>

                        <p><?php esc_html_e('Yes, you can. All you need to do is remove "_opl" from the shortcode, regardless of the attributes. Any attributes specific to [video_popup_opl], such as once="" and dbs="", will have no effect if used in [video_popup], and there will be no errors. For example:', 'video-popup'); ?></p>

                        <pre class="vp-code-sample vp-code-h105 vp-mb-20">
[video_popup<span class="vp-code-highlight">_opl</span> text="My video" url="https://www.youtube.com/watch?v=LKr45mThAJU" mute="1" once="1" dbs="5"] <?php esc_attr_e('// On-Page Load shortcode.', 'video-popup'); ?>


After removing "<span class="vp-code-highlight">_opl</span>":
[video_popup text="My video" url="https://www.youtube.com/watch?v=LKr45mThAJU" mute="1" once="1" dbs="5"] <?php esc_attr_e('// Basic shortcode.', 'video-popup'); ?>
</pre>
                    
                        <h3><?php esc_html_e('Question #5: Does the [video_popup_opl] shortcode work inside WooCommerce product content?', 'video-popup'); ?></h3>
                        <p><?php esc_html_e('Yes, it works. Both [video_popup_opl] and [video_popup] shortcodes work with any post type.', 'video-popup'); ?></p>

                        <p>
                        <?php
                            printf(
                                // translators: %1$s is opening link tag, %2$s is closing link tag
                                esc_html__('Finally, we have provided these questions based on what you might encounter while using our plugin. For more answers, see the %1$sdocumentation%2$s.', 'video-popup'),
                                '<a href="https://videopopup.net/documentation/#faq" target="_blank">',
                                '</a>'
                            );
                        ?>
                        </p>

                        <p class="vp-premium-note"><?php esc_html_e('These attributes are available in Premium.', 'video-popup'); ?> <a href="https://videopopup.net/try-premium/" target="_blank"><?php esc_html_e('Try it free', 'video-popup'); ?></a> <span aria-hidden="true">&middot;</span> <a href="https://videopopup.net/?utm_source=plugin&utm_medium=link&utm_campaign=shortcode_rf_page#get-premium" target="_blank"><?php esc_html_e('Get Premium', 'video-popup'); ?></a></p>

                    </div>

                </div>
            </div>

           <div class="vp-section" id="vp-promo-mode">
                <h2><?php esc_html_e('Promo Mode Attributes for On-Page Load Shortcode', 'video-popup'); ?> <span class="vp-badge-premium"><?php esc_html_e('Premium', 'video-popup'); ?></span></h2>
                <p>
                    <?php
                    printf(
                        // translators: %1$s is opening code tag, %2$s is closing code tag, %3$s is opening link tag, %4$s is closing link tag, %5$s is a line break
                        esc_html__('Promo Mode turns your On-Page Load video into a video ad: an optional countdown before viewers can close the popup, and a CTA button that opens a link, a WhatsApp chat, a phone call, or an email, or copies a coupon code, shown when you choose. The popup can also close itself after the countdown or when the video ends. These attributes work only with the %1$s[video_popup_opl]%2$s shortcode, so every page, post, or WooCommerce product can run its own promo.%5$sSee %3$slive demos%4$s.', 'video-popup'),
                        '<code>', '</code>',
                        '<a href="https://wp-time.com/video-popup-plugin-for-wordpress/#promo-mode-live-demos" target="_blank">',
                        '</a>',
                        '<br>'
                    );
                    ?>
                </p>
                <table class="vp-list-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Attribute', 'video-popup'); ?></th>
                            <th><?php esc_html_e('Description', 'video-popup'); ?></th>
                            <th><?php esc_html_e('Value Type', 'video-popup'); ?></th>
                            <th><?php esc_html_e('Usage Method', 'video-popup'); ?></th>
                            <th><?php esc_html_e('Default Value', 'video-popup'); ?></th>
                            <th><?php esc_html_e('Example', 'video-popup'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><code>promo</code></td>
                            <td><?php esc_html_e('Enable Promo Mode', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('All the other attributes in this table, including the CTA attributes, apply only when this one is enabled. This applies to [video_popup_opl] only. The CTA button for click popups ([video_popup]) works without Promo Mode.', 'video-popup'); ?>">?</span></td>
                            <td><code>number</code></td>
                            <td><?php esc_html_e('0 = disable, and 1 = enable', 'video-popup'); ?></td>
                            <td><code>0</code></td>
                            <td><code>promo="1"</code></td>
                        </tr>
                        <tr>
                            <td><code>promo_time</code></td>
                            <td><?php esc_html_e('Countdown (in seconds)', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Number of seconds viewers must watch before they can close the popup (e.g. 5, 10, 15, 30). Set it to 0 to run the promo without a countdown, so viewers can close it right away. If the video URL is wrong, or the video was deleted or made private (YouTube, Vimeo, MP4, or WebM), the countdown is skipped and viewers can close the popup right away.', 'video-popup'); ?>">?</span></td>
                            <td><code>number</code></td>
                            <td><?php esc_html_e('Enter a positive integer, or 0 for no countdown', 'video-popup'); ?></td>
                            <td><code>0</code> <?php esc_html_e('(no countdown)', 'video-popup'); ?></td>
                            <td><code>promo_time="10"</code></td>
                        </tr>
                        <tr>
                            <td><code>promo_event</code></td>
                            <td><?php esc_html_e('When the countdown starts', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Use "on_video_play" to start the countdown only when the video begins playing. Use "on_popup_open" to start it the moment the popup opens, regardless of whether the video has started. This attribute has no effect unless you set a countdown.', 'video-popup'); ?>">?</span></td>
                            <td><code>text</code></td>
                            <td><?php esc_html_e('on_video_play, or on_popup_open', 'video-popup'); ?></td>
                            <td><code>on_popup_open</code></td>
                            <td><code>promo_event="on_video_play"</code><br><?php esc_html_e('(recommended)', 'video-popup'); ?></td>
                        </tr>
                        <tr>
                            <td><code>promo_hide_progress</code></td>
                            <td><?php esc_html_e('Hide the countdown progress bar', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Hides the progress bar shown at the top of the popup. If you hide the bar and a countdown is set, the countdown still appears in place of the close button, which comes back once the countdown ends. Without a countdown, the bar never shows anyway.', 'video-popup'); ?>">?</span></td>
                            <td><code>number</code></td>
                            <td><?php esc_html_e('0 = disable, and 1 = enable', 'video-popup'); ?></td>
                            <td><code>0</code></td>
                            <td><code>promo_hide_progress="1"</code></td>
                        </tr>
                        <tr>
                            <td><code>promo_autoclose</code></td>
                            <td><?php esc_html_e('When the popup closes automatically', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Use "none" to leave the popup open after the countdown so the viewer closes it manually. Use "after_countdown" to close it as soon as the countdown finishes, which requires a countdown to be set. Use "after_video" to close it when the video finishes playing, whatever the countdown is set to.', 'video-popup'); ?>">?</span></td>
                            <td><code>text</code></td>
                            <td><?php esc_html_e('none, after_countdown, or after_video', 'video-popup'); ?></td>
                            <td><code>none</code> <?php esc_html_e('(manual close)', 'video-popup'); ?></td>
                            <td><code>promo_autoclose="after_video"</code></td>
                        </tr>
                        <tr>
                            <td><code>promo_cookie</code></td>
                            <td><?php esc_html_e('When the cookie is created', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Works with the "once" attribute and has no effect without it. Use "on_open" to create the cookie as soon as the popup appears. Use "after_countdown" to create it only after the countdown finishes, so a viewer who refreshes the page to skip the promo will see it again until the countdown is completed. Requires a countdown to be set.', 'video-popup'); ?>">?</span></td>
                            <td><code>text</code></td>
                            <td><?php esc_html_e('on_open, or after_countdown', 'video-popup'); ?></td>
                            <td><code>on_open</code></td>
                            <td><code>promo_cookie="after_countdown"</code></td>
                        </tr>
                        <tr>
                            <td><code>cta</code></td>
                            <td><?php esc_html_e('Enable the CTA button', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Shows a call-to-action button in the popup. The button needs button text, plus a URL for the "link" action, a coupon code for the "coupon" action, or both for the "both" action. If anything required is missing, the button will not appear.', 'video-popup'); ?>">?</span></td>
                            <td><code>number</code></td>
                            <td><?php esc_html_e('0 = disable, and 1 = enable', 'video-popup'); ?></td>
                            <td><code>0</code></td>
                            <td><code>cta="1"</code></td>
                        </tr>
                        <tr>
                            <td><code>cta_text</code></td>
                            <td><?php esc_html_e('The text shown on the button', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('For example: Shop Now, Get Offer, Learn More. The button will not appear without it.', 'video-popup'); ?>">?</span></td>
                            <td><code>text</code></td>
                            <td><?php esc_html_e('Enter any text', 'video-popup'); ?></td>
                            <td><?php esc_html_e('Empty', 'video-popup'); ?></td>
                            <td><code>cta_text="Shop Now"</code></td>
                        </tr>
                        <tr>
                            <td><code>cta_action</code></td>
                            <td><?php esc_html_e('What happens when the button is clicked', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Use "link" to open the URL on click. Use "coupon" to copy the code to the clipboard on click. Use "both" to copy the coupon first, then open the link, in one click.', 'video-popup'); ?>">?</span></td>
                            <td><code>text</code></td>
                            <td><?php esc_html_e('link, coupon, or both', 'video-popup'); ?></td>
                            <td><code>link</code></td>
                            <td><code>cta_action="both"</code></td>
                        </tr>
                        <tr>
                            <td><code>cta_url</code></td>
                            <td><?php esc_html_e('The link the button opens', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Required for the "link" and "both" actions. Tracking parameters such as UTM tags are fully supported. Promoting an external link? Linking out from the CTA button will not affect your SEO. The button is not an <a href> link and the popup is built by JavaScript, so search engines never see a link to follow. So, feel free to use an external link, or a shortened one from a URL shortener such as Bitly, TinyURL, etc. It also takes an anchor on the same page, such as cta_url="#pricing", with cta_target="self" the visitor jumps straight to your pricing table, without leaving the page. It also takes a phone link, such as cta_url="tel:+966500000000", or an email link, such as cta_url="mailto:name@example.com".', 'video-popup'); ?>">?</span></td>
                            <td><code>URL</code></td>
                            <td><?php esc_html_e('https://..., #section, tel:, or mailto:', 'video-popup'); ?></td>
                            <td><?php esc_html_e('Empty', 'video-popup'); ?></td>
                            <td><code>cta_url="https://example.com"</code></td>
                        </tr>
                        <tr>
                            <td><code>cta_target</code></td>
                            <td><?php esc_html_e('Where the link opens', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Whether the link opens in a new browser tab or the current one. Applies to any action that opens a link.', 'video-popup'); ?>">?</span></td>
                            <td><code>text</code></td>
                            <td><?php esc_html_e('blank (new tab), or self (same tab)', 'video-popup'); ?></td>
                            <td><code>blank</code></td>
                            <td><code>cta_target="self"</code></td>
                        </tr>
                        <tr>
                            <td><code>cta_coupon</code></td>
                            <td><?php esc_html_e('The code copied to the clipboard on click', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('This is separate from the button text, so the button can say something like "Copy Code" while this attribute holds the real code. Required for the "coupon" and "both" actions.', 'video-popup'); ?>">?</span></td>
                            <td><code>text</code></td>
                            <td><?php esc_html_e('Enter any text', 'video-popup'); ?></td>
                            <td><?php esc_html_e('Empty', 'video-popup'); ?></td>
                            <td><code>cta_coupon="SAVE15"</code></td>
                        </tr>
                        <tr>
                            <td><code>cta_icon</code></td>
                            <td><?php esc_html_e('The small icon shown next to the button text', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Use "none" for a plain button with no icon. The "bag" icon (shopping bag) is great for Amazon affiliate links and any online store, and the "play" icon is great for a button like "Continue watching on YouTube" or "Watch the full video".', 'video-popup'); ?>">?</span></td>
                            <td><code>text</code></td>
                            <td><?php esc_html_e('external, internal, cart, whatsapp, coupon, copy, download, phone, calendar, gift, arrow, email, telegram, play, play_alt, user, star, bag, or none', 'video-popup'); ?></td>
                            <td><code>external</code></td>
                            <td><code>cta_icon="coupon"</code></td>
                        </tr>
                        <tr>
                            <td><code>cta_time</code></td>
                            <td><?php esc_html_e('Show Button After (in seconds)', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Sets how long to wait before the button appears, counted from when the video starts playing. Leave it at 0 to show the button right away.', 'video-popup'); ?>">?</span></td>
                            <td><code>number</code></td>
                            <td><?php esc_html_e('Enter a positive integer', 'video-popup'); ?></td>
                            <td><code>0</code> <?php esc_html_e('(shows immediately)', 'video-popup'); ?></td>
                            <td><code>cta_time="3"</code></td>
                        </tr>
                    </tbody>
                </table>

                    <p class="vp-mb-5" id="promo-mode-demos-examples"><strong><?php esc_html_e('Example #1', 'video-popup'); ?> (<?php
                        printf(
                            // translators: %1$s is opening link tag, %2$s is closing link tag
                            esc_html__('see the %1$slive demo%2$s of this example', 'video-popup'),
                            '<a href="https://wp-time.com/promo-mode-live-demo-example-1/" target="_blank">',
                            '</a>'
                        );
                    ?>):</strong> <?php esc_html_e('Promo Mode only (10-second countdown), no CTA button.', 'video-popup'); ?></p>
                    <textarea class="vp-code-sample vp-code-h65 vp-mb-15" readonly data-vp-select>[video_popup_opl auto="2" mute="1" url="https://videopopup.net/try-premium/wp-content/uploads/2026/11/video-popup-premium-promo.mp4" minimize="right" promo="1" promo_time="10" promo_event="on_video_play"]</textarea>

                    <p class="vp-mb-5"><strong><?php esc_html_e('Example #2', 'video-popup'); ?> (<?php
                        printf(
                            // translators: %1$s is opening link tag, %2$s is closing link tag
                            esc_html__('see the %1$slive demo%2$s of this example', 'video-popup'),
                            '<a href="https://wp-time.com/promo-mode-live-demo-example-2/" target="_blank">',
                            '</a>'
                        );
                    ?>):</strong> <?php esc_html_e('A 15-second countdown with a link button that appears after 3 seconds.', 'video-popup'); ?></p>
                    <textarea class="vp-code-sample vp-code-h85 vp-mb-15" readonly data-vp-select>[video_popup_opl auto="2" mute="1" url="https://videopopup.net/try-premium/wp-content/uploads/2026/11/video-popup-premium-promo.mp4" minimize="left" promo="1" promo_time="15" promo_event="on_video_play" cta="1" cta_text="Learn More" cta_action="link" cta_url="https://videopopup.net/#get-premium" cta_time="3"]</textarea>

                    <p class="vp-mb-5"><strong><?php esc_html_e('Example #3', 'video-popup'); ?> (<?php
                        printf(
                            // translators: %1$s is opening link tag, %2$s is closing link tag
                            esc_html__('see the %1$slive demo%2$s of this example', 'video-popup'),
                            '<a href="https://wp-time.com/promo-mode-live-demo-example-3/" target="_blank">',
                            '</a>'
                        );
                    ?>):</strong> <?php esc_html_e('A 20-second countdown with a button that copies a coupon code to the clipboard, shown after 5 seconds.', 'video-popup'); ?></p>
                    <textarea class="vp-code-sample vp-code-h85 vp-mb-15" readonly data-vp-select>[video_popup_opl auto="2" mute="1" url="https://videopopup.net/try-premium/wp-content/uploads/2026/11/video-popup-premium-promo.mp4" minimize="right" promo="1" promo_time="20" promo_event="on_video_play" cta="1" cta_text="Copy Code" cta_action="coupon" cta_coupon="SAVE15" cta_icon="copy" cta_time="5"]</textarea>

                    <p class="vp-mb-5"><strong><?php esc_html_e('Example #4', 'video-popup'); ?> (<?php
                        printf(
                            // translators: %1$s is opening link tag, %2$s is closing link tag
                            esc_html__('see the %1$slive demo%2$s of this example', 'video-popup'),
                            '<a href="https://wp-time.com/promo-mode-live-demo-example-4/" target="_blank">',
                            '</a>'
                        );
                    ?>):</strong> <?php esc_html_e('A 20-second countdown with a button that copies a coupon code and opens your product page in one click.', 'video-popup'); ?></p>
                    <textarea class="vp-code-sample vp-code-h105 vp-mb-15" readonly data-vp-select>[video_popup_opl auto="2" mute="1" url="https://videopopup.net/try-premium/wp-content/uploads/2026/11/video-popup-premium-promo.mp4" minimize="left" promo="1" promo_time="20" promo_event="on_video_play" cta="1" cta_text="Copy Code &amp; Buy" cta_action="both" cta_url="https://videopopup.net/#get-premium" cta_coupon="SAVE15" cta_icon="copy" cta_time="5"]</textarea>

                    <p class="vp-mb-5"><strong><?php esc_html_e('Example #5', 'video-popup'); ?> (<?php
                        printf(
                            // translators: %1$s is opening link tag, %2$s is closing link tag
                            esc_html__('see the %1$slive demo%2$s of this example', 'video-popup'),
                            '<a href="https://wp-time.com/promo-mode-live-demo-example-5/" target="_blank">',
                            '</a>'
                        );
                    ?>):</strong> <?php esc_html_e('No countdown at all, so the visitor can close the popup at any time, with a button that appears after 5 seconds.', 'video-popup'); ?></p>
                    <textarea class="vp-code-sample vp-code-h85 vp-mb-15" readonly data-vp-select>[video_popup_opl auto="2" mute="1" url="https://videopopup.net/try-premium/wp-content/uploads/2026/11/video-popup-premium-promo.mp4" minimize="right" promo="1" cta="1" cta_text="Shop Now" cta_action="link" cta_url="https://videopopup.net/#get-premium" cta_time="5"]</textarea>

                    <p class="vp-mb-5"><strong><?php esc_html_e('Example #6', 'video-popup'); ?> (<?php
                        printf(
                            // translators: %1$s is opening link tag, %2$s is closing link tag
                            esc_html__('see the %1$slive demo%2$s of this example', 'video-popup'),
                            '<a href="https://wp-time.com/promo-mode-live-demo-example-6/" target="_blank">',
                            '</a>'
                        );
                    ?>):</strong> <?php esc_html_e('A 10-second countdown, and the popup closes itself after the countdown ends, so the viewer never has to close it.', 'video-popup'); ?></p>
                    <textarea class="vp-code-sample vp-code-h85 vp-mb-15" readonly data-vp-select>[video_popup_opl auto="2" mute="1" url="https://videopopup.net/try-premium/wp-content/uploads/2026/11/video-popup-premium-promo.mp4" minimize="left" promo="1" promo_time="10" promo_event="on_video_play" promo_autoclose="after_countdown"]</textarea>

                    <p class="vp-mb-5"><strong><?php esc_html_e('Example #7', 'video-popup'); ?> (<?php
                        printf(
                            // translators: %1$s is opening link tag, %2$s is closing link tag
                            esc_html__('see the %1$slive demo%2$s of this example', 'video-popup'),
                            '<a href="https://wp-time.com/promo-mode-live-demo-example-7/" target="_blank">',
                            '</a>'
                        );
                    ?>):</strong> <?php esc_html_e('A 5-second countdown, and the popup closes itself after the video ends. The visitor can close it manually after the countdown, but if they keep watching, the popup closes on its own once the video finishes.', 'video-popup'); ?></p>
                    <textarea class="vp-code-sample vp-code-h85 vp-mb-15" readonly data-vp-select>[video_popup_opl auto="2" mute="1" url="https://videopopup.net/try-premium/wp-content/uploads/2026/11/video-popup-premium-sample.mp4" minimize="right" promo="1" promo_time="5" promo_event="on_video_play" promo_autoclose="after_video"]</textarea>

                    <p class="vp-mb-5"><strong><?php esc_html_e('Example #8', 'video-popup'); ?> (<?php
                        printf(
                            // translators: %1$s is opening link tag, %2$s is closing link tag
                            esc_html__('see the %1$slive demo%2$s of this example', 'video-popup'),
                            '<a href="https://wp-time.com/promo-mode-live-demo-example-8/" target="_blank">',
                            '</a>'
                        );
                    ?>):</strong> <?php esc_html_e('A normal On-Page Load video that closes itself. No countdown and no CTA button, so the popup simply closes as soon as the video finishes, and the visitor can still close it at any time.', 'video-popup'); ?></p>
                    <textarea class="vp-code-sample vp-code-h65 vp-mb-15" readonly data-vp-select>[video_popup_opl auto="2" mute="1" url="https://videopopup.net/try-premium/wp-content/uploads/2026/11/video-popup-premium-sample.mp4" minimize="left" promo="1" promo_autoclose="after_video"]</textarea>

                    <p class="vp-mb-5"><strong><?php esc_html_e('Example #9', 'video-popup'); ?> (<?php
                        printf(
                            // translators: %1$s is opening link tag, %2$s is closing link tag
                            esc_html__('see the %1$slive demo%2$s of this example', 'video-popup'),
                            '<a href="https://wp-time.com/promo-mode-live-demo-example-9/" target="_blank">',
                            '</a>'
                        );
                    ?>):</strong> <?php esc_html_e('A fullscreen video ad with a 10-second countdown that shows only once every 7 days for the same visitor, with a WhatsApp order button that appears after 5 seconds (replace "YOUR-NUMBER-HERE" with your phone number). This example uses promo_cookie="after_countdown": the cookie that hides the popup for 7 days is saved only when the 10-second countdown ends, not when the popup opens. This makes sure the visitor watched the full countdown before the popup is hidden. If they leave the page before the countdown ends, no cookie is saved, and the popup shows again on their next visit.', 'video-popup'); ?></p>
                    <textarea class="vp-code-sample vp-code-h105 vp-mb-15" readonly data-vp-select>[video_popup_opl auto="2" mute="1" url="https://videopopup.net/try-premium/wp-content/uploads/2026/11/video-popup-premium-promo.mp4" fs="1" once="7" promo="1" promo_time="10" promo_event="on_video_play" promo_cookie="after_countdown" cta="1" cta_text="Order Now" cta_action="link" cta_url="https://wa.me/YOUR-NUMBER-HERE" cta_icon="whatsapp" cta_time="5"]</textarea>

                    <p class="vp-mb-5"><strong><?php esc_html_e('Example #10', 'video-popup'); ?> (<?php
                        printf(
                            // translators: %1$s is opening link tag, %2$s is closing link tag
                            esc_html__('see the %1$slive demo%2$s of this example', 'video-popup'),
                            '<a href="https://wp-time.com/promo-mode-live-demo-example-10/" target="_blank">',
                            '</a>'
                        );
                    ?>):</strong> <?php esc_html_e('A 10-second clip taken from the middle of a longer video, with a 5-second countdown, and the popup closes itself after the clip ends.', 'video-popup'); ?></p>
                    <textarea class="vp-code-sample vp-code-h85 vp-mb-15" readonly data-vp-select>[video_popup_opl auto="2" mute="1" url="https://videopopup.net/try-premium/wp-content/uploads/2026/11/video-popup-premium-promo.mp4" start="00:10" end="00:20" promo="1" promo_time="5" promo_event="on_video_play" promo_autoclose="after_video"]</textarea>

                    <p class="vp-mb-5"><strong><?php esc_html_e('Example #11', 'video-popup'); ?> (<?php
                        printf(
                            // translators: %1$s is opening link tag, %2$s is closing link tag
                            esc_html__('see the %1$slive demo%2$s of this example', 'video-popup'),
                            '<a href="https://wp-time.com/promo-mode-live-demo-example-11/" target="_blank">',
                            '</a>'
                        );
                    ?>):</strong> <?php esc_html_e('A 5-second countdown with the minimized design on the right for desktop/laptop, which switches to a compact banner fixed at the bottom of the screen on mobile phones and tablets, with a WhatsApp order button that appears after 3 seconds.', 'video-popup'); ?>
                    <?php
                        printf(
                            // translators: %1$s is opening link tag, %2$s is closing link tag
                            esc_html__('Open the %1$slive demo%2$s on your laptop or desktop, then open it again on your mobile (iPhone or Android or tablet) to see the difference and understand the idea.', 'video-popup'),
                            '<a href="https://wp-time.com/promo-mode-live-demo-example-11/" target="_blank">',
                            '</a>'
                        );
                    ?></p>
                    <textarea class="vp-code-sample vp-code-h105 vp-mb-0" readonly data-vp-select>[video_popup_opl auto="2" mute="1" url="https://videopopup.net/try-premium/wp-content/uploads/2026/11/video-popup-premium-promo.mp4" minimize="right" mob_design="banner" promo="1" promo_time="5" promo_event="on_video_play" cta="1" cta_text="Order Now" cta_action="link" cta_url="https://wa.me/YOUR-NUMBER-HERE" cta_icon="whatsapp" cta_time="3"]</textarea>

                    <p class="vp-mt-15 vp-mb-5"><strong><?php esc_html_e('Example #12', 'video-popup'); ?> (<?php
                        printf(
                            // translators: %1$s is opening link tag, %2$s is closing link tag
                            esc_html__('see the %1$slive demo%2$s of this example', 'video-popup'),
                            '<a href="https://wp-time.com/promo-mode-live-demo-example-12/" target="_blank">',
                            '</a>'
                        );
                    ?>):</strong> <?php esc_html_e('A video ad that shows when the visitor scrolls down to 50% of the page, with the minimized design on the right, a 10-second countdown, and a link button that appears after 3 seconds.', 'video-popup'); ?></p>
                    <textarea class="vp-code-sample vp-code-h105 vp-mb-0" readonly data-vp-select>[video_popup_opl auto="2" mute="1" url="https://videopopup.net/try-premium/wp-content/uploads/2026/11/video-popup-premium-promo.mp4" minimize="right" scroll="50" promo="1" promo_time="10" promo_event="on_video_play" cta="1" cta_text="Shop Now" cta_action="link" cta_url="https://videopopup.net/#get-premium" cta_time="3"]</textarea>

                    <p class="vp-mt-15 vp-mb-5"><strong><?php esc_html_e('Example #13', 'video-popup'); ?> (<?php
                        printf(
                            // translators: %1$s is opening link tag, %2$s is closing link tag
                            esc_html__('see the %1$slive demo%2$s of this example', 'video-popup'),
                            '<a href="https://wp-time.com/promo-mode-live-demo-example-13/" target="_blank">',
                            '</a>'
                        );
                    ?>):</strong> <?php esc_html_e('Watch to download: a 10-second countdown, and a download button that appears after 10 seconds, so the visitor watches the video before getting your file (replace the cta_url value with your file URL).', 'video-popup'); ?></p>
                    <textarea class="vp-code-sample vp-code-h105 vp-mb-0" readonly data-vp-select>[video_popup_opl auto="2" mute="1" url="https://videopopup.net/try-premium/wp-content/uploads/2026/11/video-popup-premium-promo.mp4" minimize="right" promo="1" promo_time="10" promo_event="on_video_play" cta="1" cta_text="Download Now" cta_action="link" cta_url="https://example.com/your-file.zip" cta_icon="download" cta_time="10"]</textarea>

                    <p class="vp-mt-15"><?php
                        printf(
                            // translators: %1$s is opening code tag, %2$s is closing code tag, %3$s is a line break
                            esc_html__('The examples above only scratch the surface. They are meant to show you the idea behind Promo Mode and how the attributes fit together, but the real power is in mixing them your own way.%3$sAll %1$s[video_popup]%2$s and %1$s[video_popup_opl]%2$s attributes are fully supported in Promo Mode. For example, you can use %1$sdtr="iphone"%2$s to target iPhones.', 'video-popup'),
                            '<code>', '</code>', '<br>'
                        );
                    ?></p>

                    <p class="vp-my-15"><?php
                            printf(
                                // translators: %1$s is opening link tag, %2$s is closing link tag
                                esc_html__('All the notes and ideas below work on the %1$sPublic On-Page Load%2$s, not just with the shortcode.', 'video-popup'),
                                '<a href="' . esc_url($opl_settings_url) . '#vp-sec-promo">', '</a>'
                            );
                        ?></p>

                <p id="vp-promo-mode-ideas"><strong><?php esc_html_e('Good to know:', 'video-popup'); ?></strong></p>
                    <ul class="vp-list-disc vp-mb-15">
                        <li class="vp-mb-8"><strong><?php
                            printf(
                                // translators: %1$s is opening code tag, %2$s is closing code tag
                                esc_html__('Autoplay and mute must be enabled with Promo Mode (%1$sauto="2" mute="1"%2$s). Browsers block autoplay with sound, and without a video that starts on its own the countdown begins when the popup opens instead of when the video plays.', 'video-popup'),
                                '<code>', '</code>'
                            );
                        ?></strong></li>
                        <li class="vp-mb-8"><?php
                            printf(
                                // translators: %1$s is opening code tag, %2$s is closing code tag
                                esc_html__('If you enable the CTA button (%1$scta="1"%2$s), you must set the button text (%1$scta_text%2$s) and choose the action (%1$scta_action%2$s): use %1$scta_action="link"%2$s with a URL (%1$scta_url%2$s), %1$scta_action="coupon"%2$s with a coupon code (%1$scta_coupon%2$s), or %1$scta_action="both"%2$s with both of them. If the text or the matching value is missing, the button will not appear.', 'video-popup'),
                                '<code>', '</code>'
                            );
                        ?></li>
                        <li class="vp-mb-8"><?php
                            printf(
                                // translators: %1$s is opening code tag, %2$s is closing code tag
                                esc_html__('Promo Mode does not require the CTA button. You can run a timed promo without any button by using %1$spromo="1"%2$s with %1$spromo_time="a number..."%2$s on their own.', 'video-popup'),
                                '<code>', '</code>'
                            );
                        ?></li>
                        <li class="vp-mb-8"><?php
                            printf(
                                // translators: %1$s is opening code tag, %2$s is closing code tag
                                esc_html__('Promo Mode always loads YouTube and Vimeo in privacy mode, whatever you set in the %1$snc%2$s attribute. This keeps the video working when a visitor opens your page in two tabs at once.', 'video-popup'),
                                '<code>', '</code>'
                            );
                        ?></li>
                        <li class="vp-mb-8"><?php
                            printf(
                                // translators: %1$s is opening link tag, %2$s is closing link tag
                                esc_html__('CTA click counting and impression counting are not available for the shortcode. They work only with the promo set up on the %1$sPublic On-Page Load%2$s settings page.', 'video-popup'),
                                '<a href="' . esc_url($opl_settings_url . '#vp-sec-promo') . '">', '</a>'
                            );
                        ?></li>
                        <li class="vp-mb-8"><?php
                            printf(
                                // translators: %1$s is opening code tag, %2$s is closing code tag
                                esc_html__('Tracking parameters such as UTM tags are fully supported in %1$scta_url%2$s. Promoting an external link? Linking out from the CTA button will not affect your SEO. The button is not an <a href> link and the popup is built by JavaScript, so search engines never see a link to follow. So, feel free to use an external link, or a shortened one from a URL shortener such as Bitly, TinyURL, etc.', 'video-popup'),
                                '<code>', '</code>'
                            );
                        ?></li>
                        <li class="vp-mb-8"><?php
                            printf(
                                // translators: %1$s is opening code tag, %2$s is closing code tag
                                esc_html__('The VP Max Player also protects your video ads: with MP4 and WebM videos, its progress bar is locked while the countdown runs, so viewers cannot skip forward or back, and it unlocks when the countdown ends, or when the video ends. With the browser\'s player (%1$splayer="default"%2$s), YouTube, and Vimeo, the progress bar works as usual.', 'video-popup'),
                                '<code>', '</code>'
                            );
                        ?></li>
                    </ul>

                <p><strong><?php esc_html_e('Ideas:', 'video-popup'); ?></strong></p>
                    <ul class="vp-list-disc vp-mb-0">
                        <li class="vp-mb-8"><?php
                            printf(
                                // translators: %1$s is the opening code tag, %2$s is the closing code tag
                                esc_html__('The %1$scta_url%2$s attribute also takes an anchor on the same page, such as %1$scta_url="#pricing"%2$s. With %1$scta_target="self"%2$s the visitor jumps straight to your pricing table, without leaving the page.', 'video-popup'),
                                '<code>', '</code>'
                            );
                        ?></li>
                        <li class="vp-mb-8"><?php
                            printf(
                                // translators: %1$s is opening code tag, %2$s is closing code tag
                                esc_html__('For a less intrusive promo, use the minimized design with %1$sminimize="right"%2$s or %1$sminimize="left"%2$s. The popup sits in a corner instead of covering the page, so visitors can keep reading while it plays.', 'video-popup'),
                                '<code>', '</code>'
                            );
                        ?></li>
                        <li class="vp-mb-8"><?php
                            printf(
                                // translators: %1$s is opening code tag, %2$s is closing code tag
                                esc_html__('Want the promo on every device except mobile (phones and tablets)? Use %1$sdtr="except_mobile"%2$s. For the opposite, mobile only, use %1$sdtr="any_mobile"%2$s.', 'video-popup'),
                                '<code>', '</code>'
                            );
                        ?></li>
                        <li class="vp-mb-8"><?php
                            printf(
                                // translators: %1$s is the opening code tag, %2$s is the closing code tag
                                esc_html__('Pair %1$sstart%2$s and %1$send%2$s with %1$spromo_autoclose="after_video"%2$s to promote one part of a long video: with start="00:10" and end="00:20", the visitor watches those 10 seconds and the popup closes on its own (see Example #10 above). A countdown is optional here, but if you use one, keep %1$spromo_time%2$s shorter than the clip so it ends before the popup closes: 5 seconds for a 10 second clip.', 'video-popup'),
                                '<code>', '</code>'
                            );
                        ?></li>
                        <li class="vp-mb-8"><?php
                            printf(
                                // translators: %1$s is opening link tag, %2$s is closing link tag
                                esc_html__('You can also mix this shortcode with the %1$sPublic On-Page Load%2$s settings page: run one promo site-wide from there, and use the shortcode for the pages that need a different one.', 'video-popup'),
                                '<a href="' . esc_url($opl_settings_url . '#vp-sec-promo') . '">', '</a>'
                            );
                        ?></li>
                    </ul>

                    <p class="vp-premium-note"><?php esc_html_e('These attributes are available in Premium.', 'video-popup'); ?> <a href="https://videopopup.net/try-premium/" target="_blank"><?php esc_html_e('Try it free', 'video-popup'); ?></a> <span aria-hidden="true">&middot;</span> <a href="https://videopopup.net/?utm_source=plugin&utm_medium=link&utm_campaign=shortcode_rf_page#get-premium" target="_blank"><?php esc_html_e('Get Premium', 'video-popup'); ?></a></p>
            </div>

            <div id="vp-common-mistakes" class="vp-section">
                <h2><?php esc_html_e('Common Mistakes in Shortcode Usage', 'video-popup'); ?></h2>

                <p><strong><?php esc_html_e('Example wrong:', 'video-popup'); ?></strong></p>

                <textarea class="vp-code-sample vp-code-h45 vp-mb-5" readonly>[video_popup url="https://www.youtube.com/watch?v=VIDEO_ID"text="Watch My Video"]</textarea>

                <p><em><?php esc_html_e('Attributes must be separated by a space. In this example, url and text are stuck together, so it will not work.', 'video-popup'); ?></em></p>

                <p><strong><?php esc_html_e('Correct usage:', 'video-popup'); ?></strong></p>

                <textarea class="vp-code-sample vp-code-h45 vp-mb-5" readonly data-vp-select>[video_popup url="https://www.youtube.com/watch?v=VIDEO_ID" text="Watch My Video"]</textarea>

                <p><em><?php esc_html_e('Note: The same rule applies when using [video_popup_opl]. Always separate attributes with a space.', 'video-popup'); ?></em></p>

                <p class="vp-mb-5"><strong><?php esc_html_e('Question: Do shortcode attributes need to be in a specific order?', 'video-popup'); ?></strong></p>

                <p class="vp-mb-10"><?php esc_html_e('No! You can use attributes in any order for both [video_popup] and [video_popup_opl] shortcodes. For example:', 'video-popup'); ?></p>

                <textarea class="vp-code-sample vp-code-h120 vp-mb-0" readonly>[video_popup url="https://www.youtube.com/watch?v=VIDEO_ID" text="Watch My Video"]

[video_popup text="Watch My Video" url="https://www.youtube.com/watch?v=VIDEO_ID"]

<?php esc_attr_e('// Both produce the same result.', 'video-popup'); ?></textarea>
            </div>

            <div class="vp-section vp-builder-cta">
                <?php $utils->get_cta('shortcode_rf_page'); ?>
            </div>

            <div id="vp-more-plugins" class="vp-section">
                <div class="vp-settings-sectionn vp-opl-faq-sectionn vp-mt-0">
                    <h2><?php esc_html_e('You May Also Like – From Our Plugins', 'video-popup'); ?></h2>

                    <h3 class="vp-plugin-title"><?php esc_html_e('Preloader – The #1 Preloader Plugin', 'video-popup'); ?></h3>
                    <p><?php esc_html_e('The ultimate Preloader plugin for WordPress. Smart, flexible, and made for easy control. Add a preloader to your website easily in only 3 steps. Simple, fast, and compatible with all major browsers.', 'video-popup'); ?> <strong><a href="<?php echo esc_url($preloader_plugin_url); ?>" class="thickbox open-plugin-details-modal"><?php esc_html_e('Install it now with one click', 'video-popup'); ?></a></strong></p>

                    <h3 class="vp-plugin-title"><?php esc_html_e('Extend Link Plugin – Link Options for Editor', 'video-popup'); ?></h3>
                    <p><?php esc_html_e('The Extend Link plugin allows you to add classes, IDs, titles, rel attributes, and file download options to links directly from the "Extend Link" dialog in the Classic Editor and Classic Block in Gutenberg.', 'video-popup'); ?> <strong><a href="<?php echo esc_url($extendlink_plugin_url); ?>" class="thickbox open-plugin-details-modal"><?php esc_html_e('Install it now with one click', 'video-popup'); ?></a></strong></p>
                </div>
            </div>

            <!-- Back to Top Button -->
            <button type="button" id="vp-back-to-top" class="vp-back-to-top" aria-label="<?php echo esc_attr__('Back to top', 'video-popup'); ?>">
                    <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5"/><path d="M5 12l7-7 7 7"/></svg>
                    <span><?php esc_html_e('Top', 'video-popup'); ?></span>
                </button>

        </div>
        <?php
    }
    
}