<?php

if ( !defined('ABSPATH') ) {
    exit;
}

/**
 * Handles all on-page-load popup functionality including cookie management,
 * display triggers, targeting rules, and appearance customization.
 * Provides extensive settings for controlling video popups that appear automatically
 * on-page load with support for custom display locations, user targeting,
 * and time-based display rules.
 * Uses singleton pattern to ensure single instance throughout the application.
 * 
 * @author   Alobaidi
 * @since    2.0.0
 */

class Video_Popup_OnPageLoad {

    private static $instance = null;
    private $key_suffix = null;
    
    /**
     * Retrieves the singleton instance of this class
     * Creates a new instance if one doesn't exist yet
     * 
     * @return Video_Popup_OnPageLoad The single instance of this class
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
     * Returns the suffix used for settings keys
     * Used to differentiate onpage load settings from main settings
     * 
     * @return string Settings key suffix
     */
    public function key_suffix_() {
        return '_onpage_load';
    }
    
    /**
     * Run the on-page-load functionality by registering hooks
     * Sets up admin submenu, settings, and fields
     */
    public function run() {
        $this->key_suffix = $this->key_suffix_();
        add_action('admin_menu', array($this, 'add_admin_submenu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_script'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_init', array($this, 'settings_section'));
        add_action('admin_init', array($this, 'settings_fields'));
    }

    /**
     * Enqueues admin scripts and styles for on-page-load settings
     * Only loads on the plugin's settings page
     */
    public function enqueue_admin_script() {
        global $pagenow;
        if ( $pagenow != 'admin.php' ) {
            return;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reason: only checking $_GET['page'] value to verify current admin page, no data processing.
        if ( !isset($_GET['page']) || isset($_GET['page']) && $_GET['page'] != $this->get_const('plugin_id') . $this->key_suffix ) {
            return;
        }

        wp_enqueue_style(
            $this->get_const('plugin_id') . '_vp-tooltip' . $this->key_suffix,
            $this->get_const('plugin_url') . 'includes/css/vp-tooltip.css',
            array(),
            $this->get_const('plugin_version')
        );

        wp_enqueue_style(
            $this->get_const('plugin_id') . '_vp-admin-style' . $this->key_suffix,
            $this->get_const('plugin_url') . 'includes/css/vp-admin-general-new.css',
            array(),
            $this->get_const('plugin_version')
        );

        wp_enqueue_style(
            $this->get_const('plugin_id') . '_vp-cta' . $this->key_suffix,
            $this->get_const('plugin_url') . 'includes/css/vp-cta.css',
            array(),
            $this->get_const('plugin_version')
        );

        // Premium CTA card "Minimize" button (loads in the head, so the minimized state shows without a flash)
        wp_enqueue_script(
            $this->get_const('plugin_id') . '_vp-cta' . $this->key_suffix,
            $this->get_const('plugin_url') . 'includes/js/vp-cta.js',
            array(),
            $this->get_const('plugin_version'),
            false
        );

        wp_enqueue_script(
            $this->get_const('plugin_id') . '-display-locations',
            $this->get_const('plugin_url') . 'includes/js/display-locations.js',
            array(),
            $this->get_const('plugin_version'),
            true
        );

        wp_enqueue_script(
            $this->get_const('plugin_id') . '-opl-nav-jump-to',
            $this->get_const('plugin_url') . 'includes/js/opl-nav-jump-to.js',
            array(),
            $this->get_const('plugin_version'),
            true
        );

        wp_enqueue_script(
            $this->get_const('plugin_id') . '-onpageload-settings',
            $this->get_const('plugin_url') . 'includes/js/onpageload-settings.js',
            array(),
            $this->get_const('plugin_version'),
            true
        );

        // Confirm messages shown before saving a changed Video URL or Cookie Expiry
        wp_localize_script($this->get_const('plugin_id') . '-onpageload-settings', 'vpOplSettingsVars', array(
            'videoUrlEmptyMsg'      => __("You are about to clear the Video URL field. This will delete any cookie that was set for the previous video. For more details, read the answer to question #5. Do you want to continue?", 'video-popup'),
            'videoUrlChangeMsg'     => __("You are about to change the Video URL. This will delete any cookies set for the previous video. This means that anyone who watched the previous video but whose waiting period has not yet expired will see the new video, and a new waiting period will start for them. For more details, read the answer to question #5. Do you want to continue?", 'video-popup'),
            'cookieExpiryEmptyMsg'  => __("You are about to clear the Cookie Expiry field. This will remove any wait periods between popup shows, which means the popup will appear on every visit until you set a new expiry period. For more details, read the answer to question #6. Do you want to continue?", 'video-popup'),
            'cookieExpiryChangeMsg' => __("You are about to change the Cookie Expiry value. This will delete any existing wait period, which means that anyone whose waiting period has not yet expired will see the popup again, and a new waiting period will start for them. For more details, read the answer to question #6. Do you want to continue?", 'video-popup'),
            'bothFieldsEmpty'       => __("Clearing both the Video URL and Cookie Expiry fields will delete any cookie set for the previous video, which means it will permanently remove any existing waiting period. For more details, read the answers to questions #5 and #6. Do you want to continue?", 'video-popup'),
        ));
    }

    /**
     * Adds submenu page for on-page-load settings
     * Creates dedicated admin page for on-page-load video popup configuration
     */
    public function add_admin_submenu() {
        add_submenu_page(
            $this->get_const('plugin_id'),
            esc_html__('Public On-Page Load Settings - Video Popup', 'video-popup'),
            esc_html__('Public On-Page Load', 'video-popup'),
            'manage_options',
            $this->get_const('plugin_id') . $this->key_suffix,
            array($this, 'render_page')
        );
    }

    /**
     * Returns default settings for on-page-load functionality
     * Used when initializing settings and as fallback values
     * 
     * @return array Default settings with their initial values
     */
    public function get_default_settings() {
        return array(
            'enable_onpage_load' => 0,
            'debug' => 0,

            'video_url' => '',
            'autoplay' => 0,
            'mute'  => 0,

            'no_cookie' => 0,
            'wrap_close' => 0,

            'cookie_expiry' => '',
            'cookie_id' => '',

            'user_target' => 'all',
            'display_locations' => array(),
            'allowed_post_id' => ''
        );
    }
    
    /**
     * Registers plugin settings with WordPress
     * Creates settings if they don't exist with default values
     */
    public function register_settings() {
        $option_key = $this->get_const('settings_key') . $this->key_suffix;
        $default_settings = $this->get_default_settings();

        $version_key = $option_key . '_version';
        $plugin_version = $this->get_const('plugin_version');
        
        if ( !get_option($option_key) ) {
            add_option($option_key, $default_settings);
            add_option($version_key, $plugin_version);
        } else {
            $current_settings = get_option($option_key);
            $saved_version = get_option($version_key, '0.0.0');
            if ( version_compare($saved_version, $plugin_version, '<') || count($current_settings) !== count($default_settings) ) {
                $merged_settings = wp_parse_args($current_settings, $default_settings);
                $cleaned_settings = array_intersect_key($merged_settings, $default_settings);
                update_option($option_key, $cleaned_settings);
                update_option($version_key, $plugin_version);
            }
        }

        register_setting(
            $this->get_const('settings_group') . $this->key_suffix,
            $option_key,
            array(
                'sanitize_callback' => array($this, 'sanitize_settings')
            )
        );
    }

    /**
     * Creates settings sections for organizing fields
     * Groups related settings with descriptive text
     */
    public function settings_section() {
        // General Section
        add_settings_section(
            'general_section',
            esc_html__('Enable/Disable', 'video-popup'),
            function() {
                echo '<p class="vp-settings-section-description">' . esc_html__('Enable or disable the Public On-Page Load and JavaScript debug mode.', 'video-popup') . '</p>';
            },
            $this->get_const('plugin_id') . $this->key_suffix . '_general_settings_section'
        );

        // Video Section
        add_settings_section(
            'video_section',
            esc_html__('Video', 'video-popup'),
            function() {
                echo '<p class="vp-settings-section-description">' . esc_html__('Set the video URL, autoplay, mute, and privacy mode.', 'video-popup') . '</p>';
            },
            $this->get_const('plugin_id') . $this->key_suffix . '_video_settings_section'
        );

        // Appearance Section
        add_settings_section(
            'appearance_section',
            '<span id="appearance_head_section">' . esc_html__('Appearance (Premium)', 'video-popup') . '</span>',
            function() {
                echo '<p class="vp-settings-section-description">' . esc_html__('Customize the size, the overlay, and the design of the popup.', 'video-popup') . '</p>';
            },
            $this->get_const('plugin_id') . $this->key_suffix . '_appearance_settings_section'
        );

        // VP Max Player Section (Premium)
        add_settings_section(
            'player_section',
            '<span id="player_head_section">' . esc_html__('VP Max Player for MP4 and WebM (Premium)', 'video-popup') . '</span>',
            function() {
                echo '<p class="vp-settings-section-description">' . esc_html__('Play the MP4 or WebM video of the Public On-Page Load in the VP Max Player, the custom video player made for Video Popup.', 'video-popup') . '</p>';
            },
            $this->get_const('plugin_id') . $this->key_suffix . '_player_settings_section'
        );

        // Behavior Section
        add_settings_section(
            'behavior_section',
            esc_html__('Behavior', 'video-popup'),
            function() {
                echo '<p class="vp-settings-section-description">' . esc_html__('Control how the popup closes.', 'video-popup') . '</p>';
            },
            $this->get_const('plugin_id') . $this->key_suffix . '_behavior_settings_section'
        );

        // Display Section
        add_settings_section(
            'display_section',
            esc_html__('Display', 'video-popup'),
            function() {
                echo '<p class="vp-settings-section-description">' . esc_html__('Set displaying rules to control where, when, and for whom the video popup shows.', 'video-popup') . '</p>';
            },
            $this->get_const('plugin_id') . $this->key_suffix . '_display_settings_section'
        );

        // Promo Mode Section
        add_settings_section(
            'admode_section',
            '<span id="promo_mode_head_section">' . esc_html__('Promo Mode (Premium)', 'video-popup') . '</span>',
            function() {
                echo '<p class="vp-settings-section-description">' . esc_html__('Turn your On-Page Load video into a video ad that sends viewers to your offer, a coupon code, or WhatsApp.', 'video-popup') . '</p>';
            },
            $this->get_const('plugin_id') . $this->key_suffix . '_admode_settings_section'
        );
    }

    /**
     * Registers settings fields for on-page-load functionality
     * Creates all form fields with their callbacks
     */
    public function settings_fields() {
        // General Section Fields
        add_settings_field(
            'enable_onpage_load',
            esc_html__('Enable Public On-Page Load', 'video-popup'),
            array($this, 'field_enable_onpage_load_callback'),
            $this->get_const('plugin_id') . $this->key_suffix . '_general_settings_section',
            'general_section',
            array('label_for' => 'vp_input_enable_onpage_load', 'class' => 'vp-table-tr-custom-class')
        );

        add_settings_field(
            'debug',
            esc_html__('Enable JS Debug Mode', 'video-popup'),
            array($this, 'field_debug_onpage_load_callback'),
            $this->get_const('plugin_id') . $this->key_suffix . '_general_settings_section',
            'general_section',
            array('label_for' => 'vp_input_debug', 'class' => 'vp-table-tr-custom-class')
        );

        // Video Section Fields
        add_settings_field(
            'video_url',
            esc_html__('Video URL', 'video-popup'),
            array($this, 'field_video_url_callback'),
            $this->get_const('plugin_id') . $this->key_suffix . '_video_settings_section',
            'video_section',
            array('label_for' => 'vp_input_video_url', 'class' => 'vp-table-tr-custom-class')
        );

        add_settings_field(
            'autoplay',
            esc_html__('Autoplay', 'video-popup'),
            array($this, 'field_autoplay_callback'),
            $this->get_const('plugin_id') . $this->key_suffix . '_video_settings_section',
            'video_section',
            array('label_for' => 'vp_input_autoplay', 'class' => 'vp-table-tr-custom-class')
        );

        add_settings_field(
            'mute',
            esc_html__('Mute', 'video-popup'),
            array($this, 'field_mute_callback'),
            $this->get_const('plugin_id') . $this->key_suffix . '_video_settings_section',
            'video_section',
            array('label_for' => 'vp_input_mute', 'class' => 'vp-table-tr-custom-class')
        );

        add_settings_field(
            'no_cookie',
            esc_html__('Privacy Mode', 'video-popup'),
            array($this, 'field_no_cookie_callback'),
            $this->get_const('plugin_id') . $this->key_suffix . '_video_settings_section',
            'video_section',
            array('label_for' => 'vp_input_no_cookie', 'class' => 'vp-table-tr-custom-class')
        );

        // Video (Premium): one promo row that lists the Premium video options, no locked fields
        add_settings_field(
            'video_promo',
            esc_html__('More Control Over the Video.', 'video-popup'),
            array($this, 'field_video_promo_callback'),
            $this->get_const('plugin_id') . $this->key_suffix . '_video_settings_section',
            'video_section',
            array('label_for' => 'vp_input_video_promo', 'class' => 'vp-table-tr-custom-class vp-table-tr-star vp-table-tr-star-pm')
        );
        add_settings_field(
            'max_player',
            esc_html__('VP Max Player. Your Brand Color on Every Video.', 'video-popup'),
            array($this, 'field_max_player_callback'),
            $this->get_const('plugin_id') . $this->key_suffix . '_player_settings_section',
            'player_section',
            array('label_for' => 'vp_input_max_player', 'class' => 'vp-table-tr-custom-class vp-table-tr-star vp-table-tr-star-pm')
        );

        // Appearance (Premium): one promo row that lists the Premium appearance options, no locked fields
        add_settings_field(
            'appearance_promo',
            esc_html__('Your Popup, Your Look.', 'video-popup'),
            array($this, 'field_appearance_promo_callback'),
            $this->get_const('plugin_id') . $this->key_suffix . '_appearance_settings_section',
            'appearance_section',
            array('label_for' => 'vp_input_appearance_promo', 'class' => 'vp-table-tr-custom-class vp-table-tr-star vp-table-tr-star-pm')
        );
        add_settings_field(
            'wrap_close',
            esc_html__('Disable Outside Click Close', 'video-popup'),
            array($this, 'field_wrap_close_callback'),
            $this->get_const('plugin_id') . $this->key_suffix . '_behavior_settings_section',
            'behavior_section',
            array('label_for' => 'vp_input_wrap_close', 'class' => 'vp-table-tr-custom-class')
        );

        // Display Section Fields
        add_settings_field(
            'display_locations',
            esc_html__('Display Locations', 'video-popup'),
            array($this, 'field_display_locations_callback'),
            $this->get_const('plugin_id') . $this->key_suffix . '_display_settings_section',
            'display_section',
            array('label_for' => 'vp_input_display_locations', 'class' => 'vp-table-tr-custom-class')
        );

        add_settings_field(
            'allowed_post_id',
            esc_html__('Always show on this ID', 'video-popup'),
            array($this, 'field_allowed_post_id_callback'),
            $this->get_const('plugin_id') . $this->key_suffix . '_display_settings_section',
            'display_section',
            array('label_for' => 'vp_input_allowed_post_id', 'class' => 'vp-table-tr-custom-class')
        );

        add_settings_field(
            'user_target',
            esc_html__('User Targeting', 'video-popup'),
            array($this, 'field_user_target_callback'),
            $this->get_const('plugin_id') . $this->key_suffix . '_display_settings_section',
            'display_section',
            array('label_for' => 'vp_input_user_target', 'class' => 'vp-table-tr-custom-class')
        );

        add_settings_field(
            'cookie_expiry',
            esc_html__('Cookie Expiry', 'video-popup'),
            array($this, 'field_cookie_expiry_callback'),
            $this->get_const('plugin_id') . $this->key_suffix . '_display_settings_section',
            'display_section',
            array('label_for' => 'vp_input_cookie_expiry', 'class' => 'vp-table-tr-custom-class')
        );

        // Display (Premium): one promo row that lists the Premium display rules, no locked fields
        add_settings_field(
            'display_promo',
            esc_html__('Show It to the Right People.', 'video-popup'),
            array($this, 'field_display_promo_callback'),
            $this->get_const('plugin_id') . $this->key_suffix . '_display_settings_section',
            'display_section',
            array('label_for' => 'vp_input_display_promo', 'class' => 'vp-table-tr-custom-class vp-table-tr-star vp-table-tr-star-pm')
        );
        add_settings_field(
            'admode',
            esc_html__('Make Every Video View Count.', 'video-popup'),
            array($this, 'field_admode_callback'),
            $this->get_const('plugin_id') . $this->key_suffix . '_admode_settings_section',
            'admode_section',
            array('label_for' => 'vp_input_admode_status', 'class' => 'vp-table-tr-custom-class vp-table-tr-star vp-table-tr-star-pm')
        );
    }

    /* --- General Section Callbacks --- */
    public function field_enable_onpage_load_callback($args) {
        $defaults = $this->get_default_settings();

        $option_key = $this->get_const('settings_key') . $this->key_suffix;
        $options = get_option($option_key, $defaults);

        $input_id = isset($args['label_for']) ? $args['label_for'] : '';

        if ( !isset($options['enable_onpage_load']) ) {
            $options['enable_onpage_load'] = $defaults['enable_onpage_load'];
        }

        $shortcode_ref_url = admin_url('admin.php?page=' . $this->get_const('plugin_id') . '_shortcode#vp-opl-shortcode');
        ?>
        <label class="vp-switch-container">
            <input class="vp-switch-input" type="checkbox" id="<?php echo esc_attr($input_id); ?>" name="<?php echo esc_attr($option_key); ?>[enable_onpage_load]" value="1" <?php checked(1, $options['enable_onpage_load']); ?>>
            <span class="vp-switch-slider"></span>
        </label>
        <p class="vp-option-tagline"><?php
            printf(
                // translators: %1$s is opening link tag, %2$s is closing link tag
                esc_html__('You can enable or disable the Public On-Page Load at any time using this option. Note: The %1$sOn-Page Load Shortcode%2$s will continue to work regardless of this setting.', 'video-popup'),
                '<a href="' . esc_url($shortcode_ref_url) . '">', '</a>'
            );
        ?></p>
        <?php
    }

    public function field_debug_onpage_load_callback($args) {
        $defaults = $this->get_default_settings();

        $option_key = $this->get_const('settings_key') . $this->key_suffix;
        $options = get_option($option_key, $defaults);

        $input_id = isset($args['label_for']) ? $args['label_for'] : '';

        if ( !isset($options['debug']) ) {
            $options['debug'] = $defaults['debug'];
        }
        ?>
        <label class="vp-switch-container">
            <input class="vp-switch-input" type="checkbox" id="<?php echo esc_attr($input_id); ?>" name="<?php echo esc_attr($option_key); ?>[debug]" value="1" <?php checked(1, $options['debug']); ?>>
            <span class="vp-switch-slider"></span>
        </label>
        <p class="vp-option-tagline"><?php esc_html_e('Enable this option to show debug logs in the browser console. Logs are visible only after the popup opens, and you must be logged in. To view them, step by step: Open the page where the On-Page Load popup shows > Press F12 > Check the Console tab.', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('We recommend using Google Chrome while debugging. Note: This option does not apply to the On-Page Load Shortcode [video_popup_opl]. If you want to debug the On-Page Load Shortcode, add debug="1" to it.', 'video-popup'); ?>">?</span></p>
        <?php
    }


    /* --- Video Section Callbacks --- */
    public function field_video_url_callback($args) {
        $shortcode_ref_url = admin_url('admin.php?page=' . $this->get_const('plugin_id') . '_shortcode');

        $defaults = $this->get_default_settings();

        $option_key = $this->get_const('settings_key') . $this->key_suffix;
        $options = get_option($option_key, $defaults);
        $input_id = isset($args['label_for']) ? $args['label_for'] : '';

        if ( !isset($options['video_url']) ) {
            $options['video_url'] = $defaults['video_url'];
        }
        ?>
        <input type="text" id="<?php echo esc_attr($input_id); ?>" name="<?php echo esc_attr($option_key); ?>[video_url]" value="<?php echo esc_attr($options['video_url']); ?>" class="large-text vp-input-large-text">
        <p class="vp-option-tagline">
            <?php
                printf(
                    // translators: %1$s is opening link tag, %2$s is closing link tag
                    esc_html__('Enter a YouTube, Vimeo, or direct video URL (MP4 or WebM only). YouTube Shorts links are also supported. For more information on URL formats, go to the %1$sShortcode Reference%2$s > Supported Video Sources.', 'video-popup'),
                        '<a href="' . esc_url($shortcode_ref_url) . '">',
                        '</a>'
                );
            ?>
        </p>
        <?php
    }

    public function field_autoplay_callback($args) {
        $defaults = $this->get_default_settings();

        $option_key = $this->get_const('settings_key') . $this->key_suffix;
        $options = get_option($option_key, $defaults);

        $input_id = isset($args['label_for']) ? $args['label_for'] : '';

        if ( !isset($options['autoplay']) ) {
            $options['autoplay'] = $defaults['autoplay'];
        }
        ?>
        <label class="vp-switch-container">
            <input class="vp-switch-input" type="checkbox" id="<?php echo esc_attr($input_id); ?>" name="<?php echo esc_attr($option_key); ?>[autoplay]" value="1" <?php checked(1, $options['autoplay']); ?>>
            <span class="vp-switch-slider"></span>
        </label>
        <p class="vp-option-tagline"><?php esc_html_e('Video starts playing automatically when the popup opens. Please note, autoplay may not work unless the mute option is enabled. However, on mobile phones and tablets, autoplay may not work even when the mute option is enabled, or it may behave inconsistently, working sometimes and failing at other times, due to browser autoplay policies.', 'video-popup'); ?></p>
        <?php
    }

    public function field_mute_callback($args) {
        $defaults = $this->get_default_settings();

        $option_key = $this->get_const('settings_key') . $this->key_suffix;
        $options = get_option($option_key, $defaults);

        $input_id = isset($args['label_for']) ? $args['label_for'] : '';

        if ( !isset($options['mute']) ) {
            $options['mute'] = $defaults['mute'];
        }
        ?>
        <label class="vp-switch-container">
            <input class="vp-switch-input" type="checkbox" id="<?php echo esc_attr($input_id); ?>" name="<?php echo esc_attr($option_key); ?>[mute]" value="1" <?php checked(1, $options['mute']); ?>>
            <span class="vp-switch-slider"></span>
        </label>
        <p class="vp-option-tagline"><?php esc_html_e('Mute video sound.', 'video-popup'); ?></p>
        <?php
    }

    public function field_no_cookie_callback($args) {
        $defaults = $this->get_default_settings();

        $option_key = $this->get_const('settings_key') . $this->key_suffix;
        $options = get_option($option_key, $defaults);

        $input_id = isset($args['label_for']) ? $args['label_for'] : '';

        if ( !isset($options['no_cookie']) ) {
            $options['no_cookie'] = $defaults['no_cookie'];
        }
        ?>
        <label class="vp-switch-container">
            <input class="vp-switch-input" type="checkbox" id="<?php echo esc_attr($input_id); ?>" name="<?php echo esc_attr($option_key); ?>[no_cookie]" value="1" <?php checked(1, $options['no_cookie']); ?>>
            <span class="vp-switch-slider"></span>
        </label>
        <p class="vp-option-tagline"><?php esc_html_e('Loads YouTube and Vimeo in their privacy-enhanced mode, which reduces the cookies stored in the visitor\'s browser. Helpful for privacy laws such as GDPR. This option is for YouTube and Vimeo only.', 'video-popup'); ?></p>
        <?php
    }

    /**
     * VP Max Player (Premium): a promo row only, no locked fields (the same design as the VP Max Player row in the General Settings)
     */
    public function field_max_player_callback($args) {
        ?>
        <div class="vp-promo-mode-preview" id="vp_input_max_player">
            <?php $this->get_utils()->get_promo_toggle(); ?>
            <p class="vp-option-tagline">
                <strong><?php esc_html_e('Play the MP4 or WebM video of this popup in the VP Max Player, the custom video player made for Video Popup, with three designs (Glass, Cinema, and Flat) and your own accent color. This popup has its own player setting, separate from the General Settings.', 'video-popup'); ?></strong>
            </p>

            <div class="vp-promo-unlock-wrap">
                <a href="https://videopopup.net/?utm_source=plugin&utm_medium=mp_unlock_link&utm_campaign=opl_settings_page#get-premium" target="_blank" class="vp-promo-unlock">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 9.9-1"/></svg>
                    <?php esc_html_e('Unlock VP Max Player & All Premium Features', 'video-popup'); ?>
                </a>
                <a href="https://videopopup.net/try-premium/" target="_blank" class="vp-promo-demos"><?php esc_html_e('Try VP Max Player for Free!', 'video-popup'); ?></a>
                <a href="https://wp-time.com/video-popup-plugin-for-wordpress/#vp-max-player" target="_blank" class="vp-promo-demos"><?php esc_html_e('Live Demo', 'video-popup'); ?></a>
            </div>
        </div>
        <?php
    }


    public function field_wrap_close_callback($args) {
        $defaults = $this->get_default_settings();

        $option_key = $this->get_const('settings_key') . $this->key_suffix;
        $options = get_option($option_key, $defaults);

        $input_id = isset($args['label_for']) ? $args['label_for'] : '';

        if ( !isset($options['wrap_close']) ) {
            $options['wrap_close'] = $defaults['wrap_close'];
        }
        ?>
        <label class="vp-switch-container">
            <input class="vp-switch-input" type="checkbox" id="<?php echo esc_attr($input_id); ?>" name="<?php echo esc_attr($option_key); ?>[wrap_close]" value="1" <?php checked(1, $options['wrap_close']); ?>>
            <span class="vp-switch-slider"></span>
        </label>
        <p class="vp-option-tagline"><?php esc_html_e('Prevents popup from closing when clicking outside the video area (overlay background).', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('When this option is enabled, users must use the close button or ESC key to close the popup.', 'video-popup'); ?>">?</span></p>
        <?php
    }


    /* --- Display Section Callbacks --- */
    /**
     * Video (Premium): one promo row that lists the Premium video options
     * (the same design as the Promo Mode row), instead of locked fields.
     */
    public function field_video_promo_callback($args) {
        $watermark_settings_url = admin_url('admin.php?page=' . $this->get_const('plugin_id') . '#vp_input_watermark_promo');
        ?>
        <div class="vp-promo-mode-preview" id="vp_input_video_promo">
            <?php $this->get_utils()->get_promo_toggle(); ?>
            <p class="vp-option-tagline"><strong><?php esc_html_e('With the Premium Version, you also get:', 'video-popup'); ?></strong></p>
            <p class="vp-option-tagline" id="vp_input_disable_controls"><strong><span class="vp-pm-hl"><?php esc_html_e('Hide Player Controls:', 'video-popup'); ?></span> <?php esc_html_e('hides the player controls on YouTube, Vimeo, MP4, and WebM videos.', 'video-popup'); ?></strong></p>
            <p class="vp-option-tagline" id="vp_input_dis_yt_rel_videos"><strong><span class="vp-pm-hl"><?php esc_html_e('Limit YouTube Related Videos:', 'video-popup'); ?></span> <?php esc_html_e('shows related videos from the same channel only.', 'video-popup'); ?></strong></p>
            <p class="vp-option-tagline" id="vp_input_yt_start_time"><strong><span class="vp-pm-hl"><?php esc_html_e('Start Time:', 'video-popup'); ?></span> <?php esc_html_e('starts the video at a specific time, on all video types (YouTube, Vimeo, MP4, and WebM).', 'video-popup'); ?></strong></p>
            <p class="vp-option-tagline" id="vp_input_yt_end_time"><strong><span class="vp-pm-hl"><?php esc_html_e('End Time:', 'video-popup'); ?></span> <?php esc_html_e('stops the video at a specific time, on all video types except Vimeo.', 'video-popup'); ?></strong></p>
            <p class="vp-option-tagline" id="vp_input_no_watermark"><strong><span class="vp-pm-hl"><?php esc_html_e('Hide Watermark:', 'video-popup'); ?></span> <?php
                printf(
                    // translators: %1$s is opening link tag, %2$s is closing link tag
                    esc_html__('hides the watermark you set in the %1$sGeneral Settings%2$s for this video only. For MP4 and WebM videos only.', 'video-popup'),
                    '<a href="' . esc_url($watermark_settings_url) . '">',
                    '</a>'
                );
            ?></strong></p>
            <p class="vp-option-tagline" id="vp_input_dis_right_click"><strong><span class="vp-pm-hl" id="vp_input_dis_right_click_label"><?php esc_html_e('Prevent Right-Click on MP4/WebM:', 'video-popup'); ?></span> <?php esc_html_e('stops visitors from right-clicking to save or download the video.', 'video-popup'); ?></strong></p>

            <div class="vp-promo-unlock-wrap">
                <a href="https://videopopup.net/?utm_source=plugin&utm_medium=vd_unlock_link&utm_campaign=opl_settings_page#get-premium" target="_blank" class="vp-promo-unlock">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 9.9-1"/></svg>
                    <?php esc_html_e('Unlock All Premium Features', 'video-popup'); ?>
                </a>
                <a href="https://videopopup.net/try-premium/" target="_blank" class="vp-promo-demos"><?php esc_html_e('Try Premium for Free!', 'video-popup'); ?></a>
            </div>
        </div>
        <?php
    }

    /**
     * Appearance (Premium): one promo row that lists the Premium appearance options
     * (the same design as the Promo Mode row), instead of locked fields.
     */
    public function field_appearance_promo_callback($args) {
        ?>
        <div class="vp-promo-mode-preview" id="vp_input_appearance_promo">
            <?php $this->get_utils()->get_promo_toggle(); ?>
            <p class="vp-option-tagline"><strong><?php esc_html_e('With the Premium Version, you can make this popup match your site:', 'video-popup'); ?></strong></p>
            <p class="vp-option-tagline" id="vp_input_width_size"><strong><span class="vp-pm-hl"><?php esc_html_e('Width Size:', 'video-popup'); ?></span> <?php esc_html_e('a custom popup width in pixels (px), percentages (%), or viewport width (vw).', 'video-popup'); ?></strong></p>
            <p class="vp-option-tagline" id="vp_input_height_size"><strong><span class="vp-pm-hl"><?php esc_html_e('Height Size:', 'video-popup'); ?></span> <?php esc_html_e('a custom popup height in pixels (px), percentages (%), or viewport height (vh), or a 16:9 aspect ratio.', 'video-popup'); ?></strong></p>
            <p class="vp-option-tagline" id="vp_input_overlay_color"><strong><span class="vp-pm-hl"><?php esc_html_e('Overlay Color:', 'video-popup'); ?></span> <?php esc_html_e('any color for the background behind the popup.', 'video-popup'); ?></strong></p>
            <p class="vp-option-tagline" id="vp_input_overlay_opacity"><strong><span class="vp-pm-hl"><?php esc_html_e('Overlay Opacity:', 'video-popup'); ?></span> <?php esc_html_e('from 0 (fully transparent) to 100 (fully opaque), and a blur backdrop effect with a low opacity.', 'video-popup'); ?></strong></p>
            <p class="vp-option-tagline" id="vp_input_minimize"><strong><span class="vp-pm-hl"><?php esc_html_e('Popup Design:', 'video-popup'); ?></span> <?php
                printf(
                    // translators: %1$s and %3$s are opening live demo link tags, %2$s is the closing link tag
                    esc_html__('the Fullscreen Design (%1$slive demo%2$s), or a small Minimized Design at the bottom of the page, on the right or left side (%3$slive demo%2$s).', 'video-popup'),
                    '<a href="https://wp-time.com/on-page-load-video-popup-fullscreen-design-live-demo/" target="_blank">',
                    '</a>',
                    '<a href="https://wp-time.com/on-page-load-live-demo/" target="_blank">'
                );
            ?></strong></p>
            <p class="vp-option-tagline" id="vp_input_mob_design"><strong><span class="vp-pm-hl" id="vp_input_mob_design_label"><?php esc_html_e('Popup Design for Mobile:', 'video-popup'); ?></span> <?php
                printf(
                    // translators: %1$s is opening live demo link tag, %2$s is closing link tag
                    esc_html__('the Banner Design, a compact banner fixed at the bottom of the screen that keeps the page visible and scrollable (%1$slive demo%2$s).', 'video-popup'),
                    '<a href="https://wp-time.com/on-page-load-video-popup-banner-design-on-mobile-live-demo/" target="_blank">',
                    '</a>'
                );
            ?></strong></p>

            <div class="vp-promo-unlock-wrap">
                <a href="https://videopopup.net/?utm_source=plugin&utm_medium=ap_unlock_link&utm_campaign=opl_settings_page#get-premium" target="_blank" class="vp-promo-unlock">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 9.9-1"/></svg>
                    <?php esc_html_e('Unlock All Premium Features', 'video-popup'); ?>
                </a>
                <a href="https://videopopup.net/try-premium/" target="_blank" class="vp-promo-demos"><?php esc_html_e('Try Premium for Free!', 'video-popup'); ?></a>
            </div>
        </div>
        <?php
    }

    /**
     * Display (Premium): one promo row that lists the Premium display rules
     * (the same design as the Promo Mode row), instead of locked fields.
     */
    public function field_display_promo_callback($args) {
        ?>
        <div class="vp-promo-mode-preview" id="vp_input_display_promo">
            <?php $this->get_utils()->get_promo_toggle(); ?>
            <p class="vp-option-tagline"><strong><?php esc_html_e('With the Premium Version, you decide who sees the popup, where, and when:', 'video-popup'); ?></strong></p>
            <p class="vp-option-tagline" id="vp_input_allowed_ids"><strong><span class="vp-pm-hl"><?php esc_html_e('Always show on these IDs:', 'video-popup'); ?></span> <?php esc_html_e('unlimited IDs of any content type, such as posts, pages, WooCommerce products, and custom post types.', 'video-popup'); ?></strong></p>
            <p class="vp-option-tagline" id="vp_input_excluded_ids"><strong><span class="vp-pm-hl"><?php esc_html_e('Never show on these IDs:', 'video-popup'); ?></span> <?php esc_html_e('hides the popup on the content you choose, with unlimited IDs.', 'video-popup'); ?></strong></p>
            <p class="vp-option-tagline" id="vp_input_device_target"><strong><span class="vp-pm-hl"><?php esc_html_e('Device Targeting:', 'video-popup'); ?></span> <?php esc_html_e('mobile devices only, any device except mobile, iPhone, iPad, or Android.', 'video-popup'); ?></strong></p>
            <p class="vp-option-tagline" id="vp_input_max_width_screen"><strong><span class="vp-pm-hl"><?php esc_html_e('Hide on Specific Screen Width:', 'video-popup'); ?></span> <?php esc_html_e('such as "480" for small screens.', 'video-popup'); ?></strong></p>
            <p class="vp-option-tagline" id="vp_input_delay_before_show"><strong><span class="vp-pm-hl"><?php esc_html_e('Delay Before Show:', 'video-popup'); ?></span> <?php
                printf(
                    // translators: %1$s is opening live demo link tag, %2$s is closing link tag
                    esc_html__('shows the popup after the seconds you set (%1$slive demo%2$s).', 'video-popup'),
                    '<a href="https://wp-time.com/on-page-load-video-popup-delay-before-show-option-live-demo/" target="_blank">',
                    '</a>'
                );
            ?></strong></p>
            <p class="vp-option-tagline" id="vp_input_scroll_depth"><strong><span class="vp-pm-hl"><?php esc_html_e('Show on Scroll Depth:', 'video-popup'); ?></span> <?php
                printf(
                    // translators: %1$s is opening live demo link tag, %2$s is closing link tag
                    esc_html__('shows the popup when the visitor scrolls down to the part of the page you set (%1$slive demo%2$s).', 'video-popup'),
                    '<a href="https://wp-time.com/promo-mode-live-demo-example-12/" target="_blank">',
                    '</a>'
                );
            ?></strong></p>
            <p class="vp-option-tagline" id="vp_input_schedule"><strong><span class="vp-pm-hl"><?php esc_html_e('Display Scheduling:', 'video-popup'); ?></span> <?php esc_html_e('a start date, an end date, or both, to show the popup only between the dates you choose.', 'video-popup'); ?></strong></p>

            <div class="vp-promo-unlock-wrap">
                <a href="https://videopopup.net/?utm_source=plugin&utm_medium=ds_unlock_link&utm_campaign=opl_settings_page#get-premium" target="_blank" class="vp-promo-unlock">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 9.9-1"/></svg>
                    <?php esc_html_e('Unlock All Premium Features', 'video-popup'); ?>
                </a>
                <a href="https://videopopup.net/try-premium/" target="_blank" class="vp-promo-demos"><?php esc_html_e('Try Premium for Free!', 'video-popup'); ?></a>
            </div>
        </div>
        <?php
    }
    public function field_admode_callback($args) {
        ?>
        <div class="vp-promo-mode-preview" id="vp_input_admode_promo">
            <?php $this->get_utils()->get_promo_toggle(); ?>
            <p class="vp-option-tagline">
                <strong><?php
                    printf(
                        /* translators: %1$s: "Promo Mode", %2$s: "optional countdown", %3$s: "CTA button", %4$s: "coupon code", %5$s: "WhatsApp" (each highlighted) */
                        esc_html__('%1$s turns your On-Page Load video into a video ad: an %2$s before viewers can close the popup, and a %3$s that opens a link, copies a %4$s, or starts a %5$s chat, shown when you choose.', 'video-popup'),
                        '<span class="vp-pm-hl">' . esc_html__('Promo Mode', 'video-popup') . '</span>',
                        '<span class="vp-pm-hl">' . esc_html__('optional countdown', 'video-popup') . '</span>',
                        '<span class="vp-pm-hl">' . esc_html__('CTA button', 'video-popup') . '</span>',
                        '<span class="vp-pm-hl">' . esc_html__('coupon code', 'video-popup') . '</span>',
                        '<span class="vp-pm-hl">' . esc_html__('WhatsApp', 'video-popup') . '</span>'
                    );
                ?></strong>
            </p>
            <p class="vp-option-tagline">
                <strong><?php
                    printf(
                        /* translators: %1$s: "impressions", %2$s: "button clicks" (each highlighted) */
                        esc_html__('Close the popup automatically after the countdown or when the video ends, and track %1$s and %2$s right here in your settings.', 'video-popup'),
                        '<span class="vp-pm-hl">' . esc_html__('impressions', 'video-popup') . '</span>',
                        '<span class="vp-pm-hl">' . esc_html__('button clicks', 'video-popup') . '</span>'
                    );
                ?></strong>
            </p>
            <p class="vp-option-tagline">
                <strong><?php
                    printf(
                        /* translators: %1$s: "WooCommerce product" (highlighted), %2$s is opening link tag, %3$s is closing link tag */
                        esc_html__('Run one promo across your site from this page, or use the %2$s[video_popup_opl] shortcode%3$s to show a different promo on any page, post, or %1$s.', 'video-popup'),
                        '<span class="vp-pm-hl">' . esc_html__('WooCommerce product', 'video-popup') . '</span>',
                        '<a href="' . esc_url(admin_url('admin.php?page=' . $this->get_const('plugin_id') . '_shortcode#vp-promo-mode')) . '">',
                        '</a>'
                    );
                ?></strong>
            </p>

            <div class="vp-promo-unlock-wrap">
                <a href="https://videopopup.net/?utm_source=plugin&utm_medium=pm_unlock_link&utm_campaign=opl_settings_page#get-premium" target="_blank" class="vp-promo-unlock">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 9.9-1"/></svg>
                    <?php esc_html_e('Unlock Promo Mode & All Premium Features', 'video-popup'); ?>
                </a>
                <a href="https://videopopup.net/try-premium/" target="_blank" class="vp-promo-demos"><?php esc_html_e('Try Promo Mode for Free!', 'video-popup'); ?></a>
                <a href="https://wp-time.com/video-popup-plugin-for-wordpress/#promo-mode-live-demos" target="_blank" class="vp-promo-demos"><?php esc_html_e('See Live Demos', 'video-popup'); ?></a>
            </div>

        </div>
        <?php
    }

    public function field_user_target_callback($args) {
        $defaults = $this->get_default_settings();
        $option_key = $this->get_const('settings_key') . $this->key_suffix;
        $options = get_option($option_key, $defaults);
        $input_id = isset($args['label_for']) ? $args['label_for'] : '';
        
        $current = isset($options['user_target']) ? $options['user_target'] : $defaults['user_target'];
        ?>
        <select id="<?php echo esc_attr($input_id); ?>" 
                name="<?php echo esc_attr($option_key); ?>[user_target]" 
                class="regular-text vp-select-200">
            <option value="all" <?php selected($current, 'all'); ?>><?php esc_html_e('Everyone', 'video-popup'); ?></option>
            <option value="users" <?php selected($current, 'users'); ?>><?php esc_html_e('Logged in users only', 'video-popup'); ?></option>
            <option value="visitors" <?php selected($current, 'visitors'); ?>><?php esc_html_e('Visitors only', 'video-popup'); ?></option>
        </select>
        <p class="vp-option-tagline"><?php esc_html_e('Choose who the video popup shows to. This lets you control whether the video popup shows for everyone, visitors only, or logged in users only.', 'video-popup'); ?></p>
        <?php
    }

    public function field_cookie_expiry_callback($args) {
        $defaults = $this->get_default_settings();
        $option_key = $this->get_const('settings_key') . $this->key_suffix;
        $options = get_option($option_key, $defaults);
        $input_id = isset($args['label_for']) ? $args['label_for'] : '';

        $get_cookie_name = false;
        
        if (!isset($options['cookie_expiry'])) {
            $options['cookie_expiry'] = $defaults['cookie_expiry'];
        }

        if (!isset($options['cookie_id'])) {
            $options['cookie_id'] = $defaults['cookie_id'];
        }

        if ( !empty($options['cookie_id']) && isset($_COOKIE[$options['cookie_id']]) ) {
            $get_cookie_name = sanitize_text_field($options['cookie_id']);
        }

        ?>
        <input type="text" id="<?php echo esc_attr($input_id); ?>" 
               name="<?php echo esc_attr($option_key); ?>[cookie_expiry]" 
               value="<?php echo esc_attr($options['cookie_expiry']); ?>" 
               class="regular-text vp-input-number">
        <p class="vp-option-tagline"><?php esc_html_e('Set how many days to wait before showing the video popup again for each visitor/user. For example: "7" means after showing the video popup to a visitor/user, it will not show again for that visitor/user until 7 days have passed. Only whole numbers are allowed. Leave it empty to show every visit.', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('This cookie only stores whether the video popup has been shown, and does not collect any personal data.', 'video-popup'); ?>">?</span></p>

        <?php if ( $get_cookie_name ) : ?>
            <p class="vp-delete-cookie-row">
                <button type="button" id="reset_vp_opl_cookie" class="button button-secondary"
                        data-cookie-name="<?php echo esc_attr($get_cookie_name); ?>"
                        data-msg-deleted="<?php esc_attr_e('Public On-Page Load cookie deleted successfully on this browser!', 'video-popup'); ?>"
                        data-msg-none="<?php esc_attr_e('No Public On-Page Load cookie found on this browser.', 'video-popup'); ?>"><?php esc_html_e('Delete Cookie', 'video-popup'); ?><span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('If the "Delete Cookie" button appears, it means you have already seen the popup. Instead of waiting for the cookie to expire, click the "Delete Cookie" button to delete the "Public On-Page Load" cookie from your browser. This will show the video popup again for you only and does not affect other users/visitors. Useful for testing.', 'video-popup'); ?>">?</span></button>
            </p>
        <?php endif; ?>

        <?php
    }

    public function field_allowed_post_id_callback($args) {
        $defaults = $this->get_default_settings();
        $option_key = $this->get_const('settings_key') . $this->key_suffix;

        $options = get_option($option_key, $defaults);
        $input_id = isset($args['label_for']) ? $args['label_for'] : '';
        
        if (!isset($options['allowed_post_id'])) {
            $options['allowed_post_id'] = $defaults['allowed_post_id'];
        }

        ?>
        <input type="text" id="<?php echo esc_attr($input_id); ?>" 
               name="<?php echo esc_attr($option_key); ?>[allowed_post_id]" 
               value="<?php echo esc_attr($options['allowed_post_id']); ?>" 
               class="regular-text vp-input-text">
        <p class="vp-option-tagline">
                <?php
                    printf(
                        // translators: %1$s and %3$s is opening link tag, %2$s and %4$s is closing link tag
                        esc_html__('Enter an ID of a single %1$sPost%2$s or %3$sPage%4$s (e.g., 4591). The video popup will always show on this ID, regardless of the display location settings above.', 'video-popup'),
                        '<a href="' . esc_url( admin_url('edit.php?post_type=post') ) . '" target="_blank">',
                        '</a>',
                        '<a href="' . esc_url( admin_url('edit.php?post_type=page') ) . '" target="_blank">',
                        '</a>'
                    );
                ?>
            </p>
        <?php
    }

    public function field_display_locations_callback($args) {
        $defaults = $this->get_default_settings();
        $option_key = $this->get_const('settings_key') . $this->key_suffix;
        $options = get_option($option_key, $defaults);
        
        if (!isset($options['display_locations']) || !is_array($options['display_locations'])) {
            $options['display_locations'] = array();
        }
        
        // An old "Entire Site (excluding WooCommerce pages)" shows as "Entire Site" + "Exclude WooCommerce pages"
        $display_locations = $this->get_utils()->normalize_display_locations($options['display_locations']);
        $has_entire = in_array('entire', $display_locations, true);

        $wrap_id = isset($args['label_for']) ? $args['label_for'] : '';
        ?>
        <div id="<?php echo esc_attr($wrap_id); ?>" class="vp-display-locations-grid">
            <p class="vp-option-tagline">
                <?php esc_html_e('Select where to show the video popup. You can leave all locations unchecked and use the "Always show on this ID" field.', 'video-popup'); ?>
            </p>
            
            <!-- General Locations -->
            <h4><?php esc_html_e('General Locations', 'video-popup'); ?></h4>
            <div class="vp-locations-group">
                <label>
                    <input type="checkbox" 
                        name="<?php echo esc_attr($option_key); ?>[display_locations][]" 
                        value="entire"
                        <?php checked(in_array('entire', $display_locations)); ?>>
                    <?php esc_html_e('Entire Site', 'video-popup'); ?>
                </label>

                <!-- Exclusions from "Entire Site": enabled only while "Entire Site" is checked (display-locations.js) -->
                <div class="vp-entire-excludes">
                    <p class="vp-option-tagline"><?php esc_html_e('Works only with "Entire Site". The video popup shows on the entire site, except the pages you check here.', 'video-popup'); ?></p>

                    <label<?php echo $has_entire ? '' : ' class="vp-checkbox-disabled"'; ?>>
                        <input type="checkbox" class="vp-entire-exclude"
                            name="<?php echo esc_attr($option_key); ?>[display_locations][]"
                            value="ex_woo"
                            <?php checked(in_array('ex_woo', $display_locations, true)); ?>
                            <?php disabled(!$has_entire); ?>>
                        <?php esc_html_e('Exclude WooCommerce pages', 'video-popup'); ?>
                        <span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('The shop, product, cart, checkout, My Account, and product category and tag pages, if WooCommerce is installed.', 'video-popup'); ?>">?</span>
                    </label>

                    <label<?php echo $has_entire ? '' : ' class="vp-checkbox-disabled"'; ?>>
                        <input type="checkbox" class="vp-entire-exclude"
                            name="<?php echo esc_attr($option_key); ?>[display_locations][]"
                            value="ex_posts"
                            <?php checked(in_array('ex_posts', $display_locations, true)); ?>
                            <?php disabled(!$has_entire); ?>>
                        <?php esc_html_e('Exclude posts', 'video-popup'); ?>
                        <span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('All single posts (post type post).', 'video-popup'); ?>">?</span>
                    </label>

                    <label<?php echo $has_entire ? '' : ' class="vp-checkbox-disabled"'; ?>>
                        <input type="checkbox" class="vp-entire-exclude"
                            name="<?php echo esc_attr($option_key); ?>[display_locations][]"
                            value="ex_pages"
                            <?php checked(in_array('ex_pages', $display_locations, true)); ?>
                            <?php disabled(!$has_entire); ?>>
                        <?php esc_html_e('Exclude pages', 'video-popup'); ?>
                        <span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('All pages (post type page). The homepage you set in Settings > Reading is not included, it is the "Homepage" location.', 'video-popup'); ?>">?</span>
                    </label>
                </div>

                <label>
                    <input type="checkbox" 
                        name="<?php echo esc_attr($option_key); ?>[display_locations][]" 
                        value="front"
                        <?php checked(in_array('front', $display_locations)); ?>>
                    <?php 
                        printf(
                            // translators: %1$s is opening link tag, %2$s is closing link tag
                            esc_html__('Homepage (will show the video popup on the static page you set in %1$sSettings > Reading%2$s > Homepage)', 'video-popup'),
                            '<a href="' . esc_url( admin_url('options-reading.php') ) . '" target="_blank">',
                            '</a>'
                        );
                    ?>
                </label>

                <label>
                    <input type="checkbox" 
                        name="<?php echo esc_attr($option_key); ?>[display_locations][]" 
                        value="home"
                        <?php checked(in_array('home', $display_locations)); ?>>
                    <?php 
                        printf(
                            // translators: %1$s is opening link tag, %2$s is closing link tag
                            esc_html__('Blog Page (will show the video popup on the page that displays your latest posts, or on the page set in %1$sSettings > Reading%2$s > Posts page)', 'video-popup'),
                            '<a href="' . esc_url( admin_url('options-reading.php') ) . '" target="_blank">',
                            '</a>'
                        );
                    ?>
                </label>
            </div>
            
            <!-- WordPress Content Types -->
            <h4><?php esc_html_e('WordPress Content Types', 'video-popup'); ?></h4>
            <div class="vp-locations-group">
                <label>
                    <input type="checkbox" 
                        name="<?php echo esc_attr($option_key); ?>[display_locations][]" 
                        value="posts"
                        <?php checked(in_array('posts', $display_locations)); ?>>
                    <?php 
                        printf(
                            // translators: %1$s is opening link tag, %2$s is closing link tag
                            esc_html__('%1$sPosts%2$s', 'video-popup'),
                            '<a href="' . esc_url( admin_url('edit.php?post_type=post') ) . '" target="_blank">',
                            '</a>'
                        );
                    ?>
                    <span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Shows on posts (post type post).', 'video-popup'); ?>">?</span>
                </label>

                <label>
                    <input type="checkbox" 
                        name="<?php echo esc_attr($option_key); ?>[display_locations][]" 
                        value="pages"
                        <?php checked(in_array('pages', $display_locations)); ?>>
                    <?php 
                        printf(
                            // translators: %1$s is opening link tag, %2$s is closing link tag
                            esc_html__('%1$sPages%2$s', 'video-popup'),
                            '<a href="' . esc_url( admin_url('edit.php?post_type=page') ) . '" target="_blank">',
                            '</a>'
                        );
                    ?>
                    <span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Shows on pages (post type page).', 'video-popup'); ?>">?</span>
                </label>

                <label>
                    <input type="checkbox" 
                        name="<?php echo esc_attr($option_key); ?>[display_locations][]" 
                        value="attach"
                        <?php checked(in_array('attach', $display_locations)); ?>>
                    <?php esc_html_e('Attachment Pages', 'video-popup'); ?>
                    <span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Shows on media attachment pages.', 'video-popup'); ?>">?</span>
                </label>

                <label class="vp-label-star"><input type="checkbox" value="none" disabled> <strong><?php esc_html_e('Custom Post Types (Premium)', 'video-popup'); ?></strong>
                    <span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Shows on public custom post types when available. Premium version only.', 'video-popup'); ?>">?</span>
                </label>
            </div>

            <!-- Taxonomies -->
            <h4><?php esc_html_e('WordPress Default Taxonomies', 'video-popup'); ?></h4>
            <div class="vp-locations-group">
                <label>
                    <input type="checkbox" 
                        name="<?php echo esc_attr($option_key); ?>[display_locations][]" 
                        value="cats"
                        <?php checked(in_array('cats', $display_locations)); ?>>
                    <?php esc_html_e('Categories', 'video-popup'); ?>
                    <span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Shows on category archive pages.', 'video-popup'); ?>">?</span>
                </label>

                <label>
                    <input type="checkbox" 
                        name="<?php echo esc_attr($option_key); ?>[display_locations][]" 
                        value="tags"
                        <?php checked(in_array('tags', $display_locations)); ?>>
                    <?php esc_html_e('Tags', 'video-popup'); ?>
                    <span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Shows on tag archive pages.', 'video-popup'); ?>">?</span>
                </label>
            </div>

            <!-- Special Pages -->
            <h4><?php esc_html_e('Special Pages', 'video-popup'); ?></h4>
            <div class="vp-locations-group">
                <label>
                    <input type="checkbox" 
                        name="<?php echo esc_attr($option_key); ?>[display_locations][]" 
                        value="search"
                        <?php checked(in_array('search', $display_locations)); ?>>
                    <?php esc_html_e('Search Results', 'video-popup'); ?>
                    <span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Shows on search results pages.', 'video-popup'); ?>">?</span>
                </label>

                <label>
                    <input type="checkbox" 
                        name="<?php echo esc_attr($option_key); ?>[display_locations][]" 
                        value="error"
                        <?php checked(in_array('error', $display_locations)); ?>>
                    <?php esc_html_e('404 Error Pages (useful for testing and preview)', 'video-popup'); ?>
                    <span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Shows on 404 error pages.', 'video-popup'); ?>">?</span>
                </label>
            </div>

            <!-- WooCommerce Pages -->
            <h4><?php esc_html_e('WooCommerce Pages', 'video-popup'); ?></h4>
            <div class="vp-locations-group premium-locations-group">
                <label class="vp-label-star"><input type="checkbox" value="none" disabled> <?php esc_html_e('Shop Page (Premium)', 'video-popup'); ?>
                    <span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Shows on the WooCommerce shop page. Premium version only.', 'video-popup'); ?>">?</span>
                </label>

                <label class="vp-label-star"><input type="checkbox" value="none" disabled> <?php esc_html_e('Product Pages (Premium)', 'video-popup'); ?>
                    <span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Shows on individual product pages. Premium version only.', 'video-popup'); ?>">?</span>
                </label>

                <label class="vp-label-star"><input type="checkbox" value="none" disabled> <?php esc_html_e('Cart Page (Premium)', 'video-popup'); ?>
                    <span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Shows on the cart page. Premium version only.', 'video-popup'); ?>">?</span>
                </label>

                <label class="vp-label-star"><input type="checkbox" value="none" disabled> <?php esc_html_e('Checkout Page (Premium)', 'video-popup'); ?>
                    <span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Shows on the checkout page. Premium version only.', 'video-popup'); ?>">?</span>
                </label>

                <label class="vp-label-star"><input type="checkbox" value="none" disabled> <?php esc_html_e('My Account Page (Premium)', 'video-popup'); ?>
                    <span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Shows on the customer account page. Premium version only.', 'video-popup'); ?>">?</span>
                </label>

                <label class="vp-label-star"><input type="checkbox" value="none" disabled> <?php esc_html_e('Product Categories (Premium)', 'video-popup'); ?>
                    <span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Shows on product category pages. Premium version only.', 'video-popup'); ?>">?</span>
                </label>

                <label class="vp-label-star"><input type="checkbox" value="none" disabled> <?php esc_html_e('Product Tags (Premium)', 'video-popup'); ?>
                    <span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Shows on product tag pages. Premium version only.', 'video-popup'); ?>">?</span>
                </label>

                <label class="vp-label-star"><input type="checkbox" value="none" disabled> <?php esc_html_e('WooCommerce other pages (Premium)', 'video-popup'); ?>
                    <span class="vp-tooltip" data-vp-tooltip="<?php esc_attr_e('Shows on WooCommerce pages not listed above. Premium version only.', 'video-popup'); ?>">?</span>
                </label>
            </div>
        </div>
        <?php
    }

    /**
     * Sanitizes and validates all settings
     * Ensures proper data format and generates cookie ID when needed
     * 
     * @param array $input Raw settings from form
     * @return array Sanitized settings
     */
    public function sanitize_settings($input) {
        $option_key = $this->get_const('settings_key') . $this->key_suffix;

        $sanitized = array();
        $defaults = $this->get_default_settings();

        $utils = $this->get_utils();

        // Verify nonce
        if ( !isset($_POST[$this->get_const('settings_nonce').$this->key_suffix]) || 
            !wp_verify_nonce(
                sanitize_key($_POST[$this->get_const('settings_nonce').$this->key_suffix]), 
                $this->get_const('settings_action').$this->key_suffix
            )) {
            add_settings_error(
                $option_key,
                'settings_error',
                esc_html__('Security check failed. Please try saving the settings again. If the problem persists, log out then log back in and try again.', 'video-popup'),
                'error'
            );
            return get_option($option_key, $defaults);
        }

        $sanitized['enable_onpage_load'] = isset($input['enable_onpage_load']) ? $utils->validate_checkbox($input['enable_onpage_load']) : 0;
        $sanitized['debug'] = isset($input['debug']) ? $utils->validate_checkbox($input['debug']) : 0;

        /* Sanitize Video Settings */
        $video_url = false;
        if ( isset($input['video_url']) ) {
            $sanitized['video_url'] = $utils->validate_url($input['video_url']) ?: '';
            $video_url = $sanitized['video_url'] ?: false;
        }

        $is_youtube = false;
        $is_vimeo = false;
        if ( $video_url ) {
            $is_youtube = $utils->is_youtube($video_url);
            $is_vimeo = $utils->is_vimeo($video_url);
        }

        if ($is_youtube) {
            $youtube_video_id = $utils->get_video_id($video_url, 'youtube');
            if ( $youtube_video_id ) {
                $video_url = 'https://www.youtube.com/watch?v=' . $youtube_video_id;
                $sanitized['video_url'] = $video_url;
            }
        }

        if ($is_vimeo) {
            $vimeo_video_id = $utils->get_video_id($video_url, 'vimeo');
            if ( $vimeo_video_id ) {
                $video_url = 'https://vimeo.com/' . $vimeo_video_id;
                $sanitized['video_url'] = $video_url;
            }
        }

        $sanitized['autoplay'] = isset($input['autoplay']) ? $utils->validate_checkbox($input['autoplay']) : 0;
        $sanitized['mute'] = isset($input['mute']) ? $utils->validate_checkbox($input['mute']) : 0;

        $sanitized['no_cookie'] = isset($input['no_cookie']) && ($is_youtube || $is_vimeo) ? $utils->validate_checkbox($input['no_cookie']) : 0;

        $sanitized['wrap_close'] = isset($input['wrap_close']) ? $utils->validate_checkbox($input['wrap_close']) : 0;

        if ( isset($input['user_target']) && in_array($input['user_target'], array('all', 'users', 'visitors')) ) {
            $sanitized['user_target'] = $input['user_target'];
        } else {
            $sanitized['user_target'] = $defaults['user_target'];
        }

        if ( isset($input['cookie_expiry']) ) {
            $cookie_expiry = trim($input['cookie_expiry']);
            $cookie_expiry = $cookie_expiry >= 1 ? true : false;
            $sanitized['cookie_expiry'] = $cookie_expiry ? $utils->validate_number($input['cookie_expiry'], $defaults['cookie_expiry']) : '';
        }

        if ( isset($input['allowed_post_id']) ) {
            $allowed_post_id = trim($input['allowed_post_id']);
            $allowed_post_id = $allowed_post_id >= 1 ? true : false;
            $sanitized['allowed_post_id'] = $allowed_post_id ? $utils->validate_number($input['allowed_post_id'], $defaults['allowed_post_id']) : '';
        }

        if ( isset($sanitized['video_url']) && !empty($sanitized['video_url']) && 
             isset($sanitized['cookie_expiry']) && !empty($sanitized['cookie_expiry']) ) {
            
            $current_options = get_option($option_key, $defaults);
            $current_video_url = isset($current_options['video_url']) ? $current_options['video_url'] : '';
            $current_cookie_id = isset($current_options['cookie_id']) ? $current_options['cookie_id'] : '';
            $current_cookie_expiry = isset($current_options['cookie_expiry']) ? $current_options['cookie_expiry'] : '';

            if ($current_video_url !== $sanitized['video_url'] || $current_cookie_expiry !== $sanitized['cookie_expiry']) {
                $sanitized['cookie_id'] = 'vp_opl_coo_general_'.uniqid().'_'.time();
            } else {
                $sanitized['cookie_id'] = $current_cookie_id;
            }
        } else {
            $sanitized['cookie_id'] = '';
        }

        // Define valid display locations
        $valid_locations = array('entire', 'entire_ex_woo', 'ex_woo', 'ex_posts', 'ex_pages', 'home', 'front', 'posts', 'pages', 'cats', 'tags', 'attach', 'error', 'search');

        // Initialize display_locations array
        $sanitized['display_locations'] = array();

        // Check if display_locations is set and is array
        if (isset($input['display_locations']) && is_array($input['display_locations'])) {
            foreach ($input['display_locations'] as $location) {
                // Only add valid locations
                if (in_array($location, $valid_locations)) {
                    $sanitized['display_locations'][] = $location;
                }
            }
        }

        // An old "Entire Site (excluding WooCommerce pages)" is saved as "Entire Site" + "Exclude WooCommerce pages",
        // and the exclusions are kept only with "Entire Site"
        $sanitized['display_locations'] = $this->get_utils()->normalize_display_locations($sanitized['display_locations']);

        // If no valid locations selected, set default
        if (empty($sanitized['display_locations'])) {
            $sanitized['display_locations'] = array();
        }

        add_settings_error(
            $option_key,
            'settings_updated',
            esc_html__('Settings saved!', 'video-popup'),
            'updated'
        );

        return wp_parse_args($sanitized, $defaults);
    }

    /**
     * Renders the settings page
     * Displays complete form with all sections and fields
     */
    public function render_page() {
        $shortcode_ref_url = admin_url('admin.php?page=' . $this->get_const('plugin_id') . '_shortcode');

        $utils = $this->get_utils();
        ?>
            <div class="wrap vp-settings-form vp-general-settings-form vp-opl-settings-form">
                <?php $utils->get_cta('opl_settings_page'); ?>
            </div>

            <div class="wrap vp-settings-form vp-general-settings-form vp-opl-settings-form">

                <div class="vp-settings-header">
                    <h1><?php esc_html_e('Public On-Page Load Settings', 'video-popup'); ?></h1>

                    <?php settings_errors($this->get_const('settings_key') . $this->key_suffix); ?>

                    <p>
                        <?php
                            printf(
                                // translators: %1$s is opening link tag, %2$s is closing link tag
                                esc_html__('Set up a video to automatically show as a popup on specific locations. See %1$sLive Demos%2$s.', 'video-popup'),
                                '<a href="https://wp-time.com/video-popup-plugin-for-wordpress/#all-live-demos" target="_blank">',
                                '</a>'
                            );
                        ?>
                    </p>

                    <p class="vp-settings-note">
                        <?php
                            printf(
                                // translators: %1$s is opening link tag, %2$s is closing link tag
                                esc_html__('Note: These settings do not apply to the %1$sOn-Page Load Shortcode%2$s, which has its own attributes to configure it.', 'video-popup'),
                                '<a href="' . esc_url($shortcode_ref_url) . '#vp-opl-shortcode">',
                                '</a>'
                            );
                        ?>
                    </p>
                </div>

                <nav class="vp-toc" id="vp-toc" aria-label="<?php echo esc_attr__('Jump to', 'video-popup'); ?>">
                    <p class="vp-toc-title"><?php esc_html_e('Jump to', 'video-popup'); ?></p>
                    <ul class="vp-toc-list">
                        <li><a href="#vp-general-options"><?php esc_html_e('Enable/Disable', 'video-popup'); ?></a></li>
                        <li><a href="#vp-sec-video"><?php esc_html_e('Video', 'video-popup'); ?></a></li>
                        <li><a href="#vp-sec-appearance"><?php esc_html_e('Appearance (Premium)', 'video-popup'); ?></a></li>
                        <li><a href="#vp-sec-player"><?php esc_html_e('VP Max Player (Premium)', 'video-popup'); ?></a></li>
                        <li><a href="#vp-sec-behavior"><?php esc_html_e('Behavior', 'video-popup'); ?></a></li>
                        <li><a href="#vp-sec-display"><?php esc_html_e('Display', 'video-popup'); ?></a></li>
                        <li><a href="#vp-sec-promo"><?php esc_html_e('Promo Mode (Premium)', 'video-popup'); ?></a></li>
                    </ul>
                </nav>

                <form method="post" action="options.php">
                    <?php settings_fields($this->get_const('settings_group') . $this->key_suffix); ?>

                    <?php wp_nonce_field($this->get_const('settings_action') . $this->key_suffix, $this->get_const('settings_nonce') . $this->key_suffix); ?>

                    <div class="vp-settings-section" id="vp-general-options">
                        <?php do_settings_sections($this->get_const('plugin_id') . $this->key_suffix . '_general_settings_section'); ?>
                    </div>

                    <div class="vp-settings-section" id="vp-sec-video">
                        <?php do_settings_sections($this->get_const('plugin_id') . $this->key_suffix . '_video_settings_section'); ?>
                    </div>

                    <div class="vp-settings-section" id="vp-sec-appearance">
                        <?php do_settings_sections($this->get_const('plugin_id') . $this->key_suffix . '_appearance_settings_section'); ?>
                    </div>

                    <div class="vp-settings-section" id="vp-sec-player">
                        <?php do_settings_sections($this->get_const('plugin_id') . $this->key_suffix . '_player_settings_section'); ?>
                    </div>

                    <div class="vp-settings-section" id="vp-sec-behavior">
                        <?php do_settings_sections($this->get_const('plugin_id') . $this->key_suffix . '_behavior_settings_section'); ?>
                    </div>

                    <div class="vp-settings-section" id="vp-sec-display">
                        <?php do_settings_sections($this->get_const('plugin_id') . $this->key_suffix . '_display_settings_section'); ?>
                    </div>

                    <div class="vp-settings-section" id="vp-sec-promo">
                        <?php do_settings_sections($this->get_const('plugin_id') . $this->key_suffix . '_admode_settings_section'); ?>
                    </div>

                    <div id="vp-submit" class="vp-form-btns">
                        <div><input type="submit" name="submit" id="submit" class="button button-primary" value="<?php echo esc_attr__('Save Changes', 'video-popup'); ?>"></div>
                        <div class="vp-premium-btn">
                            <a href="https://videopopup.net/?utm_source=plugin&utm_medium=button&utm_campaign=opl_settings_page#get-premium" target="_blank" class="vp-get-premium vp-button-tooltip">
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
