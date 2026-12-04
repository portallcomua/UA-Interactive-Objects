document.addEventListener('DOMContentLoaded',function(){
  document.querySelectorAll('[data-uaio-map]').forEach(function(map){
    var tooltip=map.querySelector('.uaio-tooltip');
    var hotspots=map.querySelectorAll('.uaio-hotspot');
    function show(anchor,x,y){
      if(!tooltip)return;
      var text=anchor.getAttribute('data-tooltip')||anchor.getAttribute('aria-label')||'';
      if(!text)return;
      tooltip.textContent=text;
      tooltip.classList.add('is-visible');
      tooltip.setAttribute('aria-hidden','false');
      var rect=map.getBoundingClientRect();
      var px=(typeof x==='number'?x-rect.left:rect.width/2);
      var py=(typeof y==='number'?y-rect.top:rect.height/2);
      tooltip.style.left=Math.max(8,Math.min(rect.width-8,px))+'px';
      tooltip.style.top=Math.max(8,Math.min(rect.height-8,py))+'px';
    }
    function hide(){
      if(!tooltip)return;
      tooltip.classList.remove('is-visible');
      tooltip.setAttribute('aria-hidden','true');
    }
    hotspots.forEach(function(anchor){
      anchor.addEventListener('pointerenter',function(e){show(anchor,e.clientX,e.clientY);});
      anchor.addEventListener('pointermove',function(e){show(anchor,e.clientX,e.clientY);});
      anchor.addEventListener('pointerleave',hide);
      anchor.addEventListener('focus',function(){anchor.classList.add('is-active');show(anchor);});
      anchor.addEventListener('blur',function(){anchor.classList.remove('is-active');hide();});
    });
  });
});