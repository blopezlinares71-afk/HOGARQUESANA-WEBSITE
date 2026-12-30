(function () {
  'use strict';
  document.addEventListener('submit', function (event) {
    var form = event.target;
    var message = form.getAttribute('data-confirm');
    var autoBox = form.querySelector('input[name="auto_send"]');
    if (!message && autoBox && autoBox.checked) {
      message = form.getAttribute('data-confirm-auto');
    }
    if (message && !window.confirm(message)) {
      event.preventDefault();
    }
  });
  var logout = document.getElementById('logout-link');
  if (logout) {
    logout.addEventListener('click', function (event) {
      event.preventDefault();
      document.getElementById('logout-form').submit();
    });
  }
})();

// Vista previa en vivo de la plantilla, con el marco elegido.
(function () {
  'use strict';
  var titleInput = document.getElementById('tpl-title');
  var blocksInput = document.getElementById('tpl-blocks');
  var heroInput = document.getElementById('tpl-hero');
  var preview = document.getElementById('tpl-preview');
  if (!titleInput || !blocksInput || !preview) { return; }
  var frames = {
    'carta-clasica': {bg:'#efe6d2',page:'#fffdf7',border:'#d9cdb4',mastheadBg:'#123528',mastheadText:'#f7f1e5',mastheadSub:'#d9cdb4',accent:'#b98a2f',title:'#123528',text:'#2b2519',quote:'#6e2434',buttonBg:'#123528',buttonText:'#f7f1e5',footerBg:'#123528',footerText:'#f7f1e5',kicker:'LA CARTA DE LA CASA',hero:false,align:'center'},
    'masthead-verde': {bg:'#e9e2cf',page:'#fffdf7',border:'#b98a2f',mastheadBg:'#0b241a',mastheadText:'#f7f1e5',mastheadSub:'#c9b98a',accent:'#b98a2f',title:'#0b241a',text:'#2b2519',quote:'#123528',buttonBg:'#b98a2f',buttonText:'#0b241a',footerBg:'#0b241a',footerText:'#f7f1e5',kicker:'HOGAR QUE SANA · EDICIÓN DE LA CASA',hero:false,align:'center'},
    'salvia-dorado': {bg:'#eef0e4',page:'#fffef8',border:'#cfd6bd',mastheadBg:'#aebfa3',mastheadText:'#123528',mastheadSub:'#33473a',accent:'#b98a2f',title:'#123528',text:'#33302a',quote:'#5c6e52',buttonBg:'#5c6e52',buttonText:'#fffef8',footerBg:'#123528',footerText:'#f7f1e5',kicker:'LA CARTA DE LA CASA',hero:false,align:'center'},
    'vino-editorial': {bg:'#f0e4dd',page:'#fffaf5',border:'#d8bfae',mastheadBg:'#6e2434',mastheadText:'#f7f1e5',mastheadSub:'#e3c3b8',accent:'#b98a2f',title:'#6e2434',text:'#33241f',quote:'#6e2434',buttonBg:'#6e2434',buttonText:'#f7f1e5',footerBg:'#4c1622',footerText:'#f7f1e5',kicker:'CARTAS QUE SANAN',hero:false,align:'center'},
    'portada-revista': {bg:'#efe6d2',page:'#fffdf7',border:'#d9cdb4',mastheadBg:'#123528',mastheadText:'#f7f1e5',mastheadSub:'#d9cdb4',accent:'#b98a2f',title:'#123528',text:'#2b2519',quote:'#6e2434',buttonBg:'#123528',buttonText:'#f7f1e5',footerBg:'#123528',footerText:'#f7f1e5',kicker:'PORTADA · HOGAR QUE SANA',hero:true,align:'left'},
    'minimalista-luminosa': {bg:'#f7f3ea',page:'#ffffff',border:'#e4dcc9',mastheadBg:'#ffffff',mastheadText:'#123528',mastheadSub:'#8a7a5c',accent:'#b98a2f',title:'#123528',text:'#3a352c',quote:'#6e2434',buttonBg:'#ffffff',buttonText:'#123528',footerBg:'#f7f3ea',footerText:'#123528',kicker:'LA CARTA DE LA CASA',hero:false,align:'left'}
  };
  function esc(text) {
    return text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }
  function currentFrame() {
    var checked = document.querySelector('input[name="frame"]:checked');
    return frames[checked ? checked.value : 'carta-clasica'] || frames['carta-clasica'];
  }
  function render() {
    var f = currentFrame();
    var serif = "Georgia,'Times New Roman',serif";
    var html = '<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" '
      + 'bgcolor="' + f.page + '" style="width:600px;max-width:100%;margin:0 auto;border:1px solid ' + f.border + '">';
    html += '<tr><td align="' + f.align + '" bgcolor="' + f.mastheadBg + '" style="padding:34px 44px 26px;border-bottom:4px solid ' + f.accent + '">'
      + '<div style="font-family:Arial,sans-serif;font-size:10px;letter-spacing:5px;color:' + f.accent + '">' + f.kicker + '</div>'
      + '<div style="font-family:' + serif + ';font-size:38px;color:' + f.mastheadText + ';padding-top:10px">Hogar Que Sana</div>'
      + '<div style="font-family:' + serif + ';font-size:15px;font-style:italic;color:' + f.mastheadSub + ';padding-top:6px">por Betty López</div></td></tr>';
    var heroUrl = heroInput ? heroInput.value.trim() : '';
    if (f.hero && /^https:\/\//i.test(heroUrl)) {
      html += '<tr><td style="padding:0"><img src="' + esc(heroUrl) + '" alt="" style="display:block;width:100%;height:auto"></td></tr>'
        + '<tr><td height="4" bgcolor="' + f.accent + '" style="font-size:0;line-height:0">&nbsp;</td></tr>';
    } else if (f.hero) {
      html += '<tr><td align="center" style="background:linear-gradient(135deg,#aebfa3,#efe6d2);color:#123528;padding:44px 20px;font-family:Arial,sans-serif;font-size:11px;letter-spacing:3px;text-transform:uppercase">Imagen de portada</td></tr>';
    }
    html += '<tr><td style="padding:36px 44px 6px"><h1 style="margin:0;font-family:' + serif
      + ';font-size:34px;font-weight:normal;color:' + f.title + '">' + esc(titleInput.value) + '</h1>'
      + '<div style="width:72px;height:3px;background:' + f.accent + ';margin-top:12px"></div></td></tr>';
    blocksInput.value.split(/\r?\n/).forEach(function (line) {
      line = line.trim();
      if (!line) { return; }
      var upper = line.toUpperCase();
      if (upper.indexOf('CITA:') === 0) {
        html += '<tr><td style="padding:10px 44px"><div style="border-left:3px solid ' + f.accent + ';padding-left:20px;'
          + 'font-family:' + serif + ';font-size:21px;font-style:italic;color:' + f.quote + '">'
          + esc(line.slice(5).trim().replace(/\{\{nombre\}\}/g, 'Betty')) + '</div></td></tr>';
      } else if (upper.indexOf('BOTON:') === 0 || upper.indexOf('BOTÓN:') === 0) {
        var label = line.slice(line.indexOf(':') + 1).split('|')[0].trim();
        html += '<tr><td align="center" style="padding:16px 44px"><span style="display:inline-block;'
          + 'background:' + f.buttonBg + ';border:1px solid ' + f.accent + ';padding:15px 34px;font-family:Arial,sans-serif;'
          + 'font-size:12px;letter-spacing:3px;text-transform:uppercase;color:' + f.buttonText + '">'
          + esc(label) + '</span></td></tr>';
      } else if (upper.indexOf('IMAGEN:') === 0) {
        var parts = line.slice(7).split('|');
        var url = (parts[0] || '').trim();
        if (/^https:\/\//i.test(url)) {
          html += '<tr><td style="padding:14px 44px"><img src="' + esc(url) + '" alt="'
            + esc((parts[1] || '').trim()) + '" style="display:block;width:100%;height:auto;border:1px solid ' + f.border + '"></td></tr>';
        }
      } else if (upper === 'DIVISOR') {
        html += '<tr><td align="center" style="padding:18px 44px;color:' + f.accent + ';letter-spacing:8px">&#10022; &#10022; &#10022;</td></tr>';
      } else {
        var text = upper.indexOf('P:') === 0 ? line.slice(2).trim() : line;
        html += '<tr><td style="padding:8px 44px;font-family:' + serif + ';font-size:17px;line-height:1.75;color:' + f.text + '">'
          + esc(text.replace(/\{\{nombre\}\}/g, 'Betty')) + '</td></tr>';
      }
    });
    html += '<tr><td style="padding:22px 44px 34px;font-family:' + serif + ';font-size:17px;color:' + f.text + '">'
      + 'Con cariño,<br><span style="font-size:22px;font-style:italic;color:' + f.quote + '">Betty</span></td></tr>';
    html += '<tr><td align="center" bgcolor="' + f.footerBg + '" style="padding:26px 44px;border-top:4px solid ' + f.accent + ';'
      + 'font-family:Arial,sans-serif;font-size:11px;letter-spacing:2px;color:' + f.footerText + '">'
      + 'LA CASA · EPISODIOS · MÚSICA · INSTAGRAM'
      + '<div style="letter-spacing:0;padding-top:14px;opacity:.8">Darme de baja</div></td></tr>';
    html += '</table>';
    preview.innerHTML = html;
    preview.parentElement.style.background = f.bg;
  }
  titleInput.addEventListener('input', render);
  blocksInput.addEventListener('input', render);
  if (heroInput) { heroInput.addEventListener('input', render); }
  document.querySelectorAll('input[name="frame"]').forEach(function (radio) {
    radio.addEventListener('change', render);
  });
  render();
})();

