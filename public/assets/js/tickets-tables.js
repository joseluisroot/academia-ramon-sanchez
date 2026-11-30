'use strict';
(()=>{
 const make=(tag,cls,text)=>{const node=document.createElement(tag);if(cls)node.className=cls;if(text!==undefined)node.textContent=text;return node;};
 const norm=s=>String(s).normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase();
 const labels={CREATED:'Creada',PRINTED:'PDF generado',ASSIGNED:'Asignada',SOLD:'Vendida / activa',REDEEMED:'Utilizada',CANCELLED:'Anulada',OPEN:'Abierta',CLOSED:'Cerrada',RESOLVED:'Resuelta',DRAFT:'Borrador'};
 const tones={CREATED:'neutral',PRINTED:'blue',ASSIGNED:'purple',SOLD:'green',REDEEMED:'neutral',CANCELLED:'red',OPEN:'green',CLOSED:'neutral',RESOLVED:'green',DRAFT:'neutral'};
 function initTables(){
 document.querySelectorAll('.ars-admin .tickets-table').forEach((table,index)=>{
   if(table.dataset.enhanced)return;table.dataset.enhanced='true';
   const body=table.tBodies[0],head=table.tHead;if(!body||!head)return;
   const rows=Array.from(body.rows);const scroll=table.closest('.tickets-table-scroll')||table;
   const section=table.closest('section');const title=section?.querySelector('h2')?.textContent||'Registros';
   table.setAttribute('aria-label',title);
   if(scroll!==table){scroll.tabIndex=0;scroll.setAttribute('role','region');scroll.setAttribute('aria-label','Tabla: '+title);}
   Array.from(head.rows[0].cells).forEach(th=>th.scope='col');
   rows.forEach(row=>Array.from(row.cells).forEach(cell=>{
     const raw=cell.textContent.trim();const heading=head.rows[0].cells[cell.cellIndex]?.textContent.trim()||'';if(/^(estado|anterior|nuevo)$/i.test(heading)&&cell.children.length===0&&Object.hasOwn(labels,raw)){
       cell.replaceChildren(make('span','ars-status ars-status-'+tones[raw],labels[raw]));
       cell.dataset.rawStatus=raw;
     }
   }));
   if(table.dataset.serverPaged)return; // inventory already uses server-side filters and paging
   const eventList=rows.some(row=>row.hasAttribute('data-event-row'))||section?.querySelector('#ars-event-search');
   const toolbar=make('div','ars-table-toolbar');
   const sizeLabel=make('label','ars-table-control','Mostrar ');const size=make('select','');size.setAttribute('aria-label','Registros por página: '+title);
   [10,25,50,100].forEach(n=>{const o=make('option','',String(n));o.value=String(n);size.append(o);});sizeLabel.append(size,document.createTextNode(' registros'));toolbar.append(sizeLabel);
   let search=eventList?document.getElementById('ars-event-search'):null;
   const state=eventList?document.getElementById('ars-event-status'):null;
   if(!search){const label=make('label','ars-table-control ars-table-search','Buscar ');search=make('input','');search.type='search';search.placeholder='Buscar registros';search.setAttribute('aria-label','Buscar en '+title);label.append(search);toolbar.append(label);}
   scroll.before(toolbar);
   const footer=make('div','ars-table-footer');const info=make('span','ars-table-info');info.setAttribute('role','status');info.setAttribute('aria-live','polite');
   const nav=make('nav','ars-pagination');nav.setAttribute('aria-label','Paginación: '+title);footer.append(info,nav);scroll.after(footer);
   const empty=eventList?document.getElementById('ars-event-empty'):make('p','ars-table-empty','No hay registros que coincidan.');
   if(!eventList)footer.before(empty);
   let page=1;
   const render=()=>{
     const q=norm(search.value.trim());const matched=rows.filter(row=>(!state?.value||row.dataset.status===state.value)&&norm(row.textContent+' '+Array.from(row.cells).map(c=>c.dataset.rawStatus||'').join(' ')).includes(q));
     const per=Number(size.value),pages=Math.max(1,Math.ceil(matched.length/per));page=Math.min(Math.max(1,page),pages);
     const start=(page-1)*per,end=Math.min(start+per,matched.length),shown=new Set(matched.slice(start,end));
     rows.forEach(row=>row.hidden=!shown.has(row));
     if(empty)empty.hidden=matched.length!==0;
     info.textContent=matched.length?'Mostrando '+(start+1)+'–'+end+' de '+matched.length+' registros cargados':'0 registros';
     nav.replaceChildren();nav.hidden=pages<=1;
     const button=(label,target,disabled,current=false)=>{const btn=make('button','ars-page-button'+(current?' is-current':''),label);btn.type='button';btn.disabled=disabled;if(current)btn.setAttribute('aria-current','page');btn.addEventListener('click',()=>{page=target;render();const focus=nav.querySelector('[aria-current="page"]');if(focus)focus.focus();});nav.append(btn);};
     button('Anterior',page-1,page===1);
     const numbers=new Set([1,pages]);for(let n=Math.max(1,page-2);n<=Math.min(pages,page+2);n++)numbers.add(n);
     let last=0;Array.from(numbers).sort((a,b)=>a-b).forEach(n=>{if(n-last>1)nav.append(make('span','ars-page-gap','…'));button(String(n),n,false,n===page);last=n;});
     button('Siguiente',page+1,page===pages);
   };
   const reset=()=>{page=1;render();};search.addEventListener('input',reset);size.addEventListener('change',reset);state?.addEventListener('change',reset);render();
   // Browser print should include all loaded rows, not only the current page.
   table.addEventListener('ars:beforeprint',()=>rows.forEach(row=>row.hidden=false));
   table.addEventListener('ars:afterprint',render);
 });
 }
 initTables();document.addEventListener('ars:content',initTables);
 for(const name of ['beforeprint','afterprint'])window.addEventListener(name,()=>document.querySelectorAll('.ars-admin .tickets-table').forEach(t=>t.dispatchEvent(new Event('ars:'+name))));
})();