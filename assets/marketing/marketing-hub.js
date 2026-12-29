(function(){
'use strict';
document.addEventListener('click',function(e){
  const button=e.target.closest('.tap-copy');
  if(button){
    const input=button.parentElement.querySelector('input');
    input.select();
    if(navigator.clipboard&&window.isSecureContext){
      navigator.clipboard.writeText(input.value).then(()=>{button.textContent='Copied';setTimeout(()=>button.textContent='Copy link',1500);})
        .catch(()=>{button.textContent='Select & copy';});
    } else {button.textContent='Select & copy';}
  }
  const toggle=e.target.closest('.tap-toggle');
  if(toggle){const panel=document.getElementById(toggle.getAttribute('aria-controls'));if(panel){panel.hidden=!panel.hidden;toggle.setAttribute('aria-expanded',String(!panel.hidden));}}
});
const dataEl=document.getElementById('tap-builder-data');
if(!dataEl)return;
let config;
try{config=JSON.parse(dataEl.textContent);}catch(e){return;}
if(!config.graph||!Array.isArray(config.graph.nodes))return;
const graph=config.graph,readonly=Boolean(config.readonly);
const form=document.getElementById('tap-journey-form'),hidden=document.getElementById('tap-graph-value');
const canvas=document.getElementById('tap-canvas-inner'),nodeLayer=document.getElementById('tap-nodes'),svg=document.getElementById('tap-edges');
const editor=document.getElementById('tap-node-editor'),results=document.getElementById('tap-simulation');
const types={trigger:'Trigger',condition:'Score condition',delay:'Wait',task:'Staff task',stage:'Set stage',end:'End'};
const triggerLabels={new_lead:'New lead',inbound:'New inbound enquiry',flow_submitted:'Flow submitted'};
let selected=graph.nodes.length?graph.nodes[0].id:null;
const svgNS='http://www.w3.org/2000/svg';
const byID=id=>graph.nodes.find(n=>n.id===id);
const element=(tag,cls,text)=>{let e=document.createElement(tag);if(cls)e.className=cls;if(text!==undefined)e.textContent=text;return e;};
const refresh=()=>{hidden.value=JSON.stringify(graph);};
function summary(n){
 switch(n.type){
  case 'trigger':return triggerLabels[n.trigger]||'Select trigger';
  case 'condition':return 'Hot/warm gate: score ≥ '+n.threshold;
  case 'delay':return n.minutes+' minutes';
  case 'task':return n.title||'Review lead';
  case 'stage':return 'Stage → '+n.stage;
  case 'end':return 'Journey completed';
  default:return '';
 }
}
function svgElement(tag,attrs){
 const e=document.createElementNS(svgNS,tag);Object.entries(attrs).forEach(([k,v])=>e.setAttribute(k,String(v)));return e;
}
function renderEdges(){
 svg.replaceChildren();
 const defs=svgElement('defs',{}),marker=svgElement('marker',{id:'tap-arrow',viewBox:'0 0 10 10',refX:9,refY:5,markerWidth:6,markerHeight:6,orient:'auto-start-reverse'});
 marker.appendChild(svgElement('path',{d:'M 0 0 L 10 5 L 0 10 z',fill:'#5f8e84'}));defs.appendChild(marker);svg.appendChild(defs);
 const sizes=new Map();
 nodeLayer.querySelectorAll('.tap-node').forEach(el=>sizes.set(el.dataset.id,el.getBoundingClientRect()));
 const frame=canvas.getBoundingClientRect();
 graph.nodes.forEach(n=>{
  const r=sizes.get(n.id);if(!r)return;
  const keys=n.type==='condition'?['yes','no']:n.type==='end'?[]:['next'];
  keys.forEach((k,i)=>{
    const target=byID(n[k]),tr=target&&sizes.get(target.id);
    if(!tr)return;
    const x1=r.right-frame.left,y1=r.top-frame.top+r.height*(keys.length===2?(i===0?.35:.75):.5);
    const x2=tr.left-frame.left,y2=tr.top-frame.top+tr.height*.5;
    const bend=Math.max(40,Math.abs(x2-x1)*.42);
    const path=svgElement('path',{d:'M '+x1+' '+y1+' C '+(x1+bend)+' '+y1+' '+(x2-bend)+' '+y2+' '+x2+' '+y2,class:'tap-edge '+k,'marker-end':'url(#tap-arrow)'});
    svg.appendChild(path);
    if(keys.length===2){const txt=svgElement('text',{x:x1+10,y:y1-7,class:'tap-edge-label'});txt.textContent=k.toUpperCase();svg.appendChild(txt);}
  });
 });
}
function renderNodes(){
 nodeLayer.replaceChildren();
 let maxX=1050,maxY=360;
 graph.nodes.forEach(n=>{
   const x=Math.max(0,Math.min(4000,Number(n.x)||0)),y=Math.max(0,Math.min(4000,Number(n.y)||0));
   n.x=x;n.y=y;maxX=Math.max(maxX,x+235);maxY=Math.max(maxY,y+160);
   const box=element('div','tap-node '+n.type+(n.id===selected?' selected':''));box.dataset.id=n.id;box.style.left=x+'px';box.style.top=y+'px';
   const handle=element('button','tap-node-handle',(types[n.type]||n.type)+' · '+n.id);handle.type='button';handle.setAttribute('aria-label','Select '+n.id);
   const body=element('div','tap-node-summary',summary(n));box.append(handle,body);nodeLayer.appendChild(box);
   handle.addEventListener('click',()=>{selected=n.id;renderNodes();renderEditor();});
   if(!readonly){
     handle.addEventListener('pointerdown',ev=>{
       if(ev.button!==0)return;ev.preventDefault();
       selected=n.id;nodeLayer.querySelectorAll('.tap-node').forEach(b=>b.classList.toggle('selected',b.dataset.id===selected));
       const startX=ev.clientX,startY=ev.clientY,ox=n.x,oy=n.y;
       handle.setPointerCapture(ev.pointerId);let moved=false;
       const move=e=>{
         const dx=e.clientX-startX,dy=e.clientY-startY;if(Math.abs(dx)+Math.abs(dy)>3)moved=true;
         n.x=Math.round(Math.max(0,Math.min(4000,ox+dx)));n.y=Math.round(Math.max(0,Math.min(4000,oy+dy)));
         box.style.left=n.x+'px';box.style.top=n.y+'px';renderEdges();
       };
       const end=e=>{
         handle.removeEventListener('pointermove',move);handle.removeEventListener('pointerup',end);handle.removeEventListener('pointercancel',end);
         if(handle.hasPointerCapture(ev.pointerId))handle.releasePointerCapture(ev.pointerId);
         refresh();renderNodes();renderEditor();
       };
       handle.addEventListener('pointermove',move);handle.addEventListener('pointerup',end);handle.addEventListener('pointercancel',end);
     });
   }
 });
 canvas.style.width=maxX+'px';canvas.style.height=maxY+'px';renderEdges();refresh();
}
function addField(label,input){
 const wrapper=element('div','col-md-6 mb-2'),lab=element('label','form-label small',label);
 const id='tap-field-'+Math.random().toString(36).slice(2);input.id=id;lab.htmlFor=id;input.disabled=readonly;wrapper.append(lab,input);return wrapper;
}
function selectField(n,key,label,values){
 const select=element('select','form-select form-select-sm');
 values.forEach(([value,text])=>{const opt=element('option','',text);opt.value=value;opt.selected=String(n[key]||'')===value;select.appendChild(opt);});
 select.addEventListener('change',()=>{n[key]=select.value;renderNodes();});return addField(label,select);
}
function inputField(n,key,label,type,min,max){
 const input=element('input','form-control form-control-sm');input.type=type;input.value=n[key]??'';
 if(type==='number'){input.min=min;input.max=max;}else input.maxLength=160;
 input.addEventListener('change',()=>{n[key]=type==='number'?Math.max(min,Math.min(max,Number(input.value)||0)):input.value;renderNodes();});return addField(label,input);
}
function renderEditor(){
 editor.replaceChildren();const n=byID(selected);if(!n)return;
 editor.appendChild(element('h6','mb-3',(types[n.type]||n.type)+' · '+n.id));
 const grid=element('div','row');editor.appendChild(grid);
 if(n.type==='trigger')grid.appendChild(selectField(n,'trigger','Starts when',Object.entries(triggerLabels)));
 if(n.type==='condition')grid.appendChild(inputField(n,'threshold','Minimum score (0–100)','number',0,100));
 if(n.type==='delay')grid.appendChild(inputField(n,'minutes','Wait (minutes)','number',1,10080));
 if(n.type==='task')grid.appendChild(inputField(n,'title','Internal task title','text'));
 if(n.type==='stage')grid.appendChild(selectField(n,'stage','Set lead stage',[['new','New'],['qualified','Qualified'],['contacted','Contacted']]));
 const choices=[['','Select next node…'],...graph.nodes.filter(x=>x.id!==n.id&&x.type!=='trigger').map(x=>[x.id,(types[x.type]||x.type)+' · '+x.id])];
 (n.type==='condition'?['yes','no']:n.type==='end'?[]:['next']).forEach(k=>grid.appendChild(selectField(n,k,k==='next'?'Continue to':k==='yes'?'If score passes →':'If score fails →',choices)));
 grid.append(inputField(n,'x','Horizontal position','number',0,4000),inputField(n,'y','Vertical position','number',0,4000));
 if(!readonly&&n.type!=='trigger'){const del=element('button','btn btn-sm btn-outline-danger','Remove node');del.type='button';del.addEventListener('click',()=>{if(!confirm('Remove this node and its incoming edges?'))return;graph.nodes=graph.nodes.filter(x=>x.id!==n.id);graph.nodes.forEach(x=>['next','yes','no'].forEach(k=>{if(x[k]===n.id)x[k]='';}));selected=graph.nodes[0]?.id;renderNodes();renderEditor();});editor.appendChild(del);}
}
document.querySelectorAll('[data-add-node]').forEach(b=>b.addEventListener('click',()=>{
 if(readonly||graph.nodes.length>=25)return;
 const type=b.dataset.addNode;
 let i=1;while(byID(type+i))i++;
 const n={id:type+i,type,x:240+((graph.nodes.length%4)*230),y:Math.min(4000,360+Math.floor(graph.nodes.length/4)*120)};
 if(type==='condition'){n.threshold=50;n.yes='';n.no='';}
 else if(type!=='end'){n.next='';if(type==='delay')n.minutes=60;if(type==='task')n.title='Review lead';if(type==='stage')n.stage='qualified';}
 graph.nodes.push(n);selected=n.id;renderNodes();renderEditor();canvas.parentElement.scrollTop=n.y-60;canvas.parentElement.scrollLeft=n.x-60;
}));
form.addEventListener('submit',refresh);
document.getElementById('tap-run-test').addEventListener('click',async()=>{
 results.replaceChildren(element('li','','Running simulation…'));
 refresh();const payload=new URLSearchParams(new FormData(form));
 payload.set('score',document.getElementById('tap-test-score').value);
 payload.set('suppressed',document.getElementById('tap-test-suppressed').checked?'1':'0');
 try{
   const resp=await fetch(config.simulate,{method:'POST',credentials:'same-origin',body:payload,headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}});
   const body=await resp.json();
   if(body.csrf_token_name&&body.csrf_hash){const csrf=form.elements.namedItem(body.csrf_token_name);if(csrf)csrf.value=body.csrf_hash;}
   if(!resp.ok||!body.success)throw new Error(body.message||'Simulation failed.');
   results.replaceChildren(...body.steps.map(s=>element('li','','+'+s.minute+' min · '+s.description)));
 }catch(err){results.replaceChildren(element('li','text-danger',err.message||'Unable to simulate.'));}
});
renderNodes();renderEditor();
window.addEventListener('resize',renderEdges);
}());
