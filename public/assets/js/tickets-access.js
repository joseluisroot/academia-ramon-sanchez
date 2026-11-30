'use strict';
(()=>{
 const form=document.getElementById('ars-access');if(!form)return;
 const el=id=>document.getElementById(id),field=name=>form.elements.namedItem(name);
 const result=el('ars-result'),benefits=el('ars-benefits'),retry=el('ars-retry'),video=el('ars-video');
 let stream=null,loop=0,busy=false,pending=null,verified=null,cameraMode=false,paused=false,starting=false,lastCode='',removed=false,sessionCount=0,audio=null,sound=false;
 const counted=new Set(),network=el('ars-network');
 const connection=state=>{network.textContent=state;network.dataset.state=state==='Servidor conectado'?'ok':state==='Sin conexión'?'error':'neutral';};
 const play=ok=>{if(navigator.vibrate)navigator.vibrate(ok?70:[120,60,120]);if(!sound||!audio||audio.state!=='running')return;try{const osc=audio.createOscillator(),gain=audio.createGain();osc.frequency.value=ok?880:220;gain.gain.setValueAtTime(.08,audio.currentTime);gain.gain.exponentialRampToValueAtTime(.001,audio.currentTime+.18);osc.connect(gain);gain.connect(audio.destination);osc.start();osc.stop(audio.currentTime+.2);}catch(e){}};
 el('ars-sound').addEventListener('click',async()=>{try{if(!sound){const C=window.AudioContext||window.webkitAudioContext;if(!C)throw Error('Audio no disponible');audio=audio||new C();await audio.resume();sound=true;}else sound=false;el('ars-sound').setAttribute('aria-pressed',String(sound));el('ars-sound').setAttribute('aria-label',sound?'Silenciar':'Activar sonido');el('ars-sound').querySelector('i').className='fa-solid '+(sound?'fa-volume-high':'fa-volume-xmark');}catch(e){window.ARS?.notify?.warning('El sonido no está disponible.');}});
 window.addEventListener('offline',()=>{connection('Sin conexión');if(!busy&&!pending)window.ARS?.notify?.warning('Sin conexión. No autorices ingresos sin respuesta del servidor.');});
 window.addEventListener('online',()=>connection('Conexión por verificar'));
 if(!navigator.onLine)connection('Sin conexión');
 const exit=el('ars-exit');exit.addEventListener('click',async e=>{e.preventDefault();if(busy||pending){window.ARS?.notify?.warning('Resuelve la solicitud pendiente antes de salir.');return;}if(window.Swal&&window.ARS?.notify){paused=true;const yes=await ARS.notify.confirm('¿Deseas salir del lector?',{title:'Salir de ARS Access',confirmText:'Salir'});if(yes){stop();location.assign(exit.href);}else if(result.hidden)paused=false;}else {stop();location.assign(exit.href);}});
 
 const requestId=()=>Array.from(crypto.getRandomValues(new Uint8Array(16)),b=>b.toString(16).padStart(2,'0')).join('');
 const notify=(msg,ok)=>{delete result.dataset.state;result.hidden=false;result.className='tickets-feedback '+(ok?'is-success':'is-error');result.textContent=msg;};
 const stop=()=>{window.dispatchEvent(new CustomEvent('ars:camera',{detail:null}));loop++;if(stream)stream.getTracks().forEach(t=>t.stop());stream=null;video.srcObject=null;video.hidden=true;el('ars-camera-placeholder').hidden=false;el('ars-stop').hidden=true;el('ars-camera').hidden=false;starting=false;};
 const reset=()=>{verified=null;benefits.hidden=true;};
 const sync=()=>{const scanning=result.hidden;el('ars-scan-panel').hidden=!scanning;el('ars-reader-actions').hidden=scanning;el('ars-confirm').hidden=!verified||busy||!!pending;el('ars-next').hidden=scanning||busy||!!pending;el('ars-next').textContent=verified?'Cancelar verificación':'Siguiente tarjeta';field('point').disabled=!scanning||busy||!!pending||starting;};
 const lock=()=>{const locked=busy||!!pending||starting;['ars-verify','ars-confirm','ars-next','ars-camera'].forEach(id=>el(id).disabled=locked);['code','point','adults','students'].forEach(n=>field(n).disabled=locked);retry.disabled=busy;sync();};
 const renew=data=>{if(data.csrf)document.querySelectorAll('input[type="hidden"]').forEach(i=>{if(i.name===form.dataset.csrf)i.value=data.csrf;});};
 async function send(payload){
   if(busy)return;paused=true;busy=true;pending=payload;retry.hidden=true;lock();result.hidden=false;result.className='tickets-feedback';delete result.dataset.state;result.textContent='Consultando servidor…';result.dataset.state='WORKING';sync();
   try{
     const body=new FormData();Object.entries(payload).forEach(([k,v])=>body.append(k,v));body.append(form.dataset.csrf,field(form.dataset.csrf).value);
     if(!navigator.onLine)throw Error('Sin conexión');
     const response=await fetch(form.getAttribute('action'),{method:'POST',cache:'no-store',body,credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}});
     if(response.redirected||!(response.headers.get('content-type')||'').includes('application/json'))throw Error('Respuesta no confirmada.');
     const data=await response.json();renew(data);
     if(response.status>=500)throw Error(data.message||'Respuesta no confirmada.');
     connection('Servidor conectado');pending=null;reset();notify(data.message||'Operación rechazada.',['VALID','ADMITTED'].includes(data.result));
     result.dataset.state=data.result;
     const line=(text,cls)=>{const node=document.createElement('p');node.className=cls;node.textContent=text;result.append(node);};
     result.replaceChildren();
     line(data.result==='VALID'?'Tarjeta válida':data.result==='ADMITTED'?'Ingreso registrado':'Acceso rechazado','ars-result-title');
     if(data.result==='VALID')line('Pendiente de confirmar ingreso','ars-result-detail');
     else if(data.result!=='ADMITTED')line(data.message||'No se autorizó el ingreso.','ars-result-detail');
     if(data.replayed)line('Solicitud recuperada; no se duplicó.','ars-result-detail');
     if(data.ticket&&data.ticket.serial){
       const t=data.ticket;el('ars-ticket').textContent='N.º '+t.serial+' · '+t.type+' · disponibles: '+t.adults+' adulto(s), '+t.students+' alumno(s)';
       line('N.º '+t.serial+' · '+t.type,'ars-result-detail');
       if(data.result==='VALID'){
         verified={code:payload.code,point:payload.point};benefits.hidden=false;
         for(const [n,v] of [['adults',t.adults],['students',t.students]]){field(n).max=v;field(n).value=v;}
       }
     }
     if(data.result==='ADMITTED'){
       line('Adultos ingresados: '+data.admitted_adults+' · Alumnos ingresados: '+data.admitted_students,'ars-result-people');
       if(data.ticket)line('Disponibles: '+data.ticket.adults+' adulto(s) · '+data.ticket.students+' alumno(s)','ars-result-detail');
       if(!counted.has(payload.request_id)){counted.add(payload.request_id);sessionCount+=Number(data.admitted_adults)+Number(data.admitted_students);el('ars-session-count').textContent=sessionCount+' personas · sesión';}
       play(true);
     }else if(data.result!=='VALID')play(false);
   }catch(err){connection(navigator.onLine?'Conexión por verificar':'Sin conexión');notify('Respuesta no confirmada. No autorices ingreso adicional. Reintenta la misma solicitud; si la sesión expiró consulta al supervisor.',false);retry.hidden=false;}
   finally{busy=false;lock();result.focus({preventScroll:true});}
 }
 function verify(){if(busy||pending||starting)return;paused=true;reset();send({operation:'verify',code:field('code').value,point:field('point').value,adults:0,students:0,request_id:requestId()});}
 form.addEventListener('submit',e=>{e.preventDefault();verify();});
 const invalidate=()=>{reset();result.hidden=true;paused=form.querySelector('details').open;sync();};field('code').addEventListener('input',invalidate);field('point').addEventListener('change',invalidate);form.querySelector('details').addEventListener('toggle',()=>{if(result.hidden&&!busy&&!pending)paused=form.querySelector('details').open;});
 el('ars-confirm').addEventListener('click',()=>{if(!verified||busy||pending)return;const a=Number(field('adults').value),s=Number(field('students').value);if(!Number.isInteger(a)||!Number.isInteger(s)||a<0||s<0||a+s===0||a>Number(field('adults').max)||s>Number(field('students').max)){window.ARS?.notify?.warning('Selecciona cantidades válidas.');return;}if(form.dataset.quick==='true')send({operation:'confirm',code:verified.code,point:verified.point,adults:a,students:s,request_id:requestId()});});
 retry.addEventListener('click',()=>{if(pending)send(pending);});
 el('ars-next').addEventListener('click',()=>{if(busy||pending)return;reset();field('code').value='';result.hidden=true;paused=false;removed=false;form.querySelector('details').open=!stream&&!cameraMode;paused=form.querySelector('details').open;sync();if(cameraMode&&!stream)el('ars-camera').click();else if(!stream){form.querySelector('details').open=true;field('code').focus();}});
 el('ars-stop').addEventListener('click',()=>{cameraMode=false;stop();lock();});window.addEventListener('pagehide',stop);
 el('ars-camera').addEventListener('click',async()=>{
   if(busy||pending||starting)return;reset();result.hidden=true;stop();starting=true;form.querySelector('details').open=false;paused=false;lastCode='';lock();const marker=loop;const msg=el('ars-camera-message');
   try{
     if(!window.isSecureContext||!navigator.mediaDevices?.getUserMedia)throw Error('La cámara requiere HTTPS o localhost.');
     let detector=null;
     if(window.BarcodeDetector){try{const formats=await BarcodeDetector.getSupportedFormats();if(formats.includes('qr_code'))detector=new BarcodeDetector({formats:['qr_code']});}catch(e){}}
     const fallback=window.jsQR;
     if(!detector&&!fallback)throw Error('Este navegador no dispone de lector QR. Usa código manual o instala el lector local indicado en la documentación.');
     const camera=await navigator.mediaDevices.getUserMedia({video:{facingMode:{ideal:'environment'}},audio:false});
     if(marker!==loop){camera.getTracks().forEach(t=>t.stop());return;}
     stream=camera;cameraMode=true;video.srcObject=stream;video.hidden=false;el('ars-camera-placeholder').hidden=true;el('ars-camera').hidden=true;el('ars-stop').hidden=false;await video.play();window.dispatchEvent(new CustomEvent('ars:camera',{detail:stream.getVideoTracks()[0]}));starting=false;lock();msg.textContent='Enfoca el QR de la tarjeta.';
     const canvas=document.createElement('canvas'),ctx=canvas.getContext('2d',{willReadFrequently:true});
     const scan=async()=>{
       if(marker!==loop||!stream)return;
       if(paused||busy||pending){setTimeout(scan,200);return;}
       try{
         let code=null;
         if(detector){const codes=await detector.detect(video);code=codes[0]?.rawValue;}
         else if(video.videoWidth){canvas.width=Math.min(960,video.videoWidth);canvas.height=Math.round(video.videoHeight*canvas.width/video.videoWidth);ctx.drawImage(video,0,0,canvas.width,canvas.height);const im=ctx.getImageData(0,0,canvas.width,canvas.height);code=fallback(im.data,im.width,im.height)?.data;}
         if(marker!==loop||!stream)return;
         if(!paused&&!busy&&!pending){if(!code)removed=true;else if(code!==lastCode||removed){lastCode=code;removed=false;field('code').value=code.slice(0,200);verify();}}
       }catch(e){}
       setTimeout(scan,200);
     };scan();
   }catch(e){cameraMode=false;stop();msg.textContent=e.message||'No se pudo activar la cámara. Usa el código manual.';lock();}
 });
})();
