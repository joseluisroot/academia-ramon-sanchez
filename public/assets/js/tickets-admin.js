'use strict';
(()=>{
const menu=document.getElementById('ars-menu'),sidebar=document.getElementById('ars-sidebar'),main=document.getElementById('ars-main-column'),backdrop=document.getElementById('ars-drawer-backdrop'),close=document.getElementById('ars-drawer-close'),account=document.getElementById('ars-account-trigger'),panel=document.getElementById('ars-account-panel');
const mobile=matchMedia('(max-width:1023px)');
const opened=()=>sidebar?.classList.contains('is-open');
function accountOpen(value,restore=false){if(!account||!panel)return;panel.hidden=!value;account.setAttribute('aria-expanded',String(value));if(restore)account.focus();}
function drawer(value,restore=true){if(!menu||!sidebar||!main||!backdrop)return;value=value&&mobile.matches;sidebar.classList.toggle('is-open',value);menu.setAttribute('aria-expanded',String(value));menu.setAttribute('aria-label',value?'Cerrar menú':'Abrir menú');backdrop.hidden=!value;document.body.classList.toggle('ars-drawer-open',value);main.inert=value;sidebar.inert=mobile.matches&&!value;if(value){accountOpen(false);sidebar.setAttribute('role','dialog');sidebar.setAttribute('aria-modal','true');close?.focus();}else{sidebar.removeAttribute('role');sidebar.removeAttribute('aria-modal');if(restore&&mobile.matches)menu.focus();}}
menu?.addEventListener('click',()=>drawer(!opened()));
close?.addEventListener('click',()=>drawer(false));
backdrop?.addEventListener('click',()=>drawer(false));
mobile.addEventListener('change',()=>{const was=opened();drawer(false,was);if(!mobile.matches&&document.activeElement===close)sidebar.querySelector('a')?.focus();});
drawer(false,false);
account?.addEventListener('click',()=>accountOpen(panel?.hidden===true));
document.addEventListener('click',e=>{if(panel&&!panel.hidden&&!e.target.closest('.ars-account'))accountOpen(false);if(e.target.closest('[data-event-clear]')){const search=document.getElementById('ars-event-search'),status=document.getElementById('ars-event-status');if(search&&status){search.value='';status.value='';search.dispatchEvent(new Event('input'));search.focus();}}if(e.target.closest('[data-open-create]')){const section=document.getElementById('crear-evento');if(section){e.preventDefault();section.open=true;section.scrollIntoView({block:'start'});section.querySelector('input[name=name]')?.focus({preventScroll:true});}}});
document.addEventListener('keydown',e=>{if(e.key==='Escape'){if(opened()){e.preventDefault();drawer(false);}else if(panel&&!panel.hidden){e.preventDefault();accountOpen(false,true);}}if(e.key==='Tab'&&opened()){const items=Array.from(sidebar.querySelectorAll('a[href],button:not([disabled])')).filter(x=>x.getClientRects().length);const first=items[0],last=items[items.length-1];if(e.shiftKey&&document.activeElement===first){e.preventDefault();last?.focus();}else if(!e.shiftKey&&document.activeElement===last){e.preventDefault();first?.focus();}}});
})();
