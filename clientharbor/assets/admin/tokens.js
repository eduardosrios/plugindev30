/* global wp */
(function () {
    'use strict';

    document.addEventListener('click', function (event) {
        var button = event.target.closest('[data-clientharbor-copy-token]');
        var panel;
        var status;
        var token;
        var range;
        var selection;
        if (!button) {
            return;
        }
        panel = button.closest('.clientharbor-token-help');
        status = panel.querySelector('.clientharbor-token-status');
        token = button.getAttribute('data-clientharbor-copy-token');
        range = document.createRange();
        range.selectNodeContents(button.parentElement.querySelector('code'));
        selection = window.getSelection();
        selection.removeAllRanges();
        selection.addRange(range);
        status.textContent = wp.i18n.__('Placeholder selected. Copy it using your keyboard.', 'clientharbor');
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(token).then(function () {
                status.textContent = wp.i18n.__('Placeholder copied.', 'clientharbor');
            }).catch(function () {
                status.textContent = wp.i18n.__('Placeholder selected. Copy it using your keyboard.', 'clientharbor');
            });
        }
    });
}());
