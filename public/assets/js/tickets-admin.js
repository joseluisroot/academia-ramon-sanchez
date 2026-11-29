'use strict';
(()=>{
const menu=document.getElementById('ars-menu'), sidebar=document.getElementById('ars-sidebar');
if(menu&&sidebar)menu.addEventListener('click',()=>{const open=sidebar.classList.toggle('is-open');menu.setAttribute('aria-expanded',String(open));});
const search=document.getElementById('ars-event-search'),status=document.getElementById('ars-event-status'),rows=[...document.querySelectorAll('[data-event-row]')],empty=document.getElementById('ars-event-empty');
if(search&&status&&empty){const normalize=s=>s.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase();const filter=()=>{const q=normalize(search.value.trim());let count=0;rows.forEach(row=>{row.hidden=!(normalize(row.textContent).includes(q)&&(!status.value||row.dataset.status===status.value));if(!row.hidden)count++;});empty.hidden=count!==0;};search.addEventListener('input',filter);status.addEventListener('change',filter);}
document.querySelectorAll('[data-open-create]').forEach(a=>a.addEventListener('click',()=>{const section=document.getElementById('crear-evento');if(section)section.open=true;}));
})();
