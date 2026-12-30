(function () {
  'use strict';
  var total = 25, page = 1, busy = false;
  var book = document.getElementById('flip-book');
  if (!book) return;
  var left = document.getElementById('flip-left'), right = document.getElementById('flip-right');
  var count = document.getElementById('flip-count'), bar = document.getElementById('flip-progress');
  var prev = document.getElementById('flip-prev'), next = document.getElementById('flip-next');
  function spread() { return window.innerWidth >= 760; }
  function src(n) { return 'manual-file.php?page=' + n; }
  function preload(n) { if (n >= 1 && n <= total) { var i = new Image(); i.src = src(n); } }
  function normalize() {
    if (spread() && page > 1 && page % 2 === 1) page -= 1;
    if (page < 1) page = 1; if (page > total) page = total;
  }
  function render() {
    normalize();
    var two = spread() && page > 1 && page < total;
    book.classList.toggle('spread', two);
    left.src = src(page);
    left.alt = 'Manual de Marca Hogar Que Sana, página ' + page;
    if (two) {
      right.src = src(page + 1);
      right.alt = 'Manual de Marca Hogar Que Sana, página ' + (page + 1);
      right.style.display = 'block';
      count.textContent = 'Páginas ' + page + '–' + (page + 1) + ' de ' + total;
    } else {
      right.removeAttribute('src'); right.style.display = 'none';
      count.textContent = 'Página ' + page + ' de ' + total;
    }
    bar.style.width = (Math.min(page + (two ? 1 : 0), total) / total * 100) + '%';
    prev.disabled = page <= 1;
    next.disabled = spread() ? page >= total - 1 && page !== 1 : page >= total;
    if (page === 1) next.disabled = false;
    preload(page + 2); preload(page + 3); preload(page - 1); preload(page - 2);
  }
  function go(dir) {
    if (busy) return;
    var step = spread() ? (page === 1 && dir > 0 ? 1 : 2) : 1;
    var target = page + dir * step;
    if (dir < 0 && spread() && page === 2) target = 1;
    if (target < 1 || target > total) return;
    busy = true;
    book.classList.add(dir > 0 ? 'turn-next' : 'turn-prev');
    setTimeout(function () {
      page = target; render();
      book.classList.remove('turn-next', 'turn-prev');
      busy = false;
    }, 320);
  }
  prev.addEventListener('click', function () { go(-1); });
  next.addEventListener('click', function () { go(1); });
  document.getElementById('flip-zone-prev').addEventListener('click', function () { go(-1); });
  document.getElementById('flip-zone-next').addEventListener('click', function () { go(1); });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'ArrowRight') go(1); else if (e.key === 'ArrowLeft') go(-1);
  });
  var tx = null;
  book.addEventListener('touchstart', function (e) { tx = e.touches[0].clientX; }, { passive: true });
  book.addEventListener('touchend', function (e) {
    if (tx === null) return;
    var dx = e.changedTouches[0].clientX - tx; tx = null;
    if (dx < -40) go(1); else if (dx > 40) go(-1);
  }, { passive: true });
  var rt;
  window.addEventListener('resize', function () { clearTimeout(rt); rt = setTimeout(render, 150); });
  render();
})();
