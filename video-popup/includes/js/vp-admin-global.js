(function () {
    'use strict';

    /**
     * Video Popup: scripts loaded on every admin page (in the footer)
     */

    var vars = window.vpAdminGlobal || {};

    /**
     * "Premium Version" submenu link: opens in a new tab,
     * since WordPress does not support target and rel for submenu items
     */
    var premiumLink = document.querySelector('#adminmenu .wp-submenu li.vp-premium-menu-item a');
    if ( premiumLink ) {
        premiumLink.setAttribute('target', '_blank');
        premiumLink.setAttribute('rel', 'noopener');
    }

    /**
     * Update notice badge: shows "1" next to the plugin menu and its first submenu item
     * while there is an update notice the user has not seen yet
     */
    if ( vars.showBadge === '1' ) {
        var mainMenuLink = document.querySelector('li.toplevel_page_video_popup > a.toplevel_page_video_popup');
        var mainMenuLabel = document.querySelector('li.toplevel_page_video_popup > a.toplevel_page_video_popup .wp-menu-name');
        var submenuFirstItem = document.querySelector('li.toplevel_page_video_popup .wp-submenu li.wp-first-item > a');

        if ( mainMenuLink ) {
            mainMenuLink.classList.add('vp-menu-has-notice');
        }

        if ( mainMenuLabel ) {
            var badgeMain = document.createElement('span');
            badgeMain.className = 'update-plugins count-1';
            badgeMain.innerHTML = '<span class="plugin-count">1</span>';
            mainMenuLabel.append(' ', badgeMain);
        }

        if ( submenuFirstItem ) {
            var badgeSub = document.createElement('span');
            badgeSub.className = 'update-plugins count-1';
            badgeSub.innerHTML = '<span class="plugin-count">1</span>';
            submenuFirstItem.append(' ', badgeSub);
        }
    }
})();