// Menú lateral desplegable en móvil.
(function () {
  'use strict';
  var toggle = document.getElementById('menu-toggle');
  if (!toggle) { return; }
  function close() {
    document.body.classList.remove('menu-open');
    toggle.setAttribute('aria-expanded', 'false');
  }
  toggle.addEventListener('click', function () {
    var open = document.body.classList.toggle('menu-open');
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
  });
  document.querySelectorAll('.sidebar a').forEach(function (link) {
    link.addEventListener('click', close);
  });
  document.addEventListener('click', function (event) {
    if (document.body.classList.contains('menu-open')
        && !event.target.closest('.sidebar')
        && !event.target.closest('#menu-toggle')) {
      close();
    }
  });
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') { close(); }
  });
})();

// Vista previa de la portada del producto al subir o pegar URL.
(function () {
  'use strict';
  var file = document.getElementById('cover-file');
  var url = document.getElementById('cover-url');
  var preview = document.getElementById('cover-preview');
  var empty = document.getElementById('cover-preview-empty');
  if (!preview || (!file && !url)) { return; }
  function show(src) {
    if (!src) { return; }
    preview.src = src;
    preview.hidden = false;
    if (empty) { empty.hidden = true; }
  }
  if (file) {
    file.addEventListener('change', function () {
      if (file.files && file.files[0]) { show(URL.createObjectURL(file.files[0])); }
    });
  }
  if (url) {
    url.addEventListener('input', function () {
      var value = url.value.trim();
      if (/^https:\/\//i.test(value)) { show(value); }
    });
  }
})();

// Galería privada: ver foto grande
(function(){
  var box=document.getElementById('gallery-lightbox');
  if(!box)return;
  var img=document.getElementById('gallery-lightbox-img');
  var title=document.getElementById('gallery-lightbox-title');
  document.querySelectorAll('[data-gallery-open]').forEach(function(btn){
    btn.addEventListener('click',function(){
      img.src=btn.getAttribute('data-gallery-open');
      img.alt=btn.getAttribute('data-gallery-title')||'Foto de mamá';
      title.textContent=btn.getAttribute('data-gallery-title')||'';
      box.hidden=false;
    });
  });
  function close(){box.hidden=true;img.removeAttribute('src');}
  document.getElementById('gallery-lightbox-close').addEventListener('click',close);
  box.addEventListener('click',function(e){if(e.target===box)close();});
  document.addEventListener('keydown',function(e){if(e.key==='Escape'&&!box.hidden)close();});
})();

document.querySelectorAll('[data-confirm]').forEach(function(f){
  f.addEventListener('submit',function(e){if(!confirm(f.getAttribute('data-confirm')))e.preventDefault();});
});
document.querySelectorAll('[data-select-on-click]').forEach(function(i){
  i.addEventListener('click',function(){i.select();});
});

// Galería privada: copiar enlace
(function(){
  var btn=document.getElementById('gallery-copy-url');
  var input=document.getElementById('gallery-upload-url');
  var status=document.getElementById('gallery-copy-status');
  if(!btn||!input)return;
  btn.addEventListener('click',function(){
    function done(){ if(status)status.textContent='Enlace privado copiado.'; }
    if(navigator.clipboard&&navigator.clipboard.writeText){
      navigator.clipboard.writeText(input.value).then(done,function(){input.select();document.execCommand('copy');done();});
    }else{ input.select(); document.execCommand('copy'); done(); }
  });
})();

// Galerías: copiar enlace por perfil
document.querySelectorAll('[data-copy-target]').forEach(function(btn){
  btn.addEventListener('click',function(){
    var input=document.getElementById(btn.getAttribute('data-copy-target'));
    if(!input)return;
    var status=document.getElementById('gallery-copy-'+btn.getAttribute('data-copy-target').replace('gallery-url-',''));
    function done(){ if(status)status.textContent='Enlace privado copiado.'; }
    if(navigator.clipboard&&navigator.clipboard.writeText){
      navigator.clipboard.writeText(input.value).then(done,function(){input.select();document.execCommand('copy');done();});
    }else{ input.select(); document.execCommand('copy'); done(); }
  });
});
