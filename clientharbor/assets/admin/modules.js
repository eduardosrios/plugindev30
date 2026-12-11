/* jshint strict: true, undef: true, unused: true, browser: true */
(function () {
    'use strict';
    if (!window.fetch || !window.FormData) { return; }
    Array.prototype.forEach.call(document.querySelectorAll('[data-clientharbor-module-form]'), function (form) {
        var control = form.querySelector('input[type="checkbox"]');
        var button = form.querySelector('input[type="submit"], button[type="submit"]');
        var expected = form.querySelector('input[name="expected_enabled"]');
        var status = form.querySelector('[data-clientharbor-module-status]');
        var pending = false;
        var uncertain = false;
        if (!control || !button || !expected || !status || control.disabled) { return; }
        button.hidden = true;
        function save(event) {
            var data;
            if (event) { event.preventDefault(); }
            if (pending || uncertain) { return; }
            pending = true;
            data = new window.FormData(form);
            data.set('enabled', control.checked ? '1' : '0');
            control.disabled = true;
            form.setAttribute('aria-busy', 'true');
            status.textContent = form.getAttribute('data-saving');
            window.fetch(form.getAttribute('data-ajax-url'), {method: 'POST', credentials: 'same-origin', body: data}).then(function (response) {
                return response.json();
            }).then(function (result) {
                if (!result || typeof result.success !== 'boolean' || !result.data || typeof result.data.message !== 'string') { throw new Error('Unconfirmed module response'); }
                status.textContent = result.data.message;
                if (result.success && typeof result.data.enabled === 'boolean') {
                    expected.value = result.data.enabled ? '1' : '0';
                    control.checked = result.data.enabled;
                    control.removeAttribute('aria-invalid');
                } else {
                    control.checked = expected.value === '1';
                    control.setAttribute('aria-invalid', 'true');
                    if (typeof result.data.enabled === 'boolean') {
                        expected.value = result.data.enabled ? '1' : '0';
                        control.checked = result.data.enabled;
                    }
                }
            }).catch(function () {
                uncertain = true;
                control.checked = expected.value === '1';
                control.setAttribute('aria-invalid', 'true');
                status.textContent = form.getAttribute('data-failure');
            }).then(function () {
                pending = false;
                form.removeAttribute('aria-busy');
                control.disabled = uncertain;
            });
        }
        control.addEventListener('change', save);
        form.addEventListener('submit', save);
    });
}());