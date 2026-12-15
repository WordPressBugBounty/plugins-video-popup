(function () {
    'use strict';

document.addEventListener('DOMContentLoaded', function() {

    function videoPopupDisplayLocations() {
        // Get all the location checkboxes

        const locationGroup = document.querySelector('.vp-locations-group');
        if ( !locationGroup ) {
            return;
        }

        const entireSiteCheckbox = locationGroup.querySelector('input[value="entire"]');

        // The exclusions under "Entire Site" (Exclude WooCommerce pages / posts / pages)
        const excludeCheckboxes = document.querySelectorAll('.vp-locations-group input.vp-entire-exclude');

        // Every other location checkbox (the exclusions are not part of it)
        const locationCheckboxes = document.querySelectorAll('.vp-locations-group input[type="checkbox"]:not(.vp-entire-exclude)');

        // Function to disable/enable other checkboxes
        function toggleOtherCheckboxes(shouldDisable, selectedCheckbox) {
            locationCheckboxes.forEach(function(checkbox) {
                // Skip the currently selected checkbox
                if (checkbox === selectedCheckbox) {
                    return;
                }

                // Keep star checkbox always disabled
                if (checkbox.closest('.vp-label-star')) {
                    return;
                }

                // Disable/enable the checkbox
                checkbox.disabled = shouldDisable;

                // Add visual indication of disabled state
                if (shouldDisable) {
                    checkbox.checked = false; // Uncheck the checkbox if we're disabling it
                    checkbox.parentNode.classList.add('vp-checkbox-disabled');
                } else {
                    checkbox.parentNode.classList.remove('vp-checkbox-disabled');
                }
            });
        }

        // The exclusions work only with "Entire Site": enabled while it is checked, disabled and unchecked otherwise
        function toggleExcludeCheckboxes(shouldEnable) {
            excludeCheckboxes.forEach(function(checkbox) {
                checkbox.disabled = !shouldEnable;

                if (shouldEnable) {
                    checkbox.parentNode.classList.remove('vp-checkbox-disabled');
                } else {
                    checkbox.checked = false;
                    checkbox.parentNode.classList.add('vp-checkbox-disabled');
                }
            });
        }

        // Function to handle "Entire Site" checkbox change
        function handleEntireSiteChange(event) {
            const clickedCheckbox = event.target;
            const isChecked = clickedCheckbox.checked;

            // If checkbox is checked, disable all other options and enable the exclusions
            if (isChecked) {
                toggleOtherCheckboxes(true, clickedCheckbox);
            } else {
                // If checkbox is unchecked, enable all options and disable the exclusions
                toggleOtherCheckboxes(false, clickedCheckbox);
            }

            toggleExcludeCheckboxes(isChecked);
        }

        // Initial check for pre-selected values
        function checkInitialState() {
            const isEntire = !!(entireSiteCheckbox && entireSiteCheckbox.checked);

            if (isEntire) {
                toggleOtherCheckboxes(true, entireSiteCheckbox);
            }

            toggleExcludeCheckboxes(isEntire);
        }

        // Add event listener to the "Entire Site" checkbox
        if (entireSiteCheckbox) {
            entireSiteCheckbox.addEventListener('change', handleEntireSiteChange);
        }

        // Check initial state
        checkInitialState();
    }

    videoPopupDisplayLocations();

});

})();
