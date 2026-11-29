'use strict';
(()=>{
 const container=()=>{let node=document.getElementById('ars-toast-region');if(!node){node=document.createElement('div');node.id='ars-toast-region';node.setAttribute('aria-live','polite');document.body.append(node);}return node;};
 const toast=(icon,message)=>{
   if(window.Swal)return Swal.fire({toast:true,position:'top-end',icon,titleText:String(message),showConfirmButton:false,showCloseButton:true,timer:icon==='error'?undefined:4500,timerProgressBar:icon!=='error',customClass:{popup:'ars-swal-toast'}});
   const item=document.createElement('div');item.className='ars-toast ars-toast-'+icon;item.setAttribute('role',icon==='error'?'alert':'status');const text=document.createElement('span');text.textContent=message;const close=document.createElement('button');close.type='button';close.textContent='×';close.setAttribute('aria-label','Cerrar notificación');close.onclick=()=>item.remove();item.append(text,close);container().append(item);if(icon!=='error')setTimeout(()=>item.remove(),4500);
 };
 const confirm=async(message,options={})=>{
   if(!window.Swal||typeof Swal.fire!=='function'){
     toast('error','No se pudo cargar SweetAlert2. Actualiza la página antes de continuar.');
     return false;
   }
   const result=await Swal.fire({icon:'warning',titleText:options.title||'Confirmar operación',text:String(message),showCancelButton:true,confirmButtonText:options.confirmText||'Confirmar',cancelButtonText:'Cancelar',confirmButtonColor:options.danger?'#b91c1c':'#071b49',cancelButtonColor:'#64748b',focusCancel:true,reverseButtons:true,allowOutsideClick:false,customClass:{popup:'ars-swal-dialog',title:'ars-swal-title',htmlContainer:'ars-swal-message',confirmButton:'ars-swal-button',cancelButton:'ars-swal-button'}});
   return result.isConfirmed===true;
 };
 window.ARS=window.ARS||{};window.ARS.notify={success:m=>toast('success',m),error:m=>toast('error',m),warning:m=>toast('warning',m),info:m=>toast('info',m),confirm};
 document.querySelectorAll('[data-ars-flash]').forEach(el=>toast(el.dataset.arsFlash,el.textContent.trim()));
})();
