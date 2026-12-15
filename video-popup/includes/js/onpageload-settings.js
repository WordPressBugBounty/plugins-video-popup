(function () {
    'use strict';

    /**
     * Public On-Page Load settings page scripts
     */

    /**
     * "Delete Cookie" button under the Cookie Expiry field
     * Deletes the Public On-Page Load cookie from this browser, for testing
     */
    document.addEventListener('DOMContentLoaded', function() {
        var button = document.getElementById('reset_vp_opl_cookie');
        if ( !button ) {
            return;
        }

        function vpPublicOplDeleteCookie(name) {
            if ( document.cookie.match(new RegExp('(^| )' + name + '=([^;]+)')) ) {
                document.cookie = `${name}=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/`;
                alert(button.getAttribute('data-msg-deleted'));
            }
            else{
                alert(button.getAttribute('data-msg-none'));
            }
        }

        button.addEventListener('click', function(e) {
            e.preventDefault();
            vpPublicOplDeleteCookie(button.getAttribute('data-cookie-name'));
        });
    });

    /**
     * Confirms before saving a changed or cleared Video URL / Cookie Expiry,
     * since that resets the visitors' wait periods (messages come from vpOplSettingsVars)
     */
    document.addEventListener('DOMContentLoaded', function() {

        var vars = window.vpOplSettingsVars || {};

        function vpOplConfirmUrlAndCookie() {
            const form = document.querySelector('.vp-settings-form form');
            if ( !form ) {
                return;
            }

            const cookieExpiryField = document.getElementById('vp_input_cookie_expiry');
            if ( !cookieExpiryField ) {
                return;
            }
            const cookieExpiryCurrentValue = cookieExpiryField.value ? cookieExpiryField.value.trim() : '';
            const cookieExpiryEmptyMsg = vars.cookieExpiryEmptyMsg || '';
            const cookieExpiryChangeMsg = vars.cookieExpiryChangeMsg || '';

            const videoUrlField = document.getElementById('vp_input_video_url');
            if ( !videoUrlField ) {
                return;
            }
            const videoUrlCurrentValue = videoUrlField.value ? videoUrlField.value.trim() : '';
            const videoUrlEmptyMsg = vars.videoUrlEmptyMsg || '';
            const videoUrlChangeMsg = vars.videoUrlChangeMsg || '';

            const bothFieldsEmpty = vars.bothFieldsEmpty || '';

            if (form) {
                form.addEventListener('submit', function(e) {

                    let getVideoUrlValue = videoUrlField.value ? videoUrlField.value.trim() : '';
                    let getCookieExpiryFieldValue = cookieExpiryField.value ? cookieExpiryField.value.trim() : '';

                    let makeConfirm = false;
                    if ( cookieExpiryCurrentValue && videoUrlCurrentValue && (!getVideoUrlValue || getVideoUrlValue !== videoUrlCurrentValue)
                    || cookieExpiryCurrentValue && videoUrlCurrentValue && (!getCookieExpiryFieldValue || getCookieExpiryFieldValue !== cookieExpiryCurrentValue) ) {
                        makeConfirm = true;
                    }

                    if ( makeConfirm ) {

                        if ( !getVideoUrlValue && !getCookieExpiryFieldValue ) {
                            if ( !confirm(bothFieldsEmpty) ) {
                                e.preventDefault();
                                if ( !getVideoUrlValue ) {
                                    videoUrlField.value = videoUrlCurrentValue;
                                }
                                if ( !getCookieExpiryFieldValue ) {
                                    cookieExpiryField.value = cookieExpiryCurrentValue
                                }
                                return;
                            }
                        }

                        else if ( !getVideoUrlValue || getVideoUrlValue !== videoUrlCurrentValue ) {
                            let videoUrlMsg = !getVideoUrlValue ? videoUrlEmptyMsg : videoUrlChangeMsg;
                            if ( !confirm(videoUrlMsg) ) {
                                e.preventDefault();
                                videoUrlField.value = videoUrlCurrentValue;
                                return;
                            }
                        }

                        else if ( !getCookieExpiryFieldValue || getCookieExpiryFieldValue !== cookieExpiryCurrentValue ) {
                            let cookieExpiryMsg = !getCookieExpiryFieldValue ? cookieExpiryEmptyMsg : cookieExpiryChangeMsg;
                            if ( !confirm(cookieExpiryMsg) ) {
                                e.preventDefault();
                                cookieExpiryField.value = cookieExpiryCurrentValue ? cookieExpiryCurrentValue : '';
                                return;
                            }
                        }
                    }

                });
            }
        }

        vpOplConfirmUrlAndCookie();
    });
})();