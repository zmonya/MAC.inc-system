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
      if (input.type !== 'file' || !input.files.length || input.closest('.editor') || !/image/.test(input.accept)) return;
      var form = input.form, files = Array.prototype.slice.call(input.files), kind = input.getAttribute('data-crop') || 'record';
      if (files.length > 10) { window.alert('Add at most 10 pictures at a time. You can add more after saving.'); files = files.slice(0, 10); }
      var zone = input.closest('[data-drop]'), label = zone && zone.querySelector('span');
      if (label && !label.getAttribute('data-first')) label.setAttribute('data-first', label.textContent);
      if (form) form.setAttribute('data-busy', '1');
      window.cropPictures(files, kind).then(function (ready) {
        var dt = new DataTransfer();
        (ready || []).forEach(function (f) { dt.items.add(f); });
        input.files = dt.files;
        var count = input.files.length;
        if (label) label.textContent = count ? count + (count === 1 ? ' picture ready' : ' pictures ready') : label.getAttribute('data-first');
        if (kind === 'profile') showNewPhoto(input);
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

  function showNewPhoto(input) {
    var form = input.form, preview = form.querySelector('.croppreview');
    if (!input.files.length) { if (preview) preview.remove(); return; }
    if (!preview) preview = form.insertBefore(document.createElement('img'), input.closest('label').nextSibling);
    preview.className = 'avatar croppreview'; preview.alt = 'Your new photo'; preview.src = URL.createObjectURL(input.files[0]);
  }

  // Cropping: every picture can be moved and zoomed into a shape before it is uploaded.
  // shape = width / height, 0 = the picture's own shape.
  var SHAPES = { photo: ['Standard', 4 / 3], wide: ['Wide', 16 / 9], banner: ['Wide', 2], square: ['Square', 1], tall: ['Tall', 3 / 4], original: ['Whole picture', 0] };
  var KINDS = {
    profile: { shapes: ['square'], max: 500, round: true },
    website: { shapes: ['photo', 'wide', 'square', 'tall', 'original'], max: 1600 },
    record: { shapes: ['original', 'photo', 'square', 'tall'], max: 1600 },          // items, receipts, reports
    logo: { shapes: ['square', 'banner', 'original'], max: 400, png: true, fit: true }  // fit = may zoom out to show all of it
  };

  // Gives back the list of files to upload, or null when the person cancels.
  window.cropPictures = function (files, kind) {
    var set = KINDS[kind] || KINDS.record, out = [], rest = false;
    return files.reduce(function (chain, file, i) {
      return chain.then(function (going) {
        if (!going) return false;
        var keep = function () { return window.shrinkPicture(file, set.max, set.png).then(function (f) { out.push(f); return true; }); };
        if (rest || !/^image\/(jpeg|png)$/.test(file.type)) return keep();
        return cropOne(file, set, i, files.length).then(function (answer) {
          if (answer === null) return false;
          if (answer === 'rest') { rest = true; return keep(); }
          out.push(answer);
          return true;
        });
      });
    }, Promise.resolve(true)).then(function (going) { return going ? out : null; });
  };

  function cropOne(file, set, index, total) {
    return new Promise(function (done) {
      var url = URL.createObjectURL(file), img = new Image();
      img.onerror = function () { URL.revokeObjectURL(url); window.alert('That file is not a picture that can be used.'); done(null); };
      img.onload = function () {
        var box = document.createElement('dialog');
        box.className = 'crop' + (set.round ? ' round' : '');
        box.innerHTML = '<h3>Crop picture' + (total > 1 ? ' ' + (index + 1) + ' of ' + total : '') + '</h3><p>Drag the picture to move it. Use the bar to zoom.</p>'
          + (set.shapes.length > 1 ? '<div class="shapes" role="group" aria-label="Shape">' + set.shapes.map(function (s) { return '<button type="button" data-shape="' + s + '">' + SHAPES[s][0] + '</button>'; }).join('') + '</div>' : '')
          + '<div class="cropbox"><canvas aria-label="Picture preview"></canvas></div>'
          + '<label>Zoom<input type="range" step="any"></label><div class="actions"><button type="button" data-use>Use this picture</button>'
          + (total > 1 && index < total - 1 ? '<button type="button" class="quiet" data-rest>Keep the rest as they are</button>' : '')
          + '<button type="button" class="quiet" data-cancel>Cancel</button></div>';
        document.body.appendChild(box);
        var canvas = box.querySelector('canvas'), g = canvas.getContext('2d'), range = box.querySelector('input'), answer = null;
        var W, H, base, min, zoom, x, y;
        function place(v, size, frame) {   // a big picture always covers the frame, a small one stays inside it
          return size >= frame ? Math.min(0, Math.max(frame - size, v)) : Math.min(frame - size, Math.max(0, v));
        }
        function draw() {
          var w = img.width * base * zoom, h = img.height * base * zoom;
          x = place(x, w, W); y = place(y, h, H);
          g.clearRect(0, 0, W, H);
          if (!set.png) { g.fillStyle = '#fff'; g.fillRect(0, 0, W, H); }
          g.drawImage(img, x, y, w, h);
        }
        function setZoom(z) {
          z = Math.min(5, Math.max(min, z));
          // Zoom around the middle of the frame.
          x = W / 2 - (W / 2 - x) * z / zoom;
          y = H / 2 - (H / 2 - y) * z / zoom;
          zoom = z; range.value = z; draw();
        }
        function shape(name) {
          var ratio = SHAPES[name][1] || img.width / img.height;
          W = Math.round(ratio >= 1 ? 600 : 600 * ratio); H = Math.round(ratio >= 1 ? 600 / ratio : 600);
          canvas.width = W; canvas.height = H;
          box.querySelector('.cropbox').style.maxWidth = Math.min(340, Math.round(340 * ratio)) + 'px';
          base = Math.max(W / img.width, H / img.height);
          min = set.fit ? Math.min(W / img.width, H / img.height) / base : 1;
          zoom = 1; x = (W - img.width * base) / 2; y = (H - img.height * base) / 2;
          range.min = min; range.max = 5; range.value = 1;
          box.querySelectorAll('[data-shape]').forEach(function (b) { b.setAttribute('aria-pressed', b.getAttribute('data-shape') === name); });
          draw();
        }
        shape(set.shapes[0]);
        box.querySelectorAll('[data-shape]').forEach(function (b) { b.addEventListener('click', function () { shape(b.getAttribute('data-shape')); }); });
        range.addEventListener('input', function () { setZoom(Number(range.value)); });
        canvas.addEventListener('wheel', function (e) { e.preventDefault(); setZoom(zoom * (e.deltaY < 0 ? 1.08 : 0.92)); }, { passive: false });
        var fingers = {};
        canvas.addEventListener('pointerdown', function (e) { canvas.setPointerCapture(e.pointerId); fingers[e.pointerId] = e; });
        canvas.addEventListener('pointermove', function (e) {
          var last = fingers[e.pointerId];
          if (!last) return;
          var ids = Object.keys(fingers), ratio = W / canvas.clientWidth;
          if (ids.length === 2) {                       // two fingers: pinch to zoom
            var other = fingers[ids[0] === String(e.pointerId) ? ids[1] : ids[0]];
            var was = Math.hypot(last.clientX - other.clientX, last.clientY - other.clientY);
            if (was) setZoom(zoom * Math.hypot(e.clientX - other.clientX, e.clientY - other.clientY) / was);
          } else { x += (e.clientX - last.clientX) * ratio; y += (e.clientY - last.clientY) * ratio; draw(); }
          fingers[e.pointerId] = e;
        });
        ['pointerup', 'pointercancel'].forEach(function (t) { canvas.addEventListener(t, function (e) { delete fingers[e.pointerId]; }); });
        box.querySelector('[data-use]').addEventListener('click', function () {
          // Save at the detail the original has, up to the largest size allowed.
          var long = Math.max(W, H), size = Math.min(set.max, Math.max(64, Math.round(long / (base * zoom))));
          if (set.round) size = set.max;
          var out = document.createElement('canvas'), k = size / long, o = out.getContext('2d');
          out.width = Math.max(1, Math.round(W * k)); out.height = Math.max(1, Math.round(H * k));
          if (!set.png) { o.fillStyle = '#fff'; o.fillRect(0, 0, out.width, out.height); }
          o.drawImage(img, x * k, y * k, img.width * base * zoom * k, img.height * base * zoom * k);
          out.toBlob(function (blob) {
            if (blob) answer = new File([blob], set.png ? 'picture.png' : 'picture.jpg', { type: blob.type });
            box.close();
          }, set.png ? 'image/png' : 'image/jpeg', 0.88);
        });
        var rest = box.querySelector('[data-rest]');
        if (rest) rest.addEventListener('click', function () { answer = 'rest'; box.close(); });
        box.querySelector('[data-cancel]').addEventListener('click', function () { box.close(); });
        box.addEventListener('close', function () { URL.revokeObjectURL(url); box.remove(); done(answer); });
        box.showModal();
      };
      img.src = url;
    });
  }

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
