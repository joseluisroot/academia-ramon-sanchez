'use strict';
(()=>{
 const form=document.getElementById('ars-access');if(!form)return;
 const el=id=>document.getElementById(id),field=name=>form.elements.namedItem(name);
 const result=el('ars-result'),benefits=el('ars-benefits'),retry=el('ars-retry'),video=el('ars-video');
 let stream=null,loop=0,busy=false,pending=null,verified=null, cameraMode=false;
 const requestId=()=>Array.from(crypto.getRandomValues(new Uint8Array(16)),b=>b.toString(16).padStart(2,'0')).join('');
 const notify=(msg,ok)=>{delete result.dataset.state;result.hidden=false;result.className='tickets-feedback '+(ok?'is-success':'is-error');result.textContent=msg;};
 const stop=()=>{loop++;if(stream)stream.getTracks().forEach(t=>t.stop());stream=null;video.srcObject=null;video.hidden=true;el('ars-stop').hidden=true;};
 const reset=()=>{verified=null;benefits.hidden=true;};
 const lock=()=>{const locked=busy||!!pending;['ars-verify','ars-confirm','ars-next','ars-camera'].forEach(id=>el(id).disabled=locked);['code','point','adults','students'].forEach(n=>field(n).disabled=locked);retry.disabled=busy;};
 const renew=data=>{if(data.csrf)document.querySelectorAll('input[type="hidden"]').forEach(i=>{if(i.name===form.dataset.csrf)i.value=data.csrf;});};
 async function send(payload){
   if(busy)return;busy=true;pending=payload;retry.hidden=true;lock();result.hidden=false;result.className='tickets-feedback';delete result.dataset.state;result.textContent='Consultando servidor…';
   try{
     const body=new FormData();Object.entries(payload).forEach(([k,v])=>body.append(k,v));body.append(form.dataset.csrf,field(form.dataset.csrf).value);
     const response=await fetch(form.action,{method:'POST',body,credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}});
     if(!(response.headers.get('content-type')||'').includes('application/json'))throw Error('Respuesta no confirmada.');
     const data=await response.json();renew(data);
     if(response.status>=500)throw Error(data.message||'Respuesta no confirmada.');
     pending=null;reset();notify(data.message||'Operación rechazada.',['VALID','ADMITTED'].includes(data.result));
     result.dataset.state=data.result;
     if(data.result==='VALID') result.textContent='Tarjeta válida — aún no autoriza ingreso. '+result.textContent;
     if(data.result==='ADMITTED') result.textContent='Ingreso registrado. '+result.textContent;
     if(data.replayed)result.textContent+=' (Solicitud ya registrada; no se duplicó.)';
     if(data.ticket&&data.ticket.serial){
       const t=data.ticket;el('ars-ticket').textContent='N.º '+t.serial+' · '+t.type+' · disponibles: '+t.adults+' adulto(s), '+t.students+' alumno(s)';
       result.textContent+=' · N.º '+t.serial+' · Adultos disponibles: '+t.adults+' · Alumnos disponibles: '+t.students;
       if(data.result==='VALID'){
         verified={code:payload.code,point:payload.point};benefits.hidden=false;
         for(const [n,v] of [['adults',t.adults],['students',t.students]]){field(n).max=v;field(n).value=v;}
       }
     }
     if(data.result==='ADMITTED')result.textContent+=' · Ingresaron '+data.admitted_adults+' adulto(s) y '+data.admitted_students+' alumno(s).';
   }catch(err){notify('Respuesta no confirmada. No autorices ingreso adicional. Reintenta la misma solicitud; si la sesión expiró consulta al supervisor.',false);retry.hidden=false;}
   finally{busy=false;lock();}
 }
 function verify(){if(busy||pending)return;stop();reset();send({operation:'verify',code:field('code').value,point:field('point').value,adults:0,students:0,request_id:requestId()});}
 form.addEventListener('submit',e=>{e.preventDefault();verify();});
 const invalidate=()=>{reset();result.hidden=true;};field('code').addEventListener('input',invalidate);field('point').addEventListener('change',invalidate);
 el('ars-confirm').addEventListener('click',()=>{if(!verified||busy||pending)return;const a=Number(field('adults').value),s=Number(field('students').value);if(!Number.isInteger(a)||!Number.isInteger(s)||a<0||s<0||a+s===0||a>Number(field('adults').max)||s>Number(field('students').max)){notify('Selecciona cantidades válidas.',false);return;}if(form.dataset.quick==='true'||window.confirm('¿Confirmar el ingreso de '+(a+s)+' persona(s)?'))send({operation:'confirm',code:verified.code,point:verified.point,adults:a,students:s,request_id:requestId()});});
 retry.addEventListener('click',()=>{if(pending)send(pending);});
 el('ars-next').addEventListener('click',()=>{if(busy||pending)return;stop();reset();field('code').value='';result.hidden=true;if(cameraMode)el('ars-camera').click();else field('code').focus();});
 el('ars-stop').addEventListener('click',()=>{cameraMode=false;stop();});window.addEventListener('pagehide',stop);
 el('ars-camera').addEventListener('click',async()=>{
   if(busy||pending)return;reset();result.hidden=true;stop();const marker=loop;const msg=el('ars-camera-message');
   try{
     if(!window.isSecureContext||!navigator.mediaDevices?.getUserMedia)throw Error('La cámara requiere HTTPS o localhost.');
     let detector=null;
     if(window.BarcodeDetector){try{const formats=await BarcodeDetector.getSupportedFormats();if(formats.includes('qr_code'))detector=new BarcodeDetector({formats:['qr_code']});}catch(e){}}
     const fallback=window.jsQR;
     if(!detector&&!fallback)throw Error('Este navegador no dispone de lector QR. Usa código manual o instala el lector local indicado en la documentación.');
     const camera=await navigator.mediaDevices.getUserMedia({video:{facingMode:{ideal:'environment'}},audio:false});
     if(marker!==loop){camera.getTracks().forEach(t=>t.stop());return;}
     stream=camera;cameraMode=true;video.srcObject=stream;video.hidden=false;el('ars-stop').hidden=false;await video.play();msg.textContent='Enfoca el QR de la tarjeta.';
     const canvas=document.createElement('canvas'),ctx=canvas.getContext('2d',{willReadFrequently:true});
     const scan=async()=>{
       if(marker!==loop||!stream)return;
       try{
         let code=null;
         if(detector){const codes=await detector.detect(video);code=codes[0]?.rawValue;}
         else if(video.videoWidth){canvas.width=Math.min(960,video.videoWidth);canvas.height=Math.round(video.videoHeight*canvas.width/video.videoWidth);ctx.drawImage(video,0,0,canvas.width,canvas.height);const im=ctx.getImageData(0,0,canvas.width,canvas.height);code=fallback(im.data,im.width,im.height)?.data;}
         if(marker!==loop||!stream)return;
         if(code){field('code').value=code.slice(0,200);stop();verify();return;}
       }catch(e){}
       setTimeout(scan,200);
     };scan();
   }catch(e){cameraMode=false;stop();msg.textContent=e.message||'No se pudo activar la cámara. Usa el código manual.';}
 });
})();
