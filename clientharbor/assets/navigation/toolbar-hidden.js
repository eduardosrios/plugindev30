/* global clientharborToolbarHidden: false */
(function () {
    'use strict';
    var content = document.getElementById('wpcontent'), menu = document.getElementById('adminmenu'), wrap = document.getElementById('wpwrap'), node = document.getElementById('wp-admin-bar-menu-toggle'), opener, link;
    if (!content || !menu || !wrap) { return; }
    opener = document.createElement('ul');
    opener.className = 'clientharbor-admin-menu-opener';
    if (!node) {
        node = document.createElement('li');
        node.id = 'wp-admin-bar-menu-toggle';
        link = document.createElement('a');
        link.href = '#';
        node.appendChild(link);
    }
    link = node.querySelector('a');
    if (!link) { return; }
    link.textContent = clientharborToolbarHidden.menuLabel;
    link.className = 'clientharbor-admin-menu-toggle';
    link.setAttribute('data-clientharbor-menu-toggle', '');
    link.setAttribute('role', 'button');
    link.setAttribute('tabindex', '0');
    link.setAttribute('aria-controls', 'adminmenuwrap');
    link.setAttribute('aria-expanded', String(wrap.classList.contains('wp-responsive-open')));
    link.addEventListener('keydown', function (event) {
        if (event.key === ' ') { event.preventDefault(); link.click(); }
    });
    // Retain the native node identity so WordPress owns menu state and focus.
    opener.appendChild(node);
    content.insertBefore(opener, content.firstChild);
}());
