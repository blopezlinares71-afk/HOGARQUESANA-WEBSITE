(function () {
  'use strict';
  document.addEventListener('submit', function (event) {
    var form = event.target;
    var message = form.getAttribute('data-confirm');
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
