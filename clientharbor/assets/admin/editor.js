(function () {
    'use strict';
    var frameHeightSerial = 0;

    function updateModes(form) {
        var control = form.querySelector('[data-clientharbor-mode-control]');
        var groups = form.querySelectorAll('[data-clientharbor-mode]');
        var index = 0;
        var source = form.querySelector('textarea[name="clientharbor_page[content]"]');
        if (!control) {
            return;
        }
        for (index = 0; index < groups.length; index += 1) {
            groups[index].hidden = groups[index].getAttribute('data-clientharbor-mode').split(' ').indexOf(control.value) === -1;
        }
        if (source) {
            source.disabled = control.value !== 'html';
        }
    }

    function initializeForms() {
        var forms = document.querySelectorAll('.clientharbor-page-editor');
        var index = 0;
        function initialize(form) {
            var dirty = form.querySelector('.clientharbor-dirty');
            var submitting = false;
            if (form.getAttribute('data-clientharbor-ready') === '1') {
                return;
            }
            form.setAttribute('data-clientharbor-ready', '1');
            updateModes(form);
            form.addEventListener('change', function () {
                updateModes(form);
                if (dirty) {
                    dirty.hidden = false;
                }
            });
            form.addEventListener('input', function () {
                if (dirty) {
                    dirty.hidden = false;
                }
            });
            form.addEventListener('submit', function (event) {
                var button = form.querySelector('button[type="submit"]');
                if (submitting) {
                    event.preventDefault();
                    return;
                }
                submitting = true;
                if (dirty) {
                    dirty.hidden = true;
                }
                if (button) {
                    button.disabled = true;
                }
            });
            window.addEventListener('beforeunload', function (event) {
                if (!submitting && dirty && !dirty.hidden) {
                    event.preventDefault();
                    event.returnValue = '';
                }
            });
            window.addEventListener('pageshow', function () {
                var button = form.querySelector('button[type="submit"]');
                submitting = false;
                if (button) {
                    button.disabled = false;
                }
            });
        }
        for (index = 0; index < forms.length; index += 1) {
            initialize(forms[index]);
        }
    }

    function setFrameHeight(frame, height) {
        var sheetOwner = document.getElementById('clientharbor-editor-css');
        var sheet = sheetOwner ? sheetOwner.sheet : null;
        var ruleIndex = 0;
        var rule = null;
        var className = frame.getAttribute('data-clientharbor-height-class');
        if (!sheet) {
            return;
        }
        try {
            if (!className) {
                className = 'clientharbor-frame-height-' + frameHeightSerial;
                frameHeightSerial += 1;
                ruleIndex = sheet.insertRule('.clientharbor-builder-frame.' + className + ' { height: 600px; }', sheet.cssRules.length);
                frame.setAttribute('data-clientharbor-height-class', className);
                frame.classList.add(className);
                rule = sheet.cssRules[ruleIndex];
            } else {
                for (ruleIndex = 0; ruleIndex < sheet.cssRules.length; ruleIndex += 1) {
                    if (sheet.cssRules[ruleIndex].selectorText === '.clientharbor-builder-frame.' + className) {
                        rule = sheet.cssRules[ruleIndex];
                        break;
                    }
                }
            }
            if (rule) {
                rule.style.height = Math.max(320, height) + 'px';
            }
        } catch (error) {
            return;
        }
    }

    function initializeFrameHeight() {
        var sourceId = document.body.getAttribute('data-clientharbor-document');
        var scheduled = false;
        function reportHeight() {
            scheduled = false;
            if (sourceId && window.parent !== window) {
                window.parent.postMessage({
                    type: 'clientharbor:height',
                    record: sourceId,
                    height: Math.ceil(document.documentElement.scrollHeight)
                }, window.location.origin);
            }
        }
        function scheduleHeight() {
            if (!scheduled) {
                scheduled = true;
                window.requestAnimationFrame(reportHeight);
            }
        }
        if (sourceId) {
            reportHeight();
            window.addEventListener('load', scheduleHeight);
            window.addEventListener('resize', scheduleHeight);
            if (window.ResizeObserver) {
                new window.ResizeObserver(scheduleHeight).observe(document.body);
            }
        }
        window.addEventListener('message', function (event) {
            var data = event.data;
            var frames = document.querySelectorAll('iframe[data-clientharbor-frame]');
            var index = 0;
            if (event.origin !== window.location.origin || !data || data.type !== 'clientharbor:height' || typeof data.height !== 'number' || !isFinite(data.height) || data.height < 1 || data.height > 20000) {
                return;
            }
            for (index = 0; index < frames.length; index += 1) {
                if (frames[index].contentWindow === event.source && frames[index].getAttribute('data-clientharbor-frame') === String(data.record)) {
                    setFrameHeight(frames[index], data.height);
                }
            }
        });
    }

    function initialize() {
        initializeForms();
        initializeFrameHeight();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initialize);
    } else {
        initialize();
    }
}());