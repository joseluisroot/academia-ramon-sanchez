'use strict';
(()=>{
 if(!window.fetch||!window.FormData||!window.DOMParser||!window.ARS?.notify)return;
 let busy=false;
 const notify=ARS.notify;
 const localUrl=value=>{const u=new URL(value,location.href);if(u.origin!==location.origin||!/^\/tickets\/eventos(?:\/[1-9][0-9]*)?\/?$/.test(u.pathname))throw Error('Ruta no válida');return u;};
 const updateCsrf=value=>{if(!value)return;const name=document.getElementById('contenido')?.dataset.csrfName;document.querySelectorAll('input[type=hidden]').forEach(i=>{if(i.name===name)i.value=value;});};
 async function refresh(url){
   const res=await fetch(url,{credentials:'same-origin',cache:'no-store',headers:{Accept:'text/html'}});
   if(!res.ok||res.redirected)throw Error('Vista no disponible');
   const doc=new DOMParser().parseFromString(await res.text(),'text/html');
   const next=doc.querySelector('#contenido'),current=document.querySelector('#contenido');
   if(!next||!current||!doc.querySelector('.ars-admin'))throw Error('Vista inválida');
   // Only refresh the current events screen. Never inject arbitrary response scripts.
   next.querySelectorAll('script').forEach(s=>s.remove());
   current.replaceChildren(...Array.from(next.childNodes));
   current.dataset.csrfName=next.dataset.csrfName||current.dataset.csrfName;
   document.dispatchEvent(new CustomEvent('ars:content',{detail:{root:current}}));
 }
 document.addEventListener('submit',async e=>{
   const form=e.target;if(!(form instanceof HTMLFormElement)||form.dataset.arsAjax!=='event')return;
   e.preventDefault();if(busy||form.dataset.arsUncertain)return;busy=true;
   const button=e.submitter||form.querySelector('button[type=submit],button:not([type])');
   let attempted=false,confirmed=false;
   const status=document.createElement('p');status.className='ars-ajax-status';status.setAttribute('role','status');status.hidden=true;form.append(status);
   const message=(text,error=false)=>{status.hidden=false;status.textContent=text;status.classList.toggle('is-error',error);};
   try{
     if(form.dataset.confirm&&!(await notify.confirm(form.dataset.confirm)))return;
     const endpoint=localUrl(location.href); // current GET view
     const action=new URL(form.action,location.href);if(action.origin!==location.origin||!/^\/tickets\/eventos(?:\/|$)/.test(action.pathname))throw Error('Destino inválido');
     const body=new FormData(form);if(e.submitter?.name)body.append(e.submitter.name,e.submitter.value);
     if(button)button.disabled=true;form.setAttribute('aria-busy','true');message('Procesando solicitud…');attempted=true;
     const response=await fetch(action,{method:'POST',body,credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}});
     if(response.redirected||!(response.headers.get('content-type')||'').includes('application/json'))throw Error('Respuesta no confirmada');
     const data=await response.json();updateCsrf(data.csrf);
     if(response.status===422&&data.ok===false){message(data.message,true);notify.error(data.message);return;}
     if(!response.ok||data.ok!==true)throw Error('Respuesta no confirmada');
     confirmed=true;
     const target=localUrl(data.url);await refresh(endpoint);
     notify.success(data.message||'Cambios guardados.');
     if(target.pathname!==endpoint.pathname){
       const link=document.createElement('a');link.href=target.href;link.className='ars-text-action';link.textContent='Abrir evento creado';
       const notice=document.createElement('p');notice.className='tickets-feedback is-success';notice.textContent='Evento creado correctamente. ';notice.append(link);document.getElementById('contenido').prepend(notice);
     }
   }catch(err){
     const text=confirmed?'La operación se guardó, pero no se pudo actualizar la vista. Actualiza la página antes de continuar.':attempted?'No se pudo confirmar la operación. Consulta los registros antes de reintentar.':'No se pudo iniciar la operación.';
     message(text,true);notify.error(text);
     if(attempted){form.dataset.arsUncertain='true';const link=document.createElement('a');link.href=location.href;link.textContent=' Actualizar y consultar registros';status.append(link);}
   }finally{
     busy=false;form.removeAttribute('aria-busy');if(button&&!form.dataset.arsUncertain)button.disabled=false;if(status.hidden)status.remove();
   }
 },true);
 document.addEventListener('submit',e=>{if(e.target.dataset?.arsUncertain){e.preventDefault();e.stopImmediatePropagation();}},true);
})();
