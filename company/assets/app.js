// Night is the default. The day/night choice is remembered in this browser.
(function () {
  var root = document.documentElement, theme = 'night';
  try { theme = localStorage.getItem('theme') || theme; } catch (e) {}
  root.setAttribute('data-theme', theme);
  root.classList.add('js');

  // Makes a picture small before it is sent, so uploads are fast and fit the server's limit.
  window.shrinkPicture = function (file, max, png) {
    return new Promise(function (done) {
      if (!/^image\/(jpeg|png)$/.test(file.type)) return done(file);
      var img = new Image(), url = URL.createObjectURL(file);
      img.onload = function () {
        var scale = Math.min(1, max / Math.max(img.width, img.height));
        if (scale === 1 && file.size < 900000) { URL.revokeObjectURL(url); return done(file); }
        var c = document.createElement('canvas');
        c.width = Math.max(1, Math.round(img.width * scale)); c.height = Math.max(1, Math.round(img.height * scale));
        var g = c.getContext('2d');
        if (!png) { g.fillStyle = '#fff'; g.fillRect(0, 0, c.width, c.height); }
        g.drawImage(img, 0, 0, c.width, c.height);
        URL.revokeObjectURL(url);
        c.toBlob(function (b) { done(b ? new File([b], png ? 'picture.png' : 'picture.jpg', { type: b.type }) : file); }, png ? 'image/png' : 'image/jpeg', 0.85);
      };
      img.onerror = function () { URL.revokeObjectURL(url); done(file); };
      img.src = url;
    });
  };

  document.addEventListener('DOMContentLoaded', function () {
    var b = document.getElementById('theme');
    if (b) b.addEventListener('click', function () {
      var next = root.getAttribute('data-theme') === 'day' ? 'night' : 'day';
      root.setAttribute('data-theme', next);
      try { localStorage.setItem('theme', next); } catch (e) {}
    });

    var zoom, zoomList = [], zoomAt = 0;
    function showZoom(i) {
      zoomAt = (i + zoomList.length) % zoomList.length;
      zoom.querySelector('img').src = zoomList[zoomAt];
      zoom.querySelectorAll('[data-step]').forEach(function (x) { x.hidden = zoomList.length < 2; });
    }
    function openZoom(img) {
      if (!zoom) {
        zoom = document.createElement('dialog');
        zoom.className = 'zoom';
        zoom.innerHTML = '<img alt=""><div class="actions"><button type="button" data-step="-1">&#8249; Back</button><button type="button" data-close>Close</button><button type="button" data-step="1">Next &#8250;</button></div>';
        document.body.appendChild(zoom);
      }
      var group = Array.prototype.slice.call(img.parentElement.querySelectorAll('img[data-zoom]'));
      zoomList = group.map(function (x) { return x.getAttribute('src'); });
      zoom.showModal();
      showZoom(group.indexOf(img));
    }

    document.addEventListener('click', function (e) {
      var t = e.target;
      var menu = t.closest('[data-menu]');
      if (menu) menu.setAttribute('aria-expanded', document.body.classList.toggle('menu-open'));
      else if (t.closest('header.side nav a')) document.body.classList.remove('menu-open');
      var open = t.closest('[data-open]');
      if (open) document.getElementById(open.getAttribute('data-open')).showModal();
      var close = t.closest('[data-close]');
      if (close) close.closest('dialog').close();
      if (t.matches('img[data-zoom]')) openZoom(t);
      var step = t.closest('[data-step]');
      if (step) showZoom(zoomAt + Number(step.getAttribute('data-step')));
      // Picture slider on a card.
      var arrow = t.closest('[data-slider] .prev, [data-slider] .next');
      if (arrow) {
        var s = arrow.parentElement, imgs = s.querySelectorAll('img'), now = 0;
        imgs.forEach(function (im, i) { if (!im.hidden) now = i; });
        var to = (now + (arrow.classList.contains('next') ? 1 : -1) + imgs.length) % imgs.length;
        imgs.forEach(function (im, i) { im.hidden = i !== to; });
        s.querySelector('.count').textContent = (to + 1) + ' / ' + imgs.length;
      }
      var add = t.closest('[data-addline]');
      if (add) {
        var box = add.parentElement.querySelector('[data-lines]'), line = box.lastElementChild.cloneNode(true);
        line.querySelectorAll('input,select').forEach(function (x) { x.value = ''; });
        box.appendChild(line);
      }
      var shot = t.closest('[data-shot]');
      if (shot) saveImage(shot);
    });

    // Drop pictures onto a box (the website editor handles its own boxes).
    ['dragover', 'dragleave', 'drop'].forEach(function (type) {
      document.addEventListener(type, function (e) {
        var zone = e.target.closest && e.target.closest('[data-drop]');
        if (!zone) { if (type !== 'dragleave' && e.dataTransfer && Array.prototype.indexOf.call(e.dataTransfer.types, 'Files') > -1) e.preventDefault(); return; }
        e.preventDefault();
        zone.classList.toggle('over', type === 'dragover');
        if (type === 'drop' && e.dataTransfer.files.length) {
          var input = zone.querySelector('input'), dt = new DataTransfer();
          Array.prototype.slice.call(e.dataTransfer.files, 0, input.multiple ? 10 : 1).forEach(function (f) { dt.items.add(f); });
          input.files = dt.files;
          input.dispatchEvent(new Event('change', { bubbles: true }));
        }
      });
    });
    document.addEventListener('change', function (e) {
      var input = e.target;
      if (input.type !== 'file' || !input.files.length || input.closest('.editor')) return;
      var form = input.form, files = Array.prototype.slice.call(input.files);
      if (files.length > 10) { window.alert('Add at most 10 pictures at a time. You can add more after saving.'); files = files.slice(0, 10); }
      if (form) form.setAttribute('data-busy', '1');
      Promise.all(files.map(function (f) { return window.shrinkPicture(f, 1600, false); })).then(function (small) {
        var dt = new DataTransfer();
        small.forEach(function (f) { dt.items.add(f); });
        input.files = dt.files;
        var zone = input.closest('[data-drop]');
        if (zone) zone.querySelector('span').textContent = small.length + (small.length === 1 ? ' picture ready' : ' pictures ready');
        if (form) form.removeAttribute('data-busy');
      });
    });

    // Attendance sheet: mark changed cells and send only those.
    function cellChanged(el) {
      el.classList.toggle('changed', el.value !== el.getAttribute('data-orig'));
      if (el.tagName === 'SELECT') el.classList.toggle('x', el.value === 'X');
    }
    document.addEventListener('input', function (e) { if (e.target.hasAttribute('data-k')) cellChanged(e.target); });
    document.addEventListener('change', function (e) {
      var el = e.target;
      if (el.hasAttribute('data-k')) cellChanged(el);
      // Normal, double or triple pay for everyone who worked that day.
      if (el.classList.contains('dayall') && el.value) {
        var mult = el.value, end = '|day|' + el.getAttribute('data-day');
        el.closest('table').querySelectorAll('select[data-k$="' + end + '"]').forEach(function (cell) {
          var base = cell.value.split('x')[0];
          if (base !== '1' && base !== '0.5') return;
          cell.value = mult === '1' ? base : base + 'x' + mult;
          cellChanged(cell);
        });
        el.value = '';
      }
    });
    // Stop double submits and ask before risky actions.
    document.addEventListener('submit', function (e) {
      var form = e.target, btn = e.submitter;
      if (btn && btn.getAttribute('data-confirm') && !window.confirm(btn.getAttribute('data-confirm'))) { e.preventDefault(); return; }
      if (form.method !== 'post') return;
      if (form.getAttribute('data-busy')) { e.preventDefault(); window.alert('The pictures are still being prepared. Press the button again in a moment.'); return; }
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

  // Draws the weekly sheet as it looks on screen and saves it as a PNG picture.
  function saveImage(button) {
    var table = button.closest('.actions').previousElementSibling.querySelector('table');
    var logo = new Image();
    logo.onload = function () { draw(logo); };
    logo.onerror = function () { draw(null); };
    var icon = document.querySelector('link[rel=icon]');
    logo.src = icon ? icon.getAttribute('href') : '';

    function draw(mark) {
      table.classList.add('shot');
      var box = table.getBoundingClientRect(), scale = Math.min(2, 8000 / box.width, 8000 / box.height);
      var canvas = document.createElement('canvas');
      canvas.width = Math.ceil((box.width + 2) * scale); canvas.height = Math.ceil((box.height + 2) * scale);
      var g = canvas.getContext('2d');
      g.scale(scale, scale);
      g.fillStyle = '#fff'; g.fillRect(0, 0, box.width + 2, box.height + 2);
      table.querySelectorAll('th,td').forEach(function (cell) {
        var r = cell.getBoundingClientRect(), x = r.left - box.left + 1, y = r.top - box.top + 1;
        var style = getComputedStyle(cell), field = cell.querySelector('select:not(.dayall),input'), text;
        if (field) text = field.tagName === 'SELECT' ? (field.selectedIndex < 0 ? '' : field.options[field.selectedIndex].text) : field.value;
        else {
          var copy = cell.cloneNode(true);
          copy.querySelectorAll('select').forEach(function (s) { s.remove(); });
          text = copy.textContent.trim();
        }
        g.fillStyle = style.backgroundColor; g.fillRect(x, y, r.width, r.height);
        g.strokeStyle = '#555'; g.lineWidth = 1; g.strokeRect(x, y, r.width, r.height);
        var inner = field || cell.querySelector('.x') || cell, look = getComputedStyle(inner);
        g.fillStyle = look.color;
        g.font = look.fontWeight + ' ' + look.fontSize + ' ' + look.fontFamily;
        g.textBaseline = 'middle';
        var left = style.textAlign === 'left' || style.textAlign === 'start';
        g.textAlign = left ? 'left' : 'center';
        var lines = [text];
        if (style.whiteSpace === 'normal' && g.measureText(text).width > r.width - 4) {
          lines = [''];
          text.split(/\s+/).forEach(function (word) {
            var last = lines.length - 1, longer = (lines[last] + ' ' + word).trim();
            if (g.measureText(longer).width > r.width - 4 && lines[last]) lines.push(word); else lines[last] = longer;
          });
        }
        var step = parseFloat(look.fontSize) * 1.15, top = y + r.height / 2 - step * (lines.length - 1) / 2;
        g.save(); g.beginPath(); g.rect(x, y, r.width, r.height); g.clip();
        lines.forEach(function (line, i) { g.fillText(line, left ? x + 6 : x + r.width / 2, top + i * step); });
        g.restore();
        if (mark && cell.classList.contains('t1')) g.drawImage(mark, x + r.width - r.height, y + 3, r.height - 6, r.height - 6);
      });
      table.classList.remove('shot');
      canvas.toBlob(function (blob) {
        var a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = button.getAttribute('data-shot') + '.png';
        document.body.appendChild(a); a.click(); a.remove();
        setTimeout(function () { URL.revokeObjectURL(a.href); }, 60000);
      }, 'image/png');
    }
  }
})();
