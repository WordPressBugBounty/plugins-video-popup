<?php
/**
 * Uninstall handler for Video Popup.
 *
 * Removes the plugin settings and data when the plugin is deleted.
 * On multisite, the data of every site is removed.
 *
 * @package Video_Popup
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Delete plugin data on the current site.
 *
 * @return void
 */
function video_popup_uninstall_site() {
	delete_option( 'video_popup_settings' );
	delete_option( 'video_popup_settings_version' );

	delete_option( 'video_popup_settings_onpage_load' );
	delete_option( 'video_popup_settings_onpage_load_version' );

	delete_option( 'video_popup_settings_notified_version' );
	delete_option( 'video_popup_settings_first_use' );

	// Used by version 2.0.4 and earlier, no longer used since version 2.5.
	delete_option( 'video_popup_settings_admin_notify' );
}

/**
 * Run the uninstall on the current site, or on every site of a multisite network.
 *
 * @return void
 */
function video_popup_uninstall() {
	if ( ! is_multisite() ) {
		video_popup_uninstall_site();
	} else {
		$site_ids = get_sites(
			array(
				'fields' => 'ids',
				'number' => 0,
			)
		);

		foreach ( $site_ids as $site_id ) {
			switch_to_blog( $site_id );
			video_popup_uninstall_site();
			restore_current_blog();
		}
	}

	// The promo box closing time is saved per user (user meta is shared by all sites of a network).
	delete_metadata( 'user', 0, 'vp_promo_box_closed_at', '', true );
}

video_popup_uninstall();