(() => {
    'use strict';
    const c = window.wwmStudio, root = document.querySelector('#wwm-app');
    if (!root || !c) return;
    const $ = s => root.querySelector(s);
    const tr = (pl,en) => c.language === "en" ? en : pl;
    const names = { heading:tr('Nagłówek', "Heading"), button:tr('Przycisk', "Button"), 'text-editor':tr('Tekst', "Text"), image:tr('Zdjęcie', "Image"), 'image-box':tr('Blok ze zdjęciem', "Image box"), 'icon-box':tr('Blok z ikoną', "Icon box"), testimonial:tr('Opinia', "Testimonial") };
    const copy = v => JSON.parse(JSON.stringify(v));
    const serial = JSON.stringify;
    const key = 'wwm5.' + c.user + '.' + c.id + '.' + c.revision;
    let state = copy(c.live), selected, timer, ready = false, saving = false;
    let undo = [], redo = [], editing = null;
    const nodes = new Map();
    root.innerHTML = `
    <header><a class="leave">${tr('‹ Strony', "\u2039 Back")}</a><strong>WWM Studio</strong><span class="page-title"></span>
    <div class="devices"><button data-view="100%" class="on">${tr('Komputer', "Desktop")}</button><button data-view="768px">Tablet</button><button data-view="390px">${tr('Telefon', "Mobile")}</button></div>
    <button id="undo" title="${tr('Cofnij', "Undo")}">↶</button><button id="redo" title="${tr('Ponów', "Redo")}">↷</button>
    <button id="save" class="primary" disabled>${tr('Zapisz w WWM', "Save in WWM")}</button>
    <button id="native" disabled>${tr('Zapisz w Elementorze', "Save in Elementor")}</button></header>
    <main><aside><input id="find" placeholder="${tr('Szukaj tekstu lub elementu', "Search text or elements")}" aria-label="${tr('Szukaj', "Search")}">
    <div class="items"></div><section id="props"></section>
    <details><summary>${tr('Historia i przywracanie', "History and recovery")}</summary><div id="history"></div>
    <button id="revert">${tr('Wróć do ostatniego zapisu', "Revert to last save")}</button><button id="reset">${tr('Przywróć oryginał Elementora', "Restore original Elementor content")}</button></details>
    </aside><div class="stage"><iframe sandbox="allow-same-origin" title="${tr('Podgląd strony', "Page preview")}" referrerpolicy="same-origin"></iframe></div></main>
    <footer><span id="status" role="status">${tr('Wczytywanie strony…', "Loading\u2026")}</span><span id="counter"></span></footer>`;
    if (c.brand) $('header strong').textContent = c.brand;
    if (c.logo) {
        const logo = document.createElement('img');
        logo.src = c.logo; logo.alt = ''; logo.style.cssText = 'width:auto;max-height:28px;max-width:86px';
        $('header strong').prepend(logo);
    }
    if (c.client) {
        $('aside > details').hidden = true;
    }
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
    let queued = Promise.resolve();
    function scheduleDraft() {
        if (!ready || saving || !c.user || !window.ajaxurl) return;
        const body = new URLSearchParams({action:'wwm_save',mode:'draft',source:c.id,nonce:c.nonce,revision:c.revision,changes:serial(state)});
        queued = queued.then(async () => {
            if (saving) return;
            try {
                const response = await fetch(window.ajaxurl,{method:'POST',body});
                const result = await response.json();
                if (!saving && body.get('changes')===serial(state) && dirty()) {
                    say(result.success ? tr('Szkic prywatny zapisany. Zmiany nie są opublikowane.', "Private draft saved. Changes are unpublished.") : result.data || tr('Nie zapisano szkicu.', "Draft not saved."));
                }
            } catch (_) { if (!saving) say(tr('Nie zapisano szkicu na serwerze.', "Could not save draft on the server.")); }
        });
    }
    function invalidate() {
        const localLayout = Object.values(state).some(row=>row.layout);
        $('#native').title = localLayout ? tr('Układ i CSS można zapisać tylko w WWM.', 'Layout and CSS require Save in WWM.') : '';
        const missing = Object.keys(state).filter(id => !nodes.has(id));
        $('#save').disabled = !ready || saving || (!dirty() && !c.stale) || !!missing.length;
        $('#native').disabled = localLayout || !c.native || !ready || saving || !!missing.length || !Object.keys(state).length;
        $('#undo').disabled = !undo.length;
        $('#redo').disabled = !redo.length;
        $('#counter').textContent = nodes.size + tr(' elementów · ', " items \u00b7 ") + Object.keys(state).length + tr(' podmian', " overrides");
        if (localLayout && !missing.length) say($('#native').title);
        else if (missing.length) say(tr('Nie rozpoznano: ', "Unmatched elements: ") + missing.join(', ') + tr('. Cofnij te podmiany lub przywróć oryginał.', ". Undo these overrides or restore the original."));
        else if (c.stale) say(tr('Źródło zmienione w Elementorze. Zapis zastąpi wcześniejsze podmiany.', "The source changed in Elementor. Saving replaces earlier overrides."));
        else say(dirty() ? tr('Niezapisane zmiany', "Unsaved changes") : tr('Kliknij element strony, aby go edytować.', "Click an element on the page to edit it."));
        clearTimeout(timer);
        timer = setTimeout(() => {
            try {
                if (dirty()) sessionStorage.setItem(key, serial(state));
                else sessionStorage.removeItem(key);
            } catch (_) { /* Browser storage can be disabled. */ }
            if (dirty() || c.draft) scheduleDraft();
        }, 950);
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
        const layout = row.layout || {};
        let extra = '';
        for (const prop of ['padding','margin-top','margin-bottom','border-radius']) {
            if (layout[prop] !== undefined) extra += prop+':'+Number(layout[prop])+'px!important;';
        }
        if (layout.bg) extra += 'background:'+(layout.end ? 'linear-gradient(120deg,'+layout.bg+','+layout.end+')' : layout.bg)+'!important;';
        if (layout.css && !/[{}()@<>]/.test(layout.css)) extra += layout.css;
        if (extra) n.style.textContent += base+'{'+extra+'}';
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
        if (!area.childElementCount) el('small', area, tr('Brak pasujących elementów.', "No matching elements."));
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
            input(panel, n.texts.length > 1 ? tr('Fragment ', "Part ") + (i+1) : tr('Treść', "Content"), row.after?.[i] ?? v,
                (r,val) => r.after[i] = val, 'textarea');
        });
        if (n.img) {
            const picture = el('img', panel);
            picture.src = row.src || n.src;
            picture.alt = '';
            const btn = el('button', panel, tr('Wybierz z biblioteki mediów', "Choose from media library"));
            btn.disabled = !window.wp?.media;
            btn.onclick = () => {
                const library = wp.media({title:tr('Wybierz zdjęcie', "Select image"), library:{type:'image'}, multiple:false});
                library.on('select', () => {
                    const img = library.state().get('selection').first().toJSON();
                    change(r => { r.media = img.id; r.src = img.url; if (img.alt) r.alt = img.alt; });
                    props();
                });
                library.open();
            };
            input(panel, tr('Tekst alternatywny', "Alternative text"), row.alt ?? n.alt, (r,v) => r.alt = v);
        }
        if (n.link && !c.client) {
            const url = input(panel, tr('Adres linku', "Link URL"), row.href ?? n.href, (r,v) => {
                r.href = v;
                r.blank ??= n.blank;
            });
            input(panel, tr('Otwórz w nowej karcie', "Open in a new tab"), row.href === undefined ? n.blank : row.blank,
                (r,v) => { r.href = url.value; r.blank = v; }, 'checkbox');
        }
        if (!c.client && ['heading','text-editor','button'].includes(n.field.type)) {
            const options = el('details',panel);
            el('summary', options, tr('Wygląd tekstu', "Typography"));
            el('small', options, tr('Puste pola zachowują rozmiar z Elementora.', "Leave fields blank to retain Elementor sizes."));
            const update = (r,prop,v) => {
                r.style ||= {};
                if (v) r.style[prop] = v;
                else delete r.style[prop];
                if (!Object.keys(r.style).length) delete r.style;
            };
            input(options, tr('Kolor tekstu', "Text colour"), row.style?.color || '#222222', (r,v) => update(r,'color',v), 'color');
            for (const [prop,label] of [['size',tr('Rozmiar (px)', "Size (px)")],['mobile',tr('Telefon do 767 px (px)', "Mobile up to 767 px (px)")]]) {
                const f = input(options,label,row.style?.[prop] ?? '', (r,v) => update(r,prop,v), 'number');
                f.min = 8; f.max = 160; f.placeholder = tr('Domyślny', "Default");
            }
            el('button',options,tr('Przywróć wygląd', "Reset typography")).onclick = () => { change(r => { delete r.style; }); props(); };
        }
        if (c.client) return;
        const layout = el('details',panel);
        el('summary',layout,tr('Odstępy, tło i CSS', "Spacing, background and CSS"));
        el('small',layout,tr('Tylko zapis w WWM. Zostaw puste pola, aby zachować ustawienia motywu.', "Save in WWM only. Leave blank to retain theme settings."));
        const updateLayout = (r,prop,v) => {
            r.layout ||= {};
            if (v !== '') r.layout[prop] = v;
            else delete r.layout[prop];
            if (!Object.keys(r.layout).length) delete r.layout;
        };
        for (const [prop,name] of [['padding',tr('Odstęp wewnętrzny', "Padding")],['margin-top',tr('Margines górny', "Top margin")],['margin-bottom',tr('Margines dolny', "Bottom margin")],['border-radius',tr('Zaokrąglenie', "Corner radius")]]) {
            const f = input(layout,name+' (px)',row.layout?.[prop] ?? '',(r,v)=>updateLayout(r,prop,v),'number');
            f.min = 0; f.max = 300;
        }
        input(layout,tr('Tło', "Background"),row.layout?.bg || '#ffffff',(r,v)=>updateLayout(r,'bg',v),'color');
        input(layout,tr('Koniec gradientu', "Gradient end"),row.layout?.end || '#022f59',(r,v)=>{updateLayout(r,'end',v);r.layout.bg ||= '#ffffff';},'color');
        const css = input(layout,'CSS',row.layout?.css || '',(r,v)=>updateLayout(r,'css',v),'textarea');
        css.placeholder='text-align: center; border: 1px solid #CCC;';
        el('button',layout,tr('Przywróć układ', "Reset layout")).onclick=()=>{change(r=>{delete r.layout;});props();};
        el('button', panel, tr('Przywróć ten element', "Reset this element")).onclick = () => {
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
        const label = c.redoNative ? tr('Ponów zapis w Elementorze', "Redo Elementor save") : tr('Cofnij zapis w Elementorze', "Undo Elementor save");
        const button = el('button', $('#history'), label);
        button.onclick = () => save('restore');
        el('small', $('#history'), tr('Kopia z ', "Backup from ") + c.restore);
    }
    for (const [provider,fields] of Object.entries(c.seo || {})) {
        const item = el('details',$('aside'));
        el('summary',item,provider);
        el('strong',item,fields.title || c.title);
        el('p',item,fields.description || tr('Brak zapisanego opisu.', "No saved description."));
    }
    c.history.forEach(version => {
        el('button', $('#history'), tr('Wczytaj stan sprzed ', "Load version before ") + version.time).onclick = () => restore(version.changes);
    });
    if (!c.history.length && !c.restore) el('small', $('#history'), tr('Brak wcześniejszych wersji.', "No previous versions."));
    root.querySelectorAll('[data-view]').forEach(btn => btn.onclick = () => {
        $('.devices .on').classList.remove('on');
        btn.classList.add('on');
        frame.style.maxWidth = btn.dataset.view;
    });
    frame.onload = () => {
        const doc = frame.contentDocument;
        if (!doc?.body) return say(tr('Podgląd zablokowany. Sprawdź domenę i ustawienia osadzania strony.', "Preview blocked. Check the domain and embedding settings."));
        const style = el('style',doc.head);
        style.textContent = '.wwm-edit{cursor:pointer!important}.wwm-edit:hover{outline:2px dashed #7350ef!important}.wwm-focus{outline:2px solid #6440ed!important;outline-offset:3px}.elementor-invisible{visibility:visible!important}';
        const wrappers = doc.querySelectorAll('[data-elementor-id="' + c.id + '"]');
        if (wrappers.length !== 1) return say(tr('Nie znaleziono jednoznacznego dokumentu Elementora. Sprawdź podgląd i pamięć podręczną.', "Cannot identify the Elementor document. Check the preview and cache."));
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
            const cached = sessionStorage.getItem(key) || (c.draft && serial(c.draft));
            if (cached && confirm(tr('Odzyskać niezapisane zmiany?', "Recover unsaved changes?"))) state = JSON.parse(cached);
        } catch (_) {}
        selected = nodes.keys().next().value;
        ready = true;
        refresh();
        if (Object.keys(c.fields).length > nodes.size) {
            const info = el('small', $('#history').parentElement.parentElement);
            info.textContent = tr('Pominięto elementy bez zgodnego podglądu: ', "Skipped elements that did not match the preview: ") + (Object.keys(c.fields).length - nodes.size);
        }
        try {
            const notice = sessionStorage.getItem('wwm.notice.' + c.id);
            sessionStorage.removeItem('wwm.notice.' + c.id);
            if (notice) say(({wwm:tr('Zapisano w WWM.', "Saved in WWM."),elementor:tr('Zapisano w Elementorze. Kopię znajdziesz w historii.', "Saved in Elementor. See history for the backup."),restore:tr('Przywrócono dane Elementora.', "Elementor data restored.")})[notice]);
        } catch (_) {}
        if (!nodes.size) say(tr('Brak rozpoznanych widżetów. Sprawdź, czy strona używa treści statycznej.', "No recognised widgets. Check whether the content is static."));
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
            wwm: tr('Zapisać podmiany tylko w WWM? Na opublikowanej stronie będą widoczne od razu. Oryginał w Elementorze pozostanie bez zmian.', "Save overrides in WWM only? They will appear immediately on published pages. The Elementor source will remain unchanged."),
            elementor: tr('Zapisać w Elementorze wszystkie podmiany z podglądu, także wcześniej zapisane w WWM? Liczba elementów: ', "Save all preview overrides to Elementor, including earlier WWM changes? Items: ") + Object.keys(state).length + tr('. Zmiany będą trwałe. WWM utworzy kopię przed zapisem.', ". Changes will persist. WWM will back up the original."),
            restore: tr('Przywrócić dane Elementora z ', "Restore Elementor data from ") + c.restore + tr('? Niezapisane zmiany zostaną utracone. Mogą wrócić poprzednie podmiany WWM.', "? Unsaved changes will be lost and earlier WWM overrides may return.")
        };
        if (saving || (!ready && mode !== 'restore') || !confirm(question[mode])) return;
        saving = true;
        root.inert = true;
        say(tr('Sprawdzanie strony i zapis…', "Checking and saving\u2026"));
        try {
            await queued;
            const body = new URLSearchParams({action:'wwm_save',mode,source:c.id,nonce:c.nonce,revision:c.revision,changes:serial(state)});
            const response = await fetch(window.ajaxurl,{method:'POST',body});
            const result = await response.json();
            if (!result.success) throw new Error(result.data || tr('Odśwież sesję WordPressa.', "Refresh your WordPress session."));
            clearTimeout(timer);
            c.live = copy(state);
            try { sessionStorage.removeItem(key); } catch (_) {}
            try { sessionStorage.setItem('wwm.notice.' + c.id, mode); } catch (_) {}
            location.reload();
        } catch (error) {
            saving = false;
            root.inert = false;
            say(tr('Nie zapisano. ', "Save failed. ") + error.message);
        }
    };
})();
