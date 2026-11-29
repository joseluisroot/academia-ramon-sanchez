'use strict';
(()=>{
const menu=document.getElementById('ars-menu'), sidebar=document.getElementById('ars-sidebar');
if(menu&&sidebar)menu.addEventListener('click',()=>{const open=sidebar.classList.toggle('is-open');menu.setAttribute('aria-expanded',String(open));});
document.querySelectorAll('[data-open-create]').forEach(a=>a.addEventListener('click',()=>{const section=document.getElementById('crear-evento');if(section)section.open=true;}));
})();
