/* jshint strict: true, undef: true, unused: true, browser: true */
(function () {
    'use strict';

    var root = document.querySelector('.clientharbor-admin');

    /** Switch existing category panels without reconstructing their forms. */
    function clientharborTabs(container) {
        var tablist = container.querySelector('[role="tablist"]');
        var tabs = Array.prototype.slice.call(tablist.querySelectorAll('[role="tab"]'));
        var panels = Array.prototype.slice.call(container.querySelectorAll('[data-clientharbor-category]'));

        function select(index, focus) {
            tabs.forEach(function (tab, tabIndex) {
                var active = index === tabIndex;
                tab.setAttribute('aria-selected', active ? 'true' : 'false');
                tab.setAttribute('tabindex', active ? '0' : '-1');
                panels[tabIndex].hidden = !active;
            });
            if (focus) {
                tabs[index].focus();
            }
        }

        function revealError(target) {
            panels.some(function (panel, index) {
                if (panel.contains(target)) {
                    select(index, false);
                    return true;
                }
                return false;
            });
        }

        tabs.forEach(function (tab, index) {
            panels[index].setAttribute('role', 'tabpanel');
            panels[index].setAttribute('aria-labelledby', tab.id);
            tab.addEventListener('click', function () {
                select(index, false);
            });
            tab.addEventListener('keydown', function (event) {
                var next = index;
                if (event.key === 'ArrowRight') {
                    next = (index + 1) % tabs.length;
                } else if (event.key === 'ArrowLeft') {
                    next = (index + tabs.length - 1) % tabs.length;
                } else if (event.key === 'Home') {
                    next = 0;
                } else if (event.key === 'End') {
                    next = tabs.length - 1;
                } else {
                    return;
                }
                event.preventDefault();
                select(next, true);
            });
        });
        var requestedCategory = window.URLSearchParams ? new window.URLSearchParams(window.location.search).get('category') : '';
        var initialIndex = 0;
        panels.forEach(function (panel, index) {
            if (panel.getAttribute('data-clientharbor-category') === requestedCategory) {
                initialIndex = index;
            }
        });
        tablist.hidden = false;
        select(initialIndex, false);
        container.addEventListener('invalid', function (event) {
            revealError(event.target);
        }, true);
        container.addEventListener('clientharbor:validation-error', function (event) {
            revealError(event.target);
        });
        panels.some(function (panel, index) {
            if (panel.querySelector('[aria-invalid="true"], [data-clientharbor-error], .notice-error')) {
                select(index, false);
                return true;
            }
            return false;
        });
    }

    /** Track explicit settings forms while retaining all entered field values. */
    function clientharborSettingsForm(form) {
        var action = form.querySelector('input[name="action"]');
        var status = document.createElement('p');
        var pending = false;
        var buttons = Array.prototype.slice.call(form.querySelectorAll('button[type="submit"], input[type="submit"]'));
        var labels = [];
        var baseline = '';

        function snapshot() {
            var values = [];
            Array.prototype.forEach.call(form.elements, function (field) {
                var selected;
                if (!field.name || field.disabled || field.type === 'submit' || field.type === 'button') {
                    return;
                }
                if (field.type === 'checkbox' || field.type === 'radio') {
                    values.push([field.name, field.value, field.checked]);
                } else if (field.type === 'select-multiple') {
                    selected = Array.prototype.map.call(field.options, function (option) {
                        return [option.value, option.selected];
                    });
                    values.push([field.name, selected]);
                } else {
                    values.push([field.name, field.value]);
                }
            });
            return JSON.stringify(values);
        }

        if (!action || action.value !== 'clientharbor_save_settings') {
            return;
        }
        status.className = 'clientharbor-form-status';
        status.setAttribute('role', 'status');
        status.setAttribute('aria-live', 'polite');
        form.appendChild(status);
        buttons.forEach(function (button) {
            labels.push(button.tagName === 'INPUT' ? button.value : button.textContent);
        });
        baseline = snapshot();
        function changed() {
            if (!pending) {
                status.textContent = snapshot() === baseline ? '' : root.getAttribute('data-clientharbor-unsaved');
            }
        }
        form.addEventListener('input', changed);
        form.addEventListener('change', changed);
        form.addEventListener('submit', function (event) {
            var target = event.submitter && event.submitter.formTarget ? event.submitter.formTarget : form.target;
            if (target === '_blank') {
                return;
            }
            if (event.defaultPrevented) {
                return;
            }
            if (pending) {
                event.preventDefault();
                return;
            }
            pending = true;
            form.setAttribute('aria-busy', 'true');
            status.textContent = root.getAttribute('data-clientharbor-saving');
            buttons.forEach(function (button) {
                if (button.tagName === 'INPUT') {
                    button.value = root.getAttribute('data-clientharbor-saving');
                } else {
                    button.textContent = root.getAttribute('data-clientharbor-saving');
                }
            });
        });
        window.addEventListener('pageshow', function () {
            if (pending) {
                pending = false;
                form.removeAttribute('aria-busy');
                status.textContent = root.getAttribute('data-clientharbor-unsaved');
                buttons.forEach(function (button, index) {
                    if (button.tagName === 'INPUT') {
                        button.value = labels[index];
                    } else {
                        button.textContent = labels[index];
                    }
                });
            }
        });
    }

    if (root) {
        Array.prototype.forEach.call(root.querySelectorAll('[data-clientharbor-tabs]'), clientharborTabs);
        Array.prototype.forEach.call(root.querySelectorAll('form'), clientharborSettingsForm);
    }
}());