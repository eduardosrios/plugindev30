/* jshint strict: true, undef: true, unused: true, browser: true */
(function () {
    'use strict';
    var config = window.clientharborConfig('sidebar');

    var link = document.querySelector('#toplevel_page_clientharbor-dashboards .wp-submenu a[href="https://codecanyon.net/user/webdesigntrade"]');
    if (link) {
        link.setAttribute('aria-label', config.label);
        link.setAttribute('target', '_blank');
        link.setAttribute('rel', 'noopener noreferrer');
    }
}());