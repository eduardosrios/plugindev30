/* jshint strict: true, undef: true, unused: true, browser: true */
(function () {
    'use strict';
    var config = window.clientharborAppearance;
    var policy = window.clientharborAppearancePolicy || {};
    var timer = null;
    var media = window.matchMedia('(prefers-color-scheme: dark)');
    var body = document.body;
    var logo;
    if (!config || !body) { return; }
    function update() {
        var dark = config.mode === 'dark' || (config.mode === 'system' && media.matches);
        var src;
        var elapsed;
        var now;
        var start;
        var end;
        var until;
        if (policy.policy === 'schedule') {
            elapsed = Math.max(0, Date.now() / 1000 - policy.epoch);
            now = (policy.siteSeconds + elapsed) % 86400;
            start = Number(policy.start.slice(0, 2)) * 3600 + Number(policy.start.slice(3)) * 60;
            end = Number(policy.end.slice(0, 2)) * 3600 + Number(policy.end.slice(3)) * 60;
            dark = start < end ? now >= start && now < end : now >= start || now < end;
            until = Math.min((start - now + 86400) % 86400 || 86400, (end - now + 86400) % 86400 || 86400);
            if (timer !== null) { window.clearTimeout(timer); }
            timer = window.setTimeout(update, until * 1000 + 50);
        }
        body.classList.toggle('clientharbor-dark', dark);
        if (body.classList.contains('clientharbor-branded') && (config.logo || config.darkLogo || config.compactLogo)) {
            src = dark && config.darkLogo ? config.darkLogo : config.logo;
            if (body.classList.contains('folded') && config.compactLogo) { src = config.compactLogo; }
            logo = document.querySelector('[data-clientharbor-identity]');
            if (!logo) {
                logo = document.createElement('img');
                logo.className = 'clientharbor-identity-logo';
                logo.setAttribute('data-clientharbor-identity', '');
                logo.alt = '';
                logo.style.width = String(config.width || 120) + 'px';
                if (document.getElementById('adminmenuwrap')) { document.getElementById('adminmenuwrap').insertBefore(logo, document.getElementById('adminmenuwrap').firstChild); }
            }
            logo.hidden = !src;
            if (src) { logo.src = src; } else { logo.removeAttribute('src'); }
            logo.onerror = function () { this.hidden = true; };
        }
        if (config.editorLogo && document.querySelector('.edit-post-fullscreen-mode-close')) {
            document.querySelector('.edit-post-fullscreen-mode-close').classList.add('clientharbor-editor-identity');
            document.querySelector('.edit-post-fullscreen-mode-close').style.backgroundImage = 'url("' + config.editorLogo.replace(/"/g, '%22') + '")';
            document.querySelector('.edit-post-fullscreen-mode-close').style.backgroundSize = 'contain';
            document.querySelector('.edit-post-fullscreen-mode-close').style.backgroundRepeat = 'no-repeat';
        }
    }
    update();
    if (media.addEventListener) { media.addEventListener('change', update); } else { media.addListener(update); }
    document.addEventListener('click', function (event) { if (event.target.closest && event.target.closest('#collapse-button')) { window.setTimeout(update, 0); } });
}());