/* global SimpleBar: false */
/* jshint strict: true, undef: true, unused: true, browser: true */
(function () {
    'use strict';

    var search = document.querySelector('.clientharbor-docs-search');
    var form = search.querySelector('form');
    var input = document.getElementById('guide-search');
    var clear = search.querySelector('.clientharbor-docs-clear');
    var results = document.getElementById('guide-search-results');
    var resultHeading = document.getElementById('guide-results-heading');
    var status = search.querySelector('.clientharbor-docs-search-status');
    var list = search.querySelector('.clientharbor-docs-results');
    var chapters = document.querySelectorAll('.clientharbor-docs-chapter');
    var navigation = document.getElementById('chapter-navigation');
    var toggle = document.querySelector('.clientharbor-docs-nav-toggle');
    var scroll = navigation.querySelector('.clientharbor-docs-nav-scroll');
    var narrow = window.matchMedia('(max-width: 800px)');
    var index = [];
    var chapterIndex = 0;

    function clientharborDocsNormalize(value) {
        return value.replace(/\s+/g, ' ').replace(/^\s+|\s+$/g, '');
    }

    function clientharborDocsIndex(chapter) {
        var heading = chapter.querySelector('h2');
        var text = clientharborDocsNormalize(chapter.textContent);
        var blocks = [];
        var children = chapter.children;
        var anchor = heading.id;
        var blockIndex = 0;
        var child = null;

        for (blockIndex = 0; blockIndex < children.length; blockIndex += 1) {
            child = children[blockIndex];
            if (child.tagName === 'H3') {
                anchor = child.id;
            }
            if (!child.classList.contains('clientharbor-docs-back')) {
                blocks.push({
                    anchor: anchor,
                    text: clientharborDocsNormalize(child.textContent)
                });
            }
        }
        index.push({
            title: clientharborDocsNormalize(heading.textContent),
            anchor: heading.id,
            text: text,
            normalized: (text + ' ' + chapter.getAttribute('data-search-terms')).toLowerCase(),
            blocks: blocks
        });
    }

    function clientharborDocsContains(text, words) {
        var wordIndex = 0;

        for (wordIndex = 0; wordIndex < words.length; wordIndex += 1) {
            if (text.indexOf(words[wordIndex]) === -1) {
                return false;
            }
        }
        return true;
    }

    function clientharborDocsExcerpt(entry, words) {
        var blockIndex = 0;
        var text = entry.text;
        var anchor = entry.anchor;
        var firstMatch = -1;
        var matchAt = -1;
        var wordIndex = 0;
        var lower = '';
        var start = 0;
        var end = 0;

        for (blockIndex = 0; blockIndex < entry.blocks.length; blockIndex += 1) {
            lower = entry.blocks[blockIndex].text.toLowerCase();
            if (clientharborDocsContains(lower, words)) {
                text = entry.blocks[blockIndex].text;
                anchor = entry.blocks[blockIndex].anchor;
                break;
            }
        }
        lower = text.toLowerCase();
        for (wordIndex = 0; wordIndex < words.length; wordIndex += 1) {
            matchAt = lower.indexOf(words[wordIndex]);
            if (matchAt !== -1 && (firstMatch === -1 || matchAt < firstMatch)) {
                firstMatch = matchAt;
            }
        }
        start = Math.max(0, firstMatch - 70);
        if (start > 0) {
            start = text.indexOf(' ', start) + 1;
        }
        end = Math.min(text.length, start + 240);
        if (end < text.length) {
            end = Math.max(start + 1, text.lastIndexOf(' ', end));
        }
        return {
            anchor: anchor,
            text: (start > 0 ? '… ' : '') + text.slice(start, end) + (end < text.length ? ' …' : '')
        };
    }

    function clientharborDocsAppendResult(entry, words) {
        var excerpt = clientharborDocsExcerpt(entry, words);
        var item = document.createElement('li');
        var link = document.createElement('a');
        var summary = document.createElement('p');

        link.href = '#' + excerpt.anchor;
        link.textContent = entry.title;
        summary.textContent = excerpt.text;
        item.appendChild(link);
        item.appendChild(summary);
        list.appendChild(item);
    }

    function clientharborDocsSearch() {
        var query = clientharborDocsNormalize(input.value).toLowerCase();
        var words = query.split(' ');
        var count = 0;
        var entryIndex = 0;

        while (list.firstChild) {
            list.removeChild(list.firstChild);
        }
        clear.hidden = query.length === 0;
        results.hidden = query.length === 0;
        if (!query) {
            status.textContent = '';
            return;
        }
        for (entryIndex = 0; entryIndex < index.length; entryIndex += 1) {
            if (clientharborDocsContains(index[entryIndex].normalized, words)) {
                clientharborDocsAppendResult(index[entryIndex], words);
                count += 1;
            }
        }
        if (count === 0) {
            status.textContent = 'No matching chapters. Try a shorter phrase or use the chapter links.';
        } else {
            status.textContent = count + (count === 1 ? ' matching chapter.' : ' matching chapters.');
        }
    }

    function clientharborDocsClear() {
        input.value = '';
        clientharborDocsSearch();
        input.focus();
    }

    function clientharborDocsNavigation(open) {
        navigation.setAttribute('data-open', open ? 'true' : 'false');
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        toggle.textContent = open ? 'Hide chapters' : 'Show chapters';
    }

    for (chapterIndex = 0; chapterIndex < chapters.length; chapterIndex += 1) {
        clientharborDocsIndex(chapters[chapterIndex]);
    }
    input.addEventListener('input', clientharborDocsSearch);
    input.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && input.value) {
            event.preventDefault();
            clientharborDocsClear();
        }
    });
    clear.addEventListener('click', clientharborDocsClear);
    form.addEventListener('submit', function (event) {
        event.preventDefault();
        clientharborDocsSearch();
        if (!results.hidden) {
            resultHeading.focus();
        }
    });
    toggle.addEventListener('click', function () {
        clientharborDocsNavigation(toggle.getAttribute('aria-expanded') !== 'true');
    });
    navigation.addEventListener('click', function (event) {
        var target = event.target;

        while (target && target !== navigation && target.tagName !== 'A') {
            target = target.parentElement;
        }
        if (target && target.tagName === 'A' && narrow.matches) {
            clientharborDocsNavigation(false);
        }
    });
    window.addEventListener('resize', function () {
        if (!narrow.matches) {
            clientharborDocsNavigation(true);
        }
    });
    if (typeof SimpleBar === 'function') {
        new SimpleBar(scroll, {autoHide: false});
    }
    document.body.classList.add('clientharbor-docs--enhanced');
    toggle.hidden = false;
    search.hidden = false;
}());
