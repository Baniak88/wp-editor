(() => {
    'use strict';
    const {createElement:h} = wp.element;
    const {PanelBody, Button, Notice} = wp.components;
    const Sidebar = wp.editor.PluginSidebar || wp.editPost?.PluginSidebar;
    if (!Sidebar) return;
    const cfg = window.wwmBlocks;
    const t = (pl,en) => cfg.en ? en : pl;
    const block = (name,attrs={},children=[]) => wp.blocks.createBlock('core/'+name,attrs,children);
    function section(type) {
        const h2 = content => block('heading',{content,level:2});
        const p = content => block('paragraph',{content});
        const cta = () => block('buttons',{},[block('button',{text:t('Skontaktuj się','Get in touch'),url:'#kontakt'})]);
        const padding = {top:'40px',right:'24px',bottom:'40px',left:'24px'};
        const group = (children,color,attrs={}) => block('group',{style:{spacing:{padding},color},layout:{type:'constrained'},...attrs},children);
        if (type==='intro') return group([h2(t('Jak możemy Ci pomóc?','How can we help?')),p(t('Opisz swoją ofertę w dwóch zdaniach.','Describe your services in two sentences.')),cta()],
            {gradient:'linear-gradient(120deg,#022f59 0%,#034a8b 100%)',text:'#ffffff'});
        if (type==='contact') return group([h2(t('Kontakt','Contact')),p(t('Dodaj adres e-mail i numer telefonu.','Add your email address and telephone number.'))],{background:'#f1f4fa'},{anchor:'kontakt'});
        if (type==='faq') return group([h2(t('Najczęstsze pytania','Frequently asked questions')),...[1,2,3].map(i=>block('details',{summary:t('Pytanie ','Question ')+i},[p(t('Wpisz odpowiedź.','Enter an answer.'))]))],{background:'#f7f7fa'});
        return group([h2(t('Usługi','Services')),block('columns',{},[1,2,3].map(i=>block('column',{},[
            block('heading',{level:3,content:t('Usługa ','Service ')+i}),p(t('Opis usługi.','Service description.'))
        ])))],{background:'#ffffff',text:'#102744'});
    }
    const store = 'core/block-editor';
    function Panel() {
        const blocks = wp.data.useSelect(select=>select(store).getBlocks(),[]);
        const dispatch = wp.data.dispatch(store);
        const view = wp.data.select(store);
        function move(from,to) {
            const source = blocks.find(b=>b.clientId===from);
            if (!source || source.clientId===blocks[to]?.clientId || !view.canMoveBlock(from)) return;
            dispatch.moveBlocksToPosition([from],'','',to);
        }
        return h(Sidebar,{name:'wwm-sections',title:cfg.brand,icon:'layout'},
            h(PanelBody,{title:t('Biblioteka sekcji','Section library')},
                h('p',null,t('Dodaj sekcję na końcu dokumentu. Styl zmienisz w ustawieniach bloku.','Append a section, then use block settings to adjust its style.')),
                ...[['intro',t('Baner','Banner')],['services',t('Usługi','Services')],['contact',t('Kontakt','Contact')],['faq','FAQ']].map(([type,name])=>
                    h(Button,{key:type,variant:'secondary',style:{margin:'3px'},disabled:!view.canInsertBlockType('core/group',''),
                        onClick:()=>dispatch.insertBlocks([section(type)],blocks.length,'')},'+ '+name))),
            h(PanelBody,{title:t('Kolejność bloków','Block order')},
                ...blocks.map(({clientId:id,name,attributes},i)=>{
                    const title=attributes.metadata?.name || wp.blocks.getBlockType(name)?.title || name;
                    const movable=view.canMoveBlock(id);
                    return h('div',{key:id,draggable:movable,style:{display:'flex',alignItems:'center',borderBottom:'1px solid #ddd',cursor:'grab'},
                        onDragStart:e=>e.dataTransfer.setData('application/wwm-id',id),
                        onDragOver:e=>e.preventDefault(),onDrop:e=>{e.preventDefault();move(e.dataTransfer.getData('application/wwm-id'),i);}},
                        h(Button,{style:{flex:1,overflow:'hidden'},onClick:()=>dispatch.selectBlock(id)},(i+1)+'. '+title),
                        h(Button,{icon:'arrow-up-alt2',label:t('Wyżej','Up'),disabled:!movable||!i,onClick:()=>move(id,i-1)}),
                        h(Button,{icon:'arrow-down-alt2',label:t('Niżej','Down'),disabled:!movable||i===blocks.length-1,onClick:()=>move(id,i+1)}),
                        h(Button,{icon:'admin-page',label:t('Duplikuj','Duplicate'),disabled:!view.canInsertBlockType(name,''),onClick:()=>dispatch.duplicateBlocks([id],true)}));
                })),
            ...Object.entries(cfg.seo).map(([name,v])=>h(PanelBody,{title:name,key:name,initialOpen:false},
                h('strong',null,v.title||t('Tytuł domyślny','Default title')),
                h('p',null,v.description||t('Opis domyślny','Default description')),
                h(Notice,{status:'info',isDismissible:false},t('Ostatni zapis. Zmień pola w panelu wtyczki SEO.','Last saved values. Edit using the SEO plugin panel.'))))
        );
    }
    wp.plugins.registerPlugin('wwm-sections',{render:Panel,icon:'layout'});
    if (typeof module!=='undefined') module.exports=section;
})();
