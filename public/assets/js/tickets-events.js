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
        form.addEventListener('input',render);render();
    }
    if(form.dataset.ticketPrint && window.fetch && window.URL && URL.createObjectURL){
        const feedback=form.querySelector('.tickets-feedback'), button=form.querySelector('button[type="submit"],button');
        const notify=(message,error=false)=>{feedback.hidden=false;feedback.textContent=message;feedback.className='tickets-feedback '+(error?'is-error':'is-success');feedback.setAttribute('role',error?'alert':'status');};
        form.addEventListener('submit',async e=>{
            e.preventDefault();
            if(button.disabled || !window.confirm(form.dataset.confirm))return;
            button.disabled=true;notify('Generando PDF oficial…');
            try{
                const response=await fetch(form.action,{method:'POST',body:new FormData(form),credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/pdf, application/json'}});
                const type=response.headers.get('content-type')||'';
                if(type.includes('application/json')){
                    const data=await response.json();
                    if(data.csrf)document.querySelectorAll('input[type="hidden"]').forEach(input=>{if(input.name===form.dataset.csrfName)input.value=data.csrf;});
                    notify(data.message||'Operación rechazada.',true);return;
                }
                if(!response.ok || !type.includes('application/pdf')){notify('No se recibió un PDF. Recarga la página para renovar la sesión y consulta el historial antes de reintentar.',true);return;}
                const blob=await response.blob(), url=URL.createObjectURL(blob), link=document.createElement('a');
                const match=(response.headers.get('content-disposition')||'').match(/filename="([^"]+)"/);
                link.href=url;link.download=match?match[1]:'ARS-oficial.pdf';document.body.appendChild(link);link.click();link.remove();setTimeout(()=>URL.revokeObjectURL(url),60000);
                window.location.reload();
            }catch(err){notify('No se pudo confirmar la respuesta. Recarga y consulta el historial antes de reintentar.',true);}
            finally{button.disabled=false;}
        });
    }else if(form.dataset.confirm && !form.dataset.arsAjax)form.addEventListener('submit',e=>{if(!window.confirm(form.dataset.confirm))e.preventDefault();});
});
}
initTicketForms();
document.addEventListener('ars:content',e=>initTicketForms(e.detail.root));
