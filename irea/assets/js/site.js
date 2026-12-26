(function () {
  // قائمة الجوال
  var toggle = document.querySelector('.nav-toggle');
  if (toggle) {
    toggle.addEventListener('click', function () {
      var open = document.body.classList.toggle('nav-open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    document.querySelectorAll('.main-nav a').forEach(function (a) {
      a.addEventListener('click', function () { document.body.classList.remove('nav-open'); });
    });
  }

  // ظل الهيدر عند التمرير
  var header = document.querySelector('.site-header');
  var onScroll = function () { header && header.classList.toggle('scrolled', window.scrollY > 8); };
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  // معاينة الصورة الشخصية
  document.querySelectorAll('.photo-drop').forEach(function (label) {
    var input = document.getElementById(label.getAttribute('for'));
    var img = label.querySelector('.photo-preview');
    var hint = label.querySelector('.photo-hint');
    if (!input) return;
    input.addEventListener('change', function () {
      var file = input.files && input.files[0];
      if (!file) return;
      if (file.size > 5 * 1024 * 1024) {
        alert('حجم الصورة أكبر من 5 ميغابايت.');
        input.value = '';
        return;
      }
      var reader = new FileReader();
      reader.onload = function (e) {
        img.src = e.target.result;
        img.hidden = false;
        hint.hidden = true;
        label.classList.add('has-image');
      };
      reader.readAsDataURL(file);
    });
  });

  // التحقق قبل الإرسال وإظهار أول خطأ
  var form = document.querySelector('.member-form');
  if (form) {
    form.addEventListener('submit', function (e) {
      var firstInvalid = null;
      form.querySelectorAll('.field').forEach(function (f) { f.classList.remove('has-error'); });
      form.querySelectorAll('input, select, textarea').forEach(function (el) {
        if (!el.checkValidity()) {
          var field = el.closest('.field');
          if (field) field.classList.add('has-error');
          if (!firstInvalid) firstInvalid = field || el;
        }
      });
      if (firstInvalid) {
        e.preventDefault();
        firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return;
      }
      var btn = form.querySelector('button[type=submit]');
      btn.disabled = true;
      btn.textContent = 'جارٍ الإرسال وإصدار البطاقة…';
    });
    form.addEventListener('input', function (e) {
      var field = e.target.closest('.field');
      if (field && e.target.checkValidity()) {
        field.classList.remove('has-error');
        var msg = field.querySelector('.error-text');
        if (msg) msg.remove();
      }
    });
    form.addEventListener('change', function (e) {
      var field = e.target.closest('.field');
      if (field && e.target.checkValidity()) field.classList.remove('has-error');
    });
    var err = document.querySelector('.has-error');
    if (err) err.scrollIntoView({ block: 'center' });
  }
})();
