/*
  Hogar Que Sana — analytics propio, ligero y sin cookies de terceros.
  Pegar antes de </body> en la página:
  <script src="/admin/analytics.js" defer></script>

  Registra pageview y clics en enlaces a Amazon (amazon.com / a.co).
  Para atribuir el clic a un producto, añade data-product="Nombre" al enlace.
  Si Betty guarda un Measurement ID de GA4 en el admin, este script lo carga.
*/
(function () {
  'use strict';

  var script = document.currentScript;
  var base = '/admin/';
  if (script && script.src) {
    base = script.src.replace(/analytics\.js(?:\?.*)?$/, '');
  }
  var trackUrl = base + 'track.php';
  var settingsUrl = base + 'api/settings.php';

  function send(payload) {
    var body = JSON.stringify(payload);
    if (navigator.sendBeacon) {
      var blob = new Blob([body], { type: 'application/json' });
      if (navigator.sendBeacon(trackUrl, blob)) {
        return;
      }
    }
    fetch(trackUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: body,
      keepalive: true,
      credentials: 'omit'
    }).catch(function () {});
  }

  send({
    type: 'pageview',
    path: window.location.pathname,
    referrer: document.referrer || ''
  });

  document.addEventListener('click', function (event) {
    var link = event.target.closest ? event.target.closest('a[href]') : null;
    if (!link) {
      return;
    }
    var href = link.href || '';
    var isAmazon = /(^|\.)amazon\.[a-z.]+$/i.test(link.hostname || '') ||
      (link.hostname || '').toLowerCase() === 'a.co';
    if (!isAmazon) {
      return;
    }
    send({
      type: 'amazon_click',
      path: window.location.pathname,
      product: link.getAttribute('data-product') || link.textContent.trim().slice(0, 160),
      referrer: document.referrer || ''
    });
  }, true);

  fetch(settingsUrl, { credentials: 'omit' })
    .then(function (response) { return response.json(); })
    .then(function (settings) {
      var gaId = settings && settings.ga_measurement_id;
      if (!gaId || !/^(G|GTM)-[A-Z0-9]+$/i.test(gaId)) {
        return;
      }
      var tag = document.createElement('script');
      tag.async = true;
      tag.src = 'https://www.googletagmanager.com/' + (/^GTM-/i.test(gaId) ? 'gtm.js?id=' : 'gtag/js?id=') + encodeURIComponent(gaId);
      document.head.appendChild(tag);
      window.dataLayer = window.dataLayer || [];
      window.gtag = function () { window.dataLayer.push(arguments); };
      window.gtag('js', new Date());
      if (!/^GTM-/i.test(gaId)) { window.gtag('config', gaId); }
    })
    .catch(function () {});
})();
