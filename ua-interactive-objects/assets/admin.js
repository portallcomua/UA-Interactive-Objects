(function($){
  'use strict';
  const root = document.querySelector('.uaio-map-editor');
  if (!root) return;
  const stage = document.getElementById('uaio-stage');
  const overlay = document.getElementById('uaio-overlay');
  const hidden = document.getElementById('uaio-zones');
  const imageId = document.getElementById('uaio-image-id');
  const list = document.getElementById('uaio-zone-list');
  const finishButton = document.getElementById('uaio-finish');
  const options = document.getElementById('uaio-child-options');
  let zones = [];
  let tool = 'polygon';
  let drawing = false;
  let current = [];
  let selected = -1;
  let lastFreehandPoint = null;
  const NS = 'http://www.w3.org/2000/svg';

  try {
    const parsed = JSON.parse(hidden.value || '[]');
    zones = Array.isArray(parsed) ? parsed.filter(z => z && Array.isArray(z.points) && z.points.length >= 3)
      .map(z => ({id:String(z.id || ''), child:parseInt(z.child,10)||0, points:z.points
        .filter(p => p && Number.isFinite(Number(p.x)) && Number.isFinite(Number(p.y)))
        .map(p => ({x:Math.max(0,Math.min(1000,Number(p.x))),y:Math.max(0,Math.min(1000,Number(p.y)))}))}))
      .filter(z => z.points.length >= 3) : [];
  } catch(e) { zones = []; }

  function point(e) {
    const r = stage.getBoundingClientRect();
    return {x: Math.max(0,Math.min(1000,((e.clientX-r.left)/r.width)*1000)), y: Math.max(0,Math.min(1000,((e.clientY-r.top)/r.height)*1000))};
  }
  function save() { hidden.value = JSON.stringify(zones); }
  function el(name,attrs) { const n=document.createElementNS(NS,name); Object.keys(attrs||{}).forEach(k=>n.setAttribute(k,attrs[k])); return n; }
  function draw() {
    overlay.innerHTML = '';
    if (finishButton) finishButton.disabled = tool !== 'polygon' || current.length < 3;
    zones.forEach((z,i)=>{
      if (!z.points || z.points.length<3) return;
      const poly=el('polygon',{points:z.points.map(p=>p.x+','+p.y).join(' '),'class':i===selected?'uaio-zone selected':'uaio-zone','data-index':i});
      overlay.appendChild(poly);
    });
    if (current.length) {
      const shape=el('polyline',{points:current.map(p=>p.x+','+p.y).join(' '),class:'uaio-drawing'});
      overlay.appendChild(shape);
      current.forEach(p=>overlay.appendChild(el('circle',{cx:p.x,cy:p.y,r:5,class:'uaio-point'})));
    }
  }
  function renderList() {
    list.innerHTML='';
    if (!zones.length) { list.textContent=''; const p=document.createElement('p'); p.className='description'; p.textContent=(UAIOAdmin.strings.noAreas||'No areas drawn yet.'); list.appendChild(p); save(); return; }
    zones.forEach((z,i)=>{
      const row=document.createElement('div'); row.className='uaio-zone-row'+(i===selected?' is-selected':'');
      const title=document.createElement('strong'); title.textContent=(UAIOAdmin.strings.area||'Area')+' '+(i+1); row.appendChild(title);
      const select=document.createElement('select'); select.innerHTML=options.innerHTML; select.value=String(z.child||'');
      select.addEventListener('change',()=>{z.child=parseInt(select.value,10)||0;save();});
      row.appendChild(select);
      const del=document.createElement('button'); del.type='button'; del.className='button-link-delete'; del.textContent=UAIOAdmin.strings.delete||'Delete';
      del.addEventListener('click',()=>{zones.splice(i,1);selected=-1;renderList();draw();});
      row.appendChild(del);
      row.addEventListener('click',e=>{if(e.target===select||e.target===del)return;selected=i;draw();renderList();});
      list.appendChild(row);
    });
    save();
  }
  function finish() {
    if (current.length >= 3) { zones.push({id:'z'+Date.now(),child:0,points:current.slice()}); selected=zones.length-1; }
    current=[]; drawing=false; draw(); renderList();
  }
  document.querySelectorAll('[data-tool]').forEach(btn=>btn.addEventListener('click',()=>{
    tool=btn.dataset.tool; document.querySelectorAll('[data-tool]').forEach(b=>b.classList.toggle('button-primary',b===btn)); current=[];drawing=false;draw();
  }));
  document.getElementById('uaio-select-image').addEventListener('click',e=>{
    e.preventDefault();
    const frame=wp.media({title:(UAIOAdmin.strings.imageTitle||'Choose plan or image'),button:{text:(UAIOAdmin.strings.imageButton||'Use this image')},multiple:false,library:{type:'image'}});
    frame.on('select',()=>{
      const a=frame.state().get('selection').first().toJSON();
      if (zones.length && !window.confirm(UAIOAdmin.strings.changeImageConfirm||'Changing the plan will remove all drawn areas. Continue?')) return;
      zones=[]; current=[]; selected=-1; drawing=false; renderList();
      imageId.value=a.id;
      let src=(a.sizes&&a.sizes.large?a.sizes.large.url:a.url);
      stage.innerHTML='';
      const img=document.createElement('img');img.src=src;img.alt='';stage.appendChild(img);stage.appendChild(overlay);
      img.addEventListener('load',()=>{root.dataset.image=src;draw();});
      img.addEventListener('error',()=>{stage.innerHTML=''; const error=document.createElement('p'); error.className='uaio-empty'; error.textContent=UAIOAdmin.strings.imageLoadError||'The selected image could not be loaded. Please choose another image.'; stage.appendChild(error); stage.appendChild(overlay);});
    }); frame.open();
  });
  stage.addEventListener('click',e=>{
    if (e.target.closest('.uaio-zone')) { selected=parseInt(e.target.closest('.uaio-zone').dataset.index,10);draw();renderList();return; }
    if (tool!=='polygon' || !stage.querySelector('img')) return;
    if (e.detail>1) return;
    current.push(point(e));draw();
  });
  stage.addEventListener('dblclick',e=>{if(tool==='polygon'){e.preventDefault();finish();}});
  stage.addEventListener('pointerdown',e=>{
    if(tool!=='freehand'||!stage.querySelector('img'))return;
    drawing=true;current=[point(e)];lastFreehandPoint=current[0];stage.setPointerCapture(e.pointerId);draw();
  });
  stage.addEventListener('pointermove',e=>{
    if(!drawing||tool!=='freehand')return;
    const p=point(e);
    if(!lastFreehandPoint || Math.hypot(p.x-lastFreehandPoint.x,p.y-lastFreehandPoint.y)>=2.5){
      current.push(p);lastFreehandPoint=p;draw();
    }
  });
  function finishFreehand(){if(drawing&&tool==='freehand')finish();lastFreehandPoint=null;}
  function cancelFreehand(){if(drawing&&tool==='freehand'){drawing=false;current=[];draw();}lastFreehandPoint=null;}
  stage.addEventListener('pointerup',finishFreehand);
  stage.addEventListener('pointercancel',cancelFreehand);
  if (finishButton) finishButton.addEventListener('click',finish);
  document.getElementById('uaio-undo').addEventListener('click',()=>{if(current.length){current.pop();draw();}else if(zones.length){zones.pop();selected=-1;renderList();draw();}});
  document.getElementById('uaio-clear').addEventListener('click',()=>{if(window.confirm((window.UAIOAdmin&&UAIOAdmin.strings.confirmClear)||'Clear all areas?')){zones=[];current=[];selected=-1;renderList();draw();}});
  const pdfButton=document.getElementById('uaio-select-pdf');
  if(pdfButton){pdfButton.addEventListener('click',e=>{e.preventDefault();const frame=wp.media({title:(UAIOAdmin.strings.pdfTitle||'Choose PDF document'),button:{text:(UAIOAdmin.strings.attachPdf||'Attach PDF')},multiple:false,library:{type:'application/pdf'}});frame.on('select',()=>{const a=frame.state().get('selection').first().toJSON();document.getElementById('uaio-pdf-id').value=a.id;document.getElementById('uaio-pdf-name').textContent=a.filename||a.title||UAIOAdmin.strings.pdfAttached||'PDF attached';});frame.open();});}
  const img=stage.querySelector('img');
  if(img){img.addEventListener('load',draw);if(img.complete)draw();}
  renderList();
})(jQuery);
