// Public website: each menu section is shown as numbered pages that fit the screen.
document.addEventListener('DOMContentLoaded', function () {
  if (!document.body.classList.contains('site')) return;
  var views = Array.prototype.slice.call(document.querySelectorAll('.view')), pager = document.querySelector('.pager');
  var links = document.querySelectorAll('a[data-sec]');
  var current = 'home', page = 1, total = 1;

  function show() {
    var view = document.getElementById('sec-' + current);
    if (!view) { current = 'home'; view = document.getElementById('sec-home'); }
    views.forEach(function (v) { v.hidden = v !== view; });
    var box = view.querySelector('.cards'), cards = Array.prototype.slice.call(box.children), width = window.innerWidth;
    var home = view.hasAttribute('data-home'), wide = width >= 900;
    var per = home ? 1 : width >= 1250 ? 3 : width >= 700 ? 2 : 1;
    // On a phone the headline gets page 1 to itself and each pinned card follows.
    var extra = home && !wide ? 1 : 0;
    total = Math.max(1, Math.ceil(cards.length / per) + extra);
    page = Math.min(Math.max(1, page), total);
    box.style.setProperty('--per', per);
    cards.forEach(function (card, i) { card.hidden = Math.floor(i / per) + 1 + extra !== page; });
    if (home) {
      view.querySelector('.hero').hidden = !wide && page !== 1;
      box.hidden = !wide && page === 1;
    }
    links.forEach(function (a) {
      if (a.getAttribute('data-sec') === current) a.setAttribute('aria-current', 'page'); else a.removeAttribute('aria-current');
    });
    pager.textContent = '';
    function add(label, to, name) {
      var b = document.createElement('button');
      b.type = 'button'; b.textContent = label; b.disabled = to < 1 || to > total;
      b.setAttribute('aria-label', name);
      if (to === page && /^\d+$/.test(label)) b.setAttribute('aria-current', 'page');
      b.addEventListener('click', function () { go(current, to); });
      pager.appendChild(b);
    }
    add('‹', page - 1, 'Previous page');
    for (var n = 1; n <= total; n++) add(String(n), n, 'Page ' + n);
    add('›', page + 1, 'Next page');
  }
  function go(section, to) {
    current = section; page = to;
    history.replaceState(null, '', '#' + current + (page > 1 ? '-' + page : ''));
    show();
  }
  function fromAddress() {
    var m = /^#([a-z0-9]+)(?:-(\d+))?$/.exec(location.hash);
    current = m ? m[1] : 'home'; page = m && m[2] ? Number(m[2]) : 1;
    show();
  }
  links.forEach(function (a) { a.addEventListener('click', function (e) { e.preventDefault(); go(a.getAttribute('data-sec'), 1); }); });
  window.addEventListener('hashchange', fromAddress);
  window.addEventListener('resize', show);
  document.addEventListener('keydown', function (e) {
    if (document.querySelector('dialog[open]') || /INPUT|TEXTAREA|SELECT/.test(e.target.tagName)) return;
    if (e.key === 'ArrowRight' && page < total) go(current, page + 1);
    if (e.key === 'ArrowLeft' && page > 1) go(current, page - 1);
  });
  var startX = null, startY = 0;
  var stage = document.querySelector('.stage');
  stage.addEventListener('touchstart', function (e) { startX = e.touches[0].clientX; startY = e.touches[0].clientY; }, { passive: true });
  stage.addEventListener('touchend', function (e) {
    if (startX === null || document.querySelector('dialog[open]')) return;
    var dx = e.changedTouches[0].clientX - startX, dy = e.changedTouches[0].clientY - startY;
    startX = null;
    if (Math.abs(dx) > 60 && Math.abs(dx) > 2 * Math.abs(dy)) {
      if (dx < 0 && page < total) go(current, page + 1);
      if (dx > 0 && page > 1) go(current, page - 1);
    }
  }, { passive: true });
  fromAddress();
  var flash = document.querySelector('.stage > .flash.ok');
  if (flash) setTimeout(function () { flash.remove(); }, 6000);
});
