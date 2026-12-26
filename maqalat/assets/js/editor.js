(function () {
  'use strict';
  var form = document.querySelector('[data-editor-form]');
  var area = document.querySelector('[data-editor]');
  var input = document.querySelector('[data-editor-input]');
  if (!form || !area || !input) return;

  var csrf = document.querySelector('meta[name=csrf-token]').content;
  var fileInput = document.querySelector('[data-image-input]');
  var stats = document.querySelector('[data-stats]');
  var savedRange = null;
  var dirty = false;
  var pending = 0;

  try { document.execCommand('defaultParagraphSeparator', false, 'p'); } catch (e) {}

  function saveSelection() {
    var sel = window.getSelection();
    if (sel.rangeCount && area.contains(sel.anchorNode)) savedRange = sel.getRangeAt(0).cloneRange();
  }
  function restoreSelection() {
    area.focus();
    if (savedRange) {
      var sel = window.getSelection();
      sel.removeAllRanges();
      sel.addRange(savedRange);
    }
  }
  function updateStats() {
    var words = (area.innerText || '').trim().split(/\s+/).filter(Boolean).length;
    if (stats) stats.textContent = words + ' كلمة · ' + Math.max(1, Math.round(words / 200)) + ' د قراءة';
  }
  function refreshToolbar() {
    var block = '';
    try { block = (document.queryCommandValue('formatBlock') || '').toLowerCase(); } catch (e) {}
    document.querySelectorAll('.editor-toolbar [data-cmd]').forEach(function (b) {
      var cmd = b.dataset.cmd, on = false;
      if (cmd === 'formatBlock') on = block === b.dataset.val;
      else if (['bold', 'italic', 'underline', 'insertUnorderedList', 'insertOrderedList'].indexOf(cmd) > -1) {
        try { on = document.queryCommandState(cmd); } catch (e) {}
      }
      b.classList.toggle('is-on', on);
    });
  }

  ['keyup', 'mouseup', 'focus'].forEach(function (ev) { area.addEventListener(ev, function () { saveSelection(); refreshToolbar(); }); });
  area.addEventListener('input', function () { dirty = true; updateStats(); });

  document.querySelectorAll('.editor-toolbar button').forEach(function (btn) {
    btn.addEventListener('mousedown', function (e) { e.preventDefault(); });
    btn.addEventListener('click', function () {
      restoreSelection();
      var cmd = btn.dataset.cmd, action = btn.dataset.action;
      if (action === 'link') {
        var url = prompt('الصق الرابط (يبدأ بـ https://)', 'https://');
        if (url && /^(https?:\/\/|mailto:)/i.test(url.trim())) {
          if (window.getSelection().isCollapsed) document.execCommand('insertHTML', false, '<a href="' + url.trim().replace(/"/g, '%22') + '">' + escapeHtml(url.trim()) + '</a>');
          else document.execCommand('createLink', false, url.trim());
        }
      } else if (action === 'image') {
        saveSelection();
        fileInput.click();
      } else if (cmd === 'formatBlock') {
        var current = (document.queryCommandValue('formatBlock') || '').toLowerCase();
        var val = btn.dataset.val;
        document.execCommand('formatBlock', false, '<' + (current === val && val !== 'p' ? 'p' : val) + '>');
      } else {
        document.execCommand(cmd, false, null);
      }
      saveSelection();
      refreshToolbar();
      dirty = true;
      updateStats();
    });
  });

  function escapeHtml(s) { return s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }

  function uploadImage(file) {
    if (!file || !/^image\/(jpeg|png|webp|gif)$/.test(file.type)) { alert('اختر صورة JPG أو PNG أو WEBP.'); return; }
    var tempId = 'up-' + Date.now();
    restoreSelection();
    document.execCommand('insertHTML', false, '<p><img src="' + URL.createObjectURL(file) + '" id="' + tempId + '" class="is-uploading" alt=""></p><p><br></p>');
    pending++;
    var fd = new FormData();
    fd.append('image', file);
    fetch(area.dataset.upload, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-CSRF-Token': csrf } })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        var img = document.getElementById(tempId);
        if (!img) return;
        if (res.url) { img.src = res.url; img.removeAttribute('id'); img.classList.remove('is-uploading'); img.removeAttribute('class'); }
        else { img.closest('p') ? img.closest('p').remove() : img.remove(); alert(res.error || 'تعذّر رفع الصورة'); }
      })
      .catch(function () { var img = document.getElementById(tempId); if (img) img.remove(); alert('تعذّر رفع الصورة'); })
      .finally(function () { pending--; dirty = true; });
  }

  fileInput.addEventListener('change', function () {
    if (fileInput.files[0]) uploadImage(fileInput.files[0]);
    fileInput.value = '';
  });
  area.addEventListener('drop', function (e) {
    var file = e.dataTransfer && e.dataTransfer.files[0];
    if (file && /^image\//.test(file.type)) {
      e.preventDefault();
      var range = document.caretRangeFromPoint ? document.caretRangeFromPoint(e.clientX, e.clientY) : null;
      if (range) { savedRange = range; }
      uploadImage(file);
    }
  });

  /* لصق: نحتفظ بالتنسيقات المفيدة فقط ونحذف تنسيقات Word والمواقع */
  var KEEP = { P: 'p', BR: 'br', B: 'strong', STRONG: 'strong', I: 'em', EM: 'em', U: 'u', H1: 'h2', H2: 'h2', H3: 'h3', H4: 'h3', UL: 'ul', OL: 'ol', LI: 'li', BLOCKQUOTE: 'blockquote', A: 'a' };
  function cleanNode(node, out) {
    node.childNodes.forEach(function (n) {
      if (n.nodeType === 3) { out.appendChild(document.createTextNode(n.textContent)); return; }
      if (n.nodeType !== 1 || /^(SCRIPT|STYLE|META|LINK|TITLE|O:P)$/i.test(n.tagName)) return;
      var tag = KEEP[n.tagName] || (n.tagName === 'DIV' ? 'p' : null);
      if (!tag) { cleanNode(n, out); return; }
      var el = document.createElement(tag);
      if (tag === 'a') {
        var href = n.getAttribute('href') || '';
        if (!/^(https?:|mailto:)/i.test(href)) { cleanNode(n, out); return; }
        el.setAttribute('href', href);
      }
      cleanNode(n, el);
      out.appendChild(el);
    });
  }
  area.addEventListener('paste', function (e) {
    var cd = e.clipboardData;
    if (!cd) return;
    if (cd.files && cd.files.length && /^image\//.test(cd.files[0].type)) { e.preventDefault(); uploadImage(cd.files[0]); return; }
    var html = cd.getData('text/html');
    var text = cd.getData('text/plain');
    e.preventDefault();
    var clean;
    if (html) {
      var doc = new DOMParser().parseFromString(html, 'text/html');
      var box = document.createElement('div');
      cleanNode(doc.body, box);
      clean = box.innerHTML;
    } else {
      clean = (text || '').split(/\n{2,}/).map(function (p) { return '<p>' + escapeHtml(p).replace(/\n/g, '<br>') + '</p>'; }).join('');
    }
    document.execCommand('insertHTML', false, clean);
  });

  /* العنوان ينمو مع النص */
  document.querySelectorAll('.title-input, .dek-input').forEach(function (t) {
    var fit = function () { t.style.height = 'auto'; t.style.height = t.scrollHeight + 'px'; };
    t.addEventListener('input', fit);
    t.addEventListener('keydown', function (e) { if (e.key === 'Enter' && t.classList.contains('title-input')) e.preventDefault(); });
    fit();
  });

  form.addEventListener('submit', function (e) {
    if (pending > 0) { e.preventDefault(); alert('انتظر حتى يكتمل رفع الصور.'); return; }
    input.value = area.innerHTML;
    dirty = false;
  });
  form.querySelectorAll('input, textarea, select').forEach(function (el) {
    el.addEventListener('change', function () { dirty = true; });
  });
  window.addEventListener('beforeunload', function (e) {
    if (dirty) { e.preventDefault(); e.returnValue = ''; }
  });
  updateStats();
})();
