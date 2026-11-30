'use strict';
(()=>{
 const container=()=>{let node=document.getElementById('ars-toast-region');if(!node){node=document.createElement('div');node.id='ars-toast-region';node.setAttribute('aria-label','Notificaciones');document.body.append(node);}return node;};
 const glyphs={success:['fa-circle-check','✓'],error:['fa-circle-xmark','×'],warning:['fa-triangle-exclamation','!'],info:['fa-circle-info','i']};
 const toastIcon=kind=>{
   const [name,symbol]=glyphs[kind]||glyphs.info;
   const wrap=document.createElement('span');wrap.className='ars-toast-icon ars-toast-icon-'+kind;wrap.setAttribute('aria-hidden','true');
   const glyph=document.createElement('i');glyph.className='fa-solid '+name;
   const fallback=document.createElement('span');fallback.className='ars-toast-symbol';fallback.textContent=symbol;
   wrap.append(glyph,fallback);
   if(document.fonts?.load)document.fonts.load('900 24px "Font Awesome 6 Free"').then(fonts=>{if(fonts.length)wrap.classList.add('has-font');}).catch(()=>{});
   return wrap;
 };
 const toast=(icon,message)=>{
   // Independent notification region: never replace an active confirmation or loading dialog.
   const item=document.createElement('div');item.className='ars-toast ars-toast-'+icon;item.setAttribute('role',icon==='error'?'alert':'status');const text=document.createElement('div');text.className='ars-toast-copy';const heading=document.createElement('strong');heading.textContent=({success:'Operación exitosa',error:'Error',warning:'Atención',info:'Información'})[icon]||'Información';const detail=document.createElement('p');detail.textContent=String(message);text.append(heading,detail);const close=document.createElement('button');close.type='button';close.textContent='×';close.setAttribute('aria-label','Cerrar notificación');close.onclick=()=>item.remove();item.append(toastIcon(icon),text,close);container().append(item);if(icon==='success'||icon==='info'){let timer;const pause=()=>clearTimeout(timer);const resume=()=>{pause();if(!item.matches(':hover,:focus-within'))timer=setTimeout(()=>item.remove(),6000);};item.addEventListener('mouseenter',pause);item.addEventListener('mouseleave',resume);item.addEventListener('focusin',pause);item.addEventListener('focusout',()=>queueMicrotask(resume));resume();}
 };
 const confirm=async(message,options={})=>{
   if(!window.Swal||typeof Swal.fire!=='function'){
     toast('error','No se pudo cargar SweetAlert2. Actualiza la página antes de continuar.');
     return false;
   }
   const result=await Swal.fire({icon:options.danger?'warning':'question',titleText:options.title||'Confirmar operación',text:String(message),showCancelButton:true,confirmButtonText:options.confirmText||'Confirmar',cancelButtonText:'Cancelar',confirmButtonColor:options.danger?'#b91c1c':'#071b49',cancelButtonColor:'#475569',focusCancel:true,reverseButtons:true,allowOutsideClick:false,returnFocus:true,customClass:{popup:'ars-swal-dialog',actions:'ars-swal-actions',title:'ars-swal-title',htmlContainer:'ars-swal-message',confirmButton:'ars-swal-button',cancelButton:'ars-swal-button'}});
   return result.isConfirmed===true;
 };
 const loading=(title='Procesando solicitud',message='Estamos trabajando. No cierres esta ventana.')=>{
   if(!window.Swal||typeof Swal.fire!=='function')throw new Error('SweetAlert2 no disponible');
   const content=document.createElement('div');content.className='ars-processing-content';
   const animation=document.createElement('div');animation.className='ars-processing-animation';animation.setAttribute('aria-hidden','true');
   animation.innerHTML='<svg class="ars-processing-ball" viewBox="0 0 80 80" width="66" height="66" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="40" cy="40" r="36" fill="#fff" stroke="#071b49" stroke-width="2"/><g fill="#071b49"><path d="M40 24 55 35 49 53 31 53 25 35Z"/><path d="M32 5 48 5 53 15 40 24 27 15Z M6 28 16 24 25 35 19 50 6 48Z M74 28 64 24 55 35 61 50 74 48Z M13 64 19 50 31 53 35 69 26 73Z M67 64 61 50 49 53 45 69 54 73Z"/></g><path d="m40 24 0-9 M25 35 16 24 M55 35 64 24 M31 53 26 73 M49 53 54 73 M35 69h10" stroke="#071b49" stroke-width="1.5"/></svg>';
   const brand=document.createElement('p');brand.className='ars-processing-brand';brand.textContent='ARS TICKETS';
   const detail=document.createElement('p');detail.className='ars-processing-message';detail.textContent=String(message);
   const track=document.createElement('div');track.className='ars-processing-track';track.setAttribute('aria-hidden','true');track.append(document.createElement('span'));
   const status=document.createElement('p');status.className='ars-processing-status';status.setAttribute('role','status');status.textContent='Procesando de forma segura…';
   content.append(animation,brand,detail,track,status);
   Swal.fire({titleText:String(title),html:content,showConfirmButton:false,showCancelButton:false,showCloseButton:false,allowOutsideClick:false,allowEscapeKey:false,returnFocus:true,backdrop:'rgba(7, 27, 49, .48)',customClass:{popup:'ars-swal-dialog ars-processing-dialog',title:'ars-swal-title'},didOpen:popup=>popup.setAttribute('aria-busy','true')});
   const ownPopup=Swal.getPopup();return ()=>{if(ownPopup&&Swal.getPopup()===ownPopup)Swal.close();};
 };
 window.ARS=window.ARS||{};window.ARS.notify={success:m=>toast('success',m),error:m=>toast('error',m),warning:m=>toast('warning',m),info:m=>toast('info',m),confirm,loading};
 document.querySelectorAll('[data-ars-flash]').forEach(el=>toast(el.dataset.arsFlash,el.textContent.trim()));
})();
