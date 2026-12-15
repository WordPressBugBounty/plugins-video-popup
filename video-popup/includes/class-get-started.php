<?php

if ( !defined('ABSPATH') ) {
    exit;
}

/**
 * Handles the Builder page in WordPress admin to help users create and configure video popups.
 * Provides a visual guide and instructions for setting up video popups.
 * This is an informational/tutorial page rather than an actual popup builder interface.
 * Uses singleton pattern to ensure single instance throughout the application.
 * 
 * @author   Alobaidi
 * @since    2.0.4
 */

class Video_Popup_Get_Started {

    private static $instance = null;
    
    /**
     * Retrieves the singleton instance of this class
     * Creates a new instance if one doesn't exist yet
     * 
     * @return Video_Popup_Get_Started The single instance of this class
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
     * Registers necessary hooks for admin menu and styles
     */
    public function run() {
        add_action('admin_menu', array($this, 'add_admin_submenu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_script'));
    }
    
    /**
     * Adds submenu page for builder page
     * Creates documentation page
     */
    public function add_admin_submenu() {
        add_submenu_page(
            $this->get_const('plugin_id'),
            esc_html__('Popup Builder Guide - Video Popup', 'video-popup'),
            esc_html__('Popup Builder Guide', 'video-popup'),
            'manage_options',
            $this->get_const('plugin_id') . '_builder',
            array($this, 'render_page')
        );
    }

