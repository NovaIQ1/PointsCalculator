<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require dirname(__DIR__) . '/includes/sanitize.php';
require __DIR__ . '/_layout.php';
$u = require_perm('articles');
$canPublish = can('articles_publish');

$id = (int) ($_GET['id'] ?? 0);
$article = $id ? q('SELECT * FROM articles WHERE id = ?', [$id])->fetch() : null;
if ($id && !$article) {
    flash('error', 'المقال غير موجود.');
    redirect('admin/articles.php');
}
if ($article && !$canPublish && ((int) $article['author_id'] !== (int) $u['id'] || $article['status'] === 'published')) {
    flash('error', 'لا يمكنك تعديل هذا المقال (المقالات المنشورة يعدّلها المدير فقط).');
    redirect('admin/articles.php');
}

$a = $article ?: ['title' => '', 'category' => article_categories()[0] ?? 'أخبار', 'excerpt' => '', 'body' => '', 'cover_image' => null, 'status' => 'draft', 'is_featured' => 0, 'published_at' => null];
$errors = [];

if (is_post()) {
    csrf_check();
    $a['title'] = trim((string) ($_POST['title'] ?? ''));
    $a['category'] = in_array($_POST['category'] ?? '', article_categories(), true) ? $_POST['category'] : (article_categories()[0] ?? 'أخبار');
    $a['excerpt'] = trim((string) ($_POST['excerpt'] ?? ''));
    $a['body'] = sanitize_html((string) ($_POST['body'] ?? ''));
    $a['is_featured'] = $canPublish && !empty($_POST['is_featured']) ? 1 : 0;
    $action = $_POST['action'] ?? 'draft';

    if ($a['title'] === '') {
        $errors[] = 'عنوان المقال مطلوب.';
    }
    if (trim(strip_tags($a['body'], '<img>')) === '') {
        $errors[] = 'محتوى المقال فارغ.';
    }
    if (mb_strlen($a['excerpt']) > 400) {
        $errors[] = 'الملخص يجب ألا يتجاوز 400 حرف.';
    }

    if (!empty($_POST['remove_cover']) && $a['cover_image']) {
        @unlink(APP_ROOT . '/uploads/articles/' . $a['cover_image']);
        $a['cover_image'] = null;
    }
    if (!empty($_FILES['cover']['name'])) {
        try {
            $new = save_uploaded_image($_FILES['cover'], APP_ROOT . '/uploads/articles', 1800);
            if ($a['cover_image']) {
                @unlink(APP_ROOT . '/uploads/articles/' . $a['cover_image']);
            }
            $a['cover_image'] = $new;
        } catch (RuntimeException $ex) {
            $errors[] = $ex->getMessage();
        }
    }

    if (!$errors) {
        $status = match (true) {
            $action === 'publish' && $canPublish => 'published',
            $action === 'unpublish' && $canPublish => 'draft',
            $action === 'publish' => 'pending', // المحرر يرسل للمراجعة
            $action === 'keep' => $a['status'],
            default => 'draft',
        };
        $publishedAt = $status === 'published' ? ($a['published_at'] ?: date('Y-m-d H:i:s')) : $a['published_at'];
        if ($article) {
            q('UPDATE articles SET title=?, category=?, excerpt=?, body=?, cover_image=?, status=?, is_featured=?, published_at=? WHERE id=?',
                [$a['title'], $a['category'], $a['excerpt'] ?: null, $a['body'], $a['cover_image'], $status, $a['is_featured'], $publishedAt, $id]);
        } else {
            q('INSERT INTO articles (title, category, excerpt, body, cover_image, status, is_featured, author_id, published_at) VALUES (?,?,?,?,?,?,?,?,?)',
                [$a['title'], $a['category'], $a['excerpt'] ?: null, $a['body'], $a['cover_image'], $status, $a['is_featured'], $u['id'], $publishedAt]);
            $id = (int) db()->lastInsertId();
        }
        if ($a['is_featured']) {
            q('UPDATE articles SET is_featured = 0 WHERE id <> ?', [$id]);
        }
        flash('success', match ($status) {
            'published' => 'تم نشر المقال.',
            'pending' => 'تم إرسال المقال للمراجعة.',
            default => 'تم حفظ المقال كمسودة.',
        });
        redirect('admin/article-edit.php?id=' . $id);
    }
}

admin_header($article ? 'تعديل مقال' : 'مقال جديد', 'articles');
?>
<?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>

