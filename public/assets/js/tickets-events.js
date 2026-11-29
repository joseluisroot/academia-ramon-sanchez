'use strict';
function initTicketForms(root=document) {
root.querySelectorAll('form').forEach(form => {
    if(form.dataset.eventsBound)return;form.dataset.eventsBound='1';
    const field = name => form.elements.namedItem(name);
    const name = field('name'), slug = field('slug'), start = field('starts_at');
    if (name && slug) {
        let manual = !!slug.value;
        slug.addEventListener('input', () => { manual = !!slug.value; });
        name.addEventListener('input', () => {
            if (!manual) slug.value = name.value.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'').slice(0,100).replace(/-$/,'');
        });
    }
    if (start) {
        const from=field('access_from'), to=field('access_to');
        const manual=new Set([from,to].filter(el=>el.value));
        [from,to].forEach(el=>el.addEventListener('input',()=>{if(el.value)manual.add(el);else manual.delete(el);}));
        start.addEventListener('change',()=>{
            if (!start.value) return;
            const stamp=Date.parse(start.value+'Z');
            if (!Number.isFinite(stamp)) return;
            [[from,-30],[to,180]].forEach(([el,minutes])=>{
                if(!manual.has(el)) el.value=new Date(stamp+minutes*60000).toISOString().slice(0,16);
            });
        });
    }
    const output=form.querySelector('output');
    if(output && field('quota')){
        const render=()=>{
            const n=k=>Math.max(0,Number(field(k).value)||0);
            output.textContent='Personas: '+n('quota')*(n('adult_qty')+n('student_qty'))+' · Ingreso potencial: '+new Intl.NumberFormat('es-SV',{style:'currency',currency:'USD'}).format(n('quota')*n('price'));
        };
        const validate=()=>{
            render();
            if(!form.hasAttribute('data-type-capacity'))return;
            const quota=Number(field('quota').value), adults=Number(field('adult_qty').value), students=Number(field('student_qty').value);
            const required=quota*(adults+students), available=Number(form.dataset.typeCapacity);
            const errors=[];
            if(required>available)errors.push('Capacidad insuficiente: '+required+' requeridos, '+available+' disponibles.');
            if(adults+students<1)errors.push('Debe incluir al menos una persona.');
            const custom=field('graphic_template')?.value==='gala-premios-2026-v1';
            if(custom){
                errors.push(...JSON.parse(form.dataset.templateErrors||'[]'));
                if(Number(field('price').value)!==10)errors.push('Precio esperado: $10.00.');
                if(adults!==1)errors.push('Adultos esperados: 1.');
                if(students!==1)errors.push('Alumnos esperados: 1.');
            }
            const status=form.querySelector('[data-type-compatibility]');
            status.hidden=false;status.textContent=errors.length?errors.join(' | '):'Capacidad disponible: '+available+' personas. '+(custom?'Plantilla compatible.':'Diseño estándar.');
            status.className='tickets-feedback '+(errors.length?'is-error':'is-success');
            form.querySelector('button[type=submit]').disabled=errors.length>0;
            field('quota').setCustomValidity(required>available?errors[0]:'');
        };
        form.addEventListener('input',validate);form.addEventListener('change',validate);validate();
    }
});
}
initTicketForms();
document.addEventListener('ars:content',e=>initTicketForms(e.detail.root));

document.addEventListener('click',e=>{
    const opener=e.target.closest('[data-type-open]');
    if(opener){const dialog=document.getElementById(opener.dataset.typeOpen);if(dialog?.showModal)dialog.showModal();return;}
    const closer=e.target.closest('[data-type-close]');
    if(closer)closer.closest('dialog')?.close();
});