    /**
     * Enqueues CSS styles for builder page
     * Loads tooltip and custom styling only on the plugin's reference page
     */
    public function enqueue_admin_script() {
        global $pagenow;
        if ( $pagenow != 'admin.php' ) {
            return;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reason: only checking $_GET['page'] value to verify current admin page, no data processing.
        if ( !isset($_GET['page']) || isset($_GET['page']) && $_GET['page'] != $this->get_const('plugin_id') . '_builder' ) {
            return;
        }

        wp_enqueue_style(
            $this->get_const('plugin_id') . '_vp-builder-page-style',
            $this->get_const('plugin_url') . 'includes/css/builder-page-style.css',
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

        add_thickbox();
    }
    
    /**
     * Renders the builder page content with usage instructions
     */
    public function render_page() {
        $utils = $this->get_utils();
        
        $shortcode_ref_url = admin_url('admin.php?page=' . $this->get_const('plugin_id') . '_shortcode');

        $extendlink_plugin_url = admin_url('plugin-install.php?tab=plugin-information&plugin=extend-link&TB_iframe=true&width=772&height=600');

        $preloader_plugin_url = admin_url('plugin-install.php?tab=plugin-information&plugin=the-preloader&TB_iframe=true&width=772&height=600');
        ?>
        <div class="wrap vp-builder-page vp-builder-cta">
            <div class="vp-builder-container">
                <?php $utils->get_cta('guide_builder_page'); ?>
            </div>
        </div>

        <div class="wrap vp-builder-page vp-builder-page-content">
            <div class="vp-builder-container">
                
                <div class="vp-builder-header">
                    <h1><?php esc_html_e('Popup Builder Guide', 'video-popup'); ?></h1>
                    <p class="vp-builder-intro"><?php esc_html_e('Learn how to create video popups on your site. Follow the simple steps below to get started.', 'video-popup'); ?></p>
                </div>

                <div class="vp-builder-section">
                    <h2 id="create-popup"><?php esc_html_e('How to Create a Video Popup', 'video-popup'); ?></h2>
                    <p><?php esc_html_e('There are two easy ways to create a video popup. You can use the Video Popup Builder in the Classic Editor, which provides a user-friendly interface for creating your popup and inserting it directly into your content. Alternatively, you can use the basic shortcode method, which allows you to add video popups anywhere on your site, including Gutenberg and page builders.', 'video-popup'); ?></p>
                </div>

                <div class="vp-builder-section">
                    <h3 id="video-popup-builder"><?php esc_html_e('1. Using the Video Popup Builder:', 'video-popup'); ?></h3>
                    <p><?php esc_html_e('To create a video popup using the Builder in the Classic Editor, simply select the text that should open the popup when clicked, then click the Video Popup Builder icon in the editor\'s toolbar. The builder interface will open, allowing you to enter the video URL and adjust other settings as you like.', 'video-popup'); ?></p>
                    
                    <div class="vp-builder-screenshots">
                        <h4><?php esc_html_e('Screenshots:', 'video-popup'); ?></h4>
                        <div class="vp-screenshots-grid">
                            <a href="<?php echo esc_url($this->get_const('plugin_url') . 'includes/images/screenshots/video-popup-builder-icon.png'); ?>" target="_blank">
                                <img src="<?php echo esc_url($this->get_const('plugin_url') . 'includes/images/screenshots/video-popup-builder-icon.png'); ?>">
                                <span class="vp-image-caption"><?php esc_html_e('Video Popup Builder Icon', 'video-popup'); ?></span>
                            </a>
                            <a href="<?php echo esc_url($this->get_const('plugin_url') . 'includes/images/screenshots/video_popup_builder.png'); ?>" target="_blank">
                                <img src="<?php echo esc_url($this->get_const('plugin_url') . 'includes/images/screenshots/video_popup_builder.png'); ?>">
                                <span class="vp-image-caption"><?php esc_html_e('Video Popup Builder', 'video-popup'); ?></span>
                            </a>
                            <a href="<?php echo esc_url($this->get_const('plugin_url') . 'includes/images/screenshots/popup-links.png'); ?>" target="_blank">
                                <img src="<?php echo esc_url($this->get_const('plugin_url') . 'includes/images/screenshots/popup-links.png'); ?>">
                                <span class="vp-image-caption"><?php esc_html_e('After creating popups', 'video-popup'); ?></span>
                            </a>
                            <a href="<?php echo esc_url($this->get_const('plugin_url') . 'includes/images/screenshots/classic-block.png'); ?>" target="_blank">
                                <img src="<?php echo esc_url($this->get_const('plugin_url') . 'includes/images/screenshots/classic-block.png'); ?>">
                                <span class="vp-image-caption"><?php esc_html_e('In Gutenberg (using Classic block only)', 'video-popup'); ?></span>
                            </a>
                            <a href="<?php echo esc_url($this->get_const('plugin_url') . 'includes/images/screenshots/product-video-for-woocommerce.png'); ?>" target="_blank">
                                <img src="<?php echo esc_url($this->get_const('plugin_url') . 'includes/images/screenshots/product-video-for-woocommerce.png'); ?>">
                                <span class="vp-image-caption"><?php esc_html_e('Product Video tab for WooCommerce (Premium)', 'video-popup'); ?></span>
                            </a>
                        </div>
                        <p class="vp-note"><?php esc_html_e('Click on any image to view it in full size.', 'video-popup'); ?></p>
                    </div>

                    <p><?php esc_html_e('When you hover over any field, helpful notes and tips will appear to explain the purpose of the option.', 'video-popup'); ?></p>

                    <div class="vp-info-box">
                        <h4><?php esc_html_e('For editing a video popup link:', 'video-popup'); ?></h4>
                        <p><?php esc_html_e('Simply select the link text, click the Video Popup Builder icon in the editor toolbar, and the builder interface will open, allowing you to edit the popup settings.', 'video-popup'); ?></p>
                    </div>

                    <div class="vp-warning-box">
                        <h4 id="b-tag"><?php esc_html_e('Note:', 'video-popup'); ?></h4>
                        <p><?php esc_html_e('If you select a link and its settings do not appear in the builder, make sure the link or text is not bold (B). If necessary, temporarily remove the bold formatting while editing, then reapply it after finishing the link edit.', 'video-popup'); ?></p>
                    </div>

                    <div class="vp-tip-box">
                        <h4><?php esc_html_e('Useful Plugin (from our plugins):', 'video-popup'); ?></h4>
                        <p><?php esc_html_e('If you want to add more classes or assign an ID to a Video Popup link, use the', 'video-popup'); ?> <a href="<?php echo esc_url($extendlink_plugin_url); ?>" class="thickbox open-plugin-details-modal"><strong><?php esc_html_e('Extend Link', 'video-popup'); ?></strong></a> <?php esc_html_e('plugin. It\'s free, useful, and easy to use.', 'video-popup'); ?></p>
                        <div class="vp-plugin-image">
                            <a href="<?php echo esc_url($this->get_const('plugin_url') . 'includes/images/screenshots/extend-link-plugin.png'); ?>" target="_blank">
                                <img src="<?php echo esc_url($this->get_const('plugin_url') . 'includes/images/screenshots/extend-link-plugin.png'); ?>">
                            </a>
                            <p class="vp-image-caption"><?php esc_html_e('Extend Link Plugin: Link Options for the Classic Editor - Free!', 'video-popup'); ?></p>
                        </div>
                    </div>
                </div>

                <div class="vp-builder-section">
                    <h3 id="basic-shortcode"><?php esc_html_e('2. Using the Basic Shortcode:', 'video-popup'); ?></h3>
                    <div class="vp-code-block">
                        <code>[video_popup url="https://www.youtube.com/watch?v=LKr45mThAJU" text="Watch My Video"]</code>
                    </div>
                    <p><?php printf(
                        // translators: %1$s is opening link tag, %2$s is closing link tag
                        esc_html__('There are many attributes for the basic shortcode. We have explained them in detail on the %1$sShortcode Reference%2$s page.', 'video-popup'),
                        '<a href="' . esc_url($shortcode_ref_url) . '"><strong>',
                        '</strong></a>'
                    ); ?></p>
                </div>

                <div class="vp-builder-section">
                    <h3 id="trigger-vp"><?php esc_html_e('Trigger Video Popup on a Link Click:', 'video-popup'); ?></h3>
                    <p><?php esc_html_e('You can add the', 'video-popup'); ?> <code class="vp-inline-code">vp-a</code> <?php esc_html_e('or', 'video-popup'); ?> <code class="vp-inline-code">vp-s</code> <?php esc_html_e('class to any link anywhere on your site to trigger a video popup on click.', 'video-popup'); ?> <code class="vp-inline-code">vp-a</code> <?php esc_html_e('enables autoplay, and', 'video-popup'); ?> <code class="vp-inline-code">vp-s</code> <?php esc_html_e('disables autoplay. For example:', 'video-popup'); ?></p>
                    
                    <div class="vp-code-block">
                        <p><strong><?php esc_html_e('Autoplay:', 'video-popup'); ?></strong></p>
                        <code>&lt;a href="https://www.youtube.com/watch?v=LKr45mThAJU" class="<span class="vp-highlight">vp-a</span>"&gt;Play Video&lt;/a&gt;</code>
                    </div>

                    <div class="vp-code-block">
                        <p><strong><?php esc_html_e('No autoplay:', 'video-popup'); ?></strong></p>
                        <code>&lt;a href="https://www.youtube.com/watch?v=LKr45mThAJU" class="<span class="vp-highlight">vp-s</span>"&gt;Play Video&lt;/a&gt;</code>
                    </div>
                </div>

                <div class="vp-builder-section">
                    <h3 id="documentation"><?php esc_html_e('Documentation:', 'video-popup'); ?></h3>
                    <p><?php printf(
                        // translators: %1$s is opening link tag, %2$s is closing link tag
                        esc_html__('Everything you need to get the most out of Video Popup, in one place. Read the %1$sdocumentation%2$s.', 'video-popup'),
                        '<a href="https://videopopup.net/documentation/" target="_blank"><strong>',
                        '</strong></a>'
                    ); ?></p>
                </div>
                <div class="vp-builder-section vp-builder-sugg-section">
                    <h3><?php esc_html_e('Preloader – The #1 Preloader Plugin (from our plugins):', 'video-popup'); ?></h3>
                    <p><?php esc_html_e('The ultimate Preloader plugin for WordPress. Smart, flexible, and made for easy control. Add a preloader to your website easily in only 3 steps. Simple, fast, and compatible with all major browsers.', 'video-popup'); ?> <strong><a href="<?php echo esc_url($preloader_plugin_url); ?>" class="thickbox open-plugin-details-modal"><?php esc_html_e('Install it now with one click', 'video-popup'); ?></a></strong></p>
                </div>

            </div>
        </div>
        <?php
    }

}