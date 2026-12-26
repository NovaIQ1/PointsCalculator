(function () {
  // شريط تقدّم القراءة في صفحة المقال
  var article = document.querySelector('[data-progress]');
  var bar = document.querySelector('.read-progress i');
  if (article && bar) {
    var onScroll = function () {
      var r = article.getBoundingClientRect();
      var total = r.height - window.innerHeight;
      var p = total > 0 ? Math.min(1, Math.max(0, -r.top / total)) : 0;
      bar.style.width = (p * 100) + '%';
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }

  // نسخ رابط المقال
  document.querySelectorAll('.copy-link').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var done = function () { var t = btn.textContent; btn.textContent = 'تم النسخ ✓'; setTimeout(function () { btn.textContent = t; }, 1800); };
      if (navigator.clipboard) navigator.clipboard.writeText(btn.dataset.url).then(done);
      else { prompt('انسخ الرابط:', btn.dataset.url); }
    });
  });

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
