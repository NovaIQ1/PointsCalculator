(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  /* ---------- القائمة على الجوال ---------- */
  var nav = $('#main-nav');
  var backdrop = $('.nav-backdrop');
  function setNav(open) {
    if (!nav) return;
    nav.classList.toggle('is-open', open);
    if (backdrop) backdrop.hidden = !open;
    document.body.style.overflow = open ? 'hidden' : '';
    var btn = $('[data-nav-open]');
    if (btn) btn.setAttribute('aria-expanded', open ? 'true' : 'false');
  }
  $$('[data-nav-open]').forEach(function (b) { b.addEventListener('click', function () { setNav(true); }); });
  $$('[data-nav-close]').forEach(function (b) { b.addEventListener('click', function () { setNav(false); }); });

  /* قائمة الأقسام المنسدلة */
  $$('.nav-drop').forEach(function (drop) {
    var btn = $('.nav-drop-btn', drop);
    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      var open = !drop.classList.contains('is-open');
      drop.classList.toggle('is-open', open);
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    document.addEventListener('click', function (e) {
      if (!drop.contains(e.target)) { drop.classList.remove('is-open'); btn.setAttribute('aria-expanded', 'false'); }
    });
  });

  /* ---------- البحث ---------- */
  var layer = $('#search-layer');
  function setSearch(open) {
    if (!layer) return;
    layer.hidden = !open;
    document.body.style.overflow = open ? 'hidden' : '';
    if (open) setTimeout(function () { $('input[type=search]', layer).focus(); }, 30);
  }
  $$('[data-search-open]').forEach(function (b) { b.addEventListener('click', function () { setSearch(true); }); });
  $$('[data-search-close]').forEach(function (b) { b.addEventListener('click', function () { setSearch(false); }); });
  if (layer) layer.addEventListener('click', function (e) { if (e.target === layer) setSearch(false); });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') { setSearch(false); setNav(false); }
    if (e.key === '/' && !/INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName) && !document.activeElement.isContentEditable) {
      e.preventDefault(); setSearch(true);
    }
  });

  /* ---------- صفحة المقال ---------- */
  var body = $('#article-body');
  var bar = $('.read-progress span');
  if (body && bar) {
    var onScroll = function () {
      var r = body.getBoundingClientRect();
      var total = r.height - window.innerHeight * 0.6;
      var p = Math.min(1, Math.max(0, -r.top / Math.max(1, total)));
      bar.style.width = (p * 100) + '%';
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }

  var tocLinks = $$('.toc a');
  if (tocLinks.length && 'IntersectionObserver' in window) {
    var map = {};
    tocLinks.forEach(function (a) { map[a.getAttribute('href').slice(1)] = a; });
    var obs = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) {
          tocLinks.forEach(function (a) { a.classList.remove('is-active'); });
          var a = map[en.target.id];
          if (a) a.classList.add('is-active');
        }
      });
    }, { rootMargin: '-15% 0px -70% 0px' });
    Object.keys(map).forEach(function (id) { var h = document.getElementById(id); if (h) obs.observe(h); });
    if (window.matchMedia('(max-width: 1080px)').matches) {
      var det = $('.toc'); if (det) det.open = false;
    }
  }

  $$('[data-copy]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var text = btn.getAttribute('data-copy');
      var done = function () {
        btn.classList.add('is-copied');
        setTimeout(function () { btn.classList.remove('is-copied'); }, 1600);
      };
      if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(done);
      } else {
        var t = document.createElement('textarea');
        t.value = text; document.body.appendChild(t); t.select();
        try { document.execCommand('copy'); done(); } catch (e) {}
        t.remove();
      }
    });
  });

  /* ---------- عارض الصور (كتاب الموافقة والوثائق) ---------- */
  var links = $$('[data-lightbox]');
  if (links.length && typeof HTMLDialogElement === 'function') {
    var dlg = document.createElement('dialog');
    dlg.className = 'lightbox';
    dlg.innerHTML = '<button class="icon-btn" type="button" aria-label="إغلاق">&#10005;</button><img alt=""><p></p>';
    document.body.appendChild(dlg);
    var dImg = $('img', dlg), dCap = $('p', dlg);
    $('button', dlg).addEventListener('click', function () { dlg.close(); });
    dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
    links.forEach(function (a) {
      a.addEventListener('click', function (e) {
        e.preventDefault();
        var img = $('img', a);
        dImg.src = a.getAttribute('href');
        dImg.alt = img ? img.alt : '';
        var cap = a.getAttribute('data-caption') || (a.closest('figure') && $('figcaption', a.closest('figure')) ? $('figcaption', a.closest('figure')).textContent : '');
        dCap.textContent = cap.trim();
        dCap.hidden = !cap.trim();
        dlg.showModal();
      });
    });
  }

  /* ---------- استمارة الانتماء والتجديد ---------- */
  var form = $('[data-wizard]');
  if (!form) return;

  /* الحقول المشروطة (حقول التجديد تظهر عند اختيار «تجديد») */
  var conds = $$('[data-show-if]', form);
  function applyConditions() {
    conds.forEach(function (field) {
      var name = field.getAttribute('data-show-if');
      var want = field.getAttribute('data-show-value');
      var checked = $('[name="' + name + '"]:checked', form);
      var el = form.elements[name];
      var val = checked ? checked.value : (el && el.value !== undefined ? el.value : '');
      var show = val === want;
      field.hidden = !show;
      $$('input, select, textarea', field).forEach(function (inp) {
        inp.disabled = !show;
        if (field.hasAttribute('data-required') && !(inp.type === 'file' && inp.hasAttribute('data-kept'))) inp.required = show;
      });
      if (!show) clearError(field);
    });
  }
  form.addEventListener('change', function (e) {
    if (conds.some(function (c) { return c.getAttribute('data-show-if') === e.target.name; })) applyConditions();
  });

  /* تصغير الصور الكبيرة قبل الرفع (صور الجوال) حتى لا يتجاوز الطلب حدود الخادم */
  function shrinkImage(input, maxSide, done) {
    var file = input.files[0];
    if (!file || !/^image\/(jpeg|png|webp)$/.test(file.type) || file.size < 900000 || typeof DataTransfer !== 'function' || !window.createImageBitmap) return done();
    createImageBitmap(file).then(function (bmp) {
      var scale = Math.min(1, maxSide / Math.max(bmp.width, bmp.height));
      var c = document.createElement('canvas');
      c.width = Math.round(bmp.width * scale); c.height = Math.round(bmp.height * scale);
      c.getContext('2d').drawImage(bmp, 0, 0, c.width, c.height);
      c.toBlob(function (blob) {
        if (blob && blob.size < file.size) {
          var dt = new DataTransfer();
          dt.items.add(new File([blob], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' }));
          input.files = dt.files;
        }
        done();
      }, 'image/jpeg', 0.86);
    }).catch(function () { done(); });
  }

  $$('[data-doc-input]', form).forEach(function (input) {
    input.addEventListener('change', function () {
      var pick = input.previousElementSibling;
      var file = input.files[0];
      var nameEl = $('[data-doc-name]', pick), small = $('.doc-text small', pick);
      if (!file) return;
      shrinkImage(input, 2200, function () {
        var f = input.files[0];
        pick.classList.add('has-file');
        nameEl.textContent = '✓ ' + f.name;
        small.textContent = (f.size / 1048576).toFixed(1) + ' ميغابايت — اضغط للتغيير';
      });
    });
  });

  var steps = $$('.step', form);
  var tabs = $$('[data-step-tab]', form);
  var prev = $('[data-prev]', form), next = $('[data-next]', form), submit = $('[data-submit]', form);
  var current = Math.min(steps.length - 1, +(form.getAttribute('data-start') || 0));

  function show(i, focus) {
    current = i;
    steps.forEach(function (s, j) { s.classList.toggle('is-active', j === i); });
    tabs.forEach(function (t, j) {
      t.classList.toggle('is-current', j === i);
      t.classList.toggle('is-done', j < i);
      if (j === i) t.setAttribute('aria-current', 'step'); else t.removeAttribute('aria-current');
    });
    prev.style.visibility = i === 0 ? 'hidden' : '';
    next.hidden = i === steps.length - 1;
    submit.hidden = i !== steps.length - 1;
    if (focus) {
      form.classList.add('is-moving');
      form.scrollIntoView({ behavior: 'smooth', block: 'start' });
      var first = $('.has-error input:not([type=file]), .has-error select, .has-error textarea', steps[i])
        || $('input:not([type=hidden]):not([type=file]):not([type=checkbox]):not([type=radio]), select, textarea', steps[i]);
      var target = first || $('legend', steps[i]);
      if (target === $('legend', steps[i])) target.setAttribute('tabindex', '-1');
      if (target) setTimeout(function () { target.focus({ preventScroll: true }); }, 250);
    }
  }

  function setError(field, msg) {
    field.classList.add('has-error');
    var p = $('.field-error', field);
    if (!p) { p = document.createElement('p'); p.className = 'field-error'; field.appendChild(p); }
    p.textContent = msg;
  }
  function clearError(field) {
    field.classList.remove('has-error');
    var p = $('.field-error', field);
    if (p) p.remove();
  }

  function validateStep(i) {
    var ok = true;
    $$('.field', steps[i]).forEach(function (field) {
      if (field.hidden) return;
      var inputs = $$('input:not([type=hidden]), select, textarea', field).filter(function (x) { return !x.disabled; });
      if (!inputs.length) return;
      var el = inputs[0];
      var label = ($('label, .label', field) || {}).textContent || '';
      label = label.replace('*', '').trim();
      var msg = '';
      if (el.type === 'radio') {
        if (el.required && !inputs.some(function (x) { return x.checked; })) msg = 'يرجى اختيار ' + label + '.';
      } else if (el.type === 'checkbox') {
        if (el.required && !el.checked) msg = 'يجب الموافقة على التعهد للمتابعة.';
      } else if (el.type === 'file') {
        var isPhoto = el.hasAttribute('data-photo-input');
        if (el.required && !el.files.length) msg = isPhoto ? 'يرجى اختيار صورة شخصية.' : 'يرجى رفع «' + label + '».';
        else if (el.files.length && el.files[0].size > (isPhoto ? 6000000 : 10000000)) msg = 'حجم الملف كبير جداً (الحد الأقصى ' + (isPhoto ? 6 : 10) + ' ميغابايت).';
        else if (el.files.length && !/^(image\/(jpeg|png|webp)|application\/pdf)$/.test(el.files[0].type) && !/\.(jpe?g|png|webp|pdf)$/i.test(el.files[0].name)) msg = 'صيغة الملف غير مدعومة. المسموح: صورة أو PDF.';
      } else if (!el.checkValidity()) {
        if (el.validity.valueMissing) msg = 'حقل «' + label + '» مطلوب.';
        else if (el.type === 'email') msg = 'البريد الإلكتروني غير صحيح.';
        else msg = '«' + label + '» غير صحيح.';
      } else if (el.type === 'tel' && el.value && !/^\+?[\d\s\-()٠-٩]{7,20}$/.test(el.value)) {
        msg = 'رقم الهاتف غير صحيح.';
      }
      if (msg) { setError(field, msg); ok = false; } else if (!field.classList.contains('has-error') || el.value || el.type === 'radio' || el.type === 'checkbox' || el.type === 'file') { clearError(field); }
    });
    if (!ok) {
      var f = $('.has-error input, .has-error select, .has-error textarea', steps[i]);
      if (f && f.type !== 'file') f.focus();
    }
    return ok;
  }

  next.addEventListener('click', function () { if (validateStep(current)) show(current + 1, true); });
  prev.addEventListener('click', function () { show(current - 1, true); });
  tabs.forEach(function (t, j) {
    t.addEventListener('click', function () {
      if (j < current) return show(j, true);
      for (var k = current; k < j; k++) { if (!validateStep(k)) { show(k, true); return; } }
      show(j, true);
    });
  });
  form.addEventListener('submit', function (e) {
    for (var k = 0; k < steps.length; k++) {
      if (!validateStep(k)) { e.preventDefault(); show(k, true); return; }
    }
    submit.disabled = true;
    submit.textContent = 'جارٍ إرسال الطلب ورفع الملفات…';
  });
  form.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && e.target.tagName === 'INPUT' && current < steps.length - 1) {
      e.preventDefault(); next.click();
    }
  });
  form.addEventListener('input', function (e) {
    var field = e.target.closest('.field');
    if (field && field.classList.contains('has-error')) clearError(field);
  });
  form.addEventListener('change', function (e) {
    var field = e.target.closest('.field');
    if (field && field.classList.contains('has-error')) clearError(field);
  });

  /* المعاينة الحيّة للبطاقة */
  $$('[data-live]').forEach(function (out) {
    var name = out.getAttribute('data-live');
    var input = form.elements[name];
    if (!input) return;
    var update = function () {
      var v = (input.value || '').trim();
      out.textContent = v || out.getAttribute('data-empty');
    };
    (input.length && !input.tagName ? Array.prototype.slice.call(input) : [input]).forEach(function (el) {
      el.addEventListener('input', update); el.addEventListener('change', update);
    });
    update();
  });

  var photoInput = $('[data-photo-input]', form);
  var livePhoto = $('[data-live-photo]');
  if (photoInput) {
    photoInput.addEventListener('change', function () {
      shrinkImage(photoInput, 1400, function () {});
      var file = photoInput.files[0];
      var drop = $('.photo-drop', form);
      var prevImg = $('.photo-preview', form);
      if (!file || !/^image\//.test(file.type)) return;
      var url = URL.createObjectURL(file);
      prevImg.src = url; prevImg.hidden = false;
      drop.classList.add('has-photo');
      $('.photo-hint b', drop).textContent = 'تغيير الصورة';
      if (livePhoto) livePhoto.innerHTML = '<img src="' + url + '" alt="">';
    });
  }

  applyConditions();
  show(current, false);
})();
