(function () {
  'use strict';
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  /* القائمة الجانبية على الجوال */
  var side = document.getElementById('sidebar');
  var backdrop = document.querySelector('.side-backdrop');
  function setSide(open) {
    if (!side) return;
    side.classList.toggle('is-open', open);
    if (backdrop) backdrop.classList.toggle('is-open', open);
  }
  $$('[data-side-open]').forEach(function (b) { b.addEventListener('click', function () { setSide(true); }); });
  $$('[data-side-close]').forEach(function (b) { b.addEventListener('click', function () { setSide(false); }); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setSide(false); });

  /* تأكيد قبل الإجراءات الخطرة */
  $$('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) { if (!confirm(f.getAttribute('data-confirm'))) e.preventDefault(); });
  });
  $$('[data-confirm-btn]').forEach(function (b) {
    b.addEventListener('click', function (e) { if (!confirm(b.getAttribute('data-confirm-btn'))) e.preventDefault(); });
  });
  /* معاينة صورة الغلاف */
  $$('[data-cover-pick]').forEach(function (box) {
    var input = box.querySelector('input[type=file]');
    var img = box.querySelector('[data-cover-preview]');
    input.addEventListener('change', function () {
      var file = input.files && input.files[0];
      if (!file) return;
      img.src = URL.createObjectURL(file);
      img.hidden = false;
      box.querySelector('.cover-drop span').textContent = 'تغيير الصورة';
    });
  });

  /* الصلاحيات */
  var adminToggle = document.querySelector('[data-admin-toggle]');
  var permBox = document.querySelector('[data-perm-box]');
  if (adminToggle && permBox) {
    var sync = function () { permBox.classList.toggle('is-disabled', adminToggle.checked); };
    adminToggle.addEventListener('change', sync);
    sync();
  }
  $$('[data-preset]').forEach(function (b) {
    b.addEventListener('click', function () {
      var list = b.getAttribute('data-preset').split(',');
      $$('input[name="perms[]"]').forEach(function (c) { c.checked = list.indexOf(c.value) > -1; });
    });
  });
  $$('[data-gen-pass]').forEach(function (b) {
    b.addEventListener('click', function () {
      var chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
      var arr = new Uint32Array(12), out = '';
      crypto.getRandomValues(arr);
      arr.forEach(function (n) { out += chars[n % chars.length]; });
      var input = b.parentNode.querySelector('input');
      input.value = out;
      input.select();
    });
  });

  /* لون القسم المخصص */
  $$('[data-custom-color]').forEach(function (c) {
    c.addEventListener('input', function () {
      var radio = c.parentNode.querySelector('input[type=radio]');
      if (radio) radio.checked = true;
      c.parentNode.style.background = c.value;
    });
  });

  /* تحديد كل أعمدة التصدير */
  $$('[data-toggle-all]').forEach(function (b) {
    b.addEventListener('click', function () {
      var boxes = $$('input[name="cols[]"]');
      var all = boxes.every(function (c) { return c.checked; });
      boxes.forEach(function (c) { c.checked = !all; });
    });
  });

  /* إخفاء رسائل النجاح تلقائياً */
  setTimeout(function () {
    $$('.content > .alert-success').forEach(function (a) {
      a.style.transition = 'opacity .4s';
      a.style.opacity = 0;
      setTimeout(function () { a.remove(); }, 400);
    });
  }, 6000);
  /* حقل اختيار ملف: إظهار اسم الملف المختار */
  document.querySelectorAll('[data-file-pick]').forEach(function (input) {
    input.addEventListener('change', function () {
      var box = input.closest('.file-pick'), name = box && box.querySelector('[data-file-name]');
      if (!name) return;
      var f = input.files && input.files[0];
      name.textContent = f ? f.name : 'لم يُختر ملف بعد';
      box.classList.toggle('has-file', !!f);
    });
  });
})();
