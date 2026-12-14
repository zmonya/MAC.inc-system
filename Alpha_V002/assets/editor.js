// The website editor: click to edit, drag to reorder, drop pictures. Every change is saved at once.
document.addEventListener('DOMContentLoaded', function () {
  var editor = document.querySelector('.editor');
  if (!editor) return;
  var note = editor.querySelector('.saved'), queue = Promise.resolve(), waiting = 0;

  function status(text, bad) { note.textContent = text; note.classList.toggle('bad', !!bad); }
  // Changes are sent one after another, so they arrive in the order they were made.
  function send(action, data, files) {
    waiting++;
    status('Saving…');
    var job = queue.then(function () {
      var form = new FormData();
      form.append('action', action); form.append('csrf', editor.getAttribute('data-csrf')); form.append('ajax', '1');
      Object.keys(data || {}).forEach(function (k) { form.append(k, data[k]); });
      (files || []).forEach(function (f) { form.append('photos[]', f); });
      return fetch('index.php', { method: 'POST', body: form, credentials: 'same-origin' }).then(function (r) { return r.json(); });
    }).then(function (answer) {
      if (!answer.ok) throw new Error(answer.message);
      waiting--;
      if (!waiting) status('Saved ✓');
      return true;
    }).catch(function (e) {
      waiting--;
      status(e instanceof SyntaxError || e instanceof TypeError ? 'Not saved. Check the internet connection or the picture size, then reload.' : 'Not saved: ' + e.message, true);
      return false;
    });
    queue = job;
    return job;
  }
  function reload(ok) { if (ok) queue.then(function () { location.reload(); }); }
  window.addEventListener('beforeunload', function (e) { if (waiting) { e.preventDefault(); e.returnValue = ''; } });

  editor.querySelectorAll('.ed').forEach(function (el) {
    var before = el.textContent, oneLine = el.tagName !== 'P';
    el.addEventListener('focus', function () { before = el.textContent; });
    el.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' && oneLine) { e.preventDefault(); el.blur(); }
      if (e.key === 'Escape') { el.textContent = before; el.blur(); }
    });
    el.addEventListener('paste', function (e) {
      e.preventDefault();
      var text = (e.clipboardData || window.clipboardData).getData('text');
      document.execCommand('insertText', false, oneLine ? text.replace(/\s+/g, ' ') : text);
    });
    el.addEventListener('blur', function () {
      var value = el.innerText.replace(/ /g, ' ').trim();
      if (value === before.trim()) return;
      var d = el.dataset, field = d.field;
      var data = { target: d.target, field: field, id: d.id, value: value };
      var old = before;
      send('edit_text', data).then(function (ok) {
        if (!ok) { el.textContent = old; return; }
        if (d.target === 'section') editor.querySelector('.menuedit [data-id="' + field + '"] a').textContent = value;
      });
    });
  });
  editor.querySelectorAll('[data-color]').forEach(function (input) {
    input.addEventListener('change', function () {
      var key = input.getAttribute('data-color');
      send('edit_text', { target: 'setting', field: key, value: input.value }).then(function (ok) {
        if (ok) document.documentElement.style.setProperty({ accent: '--red', night_bg: '--nightbg', day_bg: '--daybg' }[key], input.value);
      });
    });
  });

  editor.addEventListener('click', function (e) {
    var b = e.target.closest('[data-do]');
    if (b) {
      if (b.hasAttribute('data-confirm') && !window.confirm(b.getAttribute('data-confirm'))) return;
      var data = {};
      ['id', 'key', 'kind'].forEach(function (k) { if (b.dataset[k]) data[k] = b.dataset[k]; });
      b.disabled = true;
      send(b.getAttribute('data-do'), data).then(function (ok) { b.disabled = false; reload(ok); });
    }
    var move = e.target.closest('[data-move]');
    if (move) {
      var card = move.closest('[data-id].card'), list = card.parentElement;
      var other = move.getAttribute('data-move') === '1' ? card.nextElementSibling : card.previousElementSibling;
      if (!other) return;
      list.insertBefore(card, move.getAttribute('data-move') === '1' ? other.nextSibling : other);
      saveOrder(list);
    }
  });

  function ids(list) { return Array.prototype.map.call(list.children, function (c) { return c.getAttribute('data-id'); }); }
  function saveOrder(list) { send('reorder', { kind: list.getAttribute('data-sort'), ids: JSON.stringify(ids(list)) }); }

  // Dragging works with a mouse and with a finger.
  editor.addEventListener('pointerdown', function (e) {
    var handle = e.target.closest('[data-handle]');
    if (!handle || e.button > 0) return;
    var item = handle;
    while (item.parentElement && !item.parentElement.classList.contains('sortable')) item = item.parentElement;
    var list = item.parentElement;
    if (!list) return;
    e.preventDefault();
    var start = ids(list).join();
    item.classList.add('dragging');
    function move(ev) {
      if (ev.clientY < 70) window.scrollBy(0, -14);
      if (ev.clientY > window.innerHeight - 70) window.scrollBy(0, 14);
      var over = document.elementFromPoint(ev.clientX, ev.clientY);
      while (over && over.parentElement !== list) over = over.parentElement;
      if (!over || over === item) return;
      var after = Array.prototype.indexOf.call(list.children, over) > Array.prototype.indexOf.call(list.children, item);
      list.insertBefore(item, after ? over.nextSibling : over);
    }
    function end() {
      document.removeEventListener('pointermove', move);
      document.removeEventListener('pointerup', end);
      document.removeEventListener('pointercancel', end);
      item.classList.remove('dragging');
      if (ids(list).join() !== start) saveOrder(list);
    }
    document.addEventListener('pointermove', move);
    document.addEventListener('pointerup', end);
    document.addEventListener('pointercancel', end);
  });

  editor.addEventListener('change', function (e) {
    var input = e.target;
    if (input.type !== 'file' || !input.files.length) return;
    var zone = input.closest('[data-drop]'), kind = zone.getAttribute('data-kind');
    var files = Array.prototype.slice.call(input.files, 0, 10), logo = kind === 'logo';
    var label = zone.querySelector('span'), first = label.textContent;
    // Crop first, then upload.
    window.cropPictures(files, logo ? 'logo' : 'website').then(function (ready) {
      input.value = '';
      if (!ready) return false;
      label.textContent = 'Uploading…';
      return send('photo_add', { kind: kind, ref: zone.getAttribute('data-ref') }, ready).then(function (ok) { if (!ok) label.textContent = first; return ok; });
    }).then(reload);
  });
});
