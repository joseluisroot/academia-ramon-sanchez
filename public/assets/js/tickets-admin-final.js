'use strict';
(()=>{
 function range(form){
   const output=form.querySelector('[data-ars-range]');if(!output)return;
   const first=form.elements.namedItem('first'),last=form.elements.namedItem('last');if(!first||!last)return;
   const a=Number(first.value),b=Number(last.value),n=b-a+1;
   const filled=first.value!==''&&last.value!=='';
   const valid=filled&&Number.isSafeInteger(a)&&Number.isSafeInteger(b)&&a>=1&&n>=1&&n<=100;
   last.setCustomValidity(filled&&!valid?'Selecciona un rango válido de 1 a 100 tarjetas.':'');
   output.dataset.invalid=String(filled&&!valid);
   output.textContent=!filled?'Indica el rango de tarjetas (máximo 100).':valid?n+' tarjeta(s) · correlativos '+a+' a '+b:'Rango inválido. El máximo es 100 tarjetas.';
 }
 document.addEventListener('input',e=>{if(['first','last'].includes(e.target.name)&&e.target.form)range(e.target.form);});
 document.addEventListener('change',e=>{if(['first','last'].includes(e.target.name)&&e.target.form)range(e.target.form);});
})();
