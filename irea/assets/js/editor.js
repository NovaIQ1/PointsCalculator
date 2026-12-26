(function () {
  var rte = document.getElementById('rte');
  var body = document.getElementById('body');
  var form = document.getElementById('article-form');
  if (!rte || !body) return;

  var csrf = document.querySelector('meta[name=csrf-token]').content;
  var fileInput = document.getElementById('rte-image');
  var savedRange = null;
  var dirty = false;

  try { document.execCommand('defaultParagraphSeparator', false, 'p'); } catch (e) {}

  function saveSelection() {
    var sel = window.getSelection();
    if (sel.rangeCount && rte.contains(sel.anchorNode)) savedRange = sel.getRangeAt(0).cloneRange();
  }
  function restoreSelection() {
    rte.focus();
    if (savedRange) {
      var sel = window.getSelection();
      sel.removeAllRanges();
      sel.addRange(savedRange);
    }
  }
  rte.addEventListener('keyup', saveSelection);
  rte.addEventListener('mouseup', saveSelection);
  rte.addEventListener('input', function () { dirty = true; });

  document.querySelectorAll('.rte-toolbar button').forEach(function (btn) {
    btn.addEventListener('mousedown', function (e) { e.preventDefault(); });
    btn.addEventListener('click', function () {
      var cmd = btn.dataset.cmd;
      restoreSelection();
      if (cmd === 'link') {
        var url = prompt('أدخل الرابط (يبدأ بـ https://)', 'https://');
        if (url && /^https?:\/\//i.test(url)) document.execCommand('createLink', false, url);
      } else if (cmd === 'image') {
        saveSelection();
        fileInput.click();
      } else if (cmd === 'formatBlock') {
        document.execCommand('formatBlock', false, '<' + btn.dataset.val + '>');
      } else {
        document.execCommand(cmd, false, null);
      }
      saveSelection();
      dirty = true;
    });
  });

  fileInput.addEventListener('change', function () {
    var file = fileInput.files[0];
    if (!file) return;
    var fd = new FormData();
    fd.append('image', file);
    fd.append('_csrf', csrf);
    rte.classList.add('uploading');
    fetch(form.dataset.upload || (location.pathname.replace(/[^/]+$/, '') + 'upload.php'), { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res.url) {
          restoreSelection();
          document.execCommand('insertHTML', false, '<p><img src="' + res.url + '" alt=""></p>');
          dirty = true;
        } else {
          alert(res.error || 'تعذّر رفع الصورة');
        }
      })
      .catch(function () { alert('تعذّر رفع الصورة'); })
      .finally(function () { rte.classList.remove('uploading'); fileInput.value = ''; });
  });

  // لصق نص بدون تنسيقات المصدر (Word وغيره)
  rte.addEventListener('paste', function (e) {
    var html = e.clipboardData && e.clipboardData.getData('text/html');
    var text = e.clipboardData && e.clipboardData.getData('text/plain');
    if (!text && !html) return;
    e.preventDefault();
    var clean = (text || '').split(/\n{2,}/).map(function (p) {
      return '<p>' + p.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/\n/g, '<br>') + '</p>';
    }).join('');
    document.execCommand('insertHTML', false, clean);
  });

  form.addEventListener('submit', function () {
    body.value = rte.innerHTML;
    dirty = false;
  });
  window.addEventListener('beforeunload', function (e) {
    if (dirty) { e.preventDefault(); e.returnValue = ''; }
  });
  form.querySelectorAll('input, textarea, select').forEach(function (el) {
    el.addEventListener('change', function () { dirty = true; });
  });
})();
