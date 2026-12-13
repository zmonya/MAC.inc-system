// Night is the default. The day/night choice is remembered in this browser.
(function () {
  var root = document.documentElement, theme = 'night';
  try { theme = localStorage.getItem('theme') || theme; } catch (e) {}
  root.setAttribute('data-theme', theme);
  document.addEventListener('DOMContentLoaded', function () {
    var b = document.getElementById('theme');
    if (b) {
      var label = function () { b.textContent = root.getAttribute('data-theme') === 'day' ? 'Night mode' : 'Day mode'; };
      b.addEventListener('click', function () {
        var next = root.getAttribute('data-theme') === 'day' ? 'night' : 'day';
        root.setAttribute('data-theme', next);
        try { localStorage.setItem('theme', next); } catch (e) {}
        label();
      });
      label();
    }
    // Pop-up windows.
    document.addEventListener('click', function (e) {
      var open = e.target.closest('[data-open]');
      if (open) document.getElementById(open.getAttribute('data-open')).showModal();
      var close = e.target.closest('[data-close]');
      if (close) close.closest('dialog').close();
    });
    // Attendance sheet: mark changed cells and send only those.
    function cellChanged(el) {
      el.classList.toggle('changed', el.value !== el.getAttribute('data-orig'));
      if (el.tagName === 'SELECT') el.classList.toggle('x', el.value === 'X');
    }
    document.addEventListener('input', function (e) { if (e.target.hasAttribute('data-k')) cellChanged(e.target); });
    document.addEventListener('change', function (e) { if (e.target.hasAttribute('data-k')) cellChanged(e.target); });
    // Stop double submits and ask before risky actions.
    document.addEventListener('submit', function (e) {
      var form = e.target, btn = e.submitter;
      if (btn && btn.getAttribute('data-confirm') && !window.confirm(btn.getAttribute('data-confirm'))) { e.preventDefault(); return; }
      if (form.method !== 'post') return;
      if (form.classList.contains('sheetform')) {
        var changes = {}, count = 0;
        form.querySelectorAll('[data-k]').forEach(function (el) {
          if (el.value !== el.getAttribute('data-orig') || el.validity.badInput) { changes[el.getAttribute('data-k')] = el.value; count++; }
        });
        if (!count) { e.preventDefault(); window.alert('Nothing was changed.'); return; }
        form.querySelector('[name=changes]').value = JSON.stringify(changes);
      }
      if (form.getAttribute('data-sent')) { e.preventDefault(); return; }
      form.setAttribute('data-sent', '1');
    });
    window.addEventListener('pageshow', function () {
      document.querySelectorAll('form[data-sent]').forEach(function (f) { f.removeAttribute('data-sent'); });
    });
  });
})();
