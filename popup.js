(()=>{
'use strict';
const script=document.currentScript;
if(!script)return;
const node=(tag,cls,text)=>{
 const n=document.createElement(tag);
 if(cls)n.className=cls;
 if(text!==undefined)n.textContent=text;
 return n;
};
const paths={
 bell:'M18 8a6 6 0 0 0-12 0c0 6-3 7-3 9h18c0-2-3-3-3-9M10 21h4',
 close:'M6 6l12 12M6 18L18 6',
 clock:'M12 3a9 9 0 1 0 0 18 9 9 0 1 0 0-18M12 7v5l3 2',
 late:'M12 3a9 9 0 1 0 0 18 9 9 0 1 0 0-18M12 7v6M12 16v.1',
 page:'M5 3h10l4 4v14H5zM14 3v5h5M9 12h6M9 16h4',
 arrow:'M4 12h16m-6-6 6 6-6 6'
};
function icon(name){
 const svg=document.createElementNS('http://www.w3.org/2000/svg','svg'),path=document.createElementNS(svg.namespaceURI,'path');
 svg.setAttribute('viewBox','0 0 24 24');svg.setAttribute('aria-hidden','true');path.setAttribute('d',paths[name]);svg.append(path);return svg;
}
function button(label,cls='np-action'){
 const btn=node('button',cls,label);btn.type='button';return btn;
}
function contrast(hex){
 const v=hex.slice(1).match(/../g).map(x=>parseInt(x,16)/255).map(x=>x<=.04045?x/12.92:((x+.055)/1.055)**2.4);
 return v[0]*.2126+v[1]*.7152+v[2]*.0722>.179?'#050b10':'#ffffff';
}
function paint(root,brand){
 for(const [key,val] of Object.entries({'--np-h':brand.header,'--np-a':brand.accent,'--np-p':brand.primary,
  '--np-on':contrast(brand.primary),'--np-text':contrast(brand.header)}))root.style.setProperty(key,val);
 const line=root.querySelector('.np-brandline'),prev=line.querySelector('img,svg');
 if(prev)prev.remove();
 if(brand.logo){
  const img=node('img');img.alt='Logo de la institución';img.src=brand.logo;line.prepend(img);
 }else line.prepend(icon('bell'));
}
async function post(params){
 const response=await fetch(script.dataset.endpoint,{method:'POST',body:new URLSearchParams({sesskey:script.dataset.key,...params}),cache:'no-store',keepalive:true});
 if(!response.ok||response.redirected)throw Error('session');
 return response.json();
}
let alarm=0,wake=0;
function schedule(seconds){
 clearTimeout(alarm);wake=Date.now()+seconds*1000;
 alarm=setTimeout(()=>{if(!document.hidden)load()},seconds*1000+250);
}
function render(data,inline=false){
 const {courses,name,link,preview,brand}=data;
 const dlg=node(inline?'div':'dialog');dlg.id=inline?'np-live-model':'np-modal';
 dlg.setAttribute('aria-labelledby',dlg.id+'-title');
 const hero=node('div','np-hero'),line=node('div','np-brandline',preview?'VISTA PREVIA':'MI APRENDIZAJE');
 const title=node('h2','', 'Hola, '+name);title.id=dlg.id+'-title';
 const count=courses.reduce((n,c)=>n+c.pending.length,0);
 hero.append(line,title,node('p','',count===1?'Tienes una actividad pendiente.':'Tienes '+count+' actividades pendientes.'));
 if(!inline){
  const close=button('','np-x');close.append(icon('close'));close.setAttribute('aria-label','Cerrar');
  close.onclick=()=>dlg.close();hero.append(close);
 }
 const body=node('div','np-content');
 for(const c of courses){
  const unit=node('div','np-unit'),heading=node('div','np-heading'),track=node('div','np-track');
  heading.append(node('h3','',c.name),node('span','np-number',c.progress+' %'));
  track.setAttribute('role','progressbar');track.setAttribute('aria-label','Progreso del curso');track.setAttribute('aria-valuenow',c.progress);
  const bar=node('i');bar.style.width=c.progress+'%';track.append(bar);unit.append(heading,track);
  for(const a of c.pending){
   const type=a.overdue||a.status==='No aprobada'?'late':a.status==='Próxima a vencer'?'soon':'normal';
   const row=node('div','np-task '+type),symbol=node('span','np-symbol'),info=node('div'),meta=node('div','np-meta');
   symbol.append(icon(type==='late'?'late':type==='soon'?'clock':'page'));
   meta.append(node('span','np-tag',a.status));
   if(a.date)meta.append(node('span','',a.date));
   info.append(node('b','',a.name),meta);
   const go=node(inline?'span':'a','np-open','Abrir');go.append(icon('arrow'));
   if(!inline){go.href=a.url;go.setAttribute('aria-label','Abrir '+a.name)}
   row.append(symbol,info,go);unit.append(row);
  }
  body.append(unit);
 }
 const bottom=node('div','np-bottom'),controls=node('div','np-controls'),message=node('div','np-message');
 message.setAttribute('role','status');
 const options=node('div','np-options');options.hidden=true;options.id=dlg.id+'-options';
 const later=button('Recordarme más tarde');later.prepend(icon('clock'));
 later.setAttribute('aria-controls',options.id);later.setAttribute('aria-expanded','false');
 later.onclick=()=>{options.hidden=!options.hidden;later.setAttribute('aria-expanded',String(!options.hidden));message.textContent=''};
 const all=node(preview?'button':'a','np-action np-main','Ver mis pendientes');all.append(icon('arrow'));
 if(preview){all.type='button';all.onclick=()=>message.textContent='Vista previa sin cambios para el estudiante.'}else all.href=link;
 for(const [minutes,label] of [[15,'15 minutos'],[60,'1 hora'],[180,'3 horas'],[1440,'24 horas']]){
  const choice=button(label);choice.dataset.minutes=minutes;
  choice.onclick=async()=>{
   if(preview){message.textContent='Simulación · Se recordaría en '+label+'.';return}
   later.disabled=true;for(const b of options.children)b.disabled=true;
   try{
    const r=await post({action:'later',minutes});
    if(!r.wait)throw Error('failed');
    schedule(r.wait);options.hidden=true;message.textContent='Te lo recordaré en '+label+' si aún hay actividades pendientes.';
    setTimeout(()=>{if(dlg.open)dlg.close()},1500);
   }catch{
    message.textContent='No se pudo guardar. Intenta otra vez.';later.disabled=false;for(const b of options.children)b.disabled=false;
   }
  };
  options.append(choice);
 }
 controls.append(later,all);bottom.append(controls,options,message);dlg.append(hero,body,bottom);paint(dlg,brand);
 if(inline)return dlg;
 document.body.append(dlg);dlg.onclose=()=>dlg.remove();
 dlg.showModal();
 if(!preview)post({action:'shown',token:data.token}).catch(()=>{});
 return dlg;
}
let loading=false;
async function load(){
 if(loading||document.querySelector('#np-modal'))return;
 if(document.hidden||document.querySelector('dialog[open],.modal.show')){
  schedule(5);return;
 }
 loading=true;wake=0;
 try{
  const data=await post({action:'list'});
  if(data.wait){schedule(data.wait);return}
  if(data.courses.length){
   if(document.hidden||document.querySelector('dialog[open],.modal.show')){schedule(5);return}
   render(data);
  }
 }catch{schedule(60)}finally{loading=false}
}
if(script.dataset.preview){
 const brand=JSON.parse(script.dataset.brand);
 document.querySelectorAll('.np-sample').forEach(btn=>btn.onclick=()=>render({...JSON.parse(btn.dataset.preview),brand}));
 const form=document.getElementById('np-brandform');
 if(form){
  const data={preview:true,name:'Lucía',brand,courses:[{name:'Prevención de riesgos',progress:40,pending:[
   {name:'Identificación de riesgos',status:'Atrasada',overdue:true,date:'Ayer'},
   {name:'Equipo de protección',status:'Próxima a vencer',date:'Mañana'},
   {name:'Plan de emergencia',status:'Pendiente',date:''}
  ]}]};
  const model=render(data,true);document.getElementById('np-live').append(model);
  for(const key of ['primary','header','accent']){
   const input=form.elements[key];
   input.oninput=()=>{brand[key]=input.value;input.nextElementSibling.textContent=input.value.toUpperCase();paint(model,brand)};
  }
  const remove=form.elements.deletelogo,file=form.elements.institutionlogo,initial=brand.logo;
  let url;
  file.onchange=()=>{
   if(url)URL.revokeObjectURL(url);url='';
   const f=file.files[0];file.setCustomValidity('');
   if(f&&(!['image/png','image/jpeg'].includes(f.type)||f.size>2097152)){
    file.setCustomValidity('Elige un JPG o PNG de hasta 2 MB.');file.reportValidity();return;
   }
   if(f){url=URL.createObjectURL(f);remove.checked=false}
   brand.logo=url||(remove.checked?'':initial);paint(model,brand);
  };
  remove.onchange=()=>{if(remove.checked){file.value='';file.setCustomValidity('');url=''}brand.logo=remove.checked?'':initial;paint(model,brand)};
  form.querySelector('#np-defaults').onclick=()=>{
   for(const input of form.querySelectorAll('[type=color]')){input.value=input.dataset.default;input.oninput()}
  };
  document.getElementById('np-full').onclick=()=>render(data);
 }
}else{
 document.addEventListener('visibilitychange',()=>{if(!document.hidden&&wake&&Date.now()>=wake)load()});
 load();
}
})();
