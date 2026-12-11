/* global clientharborSidebar: false */
/* jshint strict: true, undef: true, unused: true, browser: true */
(function () {
    'use strict';

    var link = document.querySelector('#toplevel_page_clientharbor-dashboards .wp-submenu a[href="https://codecanyon.net/user/webdesigntrade"]');
    if (link) {
        link.setAttribute('aria-label', clientharborSidebar.label);
        link.setAttribute('target', '_blank');
        link.setAttribute('rel', 'noopener noreferrer');
    }
}());