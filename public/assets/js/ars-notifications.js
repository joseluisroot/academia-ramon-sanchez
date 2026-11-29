'use strict';
(()=>{
 const container=()=>{let node=document.getElementById('ars-toast-region');if(!node){node=document.createElement('div');node.id='ars-toast-region';node.setAttribute('aria-live','polite');document.body.append(node);}return node;};
 const toast=(icon,message)=>{
   if(window.Swal)return Swal.fire({toast:true,position:'top-end',icon,titleText:String(message),showConfirmButton:false,showCloseButton:true,timer:icon==='error'?undefined:4500,timerProgressBar:icon!=='error',customClass:{popup:'ars-swal-toast'}});
   const item=document.createElement('div');item.className='ars-toast ars-toast-'+icon;item.setAttribute('role',icon==='error'?'alert':'status');const text=document.createElement('span');text.textContent=message;const close=document.createElement('button');close.type='button';close.textContent='×';close.setAttribute('aria-label','Cerrar notificación');close.onclick=()=>item.remove();item.append(text,close);container().append(item);if(icon!=='error')setTimeout(()=>item.remove(),4500);
 };
 const confirm=async(message)=>window.Swal?(await Swal.fire({icon:'warning',title:'Confirmar operación',text:String(message),showCancelButton:true,confirmButtonText:'Confirmar',cancelButtonText:'Cancelar',confirmButtonColor:'#071b49',focusCancel:true,reverseButtons:true})).isConfirmed:window.confirm(message);
 window.ARS=window.ARS||{};window.ARS.notify={success:m=>toast('success',m),error:m=>toast('error',m),warning:m=>toast('warning',m),info:m=>toast('info',m),confirm};
 document.querySelectorAll('[data-ars-flash]').forEach(el=>toast(el.dataset.arsFlash,el.textContent.trim()));
})();
