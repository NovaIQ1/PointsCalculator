<?php
/** تعديل صفحات المؤسسة: امتيازات العضوية، شروط الانتماء، عن المؤسسة */
$slug = array_key_exists($_GET['slug'] ?? '', PAGE_SLUGS) ? $_GET['slug'] : 'privileges';
$page = get_page($slug);
$self = admin_url('pages', ['slug' => $slug]);
$errors = [];

if (is_post()) {
    csrf_verify();
    if (($_POST['action'] ?? '') === 'restore') {
        $def = default_pages()[$slug];
        q('REPLACE INTO pages (slug, title, lead, body, image, image_caption, updated_by) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$slug, $def['title'], $def['lead'], $def['body'], $def['image'], $def['image_caption'], current_user()['id']]);
        log_activity('استرجع النص الأصلي لصفحة', PAGE_SLUGS[$slug], $self);
        flash('success', 'استُرجع النص الأصلي للصفحة كما ورد في ملف المؤسسة.');
        redirect($self);
    }
    $title = trim((string) ($_POST['title'] ?? ''));
    $lead = trim(preg_replace('/\s+/u', ' ', (string) ($_POST['lead'] ?? '')));
    $body = sanitize_html((string) ($_POST['body'] ?? ''));
    $caption = trim((string) ($_POST['image_caption'] ?? ''));
    $image = $page['image'];
    if ($title === '' || mb_strlen($title) > 190) {
        $errors['title'] = 'العنوان مطلوب.';
    }
    if (trim(strip_tags($body)) === '') {
        $errors['body'] = 'نص الصفحة فارغ.';
    }
    if (!empty($_POST['remove_image'])) {
        if (!str_starts_with($image, 'assets/')) {
            delete_public_file($image);
        }
        $image = '';
    }
    if (($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        try {
            $new = store_public_image($_FILES['image'], 'pages', 2200);
            if ($image && !str_starts_with($image, 'assets/')) {
                delete_public_file($image);
            }
            $image = $new;
        } catch (RuntimeException $e) {
            $errors['image'] = $e->getMessage();
        }
    }
    if (!$errors) {
        q('REPLACE INTO pages (slug, title, lead, body, image, image_caption, updated_by) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$slug, $title, mb_substr($lead, 0, 500), $body, $image, mb_substr($caption, 0, 1000), current_user()['id']]);
        log_activity('عدّل صفحة', $title, $self);
        flash('success', 'حُفظت الصفحة.');
        redirect($self);
    }
    $page = array_merge($page, ['title' => $title, 'lead' => $lead, 'body' => $body, 'image' => $image, 'image_caption' => $caption]);
}
$publicUrl = url($slug);
$err = fn($k) => isset($errors[$k]) ? '<small class="field-error">' . e($errors[$k]) . '</small>' : '';

admin_header('صفحات المؤسسة', 'pages', '<a class="btn btn-ghost" href="' . e($publicUrl) . '" target="_blank">' . admin_icon('external') . ' عرض الصفحة</a>');
?>
<nav class="tabs" aria-label="الصفحات">
  <?php foreach (PAGE_SLUGS as $k => $label): ?>
    <a href="<?= e(admin_url('pages', ['slug' => $k])) ?>" class="<?= $slug === $k ? 'is-active' : '' ?>"><?= e($label) ?></a>
  <?php endforeach; ?>
</nav>

<form method="post" enctype="multipart/form-data" class="editor-layout" data-editor-form>
  <?= csrf_field() ?>
  <div class="editor-main">
    <?php if ($errors): ?><div class="alert alert-error">يرجى تصحيح الأخطاء أدناه.</div><?php endif; ?>
    <div class="field <?= isset($errors['title']) ? 'has-error' : '' ?>">
      <label class="sr-only" for="title">العنوان</label>
      <textarea id="title" name="title" class="title-input" rows="1" maxlength="190" required><?= e($page['title']) ?></textarea><?= $err('title') ?>
      <label class="sr-only" for="lead">وصف قصير</label>
      <textarea id="lead" name="lead" class="dek-input" rows="2" maxlength="500" placeholder="سطر تعريفي يظهر تحت عنوان الصفحة"><?= e($page['lead']) ?></textarea>
    </div>
    <div class="editor<?= isset($errors['body']) ? ' has-error' : '' ?>">
      <div class="editor-toolbar" role="toolbar" aria-label="أدوات التنسيق">
        <button type="button" data-cmd="formatBlock" data-val="h2" title="عنوان رئيسي">ع١</button>
        <button type="button" data-cmd="formatBlock" data-val="h3" title="عنوان فرعي">ع٢</button>
        <button type="button" data-cmd="formatBlock" data-val="p" title="فقرة عادية">¶</button>
        <span class="sep"></span>
        <button type="button" data-cmd="bold" title="عريض"><b>B</b></button>
        <button type="button" data-cmd="italic" title="مائل"><i>I</i></button>
        <button type="button" data-cmd="underline" title="تسطير"><u>U</u></button>
        <span class="sep"></span>
        <button type="button" data-cmd="formatBlock" data-val="blockquote" title="ملاحظة بارزة"><?= icon('quote') ?></button>
        <button type="button" data-cmd="insertOrderedList" title="قائمة مرقمة (بطاقات مرقمة)">١≡</button>
        <button type="button" data-cmd="insertUnorderedList" title="قائمة نقطية">•≡</button>
        <span class="sep"></span>
        <button type="button" data-action="link" title="رابط"><?= icon('link') ?></button>
        <button type="button" data-action="image" title="إدراج صورة"><?= icon('image') ?></button>
        <button type="button" data-cmd="removeFormat" title="إزالة التنسيق">⌫</button>
        <span class="sep"></span>
        <button type="button" data-cmd="undo" title="تراجع">↶</button>
        <button type="button" data-cmd="redo" title="إعادة">↷</button>
        <span class="editor-stats" data-stats></span>
      </div>
      <div class="editor-area prose" contenteditable="true" data-editor data-upload="<?= e(admin_url('upload')) ?>" data-placeholder="نص الصفحة…"><?= $page['body'] ?></div>
      <textarea name="body" hidden data-editor-input><?= e($page['body']) ?></textarea>
      <input type="file" accept="image/jpeg,image/png,image/webp" hidden data-image-input>
      <?= $err('body') ?>
    </div>
    <p class="muted small">القائمة المرقمة تظهر في الموقع كبطاقات مرقمة، والاقتباس يظهر كملاحظة بارزة باللون الأحمر.</p>
  </div>

  <aside class="editor-side">
    <section class="panel side-panel">
      <button class="btn btn-primary btn-block" type="submit">حفظ الصفحة</button>
      <?php if (!empty($page['updated_at'])): ?><p class="muted small">آخر تعديل: <?= e(ar_date($page['updated_at'], true)) ?></p><?php endif; ?>
    </section>
    <section class="panel side-panel">
      <h2>صورة مرفقة بالصفحة</h2>
      <p class="muted small">تظهر أسفل النص مع وصفها، وتكبر عند الضغط عليها (مثل كتاب موافقة مكتب رئيس الوزراء في صفحة الامتيازات).</p>
      <?php if ($page['image']): ?>
        <img class="side-cover" src="<?= e(media_url($page['image'])) ?>" alt="">
        <label class="check"><input type="checkbox" name="remove_image" value="1"> إزالة الصورة</label>
      <?php endif; ?>
      <div class="<?= isset($errors['image']) ? 'has-error' : '' ?>"><?= file_pick('image', 'image/jpeg,image/png,image/webp') ?><?= $err('image') ?></div>
      <div class="field"><label for="cap">وصف الصورة</label><textarea id="cap" name="image_caption" rows="5" maxlength="1000"><?= e($page['image_caption']) ?></textarea></div>
    </section>
    <section class="panel side-panel">
      <h2>النص الأصلي</h2>
      <p class="muted small">يعيد نص الصفحة كما ورد في ملف المؤسسة (PDF) ويلغي تعديلاتك.</p>
      <button class="btn btn-ghost btn-block" type="submit" name="action" value="restore" formnovalidate data-confirm-btn="استرجاع النص الأصلي وإلغاء كل التعديلات على هذه الصفحة؟">استرجاع النص الأصلي</button>
    </section>
    <?php if ($slug === 'about'): ?>
    <section class="panel side-panel">
      <h2>الشهادات والموافقات</h2>
      <p class="muted small">صور الشهادات والكتب الرسمية تظهر أسفل صفحة «عن المؤسسة».</p>
      <a class="btn btn-block" href="<?= e(admin_url('documents')) ?>">إدارة الوثائق</a>
    </section>
    <?php endif; ?>
  </aside>
</form>
<script src="<?= e(asset('js/editor.js')) ?>" defer></script>
<?php admin_footer();
