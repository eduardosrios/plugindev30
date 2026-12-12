/* global wp: false */
/* jshint strict: true, undef: true, unused: true, browser: true */
(function () {
    'use strict';
    var editor = document.querySelector('[data-clientharbor-brand-editor]');
    var sequence = 1000;
    var active = 'admin';
    var previewSequence = 0;
    var frame = document.getElementById('clientharbor-appearance-preview');
    var presets = {
        workspace: {primary: '#1047dc', secondary: '#173e89', background: '#f5f6f8', surface: '#ffffff', text: '#1d2327', menu_background: '#1d2327', menu_text: '#ffffff'},
        slate: {primary: '#245c62', secondary: '#193e43', background: '#f1f5f4', surface: '#ffffff', text: '#172c30', menu_background: '#193e43', menu_text: '#ffffff'},
        contrast: {primary: '#172033', secondary: '#1047dc', background: '#ffffff', surface: '#ffffff', text: '#111111', menu_background: '#111111', menu_text: '#ffffff'}
    };
    function escapeHTML(value) { var node = document.createElement('span'); node.textContent = value; return node.innerHTML; }
    function value(module, key, fallback) {
        var input = document.getElementById('clientharbor-' + module + '-' + key);
        if (!input) { return fallback; }
        return input.type === 'checkbox' ? input.checked : input.value;
    }
    function imageURL(module, key) {
        var input = document.getElementById('clientharbor-' + module + '-' + key);
        var image = input ? input.parentNode.querySelector('img') : null;
        return image && !image.hidden ? image.src : '';
    }
    function color(module, key, fallback) { var result = value(module, key, fallback); return /^#[a-f0-9]{6}$/i.test(result) ? result : fallback; }
    function number(module, key, fallback, min, max) { var result = Number(value(module, key, fallback)); return isFinite(result) ? Math.max(min, Math.min(max, result)) : fallback; }
    function foreground(hex) {
        var parts = [1, 3, 5].map(function (offset) { var c = parseInt(hex.substr(offset, 2), 16) / 255; return c <= 0.04045 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4); });
        return parts[0] * 0.2126 + parts[1] * 0.7152 + parts[2] * 0.0722 > 0.179 ? '#172033' : '#ffffff';
    }
    function isDark() {
        var override = document.getElementById('clientharbor-preview-mode').value;
        var mode = override === 'saved' ? value('branding', 'mode', 'light') : override;
        var time = editor.getAttribute('data-site-time');
        var start = value('branding', 'dark_start', '19:00');
        var end = value('branding', 'dark_end', '07:00');
        if (mode === 'schedule') { return start < end ? time >= start && time < end : time >= start || time < end; }
        return mode === 'dark' || (mode === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
    }
    function render() {
        var dark;
        var module;
        var primary;
        var surface;
        var text;
        var canvas;
        var logo;
        var state;
        var title;
        var content;
        var styles;
        var generation;
        var stylesheetUrl;
        var links;
        var fonts = {system: '-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif', serif: 'Georgia,serif', monospace: 'Consolas,monospace'};
        if (!editor || !frame) { return; }
        dark = isDark();
        module = active === 'admin' ? 'branding' : 'login';
        primary = color(module, 'primary', '#1047dc');
        surface = dark ? '#1f2937' : color(module, 'surface', '#ffffff');
        text = dark ? '#f3f4f6' : color(module, 'text', '#172033');
        canvas = dark ? '#111827' : color(module, 'background', '#f3f5f8');
        logo = imageURL(module, active === 'admin' ? 'logo_admin' : 'logo');
        if (active === 'admin' && dark && imageURL('branding', 'logo_dark')) { logo = imageURL('branding', 'logo_dark'); }
        title = value('login', 'heading', '') || wp.i18n.__('Log In', 'clientharbor');
        state = document.getElementById('clientharbor-preview-state').value;
        styles = {
            '--clientharbor-preview-canvas': canvas,
            '--clientharbor-preview-text': text,
            '--clientharbor-preview-font': fonts[value(module, 'font', 'system')] || fonts.system,
            '--clientharbor-preview-primary': primary,
            '--clientharbor-preview-on-primary': foreground(primary),
            '--clientharbor-preview-surface': surface,
            '--clientharbor-preview-border': dark ? '#73839a' : color('login', 'border_color', '#8290a5'),
            '--clientharbor-preview-space': number('login', 'field_spacing', 20, 12, 32) + 'px',
            '--clientharbor-preview-panel-border': dark ? '#73839a' : '#d8dfe8',
            '--clientharbor-preview-radius': number('login', 'radius', 4, 0, 4) + 'px',
            '--clientharbor-preview-padding': number('login', 'form_padding', 32, 16, 40) + 'px',
            '--clientharbor-preview-width': number('login', 'form_width', 400, 320, 480) + 'px',
            '--clientharbor-preview-menu': color('branding', 'menu_background', '#1d2327'),
            '--clientharbor-preview-menu-text': color('branding', 'menu_text', '#ffffff'),
            '--clientharbor-preview-box-border': dark ? '#475569' : '#d8dfe8',
            '--clientharbor-preview-logo-width': active === 'admin' ? 'auto' : number('login', 'logo_width', 160, 24, 320) + 'px',
            '--clientharbor-preview-logo-height': active === 'admin' ? 'auto' : number('login', 'logo_height', 64, 24, 160) + 'px',
            '--clientharbor-preview-background-image': 'none'
        };
        if (active === 'admin') {
            content = '<div class="admin"><aside class="menu">' + (logo ? '<img class="identity" src="' + escapeHTML(logo) + '" alt="">' : '') + '<span>' + escapeHTML(wp.i18n.__('Dashboard', 'clientharbor')) + '</span><span>' + escapeHTML(wp.i18n.__('Help', 'clientharbor')) + '</span></aside><main><h1>' + escapeHTML(wp.i18n.__('Client workspace', 'clientharbor')) + '</h1><div class="box"><h2>' + escapeHTML(wp.i18n.__('Welcome', 'clientharbor')) + '</h2><p>' + escapeHTML(wp.i18n.__('Sample guidance and a useful next action.', 'clientharbor')) + '</p><button type="button">' + escapeHTML(wp.i18n.__('Open Help', 'clientharbor')) + '</button></div><div class="box">' + escapeHTML(wp.i18n.__('Sample saved content', 'clientharbor')) + '</div></main></div>';
        } else {
            if (state === 'lost') { title = wp.i18n.__('Lost Password', 'clientharbor'); }
            if (state === 'reset') { title = wp.i18n.__('Reset Password', 'clientharbor'); }
            content = value('login', 'layout', 'centered') === 'split' ? '<aside class="split"><h2>' + escapeHTML(value('login', 'split_title', '')) + '</h2><p>' + escapeHTML(value('login', 'split_text', '')) + '</p></aside>' : '';
            content += (logo ? '<img class="identity" src="' + escapeHTML(logo) + '" alt="">' : '') + '<main class="panel"><h1>' + escapeHTML(title) + '</h1><p>' + escapeHTML(value('login', 'introduction', '')) + '</p>';
            if (state === 'error' || state === 'email') { content += '<p class="sample"><strong>' + escapeHTML(wp.i18n.__('Sample message', 'clientharbor')) + '</strong><br>' + escapeHTML(state === 'error' ? wp.i18n.__('The real page preserves the native WordPress error.', 'clientharbor') : wp.i18n.__('Check your email. This preview sends nothing.', 'clientharbor')) + '</p>'; }
            content += '<label for="sample-user">' + escapeHTML(state === 'reset' ? wp.i18n.__('New Password', 'clientharbor') : wp.i18n.__('Username or Email Address', 'clientharbor')) + '</label><input id="sample-user" type="' + (state === 'reset' ? 'password' : 'text') + '" autocomplete="off">';
            if (state !== 'lost' && state !== 'email') { content += '<label for="sample-password">' + escapeHTML(state === 'reset' ? wp.i18n.__('Confirm New Password', 'clientharbor') : wp.i18n.__('Password', 'clientharbor')) + '</label><input id="sample-password" type="password" autocomplete="off">'; }
            if (state === 'login' || state === 'error') { content += '<label class="remember"><input type="checkbox">' + escapeHTML(wp.i18n.__('Remember Me', 'clientharbor')) + '</label>'; }
            content += '<button type="button">' + escapeHTML(state === 'lost' ? wp.i18n.__('Get New Password', 'clientharbor') : state === 'reset' ? wp.i18n.__('Save Password', 'clientharbor') : wp.i18n.__('Log In', 'clientharbor')) + '</button></main>';
            links = '<nav><a href="#sample">' + escapeHTML(wp.i18n.__('Lost your password?', 'clientharbor')) + '</a>';
            if (value('login', 'show_back', true)) { links += '<a href="#sample">' + escapeHTML(wp.i18n.__('Back to site', 'clientharbor')) + '</a>'; }
            if (value('login', 'show_privacy', true)) { links += '<a href="#sample">' + escapeHTML(wp.i18n.__('Privacy Policy (when supplied by WordPress)', 'clientharbor')) + '</a>'; }
            content += links + '<p>' + escapeHTML(value('login', 'footer', '')) + '</p></nav>';
            if (imageURL('login', 'background_image')) { styles['--clientharbor-preview-background-image'] = 'linear-gradient(rgba(23,32,51,' + number('login', 'overlay_opacity', 0, 0, 90) / 100 + '),rgba(23,32,51,' + number('login', 'overlay_opacity', 0, 0, 90) / 100 + ')),url("' + imageURL('login', 'background_image').replace(/["\\\n\r<>]/g, '') + '")'; }
        }
        frame.classList.toggle('clientharbor-preview-mobile', document.getElementById('clientharbor-preview-width').value === 'mobile');
        stylesheetUrl = frame.getAttribute('data-clientharbor-preview-css');
        if (!stylesheetUrl) { return; }
        generation = ++previewSequence;
        frame.onload = function () {
            var link;
            var declaration;
            var status = document.querySelector('[data-clientharbor-preview-status]');
            if (generation !== previewSequence || !frame.contentDocument || frame.contentDocument.documentElement.getAttribute('data-clientharbor-preview-generation') !== String(generation)) { return; }
            link = frame.contentDocument.getElementById('clientharbor-preview-styles');
            try {
                if (!link || !link.sheet || !link.sheet.cssRules.length) { throw new Error('Preview stylesheet unavailable.'); }
                declaration = link.sheet.cssRules[0].style;
                Object.keys(styles).forEach(function (key) { declaration.setProperty(key, styles[key]); });
            } catch (error) {
                if (status && error) { status.textContent = wp.i18n.__('Preview styling could not load. Reload this page and try again.', 'clientharbor'); }
            }
        };
        frame.srcdoc = '<!doctype html><html lang="en" data-clientharbor-preview-generation="' + generation + '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link id="clientharbor-preview-styles" rel="stylesheet" href="' + escapeHTML(stylesheetUrl) + '"></head><body>' + content + '</body></html>';
    }
    function selectTab(name, focus) {
        active = name;
        Array.prototype.forEach.call(editor.querySelectorAll('[data-clientharbor-brand-tab]'), function (button) { var selected = button.getAttribute('data-clientharbor-brand-tab') === name; button.setAttribute('aria-selected', String(selected)); button.tabIndex = selected ? 0 : -1; if (selected && focus) { button.focus(); } });
        Array.prototype.forEach.call(editor.querySelectorAll('[data-clientharbor-brand-panel]'), function (panel) { panel.hidden = panel.getAttribute('data-clientharbor-brand-panel') !== name; });
        render();
    }
    document.addEventListener('click', function (event) {
        var button = event.target.closest ? event.target.closest('button') : null;
        var input;
        var thumbnail;
        var picker;
        var template;
        var list;
        if (!button) { return; }
        if (button.hasAttribute('data-clientharbor-media')) {
            input = document.getElementById(button.getAttribute('data-clientharbor-media'));
            thumbnail = input.parentNode.querySelector('img');
            picker = wp.media({title: wp.i18n.__('Choose a local image', 'clientharbor'), library: {type: 'image'}, multiple: false});
            picker.on('select', function () { var item = picker.state().get('selection').first().toJSON(); input.value = item.id; thumbnail.src = item.url; thumbnail.hidden = false; render(); });
            picker.open();
        }
        if (button.hasAttribute('data-clientharbor-remove-media')) { input = document.getElementById(button.getAttribute('data-clientharbor-remove-media')); input.value = '0'; thumbnail = input.parentNode.querySelector('img'); thumbnail.removeAttribute('src'); thumbnail.hidden = true; render(); }
        if (button.hasAttribute('data-clientharbor-brand-tab')) { selectTab(button.getAttribute('data-clientharbor-brand-tab'), false); }
        if (button.hasAttribute('data-clientharbor-remove-row')) { button.closest('fieldset').remove(); }
        if (button.hasAttribute('data-clientharbor-add-route') || button.hasAttribute('data-clientharbor-add-code')) {
            template = document.getElementById(button.hasAttribute('data-clientharbor-add-route') ? 'clientharbor-route-template' : 'clientharbor-code-template');
            list = document.querySelector(button.hasAttribute('data-clientharbor-add-route') ? '[data-clientharbor-route-list]' : '[data-clientharbor-code-list]');
            sequence += 1;
            if (template && list) { list.insertAdjacentHTML('beforeend', template.innerHTML.replace(/__INDEX__/g, String(sequence))); }
        }
    });
    if (editor) {
        editor.addEventListener('input', render);
        editor.addEventListener('change', function (event) {
            var preset;
            if (event.target.id === 'clientharbor-branding-preset') { preset = presets[event.target.value]; if (preset) { Object.keys(preset).forEach(function (key) { document.getElementById('clientharbor-branding-' + key).value = preset[key]; }); } }
            if (event.target.id.indexOf('clientharbor-branding-') === 0 && event.target.type === 'color') { document.getElementById('clientharbor-branding-preset').value = 'custom'; }
            render();
        });
        editor.addEventListener('keydown', function (event) {
            var buttons;
            var index;
            if (!event.target.hasAttribute('data-clientharbor-brand-tab')) { return; }
            buttons = Array.prototype.slice.call(editor.querySelectorAll('[data-clientharbor-brand-tab]'));
            index = buttons.indexOf(event.target);
            if (event.key === 'ArrowRight') { index = (index + 1) % buttons.length; } else if (event.key === 'ArrowLeft') { index = (index + buttons.length - 1) % buttons.length; } else if (event.key === 'Home') { index = 0; } else if (event.key === 'End') { index = buttons.length - 1; } else { return; }
            event.preventDefault();
            selectTab(buttons[index].getAttribute('data-clientharbor-brand-tab'), true);
        });
        render();
    }
}());