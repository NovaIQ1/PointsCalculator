<?php
/** معرض الوثائق: الشهادات والموافقات الرسمية في صفحة «عن المؤسسة» */
$errors = [];
if (is_post()) {
    csrf_verify();
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);
    if ($action === 'add') {
        $title = trim((string) ($_POST['title'] ?? ''));
        if ($title === '') {
            $errors['title'] = 'اكتب عنوان الوثيقة.';
        }
        if (($_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            $errors['file'] = 'اختر صورة الوثيقة.';
        }
        if (!$errors) {
            try {
                $file = store_public_image($_FILES['file'], 'docs', 2400);
                $order = (int) q_value('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM documents');
                q('INSERT INTO documents (title, caption, file, sort_order) VALUES (?, ?, ?, ?)',
                    [mb_substr($title, 0, 190), mb_substr(trim((string) ($_POST['caption'] ?? '')), 0, 500), $file, $order]);
                log_activity('أضاف وثيقة', $title, admin_url('documents'));
                flash('success', 'أُضيفت الوثيقة.');
                redirect(admin_url('documents'));
            } catch (RuntimeException $e) {
                $errors['file'] = $e->getMessage();
            }
        }
    } elseif ($action === 'save' && $id) {
        q('UPDATE documents SET title = ?, caption = ?, sort_order = ? WHERE id = ?', [
            mb_substr(trim((string) ($_POST['title'] ?? '')), 0, 190) ?: 'وثيقة',
            mb_substr(trim((string) ($_POST['caption'] ?? '')), 0, 500), (int) ($_POST['sort_order'] ?? 0), $id,
        ]);
        flash('success', 'حُفظت الوثيقة.');
        redirect(admin_url('documents'));
    } elseif ($action === 'delete' && $id) {
        $doc = q_row('SELECT * FROM documents WHERE id = ?', [$id]);
        if ($doc) {
            q('DELETE FROM documents WHERE id = ?', [$id]);
            if (!str_starts_with($doc['file'], 'assets/')) {
                delete_public_file($doc['file']);
            }
            log_activity('حذف وثيقة', $doc['title']);
            flash('success', 'حُذفت الوثيقة.');
        }
        redirect(admin_url('documents'));
    }
}
$docs = foundation_documents();
admin_header('الوثائق والشهادات', 'documents', '<a class="btn btn-ghost" href="' . e(url('about')) . '#documents" target="_blank">' . admin_icon('external') . ' عرضها في الموقع</a>');
?>
<p class="lead">صور الشهادات والموافقات والكتب الرسمية للمؤسسة. تظهر في صفحة «عن المؤسسة» تحت عنوان «الشهادات والموافقات الرسمية»، وتكبر عند الضغط عليها.</p>

<details class="panel add-member" <?= $errors || !$docs ? 'open' : '' ?>>
  <summary><h2><?= admin_icon('plus') ?> إضافة وثيقة</h2><span class="muted">صورة JPG أو PNG (صورة ضوئية أو سكانر)</span></summary>
  <form method="post" enctype="multipart/form-data" class="form-grid" novalidate>
    <?= csrf_field() ?><input type="hidden" name="action" value="add">
    <div class="field field-full <?= isset($errors['title']) ? 'has-error' : '' ?>"><label for="d-title">عنوان الوثيقة <span class="req">*</span></label><input id="d-title" name="title" maxlength="190" required placeholder="مثال: شهادة تسجيل المؤسسة لدى الأمانة العامة لمجلس الوزراء" value="<?= e($_POST['title'] ?? '') ?>"><?php if (isset($errors['title'])): ?><small class="field-error"><?= e($errors['title']) ?></small><?php endif; ?></div>
    <div class="field field-full"><label for="d-cap">وصف قصير</label><input id="d-cap" name="caption" maxlength="500" placeholder="مثال: بالعدد 1831 في 2013/10/29" value="<?= e($_POST['caption'] ?? '') ?>"></div>
    <div class="field field-full <?= isset($errors['file']) ? 'has-error' : '' ?>"><?= file_pick('file', 'image/jpeg,image/png,image/webp', 'd-file') ?><?php if (isset($errors['file'])): ?><small class="field-error"><?= e($errors['file']) ?></small><?php endif; ?></div>
    <div class="field-full"><button class="btn btn-primary" type="submit">رفع الوثيقة</button></div>
  </form>
</details>

<?php if ($docs): ?>
<div class="docs-admin">
  <?php foreach ($docs as $d): ?>
  <form method="post" class="panel doc-admin">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
    <a href="<?= e(media_url($d['file'])) ?>" target="_blank" class="doc-admin-img"><img src="<?= e(media_url($d['file'])) ?>" alt="" loading="lazy"></a>
    <div class="doc-admin-fields">
      <div class="field"><label>العنوان</label><input name="title" value="<?= e($d['title']) ?>" maxlength="190"></div>
      <div class="field"><label>الوصف</label><textarea name="caption" rows="2" maxlength="500"><?= e($d['caption']) ?></textarea></div>
      <div class="doc-admin-actions">
        <label class="inline-label">الترتيب <input type="number" name="sort_order" value="<?= (int) $d['sort_order'] ?>" class="input-xs"></label>
        <button class="btn btn-sm" name="action" value="save">حفظ</button>
        <button class="link-danger" name="action" value="delete" data-confirm-btn="حذف الوثيقة «<?= e($d['title']) ?>»؟"><?= admin_icon('trash') ?> حذف</button>
      </div>
    </div>
  </form>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<?php admin_footer();
