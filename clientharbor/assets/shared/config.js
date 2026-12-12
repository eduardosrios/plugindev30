/* jshint strict: true, undef: true, unused: true, browser: true */
(function () {
    'use strict';
    var keys = ['appearance', 'appearance-policy', 'dashboard', 'sidebar', 'navigation', 'portability', 'mail', 'toolbar-hidden'];

    /** Read only inert configuration already authorized for this document. */
    window.clientharborConfig = function (key) {
        var node;
        var value;
        if (typeof key !== 'string' || keys.indexOf(key) === -1) {
            return {};
        }
        node = document.getElementById('clientharbor-data-' + key);
        if (!node || !node.hasAttribute('data-clientharbor-config')) {
            return {};
        }
        try {
            value = JSON.parse(node.getAttribute('data-clientharbor-config'));
        } catch (error) {
            return {};
        }
        return value && Object.getPrototypeOf(value) === Object.prototype ? value : {};
    };
}());
