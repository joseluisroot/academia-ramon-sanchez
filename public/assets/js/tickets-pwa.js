'use strict';
(()=>{
 const main=document.querySelector('.ars-main'),el=id=>document.getElementById(id);
 if(!main)return;
 const install=el('ars-install'),wake=el('ars-wake'),torch=el('ars-torch'),status=el('ars-device-status');
 let prompt=null,track=null,lit=false,lock=null,wanted=false,requesting=false,torchBusy=false;
 const say=message=>{status.textContent=message;};
 const standalone=()=>matchMedia('(display-mode: standalone)').matches||navigator.standalone===true;
 const ios=/iPad|iPhone|iPod/.test(navigator.userAgent)||(navigator.platform==='MacIntel'&&navigator.maxTouchPoints>1);
 if(window.isSecureContext&&'serviceWorker' in navigator){
   navigator.serviceWorker.register(main.dataset.worker,{scope:main.dataset.workerScope||undefined}).catch(()=>say('Instalación no disponible. El lector sigue funcionando en el navegador.'));
 }else say('La instalación y la cámara requieren HTTPS o localhost.');
 window.addEventListener('beforeinstallprompt',e=>{e.preventDefault();prompt=e;if(!standalone())install.hidden=false;});
 window.addEventListener('appinstalled',()=>{prompt=null;install.hidden=true;say('ARS Access instalado.');});
 if(install)install.hidden=standalone();
 install?.addEventListener('click',async()=>{
   if(!prompt){say(ios?'En Safari, pulsa Compartir y Añadir a pantalla de inicio.':'En Chrome, abre el menú ⋮ y selecciona Instalar aplicación. Si no está disponible, verifica el navegador y la conexión.');return;}
   const p=prompt;prompt=null;install.hidden=true;
   try{await p.prompt();const choice=await p.userChoice;say(choice.outcome==='accepted'?'Instalación solicitada.':'Puedes continuar desde el navegador.');}catch(e){say('No se pudo abrir la instalación.');}
 });
 const paintWake=()=>{if(!wake)return;wake.setAttribute('aria-pressed',String(!!lock&&!lock.released));wake.textContent=lock&&!lock.released?'Pantalla activa':'Mantener pantalla activa';};
 async function acquire(){
   if(!wanted||requesting||document.visibilityState!=='visible'||lock)return;
   requesting=true;
   try{const next=await navigator.wakeLock.request('screen');if(!wanted||document.visibilityState!=='visible'){await next.release();return;}lock=next;next.addEventListener('release',()=>{if(lock===next)lock=null;paintWake();});}
   catch(e){say('No se pudo mantener la pantalla activa. Revisa el ahorro de batería.');}
   finally{requesting=false;paintWake();}
 }
 if(wake&&window.isSecureContext&&navigator.wakeLock){wake.hidden=false;wake.addEventListener('click',async()=>{wanted=!wanted;if(wanted)await acquire();else if(lock){await lock.release();lock=null;}paintWake();});}
 document.addEventListener('visibilitychange',()=>{if(document.visibilityState==='visible')acquire();});
 window.addEventListener('pagehide',()=>{wanted=false;if(lock)lock.release().catch(()=>{});});
 function paintTorch(){if(!torch)return;torch.hidden=!track;torch.disabled=torchBusy;torch.setAttribute('aria-pressed',String(lit));torch.textContent=lit?'Apagar linterna':'Encender linterna';}
 window.addEventListener('ars:camera',e=>{track=null;lit=false;try{if(e.detail?.getCapabilities()?.torch)track=e.detail;}catch(e){}paintTorch();});
 torch?.addEventListener('click',async()=>{if(!track||torchBusy)return;const t=track;torchBusy=true;paintTorch();try{await t.applyConstraints({advanced:[{torch:!lit}]});if(track===t)lit=!!t.getSettings().torch;}catch(e){say('La linterna no está disponible en esta cámara.');}finally{torchBusy=false;paintTorch();}});
})();
