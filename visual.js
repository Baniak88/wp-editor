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
    const paths = {
        back:'M14 5l-7 7 7 7', panel:'M3 4h18v16H3zM10 4v16', undo:'M9 5l-6 6 6 6M3 11h11a6 6 0 016 6v2',
        redo:'M15 5l6 6-6 6m6-6H10a6 6 0 00-6 6v2', desktop:'M2 4h20v13H2zM12 17v4m-5 0h10',
        tablet:'M5 2h14v20H5zM11 19h2', phone:'M7 2h10v20H7zM11 19h2',
        layers:'M2 7l10-5 10 5-10 5zM2 12l10 5 10-5M2 17l10 5 10-5',
        eye:'M2 12Q12-3 22 12Q12 27 2 12ZM15 12a3 3 0 11-6 0 3 3 0 116 0',
        search:'M17 10a7 7 0 11-14 0 7 7 0 1114 0m-2 5 6 6',close:'M5 5l14 14M5 19L19 5',
        heading:'M5 4v16M19 4v16M5 12h14',button:'M2 6h20v12H2zM9 12h6',image:'M3 4h18v16H3zM3 17l5-5 4 4 4-5 5 6M8 8h1',
        text:'M3 5h18M3 10h15M3 15h18M3 20h11', container:'M3 4h18v16H3zM3 9h18',
        history:'M3 4v6h6M3 10a9 9 0 119 11 9 9 0 01-8-5M12 7v6l4 2', save:'M4 3h13l4 4v14H4zM8 3v6h8V3M8 21v-7h9v7',
        chevron:'M9 6l6 6-6 6', style:'M4 6h6m4 0h6M4 12h11m4 0h1M4 18h2m4 0h10M10 4v4M15 10v4M6 16v4',
        external:'M14 4h6v6M20 4l-9 9M18 14v6H4V6h6', check:'M4 12l5 5L20 6',
        'icon-box':'M3 4h7v7H3zM14 5h7M14 10h7M3 16h18M3 20h12', 'image-box':'M3 3h18v10H3zM3 11l5-4 4 4 3-2 6 4M3 17h18M3 21h12',
        testimonial:'M3 4h18v13H11l-5 4v-4H3zM7 9h10M7 13h6',
        file:'M5 2h9l5 5v15H5zM13 2v6h6M9 12h6M9 16h6', expand:'M4 9V4h5M15 4h5v5M20 15v5h-5M9 20H4v-5'
    };
    const icon = name => '<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="'+(paths[name]||paths.text)+'"/></svg>';
    const tool = (id, glyph, title, extra='') => '<button type="button" id="'+id+'" aria-label="'+title+'" title="'+title+'" '+extra+'>'+icon(glyph)+'</button>';
    const structure = tr('Struktura','Structure'), contentLabel = tr('Treść','Content');
    let tab = 'content', preview = false, width = 0;
    const collapsed = new Set();
    root.innerHTML = `
    <header>
      <div class="branding"><a class="leave" title="${tr('Wróć do listy','Back to list')}" aria-label="${tr('Wróć do listy','Back to list')}">W</a>
        <strong>WWM Studio</strong>${tool('inspector','panel',tr('Panel edycji','Inspector'))}</div>
      <div class="actions">${tool('undo','undo',tr('Cofnij','Undo')+' · Ctrl+Z')}${tool('redo','redo',tr('Ponów','Redo')+' · Ctrl+Shift+Z')}${tool('versions','history',tr('Historia','History'))}</div>
      <div class="devices">
        ${tool('desktop','desktop',tr('Komputer','Desktop'),'class="on" data-view="0"')}
        ${tool('tablet','tablet','Tablet','data-view="768"')}
        ${tool('phone','phone',tr('Telefon','Mobile'),'data-view="390"')}
        <label class="measure"><input type="number" min="320" max="2560" aria-label="${tr('Szerokość podglądu','Preview width')}">px</label>
        ${tool('fit','expand',tr('Dopasuj szerokość','Fit width'))}
      </div>
      <div class="views"><button id="seoCheck" title="${tr('Kontrola SEO','SEO checks')}">SEO</button>${tool('commands','search',tr('Polecenia','Commands')+' · Ctrl+K')}${tool('preview','eye',tr('Podgląd','Preview')+' · P')}<a id="open" target="_blank" rel="noopener" aria-label="${tr('Otwórz stronę w nowej karcie','Open page in a new tab')}" title="${tr('Otwórz stronę w nowej karcie','Open page in a new tab')}">${icon('external')}</a>${tool('tree','layers',structure+' · Ctrl+F')}</div>
      <div class="saves"><button id="save" disabled>${icon('save')}${tr('Zapisz w WWM','Save in WWM')}</button>
        <button id="native" disabled>${tr('Zapisz w Elementorze','Save in Elementor')}</button></div>
    </header>
    <main>
      <aside class="inspector">
        <div class="selection"><span id="typeIcon"></span><b id="kind"></b><span class="identifier"></span>${tool('clear','close',tr('Ukryj panel','Hide inspector'))}</div>
        <div class="tabs"><button data-tab="content">${icon('text')}${contentLabel}</button><button data-tab="style">${icon('style')}${tr('Styl','Style')}</button></div>
        <div class="controls"><section id="props"></section></div>
        <div class="info"></div>
      </aside>
      <div class="stage"><div class="sheet"><iframe sandbox="allow-same-origin" title="${tr('Podgląd strony','Page preview')}" referrerpolicy="same-origin"></iframe><div class="tag" aria-hidden="true" hidden></div></div>
        <div class="cover"><div class="spinner"></div><b>${tr('Wczytywanie strony…','Loading page…')}</b><p></p></div></div>
      <aside class="outline">
        <div class="selection">${icon('layers')}<b>${structure}</b>${tool('closeTree','close',tr('Ukryj strukturę','Hide structure'))}</div>
        <label class="search">${icon('search')}<input id="find" type="search" placeholder="${tr('Szukaj elementu','Find element')}" aria-label="${tr('Szukaj','Search')}"><kbd>⌘ F</kbd></label>
        <div class="items"></div>
        <details id="log"><summary>${icon('history')}${tr('Historia i przywracanie','History and recovery')}</summary><div id="history"></div>
        <button id="revert">${tr('Wróć do ostatniego zapisu','Revert to last save')}</button><button id="reset">${tr('Przywróć oryginał Elementora','Restore Elementor content')}</button></details>
      </aside>
    </main>
    <footer><span class="page-title"></span><span id="status" role="status">${tr('Wczytywanie strony…','Loading…')}</span><span id="counter"></span></footer>
    <div class="toasts" aria-live="polite"></div>`;
    if (c.brand) $('header strong').textContent = c.brand;
    if (c.logo) {
        const logo = document.createElement('img');
        logo.src = c.logo; logo.alt = '';
        $('.leave').replaceChildren(logo);
    }
    if (c.client) {
        $('#log').hidden = $('#versions').hidden = $('.tabs').hidden = true;
    }
    $('.search kbd').textContent = /Mac/.test(navigator.platform) ? '⌘ F' : 'Ctrl F';
    $('#native').hidden = !c.native;
    $('#open').hidden = !c.publishedUrl;
    if (c.publishedUrl) $('#open').href = c.publishedUrl;
    $('.leave').href = c.back;
    $('.page-title').textContent = c.title;
    const frame = $('iframe');
    const say = (s, tone='') => { $('#status').textContent = s; $('#status').dataset.tone = tone; };
    const dirty = () => serial(state) !== serial(c.live);
    const el = (tag, parent, label) => {
        const node = document.createElement(tag);
        if (label !== undefined) node.textContent = label;
        parent.append(node);
        return node;
    };
    const plural = (n,one,few,many,en) => n + ' ' + (c.language === 'en' ? en + (n === 1 ? '' : 's') :
        n === 1 ? one : n % 10 > 1 && n % 10 < 5 && (n % 100 < 12 || n % 100 > 14) ? few : many);
    const isOpen = () => !!root.querySelector('dialog[open]');
    function toast(text, tone='', action) {
        const box = el('div', $('.toasts'));
        box.className = 'toast ' + tone;
        if (tone.startsWith('bad')) box.setAttribute('role','alert');
        el('span', box, text);
        const remove = () => box.remove();
        if (action) el('button', box, action.label).onclick = () => { remove(); action.run(); };
        const close = el('button', box);
        close.innerHTML = icon('close');
        close.setAttribute('aria-label', tr('Zamknij komunikat','Dismiss message'));
        close.onclick = remove;
        // Messages that report a failure or offer a choice stay until dismissed.
        if (!action && !tone.startsWith('bad')) setTimeout(remove, 6000);
        while ($('.toasts').children.length > 3) $('.toasts').firstChild.remove();
    }
    function fail(message) {
        const cover = $('.cover');
        cover.hidden = false;
        cover.classList.add('failed');
        cover.setAttribute('role','alert');
        $('.cover b').textContent = tr('Nie można edytować podglądu','The preview cannot be edited');
        $('.cover p').textContent = message;
        if (!$('.cover button')) el('button', cover, tr('Wczytaj ponownie','Reload')).onclick = () => location.reload();
        say(message, 'error');
    }
    // In-page replacement for confirm(). Resolves to false on Escape or a click outside.
    function ask({title, text, items=[], ok, tone=''}) {
        return new Promise(resolve => {
            const box = el('dialog', root);
            box.className = 'ask ' + tone;
            el('h2', box, title).id = 'wwm-ask';
            box.setAttribute('aria-labelledby','wwm-ask');
            el('p', box, text);
            if (items.length) {
                const ul = el('ul', box);
                items.slice(0,6).forEach(([name,detail]) => { const li = el('li',ul); el('b',li,name); el('span',li,detail); });
                if (items.length > 6) el('li', ul, tr('oraz ','and ') + plural(items.length-6,'kolejny element','kolejne elementy','kolejnych elementów','more item'));
            }
            const row = el('div', box);
            row.className = 'choices';
            el('button', row, tr('Anuluj','Cancel')).onclick = () => box.close();
            const yes = el('button', row, ok);
            yes.className = 'yes';
            yes.onclick = () => box.close('ok');
            box.addEventListener('click', e => { if (e.target === box) box.close(); });
            box.onclose = () => { box.remove(); resolve(box.returnValue === 'ok'); };
            box.showModal();
            yes.focus();
        });
    }
    // Mirrors the server rules so problems show next to the field, before saving.
    const rules = {
        text: (v,original) => v === original ? '' : !v.trim() ? tr('Wpisz tekst. Pole nie może być puste.','Enter some text. This field cannot be empty.') :
            /[<>\[\]]/.test(v) ? tr('Usuń znaki < > [ ]. To pole przyjmuje sam tekst.','Remove < > [ ]. This field accepts plain text only.') : '',
        href: v => /^(?:https?:\/\/|mailto:|tel:|\/(?!\/)|#)/i.test(v) && !/[\s<>\[\]]/.test(v) ? '' :
            tr('Zacznij od https://, /, #, mailto: lub tel: i nie używaj spacji.','Start with https://, /, #, mailto: or tel: and avoid spaces.'),
        range: (v,min,max) => v === '' || v === undefined || (Number(v) >= min && Number(v) <= max) ? '' : tr('Podaj wartość od ','Enter a value from ') + min + tr(' do ',' to ') + max + ' px.',
        css: v => (v || '').length <= 2048 && (v || '').split(';').every(d => !d.trim() ||
            /^\s*(?:color|background-color|line-height|letter-spacing|font-weight|text-align|text-transform|border(?:-(?:radius|color|width|style))?|padding|margin|box-shadow|max-width|width|opacity)\s*:\s*[a-zA-Z0-9.#% ,\-]+(?:!important)?\s*$/.test(d)) ? '' :
            tr('Nieobsługiwana deklaracja. Wpisz np. text-align: center;','Unsupported declaration. Try text-align: center;')
    };
    function problem(row) {
        const checks = [
            ...row.after.map((v,i) => ['content', rules.text(v,row.before[i])]),
            ['content', row.href === undefined ? '' : rules.href(row.href)],
            ...['size','mobile'].map(k => ['style', rules.range(row.style?.[k],8,160)]),
            ...['padding','margin-top','margin-bottom','border-radius'].map(k => ['style', rules.range(row.layout?.[k],0,300)]),
            ['style', rules.css(row.layout?.css)]
        ];
        return checks.find(x => x[1]);
    }
    const firstProblem = () => {
        for (const [id,row] of Object.entries(state)) { const found = problem(row); if (found) return {id, tab:found[0], text:found[1]}; }
    };
    // Other plugins can print markup around the reply, so look for our JSON inside it.
    async function readReply(response) {
        const text = await response.text();
        const start = text.lastIndexOf('{"success":');
        for (let end = text.length; start >= 0 && (end = text.lastIndexOf('}', end - 1)) > start;) {
            try { return JSON.parse(text.slice(start, end + 1)); } catch (_) {}
        }
        if (response.status === 403 || /^(-1|0)$/.test(text.trim())) throw new Error(tr('Sesja WordPressa wygasła. Zaloguj się w nowej karcie, a potem odśwież edytor.','Your WordPress session has expired. Sign in on a new tab, then refresh the editor.'));
        const error = new Error(tr('Serwer zwrócił nieczytelną odpowiedź. Zapis mógł się udać. Odśwież edytor i sprawdź stronę.','The server sent an unreadable reply. The save may have worked. Refresh the editor and check the page.'));
        error.unclear = true;
        throw error;
    }
    let queued = Promise.resolve();
    function scheduleDraft() {
        if (!ready || saving || !c.user || !window.ajaxurl || firstProblem()) return;
        const body = new URLSearchParams({action:'wwm_save',mode:'draft',source:c.id,nonce:c.nonce,revision:c.revision,changes:serial(state)});
        queued = queued.then(async () => {
            if (saving) return;
            try {
                const response = await fetch(window.ajaxurl,{method:'POST',body});
                const result = await readReply(response);
                if (!saving && body.get('changes')===serial(state) && dirty()) {
                    say(result.success ? tr('Szkic prywatny zapisany. Zmiany nie są opublikowane.', "Private draft saved. Changes are unpublished.") : result.data || tr('Nie zapisano szkicu.', "Draft not saved."), result.success ? 'draft' : 'error');
                }
            } catch (_) { if (!saving) say(tr('Nie zapisano szkicu na serwerze.', "Could not save draft on the server."), 'error'); }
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
        $('#counter').textContent = plural(nodes.size,'element','elementy','elementów','item') + ' · ' + plural(Object.keys(state).length,'podmiana','podmiany','podmian','override');
        const wrong = firstProblem();
        if (!wrong) root.querySelectorAll('.toast.invalid').forEach(node => node.remove());
        if (wrong) say(tr('Popraw pole: ','Fix this field: ') + (names[nodes.get(wrong.id)?.field.type] || '#' + wrong.id) + '. ' + wrong.text, 'error');
        else if (localLayout && dirty() && !missing.length) say(tr('Niezapisane zmiany. ','Unsaved changes. ') + $('#native').title, 'dirty');
        else if (missing.length) say(tr('Nie rozpoznano: ', "Unmatched elements: ") + missing.join(', ') + tr('. Cofnij te podmiany lub przywróć oryginał.', ". Undo these overrides or restore the original."), 'error');
        else if (c.stale) say(tr('Źródło zmienione w Elementorze. Zapis zastąpi wcześniejsze podmiany.', "The source changed in Elementor. Saving replaces earlier overrides."), 'dirty');
        else say(dirty() ? tr('Niezapisane zmiany', "Unsaved changes") : tr('Wszystko zapisane. Kliknij element strony, aby go edytować.', "All changes saved. Click an element on the page to edit it."), dirty() ? 'dirty' : '');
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
        if (selected === id) place();
    }
    // Name tag for the selected element. It lives outside the page so it cannot affect its layout.
    function place() {
        const tag = $('.tag'), n = nodes.get(selected);
        if (!n || preview || !frame.contentWindow) { tag.hidden = true; return; }
        const box = n.box.getBoundingClientRect(), scale = $('.sheet').offsetWidth / (frame.offsetWidth || 1);
        tag.hidden = box.bottom < 0 || box.top > frame.offsetHeight;
        tag.textContent = names[n.field.type];
        tag.style.left = Math.max(0, (box.left - 5) * scale) + 'px';
        tag.style.top = Math.max(0, (box.top - 4) * scale - 20) + 'px';
    }
    function list() {
        const area = $('.items'), previous = area.scrollTop;
        area.replaceChildren();
        const query = $('#find').value.toLowerCase().trim();
        const groups = new Map();
        const group = (key,parent,title,glyph,hint) => {
            if (groups.has(key)) return groups.get(key);
            const btn = el('button',parent);
            btn.className='branch';
            btn.innerHTML=icon('chevron')+icon(glyph);
            const name = el('span',btn,title);
            if (hint) { el('small',name,hint); btn.title = title + ' · ' + hint; }
            const children = el('div',parent);
            children.className='children';
            const toggle = hide => {
                children.hidden = hide;
                btn.setAttribute('aria-expanded',String(!hide));
            };
            toggle(collapsed.has(key) && !query);
            btn.onclick=()=>{
                toggle(!children.hidden);
                if (children.hidden) collapsed.add(key); else collapsed.delete(key);
            };
            groups.set(key,children);
            return children;
        };
        let hits=0;
        nodes.forEach((n,id) => {
            const text = (state[id]?.after || n.field.texts).join(' ') || (state[id]?.alt ?? n.alt);
            const type = names[n.field.type];
            if (query && !(type+' '+text+' #'+id+' '+n.box.className+' '+n.parents.map(p=>p.label).join(' ')).toLowerCase().includes(query)) return;
            hits++;
            let parent=group('page',area,c.title,'file');
            n.parents.forEach(p=>parent=group(p.key,parent,p.label,'container',p.hint));
            const btn=el('button',parent);
            btn.className='leaf';
            btn.dataset.id=id;
            btn.innerHTML=icon(n.field.type);
            const label=el('span',btn);
            el('b',label,type);
            el('small',label,text || tr('Brak opisu ALT','No alt text'));
            btn.title=type+' · '+(text || '#'+id)+(state[id] ? tr(' · zmieniono',' · edited') : '');
            if (state[id]) el('i',btn);
            btn.classList.toggle('on',selected===id);
            btn.setAttribute('aria-current',String(selected===id));
            btn.onclick=()=>select(id,true);
            btn.onmouseenter=()=>n.box.classList.add('wwm-hover');
            btn.onmouseleave=()=>n.box.classList.remove('wwm-hover');
        });
        if (!hits) {
            const empty = el('div',area);
            empty.className = 'empty';
            el('p',empty,query ? tr('Brak pasujących elementów.','No matching elements.') : tr('Na tej stronie nie ma elementów, które WWM może edytować.','This page has no elements that WWM can edit.'));
            if (query) el('button',empty,tr('Wyczyść wyszukiwanie','Clear search')).onclick = () => { $('#find').value=''; list(); $('#find').focus(); };
        }
        area.scrollTop=previous;
    }
    const smallScreen=()=>innerWidth<=850;
    for(const [panelName,edge,min,max] of [['inspector','left',250,400],['outline','right',225,360]]){
        const grip=el('div',$('.'+panelName));
        grip.className='resize';
        grip.role='separator';
        grip.tabIndex=0;
        grip.setAttribute('aria-label',edge==='left'?tr('Szerokość ustawień','Settings width'):tr('Szerokość struktury','Structure width'));
        grip.setAttribute('aria-orientation','vertical');
        grip.setAttribute('aria-valuemin',min);
        grip.setAttribute('aria-valuemax',max);
        const property='--'+edge;
        const storage='wwm.panel.'+edge;
        const setWidth=val=>{
            const size=Math.min(max,Math.max(min,Math.round(val)));
            root.style.setProperty(property,size+'px');
            grip.setAttribute('aria-valuenow',size);
        };
        const remember=()=>{try{localStorage.setItem(storage,grip.parentElement.offsetWidth);}catch(_){}};
        try{const saved=Number(localStorage.getItem(storage));if(saved)setWidth(saved);}catch(_){}
        grip.onpointerdown=e=>{
            grip.setPointerCapture(e.pointerId);
            root.classList.add('resizing');
        };
        grip.onpointermove=e=>{
            if(grip.hasPointerCapture(e.pointerId))setWidth(edge==='left'?e.clientX:innerWidth-e.clientX);
        };
        grip.onlostpointercapture=()=>{root.classList.remove('resizing');remember();};
        grip.ondblclick=()=>{
            root.style.removeProperty(property);
            try{localStorage.removeItem(storage);}catch(_){}
        };
        grip.onkeydown=e=>{
            if(!['ArrowLeft','ArrowRight'].includes(e.key))return;
            e.preventDefault();
            setWidth(grip.parentElement.offsetWidth+(e.key==='ArrowRight'?10:-10)*(edge==='left'?1:-1));
            remember();
        };
    }
    function setTab(value) {
        tab=c.client?'content':value;
        root.dataset.tab=tab;
        root.querySelectorAll('.tabs button').forEach(btn=>{
            btn.classList.toggle('on',btn.dataset.tab===tab);
            btn.setAttribute('aria-pressed',String(btn.dataset.tab===tab));
        });
        $('.controls').scrollTop=0;
    }
    root.querySelectorAll('.tabs button').forEach(b=>b.onclick=()=>setTab(b.dataset.tab));
    function panel(side,open) {
        if(side==='left') root.classList.toggle('no-left',!open);
        else {
            root.classList.toggle('no-right',!open);
            root.classList.toggle('drawer',open && innerWidth<=1050);
        }
        if(innerWidth<=1050 && open) root.classList.toggle('drawer',side==='right');
        $('#tree').setAttribute('aria-pressed',String(getComputedStyle($('.outline')).display!=='none'));
        $('#inspector').setAttribute('aria-pressed',String(getComputedStyle($('.inspector')).display!=='none'));
    }
    function showTree(search=false) {
        if(preview) togglePreview();
        panel('right',true);
        if(search) { $('#find').focus(); $('#find').select(); }
    }
    $('#inspector').onclick=()=>{ if(preview)togglePreview(); panel('left',!$('.inspector').offsetWidth); };
    $('#clear').onclick=()=>panel('left',false);
    $('#tree').onclick=()=>$('.outline').offsetWidth ? panel('right',false) : showTree();
    $('#closeTree').onclick=()=>panel('right',false);
    $('#versions').onclick=()=>{
        if($('#log').open && $('.outline').offsetWidth){ $('#log').open=false; return; }
        showTree();
        $('#log').open=true;
        $('#log').scrollIntoView({block:'nearest'});
    };
    function togglePreview(){
        preview=!preview;
        root.classList.toggle('preview',preview);
        $('#preview').classList.toggle('on',preview);
        $('#preview').setAttribute('aria-pressed',String(preview));
        frame.contentDocument?.documentElement.classList.toggle('wwm-clean',preview);
        place();
    }
    $('#preview').onclick=togglePreview;
    function sizeCanvas() {
        const area=$('.stage'), space=area.clientWidth, height=area.clientHeight;
        if(!space || !height) return;
        const w=width || Math.max(1024,space), scale=Math.min(1,space/w);
        const sheet=$('.sheet');
        sheet.style.width=w*scale+'px';
        frame.style.width=w+'px';
        frame.style.height=Math.floor(height/scale)+'px';
        frame.style.transform='scale('+scale+')';
        if(document.activeElement!==$('.measure input')) $('.measure input').value=w;
        $('.measure').title=Math.round(scale*100)+'%';
        place();
    }
    function viewport(w){
        width=w;
        root.querySelectorAll('[data-view]').forEach(b=>{
            b.classList.toggle('on',Number(b.dataset.view)===width);
            b.setAttribute('aria-pressed',String(Number(b.dataset.view)===width));
        });
        sizeCanvas();
    }
    $('.measure input').onchange=e=>{
        const value=Math.max(320,Math.min(2560,Math.round(+e.target.value)));
        e.target.value=value;
        viewport(value);
    };
    $('.measure input').onkeydown=e=>{if(e.key==='Enter')e.target.blur();};
    $('#fit').onclick=()=>viewport(0);
    root.querySelectorAll('[data-view]').forEach(b=>b.onclick=()=>viewport(+b.dataset.view));
    new ResizeObserver(sizeCanvas).observe($('.stage'));
    viewport(smallScreen()?390:0);
    setTab('content');
    // The editor canvas can contain an unpublished draft. Inspect public metadata separately.
    const report=el('dialog',root);
    report.className='seo-report';
    report.setAttribute('aria-label',tr('Kontrola SEO','SEO checks'));
    const openSEO=()=>{
        report.replaceChildren();
        const head=el('header',report);
        el('b',head,tr('Kontrola SEO','SEO checks'));
        const close=el('button',head,tr('Zamknij','Close'));
        close.onclick=()=>report.close();
        const body=el('div',report);
        const title=(text)=>el('h3',body,text);
        const entry=(area,key,value,flag=false)=>{
            const line=el('section',area);
            if(flag)line.className='attention';
            el('b',line,key);
            el('p',line,value);
        };
        const providers=c.providers||Object.keys(c.seo||{});
        entry(body,tr('Wtyczki SEO','SEO plugins'),providers.join(', ')||tr('Nie wykryto znanego dodatku','No recognised plugin'),providers.length>1);
        if(providers.length>1) el('p',body,tr('Sprawdź, czy tylko jeden dodatek generuje metatagi.','Check that only one plugin generates metadata.'));
        if(c.indexable===false) entry(body,'WordPress',tr('W ustawieniach witryny włączono zniechęcanie wyszukiwarek do indeksowania.','WordPress is set to discourage indexing.'),true);
        if(c.editUrl){
            const link=el('a',body,tr('Otwórz edycję WordPressa','Open WordPress editor'));
            link.href=c.editUrl;link.target='_blank';link.rel='noopener noreferrer';
            el('small',body,tr('Zapisz zmiany przed edycją w innej karcie.','Save your changes before editing in another tab.'));
        }
        title(tr('Publiczna strona','Public page'));
        el('p',body,tr('Sprawdzenie pobiera HTML bez logowania. Nie obejmuje niezapisanych zmian.','Checks the HTML without signing in. Excludes unsaved changes.'));
        const run=el('button',body,tr('Sprawdź opublikowaną wersję','Check published version'));
        const live=el('div',body);
        live.setAttribute('role','status');
        if(!c.publishedUrl){
            run.hidden=true;
            el('small',live,tr('Brak publicznego adresu do sprawdzenia.','No public URL available.'));
        }
        run.onclick=async()=>{
            live.replaceChildren();
            live.textContent=tr('Sprawdzam…','Checking…');
            run.disabled=true;
            const controller=new AbortController();
            const limit=setTimeout(()=>controller.abort(),12000);
            try {
                const url=new URL(c.publishedUrl,location.href);
                if(url.origin!==location.origin||url.searchParams.has('wwm_canvas'))throw Error();
                const response=await fetch(url,{credentials:'omit',mode:'same-origin',cache:'no-store',referrerPolicy:'no-referrer',signal:controller.signal});
                if(!response.ok||!response.headers.get('content-type')?.includes('text/html'))throw Error();
                const html=await response.text();
                if(html.length>6000000)throw Error();
                // Use an inert template. Never import fetched elements into the admin document.
                const template=document.createElement('template');
                template.innerHTML=html;
                const fragment=template.content;
                const values=(q,attr)=>Array.from(fragment.querySelectorAll(q))
                    .filter(n=>!n.closest('svg,math,noscript')).map(n=>(attr?n.getAttribute(attr):n.textContent)?.trim()||'');
                live.replaceChildren();
                const inspect=(name,arr)=>{
                    const count=arr.length;
                    const value=arr[0]||tr('Brak wartości','Missing value');
                    entry(live,name+' × '+count,count>1 ? arr.join(' · '):value,count!==1||!arr[0]);
                };
                inspect(tr('Tytuł','Title'),values('title'));
                inspect(tr('Opis meta','Meta description'),values('meta[name="description" i]','content'));
                const canonical=values('link[rel~="canonical" i]','href');
                inspect('Canonical',canonical);
                if(canonical.some(v=>v.includes('wwm_canvas')))entry(live,'Canonical',tr('Adres podglądu w metadanych','Preview URL in metadata'),true);
                const directives=[...values('meta[name="robots" i],meta[name="googlebot" i]','content'),response.headers.get('x-robots-tag')].filter(Boolean);
                entry(live,'Robots + X-Robots-Tag',directives.join(' · ')||tr('Brak jawnej dyrektywy','No explicit directive'),/\b(noindex|none)\b/i.test(directives.join(' ')));
                entry(live,'Open Graph · og:image',values('meta[property="og:image" i]','content').join(' · ')||tr('Brak','None'));
                const schema=values('script[type="application/ld+json" i]');
                const invalid=schema.filter(s=>{try{JSON.parse(s);return false;}catch(_){return true;}}).length;
                entry(live,'JSON-LD × '+schema.length,invalid?tr('Niepoprawny JSON: ','Invalid JSON: ')+invalid:tr('Kontrola składni, bez walidacji schematu.','Syntax check only. Schema not validated.'),!!invalid);
                entry(live,'H1 × '+values('h1').length,values('h1').join(' · ')||tr('Brak','None'),values('h1').length!==1);
            } catch(_){
                live.textContent=tr('Nie udało się odczytać publicznego HTML. Sprawdź dostępność strony, domenę i przekierowania.','Could not read public HTML. Check availability, origin and redirects.');
            } finally {clearTimeout(limit);run.disabled=false;}
        };
        title(tr('Treść w podglądzie','Preview content'));
        const doc=frame.contentDocument;
        if(doc?.body && ready){
            const headings=[...doc.querySelectorAll('h1,h2,h3,h4,h5,h6')];
            const h1=headings.filter(h=>h.tagName==='H1');
            entry(body,'H1 × '+h1.length,h1.map(n=>n.textContent.trim()).join(' · ')||tr('Sprawdź główny nagłówek strony.','Review the page heading.'),h1.length!==1);
            const skipped=headings.filter((n,i)=>i&&Number(n.tagName[1])>Number(headings[i-1].tagName[1])+1);
            const imgs=[...doc.images];
            const missing=imgs.filter(i=>!i.hasAttribute('alt'));
            const empty=imgs.filter(i=>i.hasAttribute('alt')&&!i.alt.trim());
            const links=[...doc.querySelectorAll('a[href]')].filter(a=>!a.textContent.trim()&&!a.getAttribute('aria-label')&&!a.getAttribute('aria-labelledby')&&!a.querySelector('img[alt]:not([alt=""])'));
            for(const [name,items] of [[tr('Pominięte poziomy nagłówków','Skipped heading levels'),skipped],[tr('Obrazy bez ALT','Images without alt'),missing],[tr('Pusty ALT, sprawdź czy obraz jest dekoracyjny','Empty alt, check if decorative'),empty],[tr('Linki bez widocznej etykiety','Links without an apparent label'),links]]){
                const line=el('section',body);
                el('b',line,name+' · '+items.length);
                if(items.length)line.className='attention';
                const ids=new Set(items.map(n=>n.closest('.wwm-edit')?.dataset.id).filter(id=>nodes.has(id)));
                for (const id of ids) {
                    const button=el('button',line,names[nodes.get(id).field.type]+' #'+id);
                    button.onclick=()=>{report.close();if(preview)togglePreview();setTab('content');$('#find').value='';select(id,true);};
                }
            }
        }
        el('p',body,tr('Są to wskazówki do sprawdzenia. Stan indeksowania znajdziesz w Google Search Console.','These are review prompts. Check index status in Google Search Console.'));
        if(Object.keys(state).length)entry(body,'WWM',tr('Podmiany WWM widać w HTML, lecz narzędzia czytające bazę WordPressa mogą widzieć oryginał.','WWM overrides affect HTML. Database readers may still see the original.'),true);
        report.showModal();
        body.scrollTop=0;
    };
    $('#seoCheck').onclick=openSEO;
    const dialog = el('dialog',root);
    dialog.setAttribute('aria-label',tr('Szybkie polecenia','Quick commands'));
    const query = el('input',dialog);
    query.type='search';
    query.placeholder=tr('Znajdź polecenie lub element…','Find a command or element…');
    query.setAttribute('aria-label',query.placeholder);
    const results=el('div',dialog);
    let active=0;
    function mark(){
        const buttons=results.querySelectorAll('button');
        buttons.forEach((b,i)=>b.classList.toggle('on',i===active));
        buttons[active]?.scrollIntoView({block:'nearest'});
    }
    function commands(){
        const rows=[
            ['seoCheck',''],['preview', 'P'],['tree','Ctrl F'],['inspector',''],['desktop',''],['tablet',''],['phone',''],['fit',''],['open',''],
            ['versions',''],['undo','Ctrl Z'],['redo','Ctrl ⇧ Z'],['save','Ctrl S'],['native','']
        ];
        results.replaceChildren();
        const needle=query.value.trim().toLowerCase();
        const add=(label,hint,fn)=>{
            if(!label.toLowerCase().includes(needle))return;
            const button=el('button',results);
            el('span',button,label);
            if(hint)el('kbd',button,hint);
            button.onclick=()=>{dialog.close();fn();};
        };
        rows.forEach(([id,key])=>{
            const btn=$('#'+id);
            if(!btn.hidden && !btn.disabled)add((btn.getAttribute('aria-label') || btn.textContent).split(' · ')[0],key,()=>btn.click());
        });
        nodes.forEach((n,id)=>{
            const text=(state[id]?.after||n.field.texts).join(' ')||state[id]?.alt||n.alt||'#'+id;
            add(names[n.field.type]+' · '+text,'',()=>{
                if(preview)togglePreview();
                $('#find').value='';
                select(id,true);
            });
        });
        if(!results.childElementCount)el('small',results,tr('Brak wyników','No results'));
        active=0;
        mark();
    }
    function palette(){
        if(dialog.open){dialog.close();return;}
        query.value='';
        dialog.showModal();
        commands();
        query.focus();
    }
    $('#commands').onclick=palette;
    query.oninput=commands;
    dialog.addEventListener('click',e=>{if(e.target===dialog)dialog.close();});
    query.onkeydown=e=>{
        const count=results.children.length;
        if(e.key==='Enter'){e.preventDefault();results.children[active]?.click();}
        if(e.key==='ArrowDown'||e.key==='ArrowUp'){
            e.preventDefault();
            active=(active+(e.key==='ArrowDown'?1:-1)+count)%count;
            mark();
        }
    };
    const floating = matchMedia('(max-width:1050px)');
    floating.addEventListener('change',()=>{
        root.classList.remove('drawer','no-right');
        $('#tree').setAttribute('aria-pressed',String(!floating.matches));
    });
    $('#tree').setAttribute('aria-pressed',String(!floating.matches));
    $('#inspector').setAttribute('aria-pressed','true');
    $('#find').addEventListener('keydown',event=>{
        if(event.key==='Enter') $('.items .leaf')?.click();
    });
    function shortcuts(event){
        if(isOpen() && !dialog.open)return;
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase()==='k') { event.preventDefault();palette();return; }
        if (dialog.open) return;
        if(event.defaultPrevented || event.target.closest?.('input,textarea,select,[contenteditable=true]') && event.key!=='Escape') return;
        const k=event.key.toLowerCase();
        if(k==='escape'){
            if(preview) togglePreview();
            else if($('#find').value){$('#find').value='';list();}
            else if($('#log').open) $('#log').open=false;
            else if(root.classList.contains('drawer')) panel('right',false);
            event.target.blur?.();
        }
        if((event.ctrlKey||event.metaKey) && k==='f'){event.preventDefault();showTree(true);}
        if(k==='p' && !event.ctrlKey && !event.metaKey && !event.altKey){event.preventDefault();togglePreview();}
    }
    window.addEventListener('keydown',shortcuts);
    function change(fn, control) {
        if (saving) return;
        checkpoint(control);
        const field = nodes.get(selected).field;
        const row = state[selected] ||= {type:field.type, before:[...field.texts], after:[...field.texts]};
        fn(row);
        if (serial(row.after) === serial(field.texts) && Object.keys(row).length === 3) delete state[selected];
        paint(selected);
        sync();
        list();
        invalidate();
    }
    // Refresh the parts of the panel that depend on whether the element was edited.
    function sync() {
        const row = state[selected];
        $('.identifier').classList.toggle('changed',!!row);
        root.querySelectorAll('#props [data-when]').forEach(node => {
            const key = node.dataset.when;
            node.hidden = key === 'row' ? !row : key === 'text' ? !row || serial(row.after) === serial(row.before) : !row?.[key];
        });
    }
    let fieldId = 0;
    function input(parent, name, value, callback, kind='text', check) {
        const label = el('label', parent, name);
        const field = el(kind === 'textarea' ? 'textarea' : 'input', label);
        if (kind !== 'textarea') field.type = kind;
        if (kind === 'checkbox') field.checked = value;
        else field.value = value;
        const note = el('small', parent);
        note.className = 'error';
        note.id = 'wwm-error-' + (++fieldId);
        note.hidden = true;
        const validate = () => {
            const message = field.validity.badInput ? tr('Wpisz liczbę.','Enter a number.') : check?.(field.value) || '';
            note.textContent = message;
            note.hidden = !message;
            field.setAttribute('aria-invalid', String(!!message));
            if (message) field.setAttribute('aria-describedby', note.id); else field.removeAttribute('aria-describedby');
        };
        field.oninput = () => { change(row => callback(row, kind === 'checkbox' ? field.checked : field.value), field); validate(); };
        if (kind==='number') {
            label.className='numeric';
            const unit = el('span',label);
            unit.className='unit';
            unit.append(field,'px');
        }
        if (kind==='checkbox') label.className='check';
        field.onblur = () => editing = null;
        if (check) validate();
        return field;
    }
    // An unset colour stays visibly unset instead of showing a value the page does not use.
    function colour(parent, name, value, fallback, callback) {
        const line = el('div', parent);
        line.className = 'colour';
        el('span', line, name);
        const clear = el('button', line);
        clear.innerHTML = icon('close');
        clear.title = tr('Usuń kolor','Clear colour');
        clear.setAttribute('aria-label', clear.title + ': ' + name);
        const picker = el('input', line);
        picker.type = 'color';
        picker.setAttribute('aria-label', name);
        const hex = el('input', line);
        hex.type = 'text'; hex.maxLength = 7; hex.placeholder = fallback || tr('Brak','None');
        hex.setAttribute('aria-label', name + ' HEX');
        const show = v => {
            value = v || '';
            picker.value = value || fallback || '#ffffff';
            picker.classList.toggle('unset', !value && !fallback);
            hex.value = value;
            clear.hidden = !value;
        };
        const apply = (v,control) => { change(row => callback(row,v),control); };
        picker.oninput = () => { apply(picker.value,picker); show(picker.value); };
        hex.oninput = () => {
            const v = hex.value.startsWith('#') ? hex.value : '#' + hex.value;
            if (/^#[0-9a-f]{6}$/i.test(v)) { apply(v,hex); value = v; picker.value = v; picker.classList.remove('unset'); clear.hidden = false; }
        };
        hex.onblur = () => {
            if (!hex.value.trim() && value) { apply('',hex); value = ''; }
            show(value);
            editing = null;
        };
        picker.onblur = () => editing = null;
        clear.onclick = () => { editing = null; apply(''); show(''); picker.focus(); };
        show(value);
        return show;
    }
    function props() {
        const panel = $('#props');
        panel.replaceChildren();
        const n = nodes.get(selected);
        if (!n) {
            $('#kind').textContent = tr('Brak elementu','No element');
            el('p', panel, tr('WWM nie rozpoznał tu treści do edycji. Obsługuje statyczne nagłówki, teksty, przyciski i zdjęcia z Elementora.','WWM found nothing to edit here. It supports static Elementor headings, text, buttons and images.'));
            return;
        }
        const row = state[selected] || {};
        $('#kind').textContent=names[n.field.type];
        $('#typeIcon').innerHTML=icon(n.field.type);
        $('.identifier').textContent='#'+selected;
        $('.identifier').title=tr('Identyfikator elementu w Elementorze','Elementor element ID');
        $('.page-title').textContent=c.title+'  /  '+names[n.field.type];
        setTab(tab);
        const content=el('div',panel);
        content.className='fields';
        n.field.texts.forEach((v,i) => {
            input(content, n.texts.length > 1 ? tr('Fragment ', "Part ") + (i+1) : tr('Treść', "Content"), row.after?.[i] ?? v,
                (r,val) => r.after[i] = val, 'textarea', val => rules.text(val,v));
        });
        if (n.img) {
            const picture = el('img', content);
            picture.src = row.src || n.src;
            picture.alt = '';
            const btn = el('button', content, tr('Wybierz z biblioteki mediów', "Choose from media library"));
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
            input(content, tr('Tekst alternatywny', "Alternative text"), row.alt ?? n.alt, (r,v) => r.alt = v);
        }
        if (n.link && !c.client) {
            const url = input(content, tr('Adres linku', "Link URL"), row.href ?? n.href, (r,v) => {
                r.href = v;
                r.blank ??= n.blank;
                if (v === n.href && r.blank === n.blank) { delete r.href; delete r.blank; }
            }, 'text', v => v === n.href ? '' : rules.href(v));
            input(content, tr('Otwórz w nowej karcie', "Open in a new tab"), row.href === undefined ? n.blank : row.blank,
                (r,v) => { r.href = url.value; r.blank = v; }, 'checkbox');
        }
        if(n.field.texts.length) {
            const original=el('details',content);
            original.dataset.when='text';
            el('summary',original,tr('Oryginalna treść','Original text'));
            el('p',original,n.field.texts.join(' '));
        }
        const styles=el('div',panel);
        styles.className='styles';
        if (!c.client && ['heading','text-editor','button'].includes(n.field.type)) {
            const options = el('details',styles); options.open=true;
            el('summary', options, tr('Wygląd tekstu', "Typography"));
            el('small', options, tr('Puste pola zachowują rozmiar z Elementora.', "Leave fields blank to retain Elementor sizes."));
            const update = (r,prop,v) => {
                r.style ||= {};
                if (v) r.style[prop] = v;
                else delete r.style[prop];
                if (!Object.keys(r.style).length) delete r.style;
            };
            colour(options, tr('Kolor tekstu', "Text colour"), row.style?.color, n.colour, (r,v) => update(r,'color',v));
            for (const [prop,label] of [['size',tr('Rozmiar', "Size")],['mobile',tr('Rozmiar na telefonie', "Size on mobile")]]) {
                const f = input(options,label,row.style?.[prop] ?? '', (r,v) => update(r,prop,v), 'number', v => rules.range(v,8,160));
                f.min = 8; f.max = 160; f.placeholder = tr('Domyślny', "Default");
            }
            const reset = el('button',options,tr('Przywróć wygląd', "Reset typography"));
            reset.dataset.when = 'style';
            reset.onclick = () => { change(r => { delete r.style; }); props(); };
        }
        if (c.client) { sync(); return; }
        const layout = el('details',styles); layout.open=!styles.querySelector('details:not(:last-child)');
        el('summary',layout,tr('Odstępy, tło i CSS', "Spacing, background and CSS"));
        el('small',layout,tr('Tylko zapis w WWM. Zostaw puste pola, aby zachować ustawienia motywu.', "Save in WWM only. Leave blank to retain theme settings."));
        const updateLayout = (r,prop,v) => {
            r.layout ||= {};
            if (v !== '') r.layout[prop] = v;
            else delete r.layout[prop];
            if (!Object.keys(r.layout).length) delete r.layout;
        };
        for (const [prop,name] of [['padding',tr('Odstęp wewnętrzny', "Padding")],['margin-top',tr('Margines górny', "Top margin")],['margin-bottom',tr('Margines dolny', "Bottom margin")],['border-radius',tr('Zaokrąglenie', "Corner radius")]]) {
            const f = input(layout,name,row.layout?.[prop] ?? '',(r,v)=>updateLayout(r,prop,v),'number', v => rules.range(v,0,300));
            f.min = 0; f.max = 300; f.placeholder = tr('Domyślny', "Default");
        }
        // A gradient needs both colours, so clearing the first also clears the second.
        const showBg = colour(layout,tr('Tło', "Background"),row.layout?.bg,'',(r,v)=>{
            updateLayout(r,'bg',v);
            if (!v && r.layout?.end) { updateLayout(r,'end',''); showEnd(''); }
        });
        const showEnd = colour(layout,tr('Koniec gradientu', "Gradient end"),row.layout?.end,'',(r,v)=>{
            updateLayout(r,'end',v);
            if (v && !r.layout.bg) { r.layout.bg = '#ffffff'; showBg('#ffffff'); }
        });
        const css = input(layout,'CSS',row.layout?.css || '',(r,v)=>updateLayout(r,'css',v),'textarea', rules.css);
        css.placeholder='text-align: center; border: 1px solid #CCC;';
        const resetLayout = el('button',layout,tr('Przywróć układ', "Reset layout"));
        resetLayout.dataset.when = 'layout';
        resetLayout.onclick=()=>{change(r=>{delete r.layout;});props();};
        const resetAll = el('button', panel, tr('Przywróć oryginał tego elementu', "Restore this element's original"));
        resetAll.dataset.when = 'row';
        resetAll.onclick = () => {
            checkpoint();
            delete state[selected];
            refresh();
        };
        sync();
    }
    function select(id, scroll) {
        const previous = selected;
        if (!scroll) $('#find').value = '';
        selected = id;
        panel('left',true);
        collapsed.delete('page');
        nodes.get(id).parents.forEach(p=>collapsed.delete(p.key));
        nodes.forEach(n=>n.box.classList.remove('wwm-hover'));
        editing = null;
        paint(previous);
        paint(id);
        if (scroll) requestAnimationFrame(()=>nodes.get(id)?.box.scrollIntoView({block:'center',behavior:'smooth'}));
        list();
        props();
        if (!scroll) $('.leaf.on')?.scrollIntoView({block:'nearest'});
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
        const item = el('details',$('.info'));
        el('summary',item,provider);
        el('strong',item,fields.title || c.title);
        el('p',item,fields.description || tr('Brak zapisanego opisu.', "No saved description."));
    }
    c.history.forEach(version => {
        el('button', $('#history'), tr('Wczytaj stan sprzed ', "Load version before ") + version.time).onclick = () => restore(version.changes);
    });
    if (!c.history.length && !c.restore) el('small', $('#history'), tr('Brak wcześniejszych wersji.', "No previous versions."));
    frame.onload = () => {
        const doc = frame.contentDocument;
        if (!doc?.body) return fail(tr('Podgląd zablokowany. Sprawdź domenę i ustawienia osadzania strony.', "Preview blocked. Check the domain and embedding settings."));
        const style = el('style',doc.head);
        style.textContent = `
            html:not(.wwm-clean) .wwm-edit{cursor:pointer!important}
            html:not(.wwm-clean) .wwm-edit:hover,html:not(.wwm-clean) .wwm-hover{outline:2px dashed #3299ff!important}
            html:not(.wwm-clean) .wwm-focus{outline:2px solid #3299ff!important;outline-offset:3px}
            .elementor-invisible{visibility:visible!important}
        `;
        doc.documentElement.classList.toggle('wwm-clean',preview);
        doc.addEventListener('keydown',shortcuts);
        doc.addEventListener('keydown',edits);
        const wrappers = doc.querySelectorAll('[data-elementor-id="' + c.id + '"]');
        if (wrappers.length !== 1) return fail(tr('Nie znaleziono jednoznacznego dokumentu Elementora. Sprawdź podgląd i pamięć podręczną.', "Cannot identify the Elementor document. Check the preview and cache."));
        const page = wrappers[0];
        nodes.clear();
        const groups=new Map();
        const types={'section':tr('Sekcja','Section'),'container':tr('Kontener','Container'),'column':tr('Kolumna','Column')};
        page.querySelectorAll('[data-element_type]').forEach(box=>{
            const type=box.dataset.element_type;
            if(Object.hasOwn(types,type)) groups.set(box,{key:box,label:types[type]});
        });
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
            const parents=[];
            for(let parent=box.parentElement; parent && parent!==page; parent=parent.parentElement) {
                if(groups.has(parent)) parents.unshift(groups.get(parent));
            }
            const sample=box.querySelector('.elementor-heading-title,.elementor-button-text,p') || box;
            const rgb=doc.defaultView.getComputedStyle(sample).color.match(/^rgb\((\d+), (\d+), (\d+)\)$/);
            const colour=rgb? '#' + rgb.slice(1).map(v=>Number(v).toString(16).padStart(2,'0')).join('') : '';
            nodes.set(id, {colour,parents,box,field,texts,style:el("style",doc.head),link,href:link?.getAttribute('href'),blank:link?.target === '_blank',
                img,alt:img?.alt,src:img?.src,srcset:img?.getAttribute('srcset')});
            box.classList.add('wwm-edit');
        });
        doc.addEventListener('dblclick',event=>{
            if(preview || !event.target.closest('.wwm-edit'))return;
            setTab('content');
            const field=$('.fields textarea') || $('.fields input[type=text]');
            if(field){field.focus();field.select();}
        });
        doc.addEventListener('click', event => {
            event.preventDefault();
            if (preview) return;
            const box = event.target.closest('.wwm-edit');
            if (box && nodes.has(box.dataset.id)) select(box.dataset.id,false);
            else say(tr('Tego fragmentu nie można edytować w WWM. Elementy do edycji podświetlają się po najechaniu.','WWM cannot edit this part. Editable elements are highlighted on hover.'));
        },true);
        const ordered=[...nodes].sort((a,b)=>a[1].box.compareDocumentPosition(b[1].box)&4?-1:1);
        nodes.clear();
        ordered.forEach(([id,n])=>nodes.set(id,n));
        // Skip wrappers that hold a single child. They add depth without helping navigation.
        const inside=new Map();
        nodes.forEach((n,id)=>n.parents.forEach((p,i)=>{
            if(!inside.has(p))inside.set(p,new Set());
            inside.get(p).add(n.parents[i+1] || id);
        }));
        nodes.forEach(n=>{
            n.parents=n.parents.filter(p=>inside.get(p).size>1);
            n.parents.forEach(p=>p.hint ||= n.field.texts[0]);
        });
        const viewKey='wwm.view.'+c.id;
        let view={};
        try { view=JSON.parse(sessionStorage.getItem(viewKey)) || {}; sessionStorage.removeItem(viewKey); } catch (_) {}
        selected = nodes.has(view.selected) ? view.selected : nodes.keys().next().value;
        if (view.tab) tab=view.tab;
        if (view.width !== undefined) viewport(view.width);
        // Unsaved work comes back on its own. Discarding it is one click and can be undone.
        let recovered = false;
        try {
            const cached = JSON.parse(sessionStorage.getItem(key)) || c.draft;
            if (cached && serial(cached) !== serial(c.live)) { undo.push(copy(state)); state = {...copy(cached)}; recovered = true; }
        } catch (_) {}
        ready = true;
        $('.cover').hidden = true;
        refresh();
        frame.contentWindow.addEventListener('scroll',place,{passive:true});
        new ResizeObserver(place).observe(doc.body);
        if (view.scroll) frame.contentWindow.scrollTo(0,view.scroll);
        $('.leaf.on')?.scrollIntoView({block:'nearest'});
        if (recovered) toast(tr('Przywrócono niezapisane zmiany z poprzedniej sesji.','Restored unsaved changes from your last session.'),'',
            {label:tr('Odrzuć zmiany','Discard changes'), run:() => restore(c.live)});
        if (Object.keys(c.fields).length > nodes.size) {
            const info = el('small', $('#history').parentElement.parentElement);
            info.textContent = tr('Pominięto elementy bez zgodnego podglądu: ', "Skipped elements that did not match the preview: ") + (Object.keys(c.fields).length - nodes.size);
        }
        try {
            const notice = sessionStorage.getItem('wwm.notice.' + c.id);
            sessionStorage.removeItem('wwm.notice.' + c.id);
            if (notice) toast(({preserved:tr('Zapis w Elementorze wykonany. Sprawdź odrębną treść WordPressa.','Saved to Elementor. Check separate WordPress content.'),wwm:tr('Zapisano w WWM.', "Saved in WWM."),elementor:tr('Zapisano w Elementorze. Kopię znajdziesz w historii.', "Saved in Elementor. See history for the backup."),restore:tr('Przywrócono dane Elementora.', "Elementor data restored.")})[notice], notice==='preserved' ? '' : 'good');
        } catch (_) {}
        if (!nodes.size) say(tr('Brak rozpoznanych widżetów. Sprawdź, czy strona używa treści statycznej.', "No recognised widgets. Check whether the content is static."));
    };
    setTimeout(() => {
        if (!ready && !$('.cover').classList.contains('failed')) $('.cover p').textContent = tr('To trwa dłużej niż zwykle. Sprawdź, czy strona otwiera się w osobnej karcie.','This is taking longer than usual. Check that the page opens in its own tab.');
    }, 12000);
    frame.src = c.preview;
    function edits(event) {
        if (isOpen() || !(event.ctrlKey || event.metaKey) || saving || !ready) return;
        const k = event.key.toLowerCase();
        if (k === 's') { event.preventDefault(); $('#save').click(); }
        if (k === 'z' && !event.target.matches('textarea,input')) {
            event.preventDefault();
            $(event.shiftKey ? '#redo' : '#undo').click();
        }
    }
    window.addEventListener('keydown',edits);
    window.addEventListener('beforeunload', event => {
        if (dirty()) { event.preventDefault(); event.returnValue = ''; }
    });
    $('#save').onclick = () => save('wwm');
    $('#native').onclick = () => save('elementor');
    async function save(mode) {
        if (saving || (!ready && mode !== 'restore') || isOpen()) return;
        const wrong = mode !== 'restore' && firstProblem();
        if (wrong && nodes.has(wrong.id)) {
            if (preview) togglePreview();
            tab = wrong.tab;
            select(wrong.id, true);
            const field = $('#props [aria-invalid=true]');
            if (field) { field.closest('details')?.setAttribute('open',''); field.focus(); }
            toast(tr('Nie zapisano. ','Not saved. ') + wrong.text, 'bad invalid');
            return;
        }
        const describe = ids => ids.map(id => {
            const n = nodes.get(id), row = state[id];
            return [n ? names[n.field.type] : '#' + id, row ? row.after.join(' ') || row.alt || '' : tr('powrót do oryginału','back to the original')];
        });
        const changed = [...new Set([...Object.keys(state), ...Object.keys(c.live)])].filter(id => serial(state[id]) !== serial(c.live[id]));
        const question = {
            wwm: {title:tr('Zapisać w WWM?','Save in WWM?'), ok:tr('Zapisz w WWM','Save in WWM'), items:describe(changed),
                text:tr('Na opublikowanej stronie zmiany będą widoczne od razu. Oryginał w Elementorze pozostanie bez zmian.','Published pages update immediately. The Elementor source stays unchanged.')},
            elementor: {title:tr('Zapisać na stałe w Elementorze?','Save permanently in Elementor?'), ok:tr('Zapisz w Elementorze','Save in Elementor'), tone:'native', items:describe(Object.keys(state)),
                text:tr('Do Elementora trafią wszystkie podmiany z podglądu, także zapisane wcześniej w WWM. Przed zapisem powstanie kopia, z której można wrócić.','Elementor receives every override in the preview, including earlier WWM saves. A backup is made first so you can go back.')},
            restore: {title:tr('Przywrócić dane Elementora?','Restore Elementor data?'), ok:tr('Przywróć','Restore'),
                text:tr('Wróci kopia z ','This brings back the backup from ') + c.restore + tr('. Niezapisane zmiany zostaną utracone. Mogą wrócić poprzednie podmiany WWM.','. Unsaved changes will be lost and earlier WWM overrides may return.')}
        };
        if (!await ask(question[mode])) return;
        saving = true;
        root.inert = true;
        say(tr('Sprawdzanie strony i zapis…', "Checking and saving\u2026"));
        try {
            await queued;
            const body = new URLSearchParams({action:'wwm_save',mode,source:c.id,nonce:c.nonce,revision:c.revision,changes:serial(state)});
            const response = await fetch(window.ajaxurl,{method:'POST',body});
            const result = await readReply(response);
            if (!result.success) throw new Error(result.data || tr('Odśwież sesję WordPressa.', "Refresh your WordPress session."));
            clearTimeout(timer);
            c.live = copy(state);
            try { sessionStorage.removeItem(key); } catch (_) {}
            try { sessionStorage.setItem('wwm.notice.' + c.id, mode==='elementor' && result.data?.synced===false ? 'preserved' : mode); } catch (_) {}
            try { sessionStorage.setItem('wwm.view.' + c.id, serial({selected,tab,width,scroll:frame.contentWindow?.scrollY || 0})); } catch (_) {}
            location.reload();
        } catch (error) {
            saving = false;
            root.inert = false;
            root.querySelectorAll('.toast.bad').forEach(node => node.remove());
            say(error.unclear ? tr('Nie wiadomo, czy zapis się udał.','It is unclear whether the save worked.') : tr('Nie zapisano. Zmiany są nadal w edytorze.', "Save failed. Your changes are still in the editor."), 'error');
            toast((error.unclear ? '' : tr('Nie zapisano. ', "Save failed. ")) + error.message, 'bad', {label:tr('Odśwież','Refresh'), run:() => location.reload()});
        }
    };
})();
