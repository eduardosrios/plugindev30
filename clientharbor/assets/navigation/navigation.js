(function () {
    'use strict';
    var config = window.clientharborConfig('navigation'), nextIndex = 1000;

    function each(nodes, callback) {
        Array.prototype.forEach.call(nodes, callback);
    }

    function updateOrder(container, reorder) {
        each(container.querySelectorAll('.clientharbor-rule'), function (row, index) {
            var input = row.querySelector('input[name$="[order]"]');
            if (input && reorder !== false) { input.value = index * 10; }
            row.querySelector('[data-clientharbor-move="up"]').disabled = index === 0;
            row.querySelector('[data-clientharbor-move="down"]').disabled = index === container.children.length - 1;
        });
    }

    function refreshNativeButtons() {
        var list = document.querySelector('[data-clientharbor-kind="navigation"]');
        if (!list) { return; }
        each(document.querySelectorAll('[data-clientharbor-native]'), function (button) {
            var found = false, identity = button.getAttribute('data-clientharbor-native');
            each(list.querySelectorAll('input[name$="[source]"]'), function (input) {
                if (input.value === identity) { found = true; }
            });
            button.disabled = found;
        });
    }

    function addRow(kind, templateId) {
        var list = document.querySelector('[data-clientharbor-kind="' + kind + '"]'), template = document.getElementById(templateId), fragment, row;
        if (!list || !template) { return; }
        fragment = template.content.cloneNode(true);
        each(fragment.querySelectorAll('[name], [id], [for]'), function (element) {
            each(['name', 'id', 'for'], function (attribute) {
                var value = element.getAttribute(attribute);
                if (value) { element.setAttribute(attribute, value.replace(/__index__/g, String(nextIndex))); }
            });
        });
        nextIndex += 1;
        row = fragment.querySelector('.clientharbor-rule');
        list.appendChild(fragment);
        if (row) { row.open = true; row.querySelector('summary').focus(); }
        updateOrder(list, false);
        refreshNativeButtons();
    }

    function settingsEditors() {
        each(document.querySelectorAll('.clientharbor-repeat'), function (list) { updateOrder(list, false); });
        refreshNativeButtons();
        document.addEventListener('click', function (event) {
            var button = event.target.closest('button'), row, list, sibling, kind, rows;
            if (!button) { return; }
            kind = button.getAttribute('data-clientharbor-add');
            if (kind) { addRow(kind, 'clientharbor-template-' + kind); return; }
            kind = button.getAttribute('data-clientharbor-native');
            if (kind) { addRow('navigation', 'clientharbor-template-' + kind); return; }
            kind = button.getAttribute('data-clientharbor-sort');
            if (kind) {
                list = document.querySelector('[data-clientharbor-kind="' + kind + '"]');
                rows = Array.prototype.slice.call(list.children);
                rows.sort(function (left, right) { return left.querySelector('summary').textContent.localeCompare(right.querySelector('summary').textContent); });
                each(rows, function (item) { list.appendChild(item); });
                updateOrder(list);
                return;
            }
            row = button.closest('.clientharbor-rule');
            if (!row) { return; }
            list = row.parentNode;
            if (button.hasAttribute('data-clientharbor-remove')) {
                sibling = row.nextElementSibling || row.previousElementSibling;
                row.remove();
                if (sibling) { sibling.querySelector('summary').focus(); }
                updateOrder(list, false);
                refreshNativeButtons();
            } else if (button.hasAttribute('data-clientharbor-move')) {
                if (button.getAttribute('data-clientharbor-move') === 'up') {
                    sibling = row.previousElementSibling;
                    if (sibling) { list.insertBefore(row, sibling); }
                } else {
                    sibling = row.nextElementSibling;
                    if (sibling) { list.insertBefore(sibling, row); }
                }
                updateOrder(list);
                button.focus();
            }
        });
    }

    function comparable(url) {
        var link = new URL(url, window.location.href), page = link.searchParams.get('page');
        if (page) {
            each(config.nativeEntries || [], function (source) {
                var registered = new URL(source.url, window.location.href);
                if (source.parentPath && link.origin === registered.origin && page === registered.searchParams.get('page') && link.pathname === source.parentPath) {
                    link.pathname = registered.pathname;
                }
            });
        }
        if (/\/(edit|post-new)\.php$/.test(link.pathname) && !link.searchParams.has('post_type') && !link.searchParams.has('page')) { link.searchParams.set('post_type', 'post'); }
        return link;
    }

    function plainClick(event) {
        return event.button === 0 && !event.ctrlKey && !event.metaKey && !event.altKey && !event.shiftKey;
    }

    function setOpen(item, open) {
        var link = item.querySelector(':scope > a'), submenu = item.querySelector(':scope > .wp-submenu');
        item.classList.toggle('clientharbor-submenu-open', open);
        if (link && submenu) { link.setAttribute('aria-expanded', String(open)); }
    }

    function matching(left, right) {
        var first = comparable(left), second = comparable(right), matches = first.origin === second.origin && first.pathname === second.pathname;
        second.searchParams.forEach(function (value, key) {
            if (!first.searchParams.has(key) || first.searchParams.get(key) !== value) { matches = false; }
        });
        return matches;
    }

    function setLabelColor(link, color, index) {
        var stylesheet = document.getElementById('clientharbor-navigation-css'), className = 'clientharbor-label-color-' + index;
        if (!stylesheet || !stylesheet.sheet) { return; }
        // Keep the selected label color ahead of native menu-state selectors.
        stylesheet.sheet.insertRule('#adminmenu#adminmenu a.' + className + ' { color: ' + color + '; }', stylesheet.sheet.cssRules.length);
        link.classList.add(className);
    }

    function arrangeMenu(menu) {
        var nodes = {}, allowed = {}, topOrder = [], usedLinks = [], collapse = document.getElementById('collapse-menu');
        each(config.nativeEntries || [], function (source) {
            var parent = null, link = null, node = source.domId ? document.getElementById(source.domId) : null;
            if (source.parent) {
                each(config.nativeEntries || [], function (candidate) { if (candidate.id === source.parent) { parent = candidate; } });
                parent = parent && parent.domId ? document.getElementById(parent.domId) : null;
                if (parent) { each(parent.querySelectorAll('.wp-submenu a[href]'), function (candidate) { if (!link && usedLinks.indexOf(candidate) === -1 && matching(candidate.href, source.url)) { link = candidate; } }); }
                node = link ? link.parentNode : null;
            } else if (node) { link = node.querySelector(':scope > a'); }
            if (node && link && usedLinks.indexOf(link) === -1) { nodes[source.id] = { node: node, link: link }; usedLinks.push(link); }
        });
        each(config.entries || [], function (entry) {
            var link = null;
            allowed[entry.id] = true;
            if (entry.type === 'native' || nodes[entry.id]) { return; }
            each(menu.querySelectorAll('a[href]'), function (candidate) { if (!link && matching(candidate.href, entry.target)) { link = candidate; } });
            if (link) { nodes[entry.id] = { node: link.parentNode, link: link }; }
        });
        each(config.entries || [], function (entry, index) {
            var item = nodes[entry.id], parent = entry.parent ? nodes[entry.parent] : null, submenu, name, image, text;
            if (!item) { return; }
            item.link.setAttribute('data-clientharbor-destination-id', entry.id);
            if (entry.type === 'link') { item.link.href = entry.url; }
            if (entry.rename) {
                name = item.link.querySelector('.wp-menu-name') || item.link;
                each(name.childNodes, function (child) { if (child.nodeType === 3) { child.nodeValue = ''; } });
                name.insertBefore(document.createTextNode(entry.label + ' '), name.firstChild);
            }
            if (!parent) {
                item.node.classList.add('menu-top');
                item.link.classList.add('menu-top');
                if (!item.link.querySelector('.wp-menu-name')) {
                    name = document.createElement('div');
                    name.className = 'wp-menu-name';
                    while (item.link.firstChild) { name.appendChild(item.link.firstChild); }
                    item.link.appendChild(name);
                }
                image = item.link.querySelector('.wp-menu-image');
                if (!image) { image = document.createElement('div'); image.className = 'wp-menu-image'; image.setAttribute('aria-hidden', 'true'); item.link.insertBefore(image, item.link.firstChild); }
                if (entry.icon) {
                    image.textContent = '';
                    image.removeAttribute('style');
                    image.className = 'wp-menu-image dashicons-before ' + entry.icon;
                }
                if (collapse) { menu.insertBefore(item.node, collapse); } else { menu.appendChild(item.node); }
            } else {
                submenu = parent.node.querySelector(':scope > .wp-submenu');
                if (!submenu) { submenu = document.createElement('ul'); submenu.className = 'wp-submenu wp-submenu-wrap'; parent.node.appendChild(submenu); }
                parent.node.classList.add('wp-has-submenu');
                item.node.classList.remove('menu-top', 'wp-has-submenu', 'wp-has-current-submenu', 'wp-menu-open');
                item.link.classList.remove('menu-top', 'wp-has-submenu', 'wp-has-current-submenu', 'wp-menu-open');
                image = item.link.querySelector('.wp-menu-image');
                if (image) { image.remove(); }
                name = item.link.querySelector('.wp-menu-name');
                if (name) { while (name.firstChild) { item.link.insertBefore(name.firstChild, name); } name.remove(); }
                submenu.appendChild(item.node);
            }
            if (entry.newTab) { item.link.target = '_blank'; item.link.rel = 'noopener noreferrer'; }
            if (entry.className) { item.link.classList.add('clientharbor-style-' + entry.className); }
            if (entry.color) { setLabelColor(item.link, entry.color, index); }
            if (entry.type === 'section' || entry.type === 'separator') {
                item.link.removeAttribute('href');
                item.link.removeAttribute('target');
                item.link.setAttribute('role', entry.type === 'section' ? 'heading' : 'presentation');
                if (entry.type === 'section') { item.link.setAttribute('aria-level', '2'); }
                item.node.classList.add('clientharbor-menu-' + entry.type);
            }
            if (entry.heading && matching(window.location.href, entry.url)) {
                text = document.querySelector('#wpbody-content .wrap > h1');
                if (text) {
                    each(text.childNodes, function (child) { if (child.nodeType === 3) { child.nodeValue = ''; } });
                    text.insertBefore(document.createTextNode(entry.heading + ' '), text.firstChild);
                }
            }
        });
        each(config.entries || [], function (entry) { if (!entry.parent && nodes[entry.id]) { topOrder.push({id: entry.id, order: entry.order, node: nodes[entry.id].node}); } });
        each(config.separators || [], function (entry) { var node = document.getElementById(entry.domId); if (node) { topOrder.push({id: entry.id, order: entry.order, node: node}); } });
        topOrder.sort(function (left, right) { return left.order === right.order ? left.id.localeCompare(right.id) : left.order - right.order; });
        each(topOrder, function (entry) { if (collapse) { menu.insertBefore(entry.node, collapse); } else { menu.appendChild(entry.node); } });
        Object.keys(nodes).forEach(function (id) { if (!allowed[id]) { nodes[id].node.remove(); } });
        each(menu.querySelectorAll(':scope > li'), function (node) {
            var submenu = node.querySelector(':scope > .wp-submenu');
            if (submenu && !submenu.querySelector('a')) { submenu.remove(); node.classList.remove('wp-has-submenu', 'wp-has-current-submenu', 'wp-menu-open'); }
        });
    }

    function menuPolicy() {
        var menu = document.getElementById('adminmenu');
        if (!config.applies || !menu) { return; }
        if (config.folded && config.layout === 'vertical' && window.innerWidth > 782) { document.body.classList.add('folded'); }
        arrangeMenu(menu);
        each(menu.querySelectorAll(':scope > li.wp-has-submenu'), function (item) {
            var link = item.querySelector(':scope > a'), first = item.querySelector('.wp-submenu a[href]');
            if (!link) { return; }
            if (config.parentClick === 'first-child' && first) { link.href = first.href; }
            if (config.submenu !== 'default' || config.parentClick === 'toggle') {
                setOpen(item, item.classList.contains('wp-menu-open'));
            }
        });
        menu.addEventListener('click', function (event) {
            var link = event.target.closest('a'), item, open, toggle;
            if (!link || link.parentNode.parentNode !== menu || !plainClick(event) || link.target === '_blank') { return; }
            item = link.parentNode;
            if (!item.querySelector('.wp-submenu') || item.classList.contains('clientharbor-menu-section')) { return; }
            open = item.classList.contains('clientharbor-submenu-open');
            toggle = config.parentClick === 'toggle' || config.submenu === 'toggle' || config.submenu === 'accordion' || (config.submenu === 'two-step' && !open);
            if (!toggle) { return; }
            event.preventDefault();
            event.stopPropagation();
            if (config.submenu === 'accordion') { each(menu.children, function (other) { if (other !== item) { setOpen(other, false); } }); }
            setOpen(item, !open);
        }, true);
        menu.addEventListener('keydown', function (event) {
            var item;
            if (event.key === 'Escape') {
                item = event.target.closest('li.clientharbor-submenu-open');
                if (item) { setOpen(item, false); item.querySelector(':scope > a').focus(); event.preventDefault(); }
            }
        });
        accountRow(menu);
    }

    function accountRow(menu) {
        var row, link, avatar;
        if (!config.account || config.account === 'none') { return; }
        row = document.createElement('li');
        row.className = 'clientharbor-account';
        link = document.createElement('a');
        link.href = config.account === 'logout' ? config.logoutUrl : config.profileUrl;
        link.textContent = config.account === 'email' ? config.email : (config.account === 'logout' ? config.logoutLabel : config.displayName);
        if (config.account === 'avatar') {
            avatar = document.querySelector('#wp-admin-bar-my-account img.avatar');
            if (avatar) { link.insertBefore(avatar.cloneNode(true), link.firstChild); }
        }
        row.appendChild(link);
        menu.appendChild(row);
    }

    function destinationSearch() {
        var input = document.getElementById('clientharbor-destination-search'), list = document.getElementById('clientharbor-search-results'), empty = document.querySelector('.clientharbor-search-empty'), filter = document.getElementById('clientharbor-menu-filter'), section = document.querySelector('.clientharbor-quick-search');
        if (!input || !list || !section) { return; }
        input.addEventListener('input', function () {
            var term = input.value.toLowerCase().trim(), visible = 0;
            each(list.children, function (item) {
                item.hidden = !term || item.getAttribute('data-clientharbor-search-label').indexOf(term) === -1;
                if (!item.hidden) { visible += 1; }
            });
            list.hidden = !term || visible === 0;
            empty.hidden = !term || visible > 0;
        });
        input.addEventListener('keydown', function (event) {
            var first;
            if (event.key === 'Escape') { input.value = ''; input.dispatchEvent(new Event('input')); }
            if (event.key === 'ArrowDown') { first = list.querySelector('li:not([hidden]) a'); if (first) { first.focus(); event.preventDefault(); } }
        });
        section.addEventListener('click', function (event) {
            var link = event.target.closest('[data-clientharbor-recent-id]'), data;
            if (!link || section.getAttribute('data-clientharbor-recent-enabled') !== '1') { return; }
            data = new FormData();
            data.append('action', 'clientharbor_recent');
            data.append('nonce', section.getAttribute('data-clientharbor-recent-nonce'));
            data.append('id', link.getAttribute('data-clientharbor-recent-id'));
            if (navigator.sendBeacon) { navigator.sendBeacon(section.getAttribute('data-clientharbor-recent-url'), data); }
        });
        if (filter) {
            filter.addEventListener('input', function () {
                var term = filter.value.toLowerCase().trim();
                each(document.querySelectorAll('#adminmenu > li:not(.wp-menu-separator):not(#collapse-menu)'), function (item) {
                    item.classList.toggle('clientharbor-filtered-out', !!term && item.textContent.toLowerCase().indexOf(term) === -1);
                });
            });
        }
    }

    function initialize() {
        settingsEditors();
        menuPolicy();
        destinationSearch();
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', initialize); } else { initialize(); }
}());
