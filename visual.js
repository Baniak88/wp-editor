(() => {
    'use strict';
    const c = window.wwmStudio, root = document.querySelector('#wwm-app');
    if (!root || !c) return;
    const $ = s => root.querySelector(s);
    const names = { heading:'Nagłówek', button:'Przycisk', 'text-editor':'Tekst', image:'Zdjęcie', 'image-box':'Blok ze zdjęciem', 'icon-box':'Blok z ikoną', testimonial:'Opinia' };
    const copy = v => JSON.parse(JSON.stringify(v));
    const serial = JSON.stringify;
    const key = 'wwm4.' + c.id + '.' + c.revision;
    let state = copy(c.live), selected, timer, ready = false, saving = false;
    let undo = [], redo = [], editing = null;
    const nodes = new Map();
    root.innerHTML = `
    <header><a class="leave">‹ Strony</a><strong>WWM Studio</strong><span class="page-title"></span>
    <div class="devices"><button data-view="100%" class="on">Komputer</button><button data-view="768px">Tablet</button><button data-view="390px">Telefon</button></div>
    <button id="undo" title="Cofnij">↶</button><button id="redo" title="Ponów">↷</button>
    <button id="save" class="primary" disabled>Zapisz w WWM</button>
    <button id="native" disabled>Zapisz w Elementorze</button></header>
    <main><aside><input id="find" placeholder="Szukaj tekstu lub elementu" aria-label="Szukaj">
    <div class="items"></div><section id="props"></section>
    <details><summary>Historia i przywracanie</summary><div id="history"></div>
    <button id="revert">Wróć do ostatniego zapisu</button><button id="reset">Przywróć oryginał Elementora</button></details>
    </aside><div class="stage"><iframe sandbox="allow-same-origin" title="Podgląd strony" referrerpolicy="same-origin"></iframe></div></main>
    <footer><span id="status" role="status">Wczytywanie strony…</span><span id="counter"></span></footer>`;
    $('#native').hidden = !c.native;
    $('.leave').href = c.back;
    $('.page-title').textContent = c.title;
    const frame = $('iframe');
    const say = s => $('#status').textContent = s;
    const dirty = () => serial(state) !== serial(c.live);
    const el = (tag, parent, label) => {
        const node = document.createElement(tag);
        if (label !== undefined) node.textContent = label;
        parent.append(node);
        return node;
    };
    function invalidate() {
        const missing = Object.keys(state).filter(id => !nodes.has(id));
        $('#save').disabled = !ready || saving || (!dirty() && !c.stale) || !!missing.length;
        $('#native').disabled = !c.native || !ready || saving || !!missing.length || !Object.keys(state).length;
        $('#undo').disabled = !undo.length;
        $('#redo').disabled = !redo.length;
        $('#counter').textContent = nodes.size + ' elementów · ' + Object.keys(state).length + ' podmian';
        if (missing.length) say('Nie rozpoznano: ' + missing.join(', ') + '. Cofnij te podmiany lub przywróć oryginał.');
        else if (c.stale) say('Źródło zmienione w Elementorze. Zapis zastąpi wcześniejsze podmiany.');
        else say(dirty() ? 'Niezapisane zmiany' : 'Kliknij element strony, aby go edytować.');
        clearTimeout(timer);
        timer = setTimeout(() => {
            try {
                if (dirty()) sessionStorage.setItem(key, serial(state));
                else sessionStorage.removeItem(key);
            } catch (_) { /* Browser storage can be disabled. */ }
        }, 250);
    }
    function checkpoint(control) {
        if (!control || editing !== control) {
            undo.push(copy(state));
            if (undo.length > 50) undo.shift();
        }
        editing = control;
        redo = [];
    }
    function paint(id) {
        const n = nodes.get(id);
        if (!n) return;
        const row = state[id] || {};
        n.texts.forEach(({node, original}, i) => {
            const value = row.after?.[i];
            node.data = value === undefined || value === original.trim() ? original :
                original.match(/^\s*/)[0] + value + original.match(/\s*$/)[0];
        });
        if (n.link) {
            n.link.setAttribute('href', row.href ?? n.href);
            if (row.href !== undefined ? row.blank : n.blank) n.link.target = '_blank';
            else n.link.removeAttribute('target');
        }
        if (n.img) {
            n.img.alt = row.alt ?? n.alt;
            if (row.src || !n.srcset) n.img.removeAttribute('srcset');
            else n.img.setAttribute('srcset', n.srcset);
            n.img.src = row.src || n.src;
        }
        const target = {heading:'.elementor-heading-title',button:'.elementor-button-text','text-editor':':is(p,li,span,strong,em)'}[n.field.type];
        const base = '[data-elementor-id="'+c.id+'"] [data-id="'+id+'"]';
        const selector = (n.field.type === 'text-editor' ? base + ',' : '') + base + ' ' + target;
        const style = row.style || {};
        n.style.textContent = (style.color ? selector+'{color:'+style.color+'!important}' : '') +
            (style.size ? selector+'{font-size:'+Number(style.size)+'px!important}' : '') +
            (style.mobile ? '@media(max-width:767px){'+selector+'{font-size:'+Number(style.mobile)+'px!important}}' : '');
        n.box.classList.toggle('wwm-focus', selected === id);
    }
    function list() {
        const area = $('.items');
        area.replaceChildren();
        const query = $('#find').value.toLowerCase();
        nodes.forEach((n,id) => {
            const text = (state[id]?.after || n.field.texts).join(' ') || (state[id]?.alt ?? n.alt);
            const label = names[n.field.type] + ' · ' + (text || id);
            if (!(label + id).toLowerCase().includes(query)) return;
            const btn = el('button', area, (state[id] ? '● ' : '') + label);
            btn.classList.toggle('on', selected === id);
            btn.onclick = () => select(id, true);
        });
        if (!area.childElementCount) el('small', area, 'Brak pasujących elementów.');
    }
    function change(fn, control) {
        if (saving) return;
        checkpoint(control);
        const field = nodes.get(selected).field;
        const row = state[selected] ||= {type:field.type, before:[...field.texts], after:[...field.texts]};
        fn(row);
        if (serial(row.after) === serial(field.texts) && Object.keys(row).length === 3) delete state[selected];
        paint(selected);
        list();
        invalidate();
    }
    function input(parent, name, value, callback, kind='text') {
        const label = el('label', parent, name);
        const field = el(kind === 'textarea' ? 'textarea' : 'input', label);
        if (kind !== 'textarea') field.type = kind;
        if (kind === 'checkbox') field.checked = value;
        else field.value = value;
        field.oninput = () => change(row => callback(row, kind === 'checkbox' ? field.checked : field.value), field);
        field.onblur = () => editing = null;
        return field;
    }
    function props() {
        const panel = $('#props');
        panel.replaceChildren();
        const n = nodes.get(selected);
        if (!n) return;
        const row = state[selected] || {};
        el('h2', panel, names[n.field.type]);
        n.field.texts.forEach((v,i) => {
            input(panel, n.texts.length > 1 ? 'Fragment ' + (i+1) : 'Treść', row.after?.[i] ?? v,
                (r,val) => r.after[i] = val, 'textarea');
        });
        if (n.img) {
            const picture = el('img', panel);
            picture.src = row.src || n.src;
            picture.alt = '';
            const btn = el('button', panel, 'Wybierz z biblioteki mediów');
            btn.disabled = !window.wp?.media;
            btn.onclick = () => {
                const library = wp.media({title:'Wybierz zdjęcie', library:{type:'image'}, multiple:false});
                library.on('select', () => {
                    const img = library.state().get('selection').first().toJSON();
                    change(r => { r.media = img.id; r.src = img.url; if (img.alt) r.alt = img.alt; });
                    props();
                });
                library.open();
            };
            input(panel, 'Tekst alternatywny', row.alt ?? n.alt, (r,v) => r.alt = v);
        }
        if (n.link) {
            const url = input(panel, 'Adres linku', row.href ?? n.href, (r,v) => {
                r.href = v;
                r.blank ??= n.blank;
            });
            input(panel, 'Otwórz w nowej karcie', row.href === undefined ? n.blank : row.blank,
                (r,v) => { r.href = url.value; r.blank = v; }, 'checkbox');
        }
        if (['heading','text-editor','button'].includes(n.field.type)) {
            const options = el('details',panel);
            el('summary', options, 'Wygląd tekstu');
            el('small', options, 'Puste pola zachowują rozmiar z Elementora.');
            const update = (r,prop,v) => {
                r.style ||= {};
                if (v) r.style[prop] = v;
                else delete r.style[prop];
                if (!Object.keys(r.style).length) delete r.style;
            };
            input(options, 'Kolor tekstu', row.style?.color || '#222222', (r,v) => update(r,'color',v), 'color');
            for (const [prop,label] of [['size','Rozmiar (px)'],['mobile','Telefon do 767 px (px)']]) {
                const f = input(options,label,row.style?.[prop] ?? '', (r,v) => update(r,prop,v), 'number');
                f.min = 8; f.max = 160; f.placeholder = 'Domyślny';
            }
            el('button',options,'Przywróć wygląd').onclick = () => { change(r => { delete r.style; }); props(); };
        }
        el('button', panel, 'Przywróć ten element').onclick = () => {
            checkpoint();
            delete state[selected];
            refresh();
        };
    }
    function select(id, scroll) {
        const previous = selected;
        if (!scroll) $('#find').value = '';
        selected = id;
        editing = null;
        paint(previous);
        paint(id);
        if (scroll) nodes.get(id).box.scrollIntoView({block:'center',behavior:'smooth'});
        list();
        props();
        if (innerWidth <= 760) $('#props').scrollIntoView({block:'nearest'});
    }
    function refresh() {
        editing = null;
        nodes.forEach((n,id) => paint(id));
        list();
        props();
        invalidate();
    }
    function restore(value) {
        checkpoint();
        state = {...copy(value)};
        refresh();
    }
    $('#undo').onclick = () => { if (undo.length) { redo.push(state); state = undo.pop(); refresh(); } };
    $('#redo').onclick = () => { if (redo.length) { undo.push(state); state = redo.pop(); refresh(); } };
    $('#find').oninput = list;
    $('#revert').onclick = () => restore(c.live);
    $('#reset').onclick = () => restore({});
    if (c.native && c.restore) {
        const label = c.redoNative ? 'Ponów zapis w Elementorze' : 'Cofnij zapis w Elementorze';
        const button = el('button', $('#history'), label);
        button.onclick = () => save('restore');
        el('small', $('#history'), 'Kopia z ' + c.restore);
    }
    c.history.forEach(version => {
        el('button', $('#history'), 'Wczytaj stan sprzed ' + version.time).onclick = () => restore(version.changes);
    });
    if (!c.history.length && !c.restore) el('small', $('#history'), 'Brak wcześniejszych wersji.');
    root.querySelectorAll('[data-view]').forEach(btn => btn.onclick = () => {
        $('.devices .on').classList.remove('on');
        btn.classList.add('on');
        frame.style.maxWidth = btn.dataset.view;
    });
    frame.onload = () => {
        const doc = frame.contentDocument;
        if (!doc?.body) return say('Podgląd zablokowany. Sprawdź domenę i ustawienia osadzania strony.');
        const style = el('style',doc.head);
        style.textContent = '.wwm-edit{cursor:pointer!important}.wwm-edit:hover{outline:2px dashed #7350ef!important}.wwm-focus{outline:2px solid #6440ed!important;outline-offset:3px}.elementor-invisible{visibility:visible!important}';
        const wrappers = doc.querySelectorAll('[data-elementor-id="' + c.id + '"]');
        if (wrappers.length !== 1) return say('Nie znaleziono jednoznacznego dokumentu Elementora. Sprawdź podgląd i pamięć podręczną.');
        const page = wrappers[0];
        nodes.clear();
        Object.entries(c.fields).forEach(([id,field]) => {
            const boxes = page.querySelectorAll('div[data-id="'+id+'"].elementor-widget-'+field.type);
            if (boxes.length !== 1) return;
            const box = boxes[0], texts = [];
            const walker = doc.createTreeWalker(box,4);
            while (walker.nextNode()) {
                const node = walker.currentNode;
                if (node.data.trim()) texts.push({node,original:node.data});
            }
            if (serial(texts.map(t => t.original.trim())) !== serial(field.texts)) return;
            const anchors = box.querySelectorAll('a[href]');
            const link = anchors.length === 1 && !box.querySelector('[data-elementor-open-lightbox="yes"]') ? anchors[0] : null;
            const img = field.type === 'image' ? box.querySelector('img') : null;
            if (field.type === 'image' && (!img || box.querySelector('picture') || box.querySelectorAll('img').length !== 1)) return;
            nodes.set(id, {box,field,texts,style:el("style",doc.head),link,href:link?.getAttribute('href'),blank:link?.target === '_blank',
                img,alt:img?.alt,src:img?.src,srcset:img?.getAttribute('srcset')});
            box.classList.add('wwm-edit');
        });
        doc.addEventListener('click', event => {
            event.preventDefault();
            const box = event.target.closest('.wwm-edit');
            if (box && nodes.has(box.dataset.id)) select(box.dataset.id,false);
        },true);
        try {
            const cached = sessionStorage.getItem(key);
            if (cached && confirm('Odzyskać niezapisane zmiany z tej karty?')) state = JSON.parse(cached);
        } catch (_) {}
        selected = nodes.keys().next().value;
        ready = true;
        refresh();
        if (Object.keys(c.fields).length > nodes.size) {
            const info = el('small', $('#history').parentElement.parentElement);
            info.textContent = 'Pominięto elementy bez zgodnego podglądu: ' + (Object.keys(c.fields).length - nodes.size);
        }
        try {
            const notice = sessionStorage.getItem('wwm.notice.' + c.id);
            sessionStorage.removeItem('wwm.notice.' + c.id);
            if (notice) say(({wwm:'Zapisano w WWM.',elementor:'Zapisano w Elementorze. Kopię znajdziesz w historii.',restore:'Przywrócono dane Elementora.'})[notice]);
        } catch (_) {}
        if (!nodes.size) say('Brak rozpoznanych widżetów. Sprawdź, czy strona używa treści statycznej.');
    };
    frame.src = c.preview;
    window.addEventListener('keydown',event => {
        if (!(event.ctrlKey || event.metaKey) || saving || !ready) return;
        const k = event.key.toLowerCase();
        if (k === 's') { event.preventDefault(); $('#save').click(); }
        if (k === 'z' && !event.target.matches('textarea,input')) {
            event.preventDefault();
            $(event.shiftKey ? '#redo' : '#undo').click();
        }
    });
    window.addEventListener('beforeunload', event => {
        if (dirty()) { event.preventDefault(); event.returnValue = ''; }
    });
    $('#save').onclick = () => save('wwm');
    $('#native').onclick = () => save('elementor');
    async function save(mode) {
        const question = {
            wwm: 'Zapisać podmiany tylko w WWM? Na opublikowanej stronie będą widoczne od razu. Oryginał w Elementorze pozostanie bez zmian.',
            elementor: 'Zapisać w Elementorze wszystkie podmiany z podglądu, także wcześniej zapisane w WWM? Liczba elementów: ' + Object.keys(state).length + '. Zmiany będą trwałe. WWM utworzy kopię przed zapisem.',
            restore: 'Przywrócić dane Elementora z ' + c.restore + '? Niezapisane zmiany zostaną utracone. Mogą wrócić poprzednie podmiany WWM.'
        };
        if (saving || (!ready && mode !== 'restore') || !confirm(question[mode])) return;
        saving = true;
        root.inert = true;
        say('Sprawdzanie strony i zapis…');
        try {
            const body = new URLSearchParams({action:'wwm_save',mode,source:c.id,nonce:c.nonce,revision:c.revision,changes:serial(state)});
            const response = await fetch(window.ajaxurl,{method:'POST',body});
            const result = await response.json();
            if (!result.success) throw new Error(result.data || 'Odśwież sesję WordPressa.');
            clearTimeout(timer);
            c.live = copy(state);
            try { sessionStorage.removeItem(key); } catch (_) {}
            try { sessionStorage.setItem('wwm.notice.' + c.id, mode); } catch (_) {}
            location.reload();
        } catch (error) {
            saving = false;
            root.inert = false;
            say('Nie zapisano. ' + error.message);
        }
    };
})();