<form method="post" enctype="multipart/form-data" class="editor-layout" id="article-form" data-upload="<?= url('admin/upload.php') ?>">
  <?= csrf_field() ?>
  <div class="editor-main">
    <input class="title-input" name="title" placeholder="عنوان المقال" value="<?= e($a['title']) ?>" required maxlength="255">
    <div class="rich-editor">
      <div class="rte-toolbar" role="toolbar">
        <button type="button" data-cmd="formatBlock" data-val="h2" title="عنوان رئيسي">ع١</button>
        <button type="button" data-cmd="formatBlock" data-val="h3" title="عنوان فرعي">ع٢</button>
        <button type="button" data-cmd="formatBlock" data-val="p" title="فقرة">¶</button>
        <span class="sep"></span>
        <button type="button" data-cmd="bold" title="عريض"><b>B</b></button>
        <button type="button" data-cmd="italic" title="مائل"><i>I</i></button>
        <button type="button" data-cmd="underline" title="تسطير"><u>U</u></button>
        <span class="sep"></span>
        <button type="button" data-cmd="insertUnorderedList" title="قائمة نقطية">• ≡</button>
        <button type="button" data-cmd="insertOrderedList" title="قائمة مرقّمة">1. ≡</button>
        <button type="button" data-cmd="formatBlock" data-val="blockquote" title="اقتباس">❝</button>
        <span class="sep"></span>
        <button type="button" data-cmd="link" title="رابط">🔗</button>
        <button type="button" data-cmd="image" title="إدراج صورة">🖼</button>
        <button type="button" data-cmd="removeFormat" title="إزالة التنسيق">⌫</button>
      </div>
      <div class="rte-content prose" id="rte" contenteditable="true" data-placeholder="اكتب محتوى المقال هنا…"><?= $a['body'] ?></div>
      <textarea name="body" id="body" hidden><?= e($a['body']) ?></textarea>
      <input type="file" id="rte-image" accept="image/*" hidden>
    </div>
  </div>

  <aside class="editor-side">
    <section class="panel pad">
      <h3>النشر</h3>
      <p>الحالة: <?= status_badge($a['status']) ?></p>
      <?php if (!empty($a['published_at'])): ?><p class="muted small">نُشر في <?= e(ar_date($a['published_at'], true)) ?></p><?php endif; ?>
      <div class="stack">
        <?php if ($canPublish): ?>
          <button class="btn btn-primary btn-block" name="action" value="publish"><?= $a['status'] === 'published' ? 'تحديث المقال المنشور' : 'نشر الآن' ?></button>
          <?php if ($a['status'] === 'published'): ?>
            <button class="btn btn-light btn-block" name="action" value="unpublish">إلغاء النشر (مسودة)</button>
          <?php else: ?>
            <button class="btn btn-light btn-block" name="action" value="draft">حفظ كمسودة</button>
          <?php endif; ?>
        <?php else: ?>
          <button class="btn btn-primary btn-block" name="action" value="publish">إرسال للمراجعة</button>
          <button class="btn btn-light btn-block" name="action" value="draft">حفظ كمسودة</button>
        <?php endif; ?>
        <?php if ($article): ?><a class="btn btn-ghost btn-block" href="<?= url('article.php?id=' . $id) ?>" target="_blank">معاينة</a><?php endif; ?>
      </div>
    </section>

    <section class="panel pad">
      <h3>التصنيف</h3>
      <select name="category">
        <?php foreach (article_categories() as $c): ?><option<?= $a['category'] === $c ? ' selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
      </select>
      <?php if ($canPublish): ?>
        <label class="check"><input type="checkbox" name="is_featured" value="1"<?= $a['is_featured'] ? ' checked' : '' ?>> مقال مميز (يظهر أولاً في الرئيسية)</label>
      <?php endif; ?>
    </section>

    <section class="panel pad">
      <h3>صورة الغلاف</h3>
      <label class="cover-drop">
        <img id="cover-preview" src="<?= $a['cover_image'] ? e(upload_url('articles/' . $a['cover_image'])) : '' ?>" alt=""<?= $a['cover_image'] ? '' : ' hidden' ?>>
        <span<?= $a['cover_image'] ? ' hidden' : '' ?>>اضغط لاختيار صورة</span>
        <input type="file" name="cover" accept="image/*" hidden>
      </label>
      <?php if ($a['cover_image']): ?><label class="check"><input type="checkbox" name="remove_cover" value="1"> إزالة الصورة</label><?php endif; ?>
    </section>

    <section class="panel pad">
      <h3>ملخص قصير</h3>
      <textarea name="excerpt" rows="4" maxlength="400" placeholder="يظهر في بطاقة المقال (اختياري)"><?= e($a['excerpt']) ?></textarea>
    </section>
  </aside>
</form>
<?php admin_footer(['editor.js']); ?>
