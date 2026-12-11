/* global clientharborDashboard: false, wp: false */
(function () {
    'use strict';
    var config = typeof clientharborDashboard === 'object' ? clientharborDashboard : {}, dragging = null, nextIndex = 1000;
    function each(nodes, callback) { Array.prototype.forEach.call(nodes, callback); }
    function editorApi() { return typeof wp === 'object' ? (wp.oldEditor || wp.editor) : null; }
    function richEditor(row, enabled) {
        var textarea = row.querySelector('textarea[name$="[content]"]'), api = editorApi(), instance;
        if (!textarea || !api || !api.initialize) { return; }
        instance = window.tinymce ? window.tinymce.get(textarea.id) : null;
        if (!enabled && textarea.hasAttribute('data-clientharbor-editor')) { if (instance) { instance.save(); } api.remove(textarea.id); textarea.removeAttribute('data-clientharbor-editor'); }
        if (enabled && !textarea.hasAttribute('data-clientharbor-editor')) { textarea.setAttribute('data-clientharbor-editor', '1'); api.initialize(textarea.id, {tinymce: {wpautop: true, toolbar1: 'bold italic bullist numlist link unlink', toolbar2: ''}, quicktags: true, mediaButtons: true}); }
    }
    function refreshRow(row) {
        var type = row.querySelector('select[name$="[type]"]').value, icon = row.querySelector('select[name$="[icon_type]"]').value, video = row.querySelector('select[name$="[video_source]"]').value, preview = row.querySelector('.clientharbor-icon-preview'), input;
        each(row.querySelectorAll('[data-clientharbor-types]'), function (group) { group.hidden = group.getAttribute('data-clientharbor-types').split(' ').indexOf(type) === -1; });
        each(['icon', 'svg', 'image_id'], function (field) {
            input = row.querySelector('[name$="[' + field + ']"]');
            if (input) { input.closest(field === 'image_id' ? '[data-clientharbor-types]' : '.clientharbor-widget-field').hidden = type !== 'link' || (field === 'icon' ? icon !== 'core' : (field === 'svg' ? icon !== 'svg' : icon !== 'image')); }
        });
        input = row.querySelector('[name$="[media_id]"]');
        if (input) { input.closest('[data-clientharbor-types]').hidden = type !== 'video' || video !== 'local'; }
        input = row.querySelector('[name$="[url]"]');
        if (input && type === 'video') { input.closest('[data-clientharbor-types]').hidden = video !== 'youtube'; }
        if (!preview) { preview = document.createElement('span'); preview.className = 'clientharbor-icon-preview'; preview.setAttribute('aria-hidden', 'true'); row.querySelector('[name$="[icon]"]').after(preview); }
        input = row.querySelector('[name$="[icon]"]');
        preview.className = 'clientharbor-icon-preview dashicons ' + (/^dashicons-[a-z0-9-]+$/.test(input.value) ? input.value : 'dashicons-admin-links');
        richEditor(row, type === 'text');
    }
    function suspendEditors(list) { each(list.querySelectorAll('.clientharbor-widget-fields'), function (row) { richEditor(row, false); }); }
    function refreshRows(list) {
        each(list.querySelectorAll('.clientharbor-widget-fields'), function (row, index) {
            refreshRow(row);
            row.querySelector('.clientharbor-widget-up').disabled = index === 0;
            row.querySelector('.clientharbor-widget-down').disabled = index === list.children.length - 1;
        });
    }
    function mediaChoice(button, row) {
        var frame, field = row.querySelector('[name$="[' + button.getAttribute('data-clientharbor-media-field') + ']"]');
        if (typeof wp !== 'object' || !wp.media || !field) { return; }
        frame = wp.media({title: config.mediaTitle, button: {text: config.mediaButton}, library: {type: button.getAttribute('data-clientharbor-media')}, multiple: false});
        frame.on('select', function () { var attachment = frame.state().get('selection').first().toJSON(); field.value = attachment.id; });
        frame.open();
    }
    function authoring() {
        var list = document.getElementById('clientharbor-widgets'), template = document.getElementById('clientharbor-widget-template'), add = document.getElementById('clientharbor-add-widget'), mode = document.getElementById('clientharbor-dashboard-mode');
        if (!list || !template || !add) { return; }
        refreshRows(list);
        if (mode) { mode.addEventListener('change', function () { list.hidden = mode.value !== 'widgets'; add.hidden = list.hidden; }); mode.dispatchEvent(new Event('change')); }
        add.addEventListener('click', function () {
            var fragment;
            if (list.children.length >= 50) { return; }
            fragment = template.content.cloneNode(true);
            each(fragment.querySelectorAll('[name], [id], [for]'), function (element) { each(['name', 'id', 'for'], function (attribute) { var value = element.getAttribute(attribute); if (value) { element.setAttribute(attribute, value.replace(/__INDEX__/g, String(nextIndex))); } }); });
            nextIndex += 1;
            list.appendChild(fragment);
            refreshRows(list);
            list.lastElementChild.querySelector('select').focus();
        });
        list.addEventListener('change', function (event) { var row = event.target.closest('.clientharbor-widget-fields'); if (row) { refreshRow(row); } });
        list.addEventListener('input', function (event) { if (event.target.name && event.target.name.endsWith('[icon]')) { refreshRow(event.target.closest('.clientharbor-widget-fields')); } });
        list.addEventListener('click', function (event) {
            var button = event.target.closest('button'), row, sibling;
            if (!button) { return; }
            row = button.closest('.clientharbor-widget-fields');
            if (!row) { return; }
            if (button.hasAttribute('data-clientharbor-media')) { mediaChoice(button, row); return; }
            suspendEditors(list);
            if (button.classList.contains('clientharbor-widget-up') && row.previousElementSibling) { list.insertBefore(row, row.previousElementSibling); }
            if (button.classList.contains('clientharbor-widget-down') && row.nextElementSibling) { list.insertBefore(row.nextElementSibling, row); }
            if (button.classList.contains('clientharbor-widget-remove')) { sibling = row.nextElementSibling || row.previousElementSibling; row.remove(); if (sibling) { sibling.querySelector('select').focus(); } }
            refreshRows(list);
            if (document.contains(button)) { button.focus(); }
        });
        list.addEventListener('dragstart', function (event) { var row = event.target.closest('.clientharbor-widget-fields'); if (!event.target.classList.contains('clientharbor-widget-drag')) { event.preventDefault(); return; } suspendEditors(list); dragging = row; event.dataTransfer.setData('text/plain', row.querySelector('input').value); });
        list.addEventListener('dragover', function (event) { var row = event.target.closest('.clientharbor-widget-fields'); if (dragging && row && dragging.parentNode === list && row.parentNode === list) { event.preventDefault(); if (row !== dragging) { list.insertBefore(dragging, event.clientY < row.getBoundingClientRect().top + row.offsetHeight / 2 ? row : row.nextSibling); } } });
        list.addEventListener('drop', function (event) { if (dragging) { event.preventDefault(); dragging = null; refreshRows(list); } });
        list.addEventListener('dragend', function () { dragging = null; refreshRows(list); });
        list.closest('form').addEventListener('submit', function () { if (window.tinymce) { window.tinymce.triggerSave(); } });
    }
    function request(action, nonce, record, values) {
        var data = new FormData();
        data.append('action', action); data.append('nonce', nonce); data.append('record', record);
        each(values || [], function (value) { data.append('order[]', value); });
        return window.fetch(config.ajaxUrl, {method: 'POST', body: data, credentials: 'same-origin'}).then(function (response) { return response.json(); }).then(function (response) { if (!response.success) { throw new Error(config.failed); } return response; });
    }
    function saveOrder(root) {
        var ids = [], feedback = root.closest('.clientharbor-workspace').querySelector('.clientharbor-order-feedback');
        each(root.querySelectorAll('[data-clientharbor-widget-id]'), function (widget) { ids.push(widget.getAttribute('data-clientharbor-widget-id')); });
        request('clientharbor_widget_order', config.orderNonce, root.getAttribute('data-clientharbor-record'), ids).then(function () { feedback.textContent = config.saved; }).catch(function () { feedback.textContent = config.failed; });
    }
    function personalOrder(root) {
        if (config.preview || root.getAttribute('data-clientharbor-force') === '1') { return; }
        each(root.querySelectorAll('.clientharbor-personal-order'), function (actions) {
            var handle = document.createElement('button'); handle.type = 'button'; handle.className = 'button clientharbor-personal-drag'; handle.draggable = true; handle.textContent = config.drag; actions.appendChild(handle);
        });
        root.addEventListener('click', function (event) {
            var button = event.target.closest('[data-clientharbor-widget-move]'), row, sibling;
            if (!button) { return; }
            row = button.closest('[data-clientharbor-widget-id]');
            sibling = button.getAttribute('data-clientharbor-widget-move') === 'up' ? row.previousElementSibling : row.nextElementSibling;
            if (sibling) { if (button.getAttribute('data-clientharbor-widget-move') === 'up') { row.parentNode.insertBefore(row, sibling); } else { row.parentNode.insertBefore(sibling, row); } button.focus(); saveOrder(root); }
        });
        root.addEventListener('dragstart', function (event) { if (!event.target.classList.contains('clientharbor-personal-drag')) { event.preventDefault(); return; } dragging = event.target.closest('[data-clientharbor-widget-id]'); event.dataTransfer.setData('text/plain', dragging.id); });
        root.addEventListener('dragover', function (event) { var row = event.target.closest('[data-clientharbor-widget-id]'); if (dragging && row && row.parentNode === dragging.parentNode) { event.preventDefault(); if (row !== dragging) { row.parentNode.insertBefore(dragging, event.clientY < row.getBoundingClientRect().top + row.offsetHeight / 2 ? row : row.nextSibling); } } });
        root.addEventListener('drop', function (event) { if (dragging) { event.preventDefault(); dragging = null; saveOrder(root); } });
        root.addEventListener('dragend', function () { dragging = null; });
    }
    function videoDialog(button) {
        var widget = button.closest('.clientharbor-client-widget');
        var template = widget.querySelector('.clientharbor-video-template');
        var dialog = document.createElement('dialog');
        var header = document.createElement('div');
        var title = document.createElement('h2');
        var close = document.createElement('button');
        var content = document.createElement('div');
        var closing = false;
        var closeTimer = 0;
        if (!template || typeof dialog.showModal !== 'function') { return; }
        dialog.className = 'clientharbor-video-dialog';
        title.textContent = widget.querySelector('h2').textContent;
        dialog.setAttribute('aria-label', title.textContent);
        header.className = 'clientharbor-video-dialog-header';
        content.className = 'clientharbor-video-dialog-content';
        close.type = 'button';
        close.className = 'clientharbor-video-close';
        close.textContent = config.close;
        header.appendChild(title);
        header.appendChild(close);
        content.appendChild(template.content.cloneNode(true));
        dialog.appendChild(header);
        dialog.appendChild(content);
        document.body.appendChild(dialog);
        function closeDialog() {
            if (closing) { return; }
            closing = true;
            each(dialog.querySelectorAll('video'), function (video) { video.pause(); });
            if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                dialog.close();
                return;
            }
            dialog.classList.add('clientharbor-video-closing');
            closeTimer = window.setTimeout(function () { dialog.close(); }, 160);
        }
        close.addEventListener('click', closeDialog);
        dialog.addEventListener('cancel', function (event) {
            event.preventDefault();
            closeDialog();
        });
        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) { closeDialog(); }
        });
        dialog.addEventListener('animationend', function (event) {
            if (closing && event.target === dialog) { dialog.close(); }
        });
        dialog.addEventListener('close', function () {
            window.clearTimeout(closeTimer);
            each(dialog.querySelectorAll('video'), function (video) { video.pause(); });
            dialog.remove();
            button.focus();
        });
        dialog.showModal();
        close.focus();
    }
    function renderedWidgets() {
        each(document.querySelectorAll('.clientharbor-client-dashboard'), personalOrder);
        if (typeof window.SimpleBar === 'function') { each(document.querySelectorAll('[data-clientharbor-scroll]'), function (element) { if (!element.hasAttribute('data-simplebar')) { new window.SimpleBar(element, {autoHide: false}); } }); }
        document.addEventListener('click', function (event) {
            var video = event.target.closest('.clientharbor-open-video'), welcome = event.target.closest('[data-clientharbor-dismiss-welcome]');
            if (video) { videoDialog(video); }
            if (welcome && !config.preview) { welcome.disabled = true; request('clientharbor_dismiss_welcome', config.welcomeNonce, welcome.getAttribute('data-clientharbor-dismiss-welcome')).then(function () { welcome.closest('.clientharbor-welcome').remove(); }).catch(function () { welcome.disabled = false; welcome.insertAdjacentText('afterend', config.failed); }); }
        });
    }
    function initialize() { authoring(); renderedWidgets(); }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', initialize); } else { initialize(); }
}());
