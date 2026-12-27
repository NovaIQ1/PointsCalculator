(function () {
  var cfg = window.CARD_CFG;
  var KEYS = window.CARD_KEYS;
  var stage = document.getElementById('stage');
  var stageImg = document.getElementById('stage-img');
  var list = document.getElementById('field-list');
  var photoBox = document.getElementById('photo-box');
  var csrf = document.querySelector('meta[name=csrf-token]').content;
  if (!stage) return;

  var W = +stage.dataset.w, H = +stage.dataset.h;
  var PT2PX = 96 / 72; // GD تستخدم 96 نقطة في الإنش
  var selected = null;

  function scale() { return stage.clientWidth / W; }

  function el(tag, attrs, html) {
    var e = document.createElement(tag);
    for (var k in attrs || {}) e.setAttribute(k, attrs[k]);
    if (html != null) e.innerHTML = html;
    return e;
  }

  /* ---------- العلامات على المعاينة ---------- */
  var markers = [];
  var photoMarker = null;
  var qrMarker = null;
  var qrBox = document.getElementById('qr-box');
  cfg.qr = cfg.qr || { enabled: false, x: Math.round(W * 0.8), y: Math.round(H * 0.7), size: Math.round(H * 0.2) };

  function renderMarkers() {
    markers.forEach(function (m) { m.remove(); });
    markers = [];
    cfg.fields.forEach(function (f, i) {
      var m = el('div', { 'class': 'marker', 'data-i': i });
      m.appendChild(el('span', { 'class': 'marker-text' }));
      m.appendChild(el('i', { 'class': 'marker-dot' }));
      stage.appendChild(m);
      markers.push(m);
      drag(m, function (dx, dy, start) {
        f.x = Math.round(start.x + dx); f.y = Math.round(start.y + dy);
        positionMarker(i); syncInputs(i);
      }, function () { return { x: f.x, y: f.y }; }, function () { select(i); });
      positionMarker(i);
    });
    renderPhotoMarker();
    renderQrMarker();
  }

  function renderQrMarker() {
    if (qrMarker) qrMarker.remove();
    var q = cfg.qr;
    qrMarker = el('div', { 'class': 'marker-photo marker-qr' }, '<span>QR</span><b class="resize" title="تغيير الحجم"></b>');
    stage.appendChild(qrMarker);
    positionQr();
    drag(qrMarker, function (dx, dy, st) {
      q.x = Math.round(st.x + dx); q.y = Math.round(st.y + dy); positionQr(); renderQrInputs();
    }, function () { return { x: q.x, y: q.y }; });
    drag(qrMarker.querySelector('.resize'), function (dx, dy, st) {
      q.size = Math.max(40, Math.round(st.x + Math.max(dx, dy))); positionQr(); renderQrInputs();
    }, function () { return { x: q.size, y: q.size }; });
  }

  function positionQr() {
    var q = cfg.qr, s = scale();
    qrMarker.style.left = (q.x * s) + 'px';
    qrMarker.style.top = (q.y * s) + 'px';
    qrMarker.style.width = qrMarker.style.height = (q.size * s) + 'px';
    qrMarker.style.display = q.enabled ? '' : 'none';
  }

  function renderQrInputs() {
    if (!qrBox) return;
    var q = cfg.qr;
    qrBox.innerHTML = '';
    var en = el('label', { 'class': 'check' });
    var cb = el('input', { type: 'checkbox' }); cb.checked = !!q.enabled;
    cb.addEventListener('change', function () { q.enabled = cb.checked; positionQr(); });
    en.appendChild(cb); en.appendChild(document.createTextNode(' رمز QR للتحقق من الهوية'));
    qrBox.appendChild(en);
    var grid = el('div', { 'class': 'field-body open-grid' });
    var set = function (k) { return function (v) { q[k] = v; positionQr(); }; };
    grid.appendChild(input('X', 'number', q.x, set('x')));
    grid.appendChild(input('Y', 'number', q.y, set('y')));
    grid.appendChild(input('الحجم', 'number', q.size, set('size')));
    qrBox.appendChild(grid);
  }

  function positionMarker(i) {
    var f = cfg.fields[i], m = markers[i], s = scale();
    var text = m.querySelector('.marker-text');
    text.textContent = (f.prefix ? f.prefix + ' ' : '') + (KEYS[f.key] || f.key);
    text.style.fontSize = (f.size * PT2PX * s) + 'px';
    text.style.color = f.color;
    text.style.fontWeight = f.font === 'medium' ? 500 : 800;
    m.style.top = (f.y * s) + 'px';
    m.style.left = (f.x * s) + 'px';
    m.dataset.align = f.align;
    m.style.maxWidth = f.max_width ? (f.max_width * s) + 'px' : 'none';
    m.classList.toggle('selected', selected === i);
  }

  function renderPhotoMarker() {
    if (photoMarker) photoMarker.remove();
    var p = cfg.photo;
    photoMarker = el('div', { 'class': 'marker-photo' }, '<span>الصورة الشخصية</span><b class="resize" title="تغيير الحجم"></b>');
    stage.appendChild(photoMarker);
    positionPhoto();
    drag(photoMarker, function (dx, dy, st) {
      p.x = Math.round(st.x + dx); p.y = Math.round(st.y + dy); positionPhoto(); renderPhotoInputs();
    }, function () { return { x: p.x, y: p.y }; });
    drag(photoMarker.querySelector('.resize'), function (dx, dy, st) {
      p.w = Math.max(20, Math.round(st.x + dx)); p.h = Math.max(20, Math.round(st.y + dy)); positionPhoto(); renderPhotoInputs();
    }, function () { return { x: p.w, y: p.h }; });
  }

  function positionPhoto() {
    var p = cfg.photo, s = scale();
    photoMarker.style.left = (p.x * s) + 'px';
    photoMarker.style.top = (p.y * s) + 'px';
    photoMarker.style.width = (p.w * s) + 'px';
    photoMarker.style.height = (p.h * s) + 'px';
    photoMarker.style.borderRadius = (p.radius * s) + 'px';
    photoMarker.style.display = p.enabled ? '' : 'none';
  }

  function drag(node, onMove, getStart, onStart) {
    node.addEventListener('pointerdown', function (e) {
      e.preventDefault(); e.stopPropagation();
      node.setPointerCapture(e.pointerId);
      var s = scale(), sx = e.clientX, sy = e.clientY, start = getStart();
      if (onStart) onStart();
      function move(ev) { onMove((ev.clientX - sx) / s, (ev.clientY - sy) / s, start); }
      function up() { node.removeEventListener('pointermove', move); node.removeEventListener('pointerup', up); }
      node.addEventListener('pointermove', move);
      node.addEventListener('pointerup', up);
    });
  }

  /* ---------- القائمة الجانبية ---------- */
  function input(label, type, value, onChange, extra) {
    var wrap = el('label', { 'class': 'mini' });
    wrap.appendChild(document.createTextNode(label));
    var inp;
    if (type === 'select') {
      inp = el('select');
      extra.forEach(function (o) { var op = el('option', { value: o[0] }, o[1]); if (o[0] === value) op.selected = true; inp.appendChild(op); });
    } else {
      inp = el('input', { type: type, value: value });
      if (type === 'number') inp.step = 'any';
    }
    inp.addEventListener('input', function () { onChange(type === 'number' ? +inp.value : inp.value); });
    wrap.appendChild(inp);
    return wrap;
  }

  function renderList() {
    list.innerHTML = '';
    cfg.fields.forEach(function (f, i) {
      var item = el('div', { 'class': 'field-item' + (selected === i ? ' open' : ''), 'data-i': i });
      var head = el('div', { 'class': 'field-head' }, '<strong>' + (KEYS[f.key] || f.key) + '</strong>');
      var rm = el('button', { type: 'button', 'class': 'link-btn danger' }, 'حذف');
      rm.addEventListener('click', function (e) { e.stopPropagation(); cfg.fields.splice(i, 1); selected = null; renderAll(); });
      head.appendChild(rm);
      head.addEventListener('click', function () { select(selected === i ? null : i); });
      item.appendChild(head);
      var body = el('div', { 'class': 'field-body' });
      var set = function (k) { return function (v) { f[k] = v; positionMarker(i); }; };
      body.appendChild(input('X', 'number', f.x, set('x')));
      body.appendChild(input('Y', 'number', f.y, set('y')));
      body.appendChild(input('حجم الخط', 'number', f.size, set('size')));
      body.appendChild(input('اللون', 'color', f.color, set('color')));
      body.appendChild(input('المحاذاة', 'select', f.align, set('align'), [['right', 'يمين'], ['center', 'وسط'], ['left', 'يسار']]));
      body.appendChild(input('سُمك الخط', 'select', f.font, set('font'), [['medium', 'عادي'], ['bold', 'عريض'], ['extrabold', 'عريض جداً']]));
      body.appendChild(input('أقصى عرض', 'number', f.max_width || 0, set('max_width')));
      body.appendChild(input('نص قبل القيمة', 'text', f.prefix || '', set('prefix')));
      item.appendChild(body);
      list.appendChild(item);
    });
  }

  function syncInputs(i) {
    var item = list.querySelector('.field-item[data-i="' + i + '"]');
    if (!item) return;
    var nums = item.querySelectorAll('input[type=number]');
    nums[0].value = cfg.fields[i].x;
    nums[1].value = cfg.fields[i].y;
  }

  function renderPhotoInputs() {
    var p = cfg.photo;
    photoBox.innerHTML = '';
    var en = el('label', { 'class': 'check' });
    var cb = el('input', { type: 'checkbox' }); cb.checked = !!p.enabled;
    cb.addEventListener('change', function () { p.enabled = cb.checked; positionPhoto(); });
    en.appendChild(cb); en.appendChild(document.createTextNode(' إظهار الصورة على البطاقة'));
    photoBox.appendChild(en);
    var grid = el('div', { 'class': 'field-body open-grid' });
    var set = function (k) { return function (v) { p[k] = v; positionPhoto(); }; };
    grid.appendChild(input('X', 'number', p.x, set('x')));
    grid.appendChild(input('Y', 'number', p.y, set('y')));
    grid.appendChild(input('العرض', 'number', p.w, set('w')));
    grid.appendChild(input('الارتفاع', 'number', p.h, set('h')));
    grid.appendChild(input('تدوير الزوايا', 'number', p.radius, set('radius')));
    grid.appendChild(input('إطار (px)', 'number', p.border || 0, set('border')));
    grid.appendChild(input('لون الإطار', 'color', p.border_color || '#1F7A35', set('border_color')));
    photoBox.appendChild(grid);
  }

  function select(i) {
    selected = i;
    list.querySelectorAll('.field-item').forEach(function (it) { it.classList.toggle('open', +it.dataset.i === i); });
    markers.forEach(function (m, j) { m.classList.toggle('selected', j === i); });
  }

  function renderAll() { renderMarkers(); renderList(); renderPhotoInputs(); renderQrInputs(); }

  document.getElementById('btn-add').addEventListener('click', function () {
    var key = document.getElementById('add-key').value;
    cfg.fields.push({ key: key, x: Math.round(W * 0.9), y: Math.round(H * 0.5), size: Math.round(W / 45), color: '#15201A', align: 'right', font: 'bold', max_width: Math.round(W * 0.35), prefix: '' });
    selected = cfg.fields.length - 1;
    renderAll();
  });

  document.getElementById('cfg-form').addEventListener('submit', function () {
    document.getElementById('cfg-json').value = JSON.stringify(cfg);
  });

  document.getElementById('btn-preview').addEventListener('click', function () {
    var fd = new FormData();
    fd.append('_token', csrf);
    fd.append('config', JSON.stringify(cfg));
    var out = document.getElementById('preview-out');
    fetch(window.CARD_PREVIEW_URL, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { if (!r.ok) throw new Error(); return r.blob(); })
      .then(function (b) {
        document.getElementById('preview-img').src = URL.createObjectURL(b);
        out.hidden = false;
        out.scrollIntoView({ behavior: 'smooth' });
      })
      .catch(function () { alert('تعذّرت المعاينة'); });
  });

  window.addEventListener('resize', function () { cfg.fields.forEach(function (_, i) { positionMarker(i); }); positionPhoto(); positionQr(); });
  if (stageImg.complete) renderAll(); else stageImg.addEventListener('load', renderAll);
})();
