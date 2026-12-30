// Galerías públicas de Hogar Que Sana: solo muestra lo marcado público en el dashboard.
(function(){
  var grid=document.getElementById('galerias-grid');
  var empty=document.getElementById('galerias-vacio');
  if(!grid)return;
  fetch('/admin/api/gallery.php').then(function(r){return r.json();}).then(function(d){
    var items=(d&&d.gallery)||[];
    if(!items.length){if(empty)empty.hidden=false;return;}
    if(empty)empty.hidden=true;
    items.forEach(function(item){
      var fig=document.createElement('figure');fig.className='galeria-publica-card';
      if(item.kind==='video'){
        var v=document.createElement('video');v.src=item.url;v.controls=true;v.playsInline=true;v.preload='metadata';fig.appendChild(v);
      }else{
        var img=document.createElement('img');img.src=item.url;img.alt=item.title||'Galería Hogar Que Sana';img.loading='lazy';fig.appendChild(img);
      }
      var cap=document.createElement('figcaption');
      cap.textContent=(item.title||'')+(item.date?' · '+item.date:'');
      fig.appendChild(cap);grid.appendChild(fig);
    });
  }).catch(function(){if(empty)empty.hidden=false;});
})();
