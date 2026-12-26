(function () {
  // معاينة صورة الغلاف
  document.querySelectorAll('.cover-drop input[type=file]').forEach(function (input) {
    input.addEventListener('change', function () {
      var file = input.files && input.files[0];
      if (!file) return;
      var label = input.closest('.cover-drop');
      var img = label.querySelector('img');
      var span = label.querySelector('span');
      var r = new FileReader();
      r.onload = function (e) { img.src = e.target.result; img.hidden = false; if (span) span.hidden = true; };
      r.readAsDataURL(file);
    });
  });

  // إخفاء الصلاحيات عند اختيار «مدير عام»
  var box = document.getElementById('perms-box');
  if (box) {
    var sync = function () {
      var admin = document.querySelector('input[name=role][value=admin]').checked;
      box.style.opacity = admin ? .45 : 1;
      box.querySelectorAll('input').forEach(function (i) { i.disabled = admin; });
    };
    document.querySelectorAll('input[name=role]').forEach(function (r) { r.addEventListener('change', sync); });
    sync();
  }

  // إغلاق القائمة الجانبية عند الضغط خارجها (جوال)
  document.addEventListener('click', function (e) {
    if (document.body.classList.contains('side-open') && !e.target.closest('.sidebar') && !e.target.closest('.menu-btn')) {
      document.body.classList.remove('side-open');
    }
  });

  // إخفاء التنبيهات تلقائياً
  setTimeout(function () {
    document.querySelectorAll('.content > .alert-success').forEach(function (a) {
      a.style.transition = 'opacity .4s'; a.style.opacity = 0;
      setTimeout(function () { a.remove(); }, 400);
    });
  }, 5000);
})();
