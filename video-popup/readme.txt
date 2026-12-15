=== Video Popup – Display YouTube, Vimeo, MP4 & WebM Videos in Popups ===
Contributors: Alobaidi
Tags: video popup, video lightbox, youtube popup, youtube lightbox, video marketing
Requires at least: 6.0
Tested up to: 7.2
Stable tag: 2.5
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html

Turn your videos into attention-grabbing popups. Show YouTube, Vimeo, MP4 & WebM videos on click or automatically on page load, on any page or post.

== Description ==

Video Popup shows your YouTube, Vimeo, MP4, and WebM videos in a modern, responsive popup or lightbox that opens over your page. Open it when visitors click a link or an image, or show it automatically when the page loads, the simple way to put your video marketing in front of every visitor.

Trusted by thousands of WordPress sites since 2016. [See all the live demos](https://wp-time.com/video-popup-plugin-for-wordpress/#all-live-demos).

### Features

1. Easy to use - create a video popup in seconds with the Video Popup Builder, no code needed.
2. Unlimited video popups for your YouTube (including Shorts), Vimeo, MP4, and WebM videos.
3. Open the video popup on click, from any text link, a YouTube preview image, or your own image.
4. Public On-Page Load: show a video popup automatically when the page loads. Perfect for video marketing, product launches, and announcements.
5. Select where to show the On-Page Load popup (entire site, homepage, blog page, posts, pages, or a specific post or page).
6. Choose who sees it: everyone, visitors only, or logged in users only, and set a cookie expiry so returning visitors don't see the same video again and again.
7. `[video_popup]` shortcode for Gutenberg, the Classic Editor, and any page builder.
8. Autoplay, mute, and Privacy Mode for YouTube (youtube-nocookie.com) and Vimeo.
9. Modern, responsive popup design that works on all devices and major browsers.
10. Lightweight and jQuery-free, optimized for performance.
11. Shortcode Reference page in your dashboard, with examples you can copy in one click, and clear explanations under every option.

### Live Demos

See it in action before you install:

* [All Live Demos](https://wp-time.com/video-popup-plugin-for-wordpress/#all-live-demos)
* [On-Page Load](https://wp-time.com/public-on-page-load-video-popup-live-demo/) - a video popup that shows automatically when the page loads.

### Video Popup Premium

**Turn every video view into a sale.** Video Popup Premium adds a CTA button to any video popup, video ads with Promo Mode, a product video under the WooCommerce Add to Cart button, a custom video player for MP4 and WebM with your brand color, a watermark, scroll-triggered popups, and more designs. Your free popups keep working after the upgrade.

* [Video Popup Premium](https://videopopup.net/?utm_source=repository&utm_medium=link&utm_campaign=video_popup_f#get-premium)
* [Try Premium for Free](https://videopopup.net/try-premium/)
* [Live Demos](https://wp-time.com/video-popup-plugin-for-wordpress/#all-live-demos)

[youtube https://www.youtube.com/watch?v=LKr45mThAJU]

### You May Also Like - From Our Plugins

[Preloader Plugin](https://wordpress.org/plugins/the-preloader/) - Lightweight preloader and loading screen for WordPress. Set it up in 3 steps.

[Extend Link Plugin](https://wordpress.org/plugins/extend-link/) - Link Options for WordPress Editor.

== Installation ==

### Installation & Configuration

1. Upload the 'video-popup' folder to the '/wp-content/plugins/' directory, or install it from Plugins > Add Plugin.
2. Activate the plugin through the Plugins menu in WordPress.
3. To open a video popup on click: in the Classic Editor (or the Classic block), select some text, click the "Video Popup" button, enter your video URL, and insert. Or use the `[video_popup]` shortcode, for example: `[video_popup url="https://www.youtube.com/watch?v=VIDEO_ID" text="Watch My Video"]`.
4. To show a video popup on page load: go to Video Popup > Public On-Page Load, enable it, enter your video URL, and choose where and for whom it appears.
5. Go to Video Popup > General Settings to set the default options for all your click popups.
6. Clear your site's cache if you're using a caching plugin.

For every shortcode attribute with examples, go to Video Popup > Shortcode Reference.

[Usage Guide](https://wp-time.com/video-popup-plugin-for-wordpress/#create-popup)

== Frequently Asked Questions ==

### Does the video open on the same page?

Yes. The video opens in a popup over your page with a dark overlay, so visitors watch it without leaving the page, and close it to continue browsing.

### Which video sources are supported?

YouTube (including Shorts and youtu.be links), Vimeo, and direct MP4 and WebM video files.

### Can I use it for video marketing?

Yes. Use the Public On-Page Load to show a promo video automatically to every visitor, on the pages you choose, and control who sees it and how often.

### Does it work with Gutenberg and page builders?

Yes. Use the `[video_popup]` shortcode anywhere shortcodes are supported, including Gutenberg and page builders, or use the Video Popup Builder in the Classic Editor and the Classic block.

### Why does the video start muted on page load?

Browsers block autoplay with sound. To make sure the video plays automatically in the Public On-Page Load popup, enable Mute along with Autoplay.

### Where can I find more help?

Go to Video Popup > Shortcode Reference and the FAQ section on the Public On-Page Load page inside your WordPress dashboard. You can also read the usage guide or contact us:

* [Usage Guide](https://videopopup.net/documentation/)
* [Contact us](https://wp-time.com/video-popup-plugin-for-wordpress/#contact)

== Screenshots ==

1. Video Popup.
2. Video Popup Builder.

== Changelog ==

= 2.5 =
1. Redesigned settings pages: the General Settings page is now split into clear sections, and the Public On-Page Load page has new sections with a "Jump to" menu.
2. Public On-Page Load: "Entire Site" can now exclude WooCommerce pages, posts, or pages.
3. New Shortcode Reference page, with a "Jump to" menu and examples you can copy in one click.
4. Fixed: video links added to the page after it loads now open in the popup.
5. Fixed: a title with quotes (") no longer breaks the link created by the Video Popup Builder.
6. Bug fixes and improvements.

All your popups and settings are kept. Enjoy!

= 2.0.4 =
1. Fixed: Direct video URLs with query parameters now work correctly.
2. Fixed: Compatibility issue with Google Analytics consent mode.
3. General improvements.

Note: If you are using a caching plugin, please clear your cache once to ensure the update is applied correctly.

= 2.0.3 =
1. Added playsInline support for MP4 videos to prevent forced fullscreen playback on mobile devices and improve the viewing experience.
2. Improved the settings structure.

Note: If you are using a caching plugin, please clear your cache once to ensure the update is applied correctly.

= 2.0.2 =
1. Core improvements.

After updating, no action is required on your part. Enjoy!

= 2.0.1 =
1. Fixed an issue that prevented MP4 and WebM videos from autoplaying in On Click popups. Autoplay now works properly even without muted sound for all supported video types (YouTube, Vimeo, MP4, and WebM) in On Click popups only. However, when using the Public On-Page Load feature, the video must be muted to ensure autoplay works due to browser autoplay policies.

Note: If you are using a caching plugin, please clear your cache once to ensure the update is applied correctly.

= 2.0.0 =
* Everything has changed in this version: a modern and responsive popup design, the new Public On-Page Load feature, improved performance, and more.
* Fully jQuery-free, with a built-in debug mode to detect JavaScript issues.
* The same builder and shortcode are still used. All your popups created with any version continue to work without any edits.
* The old On-Page Load feature has been re-developed and renamed to "Public On-Page Load", so you will need to enable it and set it up if you wish to use it.
* If you are using a caching plugin, please clear your cache once to ensure the new Video Popup modal and style load correctly.

= Earlier versions =
[Changelog of Earlier Versions](https://wp-time.com/changelog-of-earlier-free-versions-video-popup-plugin/)

== Upgrade Notice ==

= 2.5 =
Redesigned settings pages, a new Shortcode Reference page, and bug fixes. All your popups and settings are kept.