'use strict';
(()=>{
 if(!window.fetch||!window.FormData||!window.DOMParser||!window.ARS?.notify)return;
 const notify=ARS.notify;let busy=false,uncertain=false;
 const safe=(value,pattern)=>{const u=new URL(value,location.href);if(u.origin!==location.origin||!pattern.test(u.pathname))throw Error('Ruta inválida');return u;};
 const viewPattern=/\/tickets\/eventos(?:\/[1-9][0-9]*(?:\/(?:emision|ventas|supervision|acceso))?)?\/?$/;
 const actionPattern=/\/tickets\/eventos(?:\/[1-9][0-9]*(?:\/(?:tipos(?:\/[1-9][0-9]*(?:\/eliminar)?)?|estado|emision(?:\/preview|\/lotes\/[1-9][0-9]*\/imprimir)?|ventas|supervision|acceso\/configurar))?)?\/?$/;
 const formEndpoint=form=>{const raw=form.getAttribute('action');if(!raw)throw Error('Formulario sin destino configurado');return new URL(raw,location.href);};
 const csrf=value=>{if(value){const name=document.getElementById('contenido')?.dataset.csrfName;document.querySelectorAll('input[type=hidden]').forEach(i=>{if(i.name===name)i.value=value;});}};
 async function refresh(url){
   const res=await fetch(url,{credentials:'same-origin',cache:'no-store',headers:{Accept:'text/html'}});
   if(!res.ok||res.redirected)throw Error('Vista no disponible');
   const doc=new DOMParser().parseFromString(await res.text(),'text/html'),next=doc.querySelector('#contenido'),current=document.querySelector('#contenido');
   if(!next||!current||!doc.querySelector('.ars-admin'))throw Error('Vista inválida');
   next.querySelectorAll('script').forEach(s=>s.remove());
   current.replaceChildren(...next.childNodes);current.dataset.csrfName=next.dataset.csrfName;
   document.dispatchEvent(new CustomEvent('ars:content',{detail:{root:current}}));
 }
 function download(blob,response,fallback){
   const match=(response.headers.get('content-disposition')||'').match(/filename="([^"]+)"/);
   const url=URL.createObjectURL(blob),a=document.createElement('a');a.href=url;a.download=match?match[1]:fallback;document.body.append(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(url),60000);
 }
 function context(form){
   const action=form.elements.namedItem('action')?.value, kind=form.dataset.downloadKind, path=formEndpoint(form).pathname;
   const titles={assign:'Distribuyendo tarjetas',close:'Cerrando evento',sale:'Registrando ventas',courtesy:'Registrando cortesías',return:'Devolviendo tarjetas'};
   const bulk=Number(form.elements.namedItem('last')?.value)-Number(form.elements.namedItem('first')?.value)+1>1;
   if(kind)return [kind==='preview'?'Preparando muestra':'Preparando tus tarjetas',true];
   if(path.endsWith('/emision'))return ['Emitiendo tarjetas',true];
   if(path.endsWith('/estado'))return ['Actualizando estado del evento',true];
   if(action==='assign'||action==='close'||(['sale','courtesy','return'].includes(action)&&bulk))return [titles[action],true];
   return [titles[action]||'Guardando cambios',false];
 }
 function lock(button,form,title){
   const original=button?Array.from(button.childNodes):[];if(button){button.disabled=true;const spin=document.createElement('span');spin.className='ars-button-spinner';spin.setAttribute('aria-hidden','true');button.replaceChildren(spin,document.createTextNode(' '+title+'…'));}
   form?.setAttribute('aria-busy','true');return ()=>{form?.removeAttribute('aria-busy');if(button){button.replaceChildren(...original);button.disabled=false;}};
 }
 function persistent(form,message){
   const root=form||document.getElementById('contenido');root.querySelectorAll(':scope > [data-ars-operation-error]').forEach(el=>el.remove());
   const node=document.createElement('p');node.dataset.arsOperationError='true';node.className='tickets-feedback is-error'+(uncertain?' ars-operation-pending':'');node.setAttribute('role','alert');node.textContent=message;
   if(uncertain){const a=document.createElement('a');a.href=location.href;a.textContent='Actualizar y consultar registros';a.className='ars-operation-recovery';node.append(document.createElement('br'),a);}
   root.prepend(node);
 }
 document.addEventListener('submit',async e=>{
   const form=e.target;if(!(form instanceof HTMLFormElement)||!form.dataset.arsAjax)return;
   e.preventDefault();if(busy)return;if(uncertain){notify.warning('Hay una operación pendiente de verificación. Actualiza y consulta los registros antes de continuar.');return;}busy=true;
   form.querySelectorAll(':scope > [data-ars-operation-error]').forEach(el=>el.remove());
   let unlock=()=>{},close=()=>{},timer,attempted=false,committed=false;
   const kind=form.dataset.downloadKind,button=e.submitter||form.querySelector('button[type=submit],button:not([type])');
   try{
     const endpoint=safe(location.href,viewPattern),action=safe(formEndpoint(form),actionPattern);
     const op=form.elements.namedItem('action')?.value;
     const danger=['cancel','close','revoke','disable_point'].includes(op)||action.pathname.endsWith('/eliminar')||(action.pathname.endsWith('/estado')&&form.elements.namedItem('status')?.value==='CANCELLED');
     const extra={revoke:'¿Revocar la autorización de este operador?',disable_point:'¿Deshabilitar este puesto de acceso?'};
     const question=form.dataset.confirm||extra[op];
     if(question&&!(await notify.confirm(question,{title:form.dataset.confirmTitle||(kind==='official'?'Confirmar impresión oficial':undefined),confirmText:form.dataset.confirmText||(kind==='official'?'Generar PDF':undefined),danger})))return;
     if(!form.reportValidity())return;
     if(navigator.onLine===false){const msg='Sin conexión. No se envió la operación. Verifica tu conexión e inténtalo nuevamente.';persistent(form,msg);notify.warning(msg);return;}
     const body=new FormData(form);if(e.submitter?.name)body.append(e.submitter.name,e.submitter.value);
     const [title,overlay]=context(form);unlock=lock(button,form,title);
     if(overlay){if(!window.Swal){notify.error('SweetAlert2 no disponible. Actualiza la página.');return;}timer=setTimeout(()=>{close=notify.loading(title,'Estamos procesando tu solicitud. No cierres esta ventana.');},300);}
     attempted=true;
     const res=await fetch(action,{method:'POST',body,credentials:'same-origin',cache:'no-store',headers:{Accept:kind?'application/pdf, application/json':'application/json','X-Requested-With':'XMLHttpRequest'}});
     csrf(res.headers.get('X-ARS-CSRF'));
     const type=res.headers.get('content-type')||'';
     if(res.redirected)throw Error('Respuesta redirigida');
     if(kind&&res.ok&&type.includes('application/pdf')){
       const blob=await res.blob();committed=kind==='official';download(blob,res,'ARS-tarjetas.pdf');
       if(committed)await refresh(endpoint);
       clearTimeout(timer);close();const design=res.headers.get('X-ARS-Template');notify.success(kind==='official'?'PDF oficial generado. Descarga iniciada.':design==='gala-premios-2026-v1'?'PDF de muestra generado: Gala de Premios 2026 — V1.':design==='standard'?'PDF de muestra generado: diseño institucional automático.':'PDF generado. Descarga iniciada.');return;
     }
     if(kind==='preview'&&!res.ok){clearTimeout(timer);close();const msg=[422,503].includes(res.status)&&type.includes('text/plain')?(await res.text()).slice(0,1200):'No se pudo generar la muestra (HTTP '+res.status+').';persistent(form,msg);notify.error(msg);return;}
     if(res.status===403||res.status===404||res.status===401){clearTimeout(timer);close();const msg=res.status===404?'La operación no está disponible. Verifica el evento y la ruta.':'La sesión o los permisos no permiten esta operación. Actualiza la página e inicia sesión si corresponde.';persistent(form,msg);notify.error(msg);return;}
     if(!type.includes('application/json'))throw Error('El servidor no devolvió una respuesta JSON válida (HTTP '+res.status+').');
     const data=await res.json();csrf(data.csrf);
     if(res.status===422){clearTimeout(timer);close();persistent(form,data.message||'Verifica los datos.');notify.error(data.message||'Verifica los datos.');return;}
     if(!res.ok||data.ok!==true){clearTimeout(timer);close();uncertain=kind!=='preview';const msg=typeof data.message==='string'?data.message:'El servidor no pudo confirmar la operación (HTTP '+res.status+').';persistent(form,msg);notify.error(msg);return;}
     committed=true;const target=safe(data.url,viewPattern);await refresh(endpoint);
     clearTimeout(timer);close();notify.success(data.message||'Cambios guardados.');
     if(target.pathname!==endpoint.pathname){const a=document.createElement('a');a.href=target.href;a.textContent='Abrir evento creado';const notice=document.createElement('p');notice.className='tickets-feedback is-success';notice.append('Evento creado correctamente. ',a);document.getElementById('contenido').prepend(notice);}
   }catch(err){
     clearTimeout(timer);close();uncertain=attempted&&kind!=='preview';
     const msg=committed?'La operación fue registrada, pero no se pudo actualizar la vista. Consulta el historial.':attempted?'No se pudo confirmar la respuesta. Consulta los registros antes de reintentar.':'No se pudo iniciar la operación. Verifica que la pantalla esté actualizada y vuelve a intentarlo.';
     console.error('[ARS AJAX] '+(attempted?'Respuesta o actualización':'Preparación de solicitud'),err instanceof Error?err.message:'Error inesperado');
     persistent(form.isConnected?form:null,msg);notify.error(msg);
   }finally{clearTimeout(timer);close();unlock();busy=false;}
 },true);

 let liveEnabled=true,liveBusy=false;
 function paintLive(message,error=false){
   const toggle=document.getElementById('ars-live-toggle'),state=document.getElementById('ars-live-state');
   if(toggle){toggle.setAttribute('aria-pressed',String(liveEnabled));toggle.textContent=liveEnabled?'Pausar actualización automática':'Reanudar actualización automática';}
   if(state){state.textContent=message||(liveEnabled?'Actualización cada 10 segundos':'Actualización automática pausada');state.dataset.stale=String(error);}
 }
 async function attendanceRefresh(manual=false){
   const attendance=document.querySelector('[data-ars-attendance-refresh]'),panel=document.getElementById('ars-attendance');
   if(!attendance||!panel||busy||liveBusy||(!manual&&(!liveEnabled||document.hidden)))return;
   if(!navigator.onLine){paintLive('Sin conexión · datos anteriores',true);return;}
   liveBusy=true;
   const controller=new AbortController(),timeout=setTimeout(()=>controller.abort(),8000);
   const original=Array.from(attendance.childNodes);
   attendance.setAttribute('aria-disabled','true');panel.setAttribute('aria-busy','true');
   if(manual){const spin=document.createElement('span');spin.className='ars-button-spinner';attendance.replaceChildren(spin,document.createTextNode(' Actualizando…'));}
     try{
       const url=safe(attendance.href,/\/tickets\/eventos\/[1-9][0-9]*\/acceso\/?$/);url.searchParams.set('partial','attendance');
       const res=await fetch(url,{signal:controller.signal,credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}});
       if(!res.ok||res.redirected||!(res.headers.get('content-type')||'').includes('application/json'))throw Error('Consulta no disponible');
       const data=await res.json();
       const replacements=[['ars-attendance',data.metrics],['ars-attendance-history',data.history]].map(([id,html])=>{
         if(typeof html!=='string')throw Error('Respuesta incompleta');
         const next=new DOMParser().parseFromString(html,'text/html').getElementById(id),current=document.getElementById(id);
         if(!next||!current)throw Error('Sección no disponible');next.querySelectorAll('script').forEach(el=>el.remove());return [current,next];
       });
       if(!panel?.isConnected||controller.signal.aborted||(!manual&&!liveEnabled)||busy)return;
       replacements.forEach(([current,next])=>current.replaceWith(next));
       document.dispatchEvent(new CustomEvent('ars:content',{detail:{root:document.getElementById('ars-attendance-history')}}));
       paintLive('Actualizado correctamente');
       if(manual){document.querySelector('[data-ars-attendance-refresh]')?.focus({preventScroll:true});notify.success('Asistencia actualizada.');}
     }catch(err){if(panel?.isConnected){paintLive('Datos sin actualizar · verifica conexión o sesión',true);if(manual)notify.error('No se pudo actualizar la asistencia. Se conservan los últimos datos disponibles.');}}
     finally{attendance.replaceChildren(...original);attendance.removeAttribute('aria-disabled');panel?.removeAttribute('aria-busy');clearTimeout(timeout);liveBusy=false;}

 }
 document.addEventListener('ars:content',()=>paintLive());
 window.addEventListener('offline',()=>paintLive('Sin conexión · datos anteriores',true));
 window.addEventListener('online',()=>attendanceRefresh());
 document.addEventListener('visibilitychange',()=>{if(!document.hidden)attendanceRefresh();});
 setInterval(()=>attendanceRefresh(),10000);
 document.addEventListener('click',async e=>{
   const toggle=e.target.closest('#ars-live-toggle');if(toggle){liveEnabled=!liveEnabled;paintLive();if(liveEnabled)attendanceRefresh();return;}
   const attendance=e.target.closest('[data-ars-attendance-refresh]');if(attendance){if(e.ctrlKey||e.metaKey||e.shiftKey||e.altKey)return;e.preventDefault();attendanceRefresh(true);return;}
   const print=e.target.closest('#ars-report-print');if(print){if(!busy)window.print();return;}
   const a=e.target.closest('[data-ars-export]');if(!a)return;e.preventDefault();if(busy)return;busy=true;
   let close=()=>{},timer;
   try{const url=safe(a.href,/\/tickets\/eventos\/[1-9][0-9]*\/supervision\/exportar$/);if(!window.Swal){notify.error('SweetAlert2 no disponible.');return;}timer=setTimeout(()=>{close=notify.loading('Generando reporte','Estamos consolidando los datos solicitados.');},300);
   const res=await fetch(url,{credentials:'same-origin',cache:'no-store'});if(!res.ok||res.redirected||!(res.headers.get('content-type')||'').includes('text/csv'))throw Error('Reporte inválido');download(await res.blob(),res,'ARS-reporte.csv');clearTimeout(timer);close();notify.success('Reporte generado. Descarga iniciada.');
   }catch(err){clearTimeout(timer);close();notify.error('No se pudo descargar el reporte.');}finally{clearTimeout(timer);close();busy=false;}
 });
})();
