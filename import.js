/* global wp */
(function () {
    'use strict';

    function convert(nodes, api) {
        const skipped = new Map();
        const block = (name, attrs = {}, children = []) =>
            api.createBlock('core/' + name, attrs, children);
        function omit(label) {
            skipped.set(label, (skipped.get(label) || 0) + 1);
            return [];
        }
        function visit(n) {
            if (['container', 'section', 'column'].includes(n.type)) {
                const parts = n.children.map(visit).filter(part => part.length);
                if (!parts.length) return [];
                if (parts.length > 1 && (n.type === 'section' || n.direction === 'row')) {
                    return [block('columns', {}, parts.map(part => block('column', {}, part)))];
                }
                return [block('group', {}, parts.flat())];
            }
            if (n.type !== 'widget') return omit(n.type || 'Nieznana struktura');
            if (n.dynamic) return omit(n.widget + ' (dynamiczny)');
            if ([n.html, n.url, n.src].some(value => /\[\/?[a-zA-Z_]|&#(?:91|x5b);/i.test(value || ''))) {
                return omit(n.widget + ' (możliwy shortcode)');
            }
            const target = n.external ? '_blank' : undefined;
            switch (n.widget) {
                case 'heading': {
                    if (!n.html) return omit('Pusty nagłówek');
                    const level = /^h[1-6]$/.test(n.tag) ? Number(n.tag[1]) : 2;
                    let content = n.html;
                    if (n.url) {
                        const a = document.createElement('a');
                        a.href = n.url;
                        if (target) {
                            a.target = target;
                            a.rel = 'noopener';
                        }
                        a.innerHTML = content;
                        content = a.outerHTML;
                    }
                    return [block('heading', { level, content })];
                }
                case 'text-editor': {
                    const html = n.html.trim();
                    if (!html) return omit('Pusty tekst');
                    const result = api.rawHandler({ HTML: /<(p|ul|ol|blockquote|h[1-6])\b/i.test(html)
                        ? html : '<p>' + html + '</p>' });
                    return result.length ? result : omit('Tekst bez treści');
                }
                case 'image':
                    if (!n.src) return omit('Obraz bez źródła');
                    return [block('image', { id: n.id, url: n.src, alt: n.alt || '',
                        href: n.url || undefined, linkDestination: n.url ? 'custom' : 'none',
                        linkTarget: target, rel: target ? 'noopener' : undefined })];
                case 'button':
                    if (!n.html) return omit('Pusty przycisk');
                    return [block('buttons', {}, [block('button', {
                        text: n.html, url: n.url || undefined, linkTarget: target,
                        rel: target ? 'noopener' : undefined
                    })])];
                case 'divider': return [block('separator')];
                case 'spacer': return [block('spacer', { height: '32px' })];
                default: return omit(n.widget || 'Nieznany widżet');
            }
        }
        return { blocks: nodes.flatMap(visit), skipped };
    }

    if (typeof wp === 'undefined') {
        if (typeof module !== 'undefined') module.exports = convert;
        return;
    }
    wp.domReady(() => {
        const config = window.wwmImport;
        if (!config) return;
        const editor = wp.data.select('core/editor');
        function ready() {
            if (!editor.getCurrentPostId() || !wp.blocks.getBlockType('core/group')) return;
            unsubscribe();
            openDialog();
        }
        const unsubscribe = wp.data.subscribe(ready);
        ready();

        function openDialog() {
            const { createElement: h, createRoot } = wp.element;
            const { Modal, Button } = wp.components;
            const host = document.body.appendChild(document.createElement('div'));
            const root = createRoot(host);
            function close() {
                root.unmount();
                host.remove();
            }
            function showError(message) {
                root.render(h(Modal, { title: 'WWM · Import', onRequestClose: close }, h('p', null, message)));
            }
            let result;
            try {
                result = convert(config.nodes, wp.blocks);
            } catch (error) {
                showError('Nie udało się przetworzyć danych. Oryginał pozostał bez zmian.');
                return;
            }
            const { blocks, skipped } = result;
            const warnings = Array.from(skipped, ([name, number]) => name + ' × ' + number);
            function insert() {
                const store = wp.data.select('core/block-editor');
                if (editor.getCurrentPostType() !== 'page' || editor.getCurrentPost().status !== 'auto-draft'
                    || editor.getEditedPostAttribute('title') || store.getBlocks().some(b => !wp.blocks.isUnmodifiedDefaultBlock(b))) {
                    showError('Import wymaga pustej nowej strony. Wróć do listy stron i ponownie wybierz edycję kopii.');
                    return;
                }
                wp.data.dispatch('core/editor').editPost({ title: config.title + (config.en ? ' (copy)' : ' (kopia)') });
                wp.data.dispatch('core/block-editor').resetBlocks(blocks);
                close();
            }
            root.render(h(Modal, { title: (config.en ? 'WWM · Editable copy' : 'WWM · Kopia do edycji'), onRequestClose: close },
                h('h3', null, config.title),
                h('p', null, (config.en ? 'The original will not change. Blocks use theme styles. Check layout, images and links.' : 'Oryginał pozostanie bez zmian. Bloki przejmą styl motywu. Sprawdź układ, obrazy i linki.')),
                warnings.length ? h('p', null, (config.en ? 'Skipped elements: ' : 'Pominięte elementy: ') + warnings.join(', ')) : null,
                !blocks.length ? h('p', null, (config.en ? 'No content available for import.' : 'Nie znaleziono treści do przeniesienia.')) : null,
                h(Button, { variant: 'primary', disabled: !blocks.length, onClick: insert }, (config.en ? 'Insert blocks' : 'Wstaw bloki')),
                h(Button, { variant: 'tertiary', onClick: close }, (config.en ? 'Cancel' : 'Anuluj'))
            ));
        }
    });
})();
