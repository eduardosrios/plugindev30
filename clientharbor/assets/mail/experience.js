/* global clientharborMail */
(function () {
    'use strict';

    function announce(collection, message) {
        var status = collection.querySelector('.clientharbor-help-status');
        if (status) {
            status.textContent = message;
        }
    }

    function updateButtons(collection) {
        var rows = collection.querySelectorAll('.clientharbor-help-item');
        var index;
        for (index = 0; index < rows.length; index += 1) {
            rows[index].querySelector('[data-help-action="up"]').disabled = index === 0;
            rows[index].querySelector('[data-help-action="down"]').disabled = index === rows.length - 1;
        }
    }

    function prepareCollection(collection) {
        var first = collection.querySelector('.clientharbor-help-item');
        var template = first ? first.cloneNode(true) : null;
        var nextIndex = collection.querySelectorAll('.clientharbor-help-item').length;
        collection.addEventListener('click', function (event) {
            var button = event.target.closest('[data-help-action]');
            var action;
            var row;
            var list;
            var clone;
            var controls;
            var index;
            var name;
            var previous;
            var following;
            if (!button || !collection.contains(button)) {
                return;
            }
            action = button.getAttribute('data-help-action');
            list = collection.querySelector('.clientharbor-help-items');
            row = button.closest('.clientharbor-help-item');
            if (action === 'add' && template) {
                if (list.children.length >= 20) {
                    announce(collection, clientharborMail.limit);
                    return;
                }
                clone = template.cloneNode(true);
                controls = clone.querySelectorAll('input, textarea, select');
                for (index = 0; index < controls.length; index += 1) {
                    name = controls[index].getAttribute('name');
                    if (name) {
                        controls[index].setAttribute('name', name.replace(/\[(tabs|tips)\]\[[^\]]+\]/, '[$1][' + nextIndex + ']'));
                    }
                    if (controls[index].tagName === 'SELECT') {
                        controls[index].selectedIndex = 0;
                    } else if (controls[index].type === 'checkbox') {
                        controls[index].checked = false;
                    } else if (controls[index].type !== 'hidden' || /\[id\]$/.test(name || '')) {
                        controls[index].value = '';
                    }
                }
                nextIndex += 1;
                list.appendChild(clone);
                clone.querySelector('input:not([type="hidden"])').focus();
                announce(collection, clientharborMail.added);
            } else if (row && action === 'remove') {
                list.removeChild(row);
                collection.querySelector('[data-help-action="add"]').focus();
                announce(collection, clientharborMail.removed);
            } else if (row && action === 'up') {
                previous = row.previousElementSibling;
                if (previous) {
                    list.insertBefore(row, previous);
                    button.focus();
                    announce(collection, clientharborMail.moved);
                }
            } else if (row && action === 'down') {
                following = row.nextElementSibling;
                if (following) {
                    list.insertBefore(following, row);
                    button.focus();
                    announce(collection, clientharborMail.moved);
                }
            }
            updateButtons(collection);
        });
        updateButtons(collection);
    }

    function initialize() {
        var collections = document.querySelectorAll('.clientharbor-help-collection');
        var index;
        var preview = document.querySelector('.clientharbor-mail-preview-form');
        var tokens = document.querySelector('.clientharbor-email-tokens');
        for (index = 0; index < collections.length; index += 1) {
            prepareCollection(collections[index]);
        }
        if (tokens) {
            tokens.addEventListener('click', function (event) {
                var button = event.target.closest('[data-clientharbor-email-token]');
                var source = document.getElementById('clientharbor-email_wrapper-template');
                if (!button || !tokens.contains(button) || !source || source.disabled || source.readOnly) {
                    return;
                }
                source.setRangeText(button.getAttribute('data-clientharbor-email-token'), source.selectionStart, source.selectionEnd, 'end');
                source.focus();
                source.dispatchEvent(new Event('input', {bubbles: true}));
            });
        }
        if (preview) {
            preview.addEventListener('submit', function () {
                var source = document.getElementById('clientharbor-email_wrapper-template');
                if (source) {
                    preview.querySelector('[name="template"]').value = source.value;
                }
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initialize);
    } else {
        initialize();
    }
}());
