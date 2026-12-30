(function(){
  var form=document.getElementById('gallery-upload-form');
  if(!form)return;
  var status=document.getElementById('gallery-upload-status');
  form.addEventListener('submit',function(e){
    e.preventDefault();
    status.textContent='Subiendo... no cierres esta página.';
    fetch('gallery-upload.php',{method:'POST',body:new FormData(form)})
      .then(function(r){return r.json();})
      .then(function(d){
        status.textContent=d.saved?('Listo: '+d.saved+' archivo(s) en la galería privada. Puedes subir más.'):'No se pudo subir: '+((d.errors||[]).join(' ')||'inténtalo otra vez.');
        if(d.saved)form.reset();
      })
      .catch(function(){status.textContent='No se pudo subir. Revisa la conexión e inténtalo otra vez.';});
  });
})();
