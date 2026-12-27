<?php
/** كتابة مقال أو تعديله */
$u = current_user();
$id = (int) ($_GET['id'] ?? 0);
$canPublish = can('posts.publish');
$canPin = can('posts.all');
$post = [
    'id' => 0, 'title' => '', 'slug' => '', 'excerpt' => '', 'body' => '', 'cover' => '', 'category_id' => null,
    'author_id' => $u['id'], 'status' => 'draft', 'is_featured' => 0, 'feature_order' => 0, 'published_at' => null, 'views' => 0, 'updated_at' => null,
];
if ($id) {
    $post = q_row('SELECT * FROM posts WHERE id = ?', [$id]) ?? abort(404, 'المقال غير موجود.');
    $own = (int) $post['author_id'] === (int) $u['id'];
    if (!can('posts.all') && !$own) {
        abort(403, 'لا يمكنك تعديل مقالات الكتّاب الآخرين.');
    }
    if ($post['status'] === 'published' && !$canPublish) {
        flash('warning', 'هذا المقال منشور، ولا يمكنك تعديله بدون صلاحية النشر. تواصل مع المحرر.');
        redirect(admin_url('posts'));
    }
}

$errors = [];
if (is_post()) {
    csrf_verify();

    if (($_POST['action'] ?? '') === 'delete') {
        // الحذف يتم من صفحة القائمة بنفس الشروط
        redirect(admin_url('posts'));
    }

    $action = (string) ($_POST['action'] ?? 'draft');
    $title = trim(preg_replace('/\s+/u', ' ', (string) ($_POST['title'] ?? '')));
    $body = sanitize_html((string) ($_POST['body'] ?? ''));
    $excerpt = trim(preg_replace('/\s+/u', ' ', mb_substr((string) ($_POST['excerpt'] ?? ''), 0, 500)));
    $catId = (int) ($_POST['category_id'] ?? 0) ?: null;
    if ($catId && !q_value('SELECT id FROM categories WHERE id = ?', [$catId])) {
        $catId = null;
    }

    if ($title === '') {
        $errors['title'] = 'اكتب عنواناً للمقال.';
    } elseif (mb_strlen($title) > 255) {
        $errors['title'] = 'العنوان طويل جداً.';
    }
    if (in_array($action, ['publish', 'submit'], true) && mb_strlen(trim(strip_tags($body))) < 20) {
        $errors['body'] = 'نص المقال قصير جداً للنشر.';
    }

    // الحالة الجديدة حسب الزر والصلاحية
    $status = match ($action) {
        'publish' => $canPublish ? 'published' : 'pending',
        'submit'  => 'pending',
        default   => 'draft',
    };
    $publishedAt = $post['published_at'];
    if ($status === 'published') {
        $when = trim((string) ($_POST['published_at'] ?? ''));
        if ($when !== '') {
            $dt = DateTime::createFromFormat('Y-m-d\TH:i', $when);
            if (!$dt) {
                $errors['published_at'] = 'تاريخ النشر غير صحيح.';
            } else {
                $publishedAt = $dt->format('Y-m-d H:i:s');
            }
        } elseif (!$publishedAt || $post['status'] !== 'published') {
            $publishedAt = date('Y-m-d H:i:s');
        }
    }

    $slugInput = trim((string) ($_POST['slug'] ?? ''));
    $slug = ($slugInput !== '' && ($canPublish || !$id)) ? unique_slug('posts', $slugInput, $id) : ($post['slug'] ?: unique_slug('posts', $title ?: 'post', $id));

    $cover = $post['cover'];
    if (!empty($_FILES['cover']['name'])) {
        try {
            $cover = store_public_image($_FILES['cover'], 'covers', 1800);
        } catch (RuntimeException $e) {
            $errors['cover'] = $e->getMessage();
        }
    } elseif (!empty($_POST['remove_cover'])) {
        $cover = '';
    }
    // تثبيت المقال في «المقالات المختارة» بالرئيسية (للمدير والمحررين فقط)
    $featured = $canPin ? (empty($_POST['is_featured']) ? 0 : 1) : (int) $post['is_featured'];
    $featureOrder = $canPin ? max(0, min(999, (int) ($_POST['feature_order'] ?? 0))) : (int) $post['feature_order'];

    if (!$errors) {
        $values = [$title, $slug, $excerpt, $body, $cover, $catId, $status, $featured, $featureOrder, reading_minutes($body), $status === 'published' ? $publishedAt : null];
        if ($id) {
            q('UPDATE posts SET title = ?, slug = ?, excerpt = ?, body = ?, cover = ?, category_id = ?, status = ?, is_featured = ?, feature_order = ?, reading_minutes = ?, published_at = ? WHERE id = ?', [...$values, $id]);
        } else {
            q('INSERT INTO posts (title, slug, excerpt, body, cover, category_id, status, is_featured, feature_order, reading_minutes, published_at, author_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [...$values, $u['id']]);
            $id = (int) db()->lastInsertId();
        }
        if ($cover !== $post['cover']) {
            delete_public_file($post['cover']);
        }
        $link = admin_url('post-edit', ['id' => $id]);
        if ($status === 'published') {
            $future = strtotime((string) $publishedAt) > time();
            log_activity($future ? 'جدول نشر مقال' : ($post['status'] === 'published' ? 'حدّث مقالاً' : 'نشر مقالاً'), $title, $link);
            flash('success', $future ? 'جُدول المقال وسيظهر في ' . ar_date($publishedAt, true) . '.' : 'نُشر المقال وأصبح ظاهراً للزوار.');
        } elseif ($status === 'pending') {
            log_activity('أرسل مقالاً للمراجعة', $title, $link);
            flash('success', 'أُرسل المقال إلى الإدارة، وسيظهر في الموقع بعد الموافقة عليه.');
        } else {
            if ($post['status'] === 'published') {
                log_activity('ألغى نشر مقال', $title, $link);
            }
            flash('success', 'حُفظت المسودة.');
        }
        redirect($link);
    }
    $post = array_merge($post, ['title' => $title, 'slug' => $slugInput, 'excerpt' => $excerpt, 'body' => $body, 'category_id' => $catId, 'cover' => $cover, 'is_featured' => $featured, 'feature_order' => $featureOrder]);
}

$isPublished = $post['status'] === 'published';
$scheduledValue = $post['published_at'] ? date('Y-m-d\TH:i', strtotime((string) $post['published_at'])) : '';
$err = fn($k) => isset($errors[$k]) ? '<p class="field-error">' . e($errors[$k]) . '</p>' : '';
$actions = $id && $isPublished ? '<a class="btn btn-ghost" href="' . e(post_url($post)) . '" target="_blank">' . icon('eye') . ' عرض</a>'
    : ($id ? '<a class="btn btn-ghost" href="' . e(post_url($post)) . '" target="_blank">' . icon('eye') . ' معاينة</a>' : '');

admin_header($id ? 'تحرير المقال' : 'مقال جديد', 'post-edit', $actions);
?>
<?php if ($errors): ?><div class="alert alert-error">لم يُحفظ المقال: <?= e(implode(' ', $errors)) ?></div><?php endif; ?>
<?php if ($post['status'] === 'pending' && can('posts.all') && (int) $post['author_id'] !== (int) $u['id']): ?>
  <div class="alert alert-info">هذا المقال بانتظار موافقتك. راجعه ثم اضغط «نشر» للموافقة، أو ارفضه من قائمة المقالات.</div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="editor-layout" id="post-form" data-editor-form>
  <?= csrf_field() ?>
  <div class="editor-main">
    <div class="field<?= isset($errors['title']) ? ' has-error' : '' ?>">
      <label class="sr-only" for="title">العنوان</label>
      <textarea id="title" name="title" class="title-input" rows="1" placeholder="عنوان المقال" required maxlength="255"><?= e($post['title']) ?></textarea>
      <?= $err('title') ?>
    </div>
    <div class="field">
      <label class="sr-only" for="excerpt">مقدمة قصيرة</label>
      <textarea id="excerpt" name="excerpt" class="dek-input" rows="2" maxlength="500" placeholder="مقدمة قصيرة تظهر تحت العنوان وفي القوائم (اختياري)"><?= e($post['excerpt']) ?></textarea>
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
        <button type="button" data-cmd="formatBlock" data-val="blockquote" title="اقتباس"><?= icon('quote') ?></button>
        <button type="button" data-cmd="insertUnorderedList" title="قائمة نقطية">•≡</button>
        <button type="button" data-cmd="insertOrderedList" title="قائمة مرقمة">١≡</button>
        <button type="button" data-cmd="insertHorizontalRule" title="فاصل">―</button>
        <span class="sep"></span>
        <button type="button" data-action="link" title="رابط"><?= icon('link') ?></button>
        <button type="button" data-action="image" title="إدراج صورة"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 16-5-5-9 9"/></svg></button>
        <button type="button" data-cmd="removeFormat" title="إزالة التنسيق">⌫</button>
        <span class="sep"></span>
        <button type="button" data-cmd="undo" title="تراجع">↶</button>
        <button type="button" data-cmd="redo" title="إعادة">↷</button>
        <span class="editor-stats" data-stats></span>
      </div>
      <div class="editor-area prose" contenteditable="true" data-editor data-upload="<?= e(admin_url('upload')) ?>" data-placeholder="ابدأ الكتابة هنا… استخدم «ع١» و«ع٢» للعناوين ليظهر فهرس المقال تلقائياً."><?= $post['body'] ?></div>
      <textarea name="body" hidden data-editor-input><?= e($post['body']) ?></textarea>
      <input type="file" accept="image/jpeg,image/png,image/webp" hidden data-image-input>
      <?= $err('body') ?>
    </div>
  </div>

  <aside class="editor-side">
    <section class="panel side-panel">
      <h2>النشر</h2>
      <dl class="publish-info">
        <div><dt>الحالة</dt><dd><?= $id ? status_badge($post) : '<span class="badge badge-draft">جديد</span>' ?></dd></div>
        <?php if ($id): ?><div><dt>آخر تعديل</dt><dd><?= e(time_ago($post['updated_at'])) ?></dd></div><?php endif; ?>
        <?php if ($isPublished): ?><div><dt>القراءات</dt><dd><?= ar_num((int) $post['views']) ?></dd></div><?php endif; ?>
      </dl>
      <?php if ($canPublish): ?>
        <div class="field<?= isset($errors['published_at']) ? ' has-error' : '' ?>">
          <label for="published_at">موعد النشر <small>(اتركه فارغاً للنشر الآن)</small></label>
          <input type="datetime-local" id="published_at" name="published_at" value="<?= e($isPublished ? $scheduledValue : '') ?>">
          <?= $err('published_at') ?>
        </div>
      <?php endif; ?>
      <div class="publish-actions">
        <?php if ($canPublish): ?>
          <button class="btn btn-primary btn-block" type="submit" name="action" value="publish"><?= $isPublished ? 'تحديث المقال' : 'نشر' ?></button>
          <button class="btn btn-block" type="submit" name="action" value="draft" formnovalidate><?= $isPublished ? 'إلغاء النشر (مسودة)' : ($post['status'] === 'pending' ? 'إعادة كمسودة' : 'حفظ كمسودة') ?></button>
        <?php else: ?>
          <button class="btn btn-primary btn-block" type="submit" name="action" value="submit"><?= $post['status'] === 'pending' ? 'تحديث وإبقاؤه للمراجعة' : 'إرسال للمراجعة' ?></button>
          <button class="btn btn-block" type="submit" name="action" value="draft" formnovalidate>حفظ كمسودة</button>
          <p class="muted small">سيظهر المقال للزوار بعد موافقة الإدارة.</p>
        <?php endif; ?>
      </div>
    </section>

    <section class="panel side-panel">
      <h2>التصنيف</h2>
      <div class="field">
        <label for="category_id">القسم</label>
        <select id="category_id" name="category_id">
          <option value="">— بدون قسم —</option>
          <?php foreach (categories() as $c): ?><option value="<?= (int) $c['id'] ?>" <?= (int) $post['category_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
        </select>
        <?php if (!categories() && can('categories')): ?><small><a href="<?= e(admin_url('categories')) ?>">أضف أقساماً أولاً</a></small><?php endif; ?>
      </div>
      <?php if ($canPin): ?>
        <label class="check"><input type="checkbox" name="is_featured" value="1" <?= $post['is_featured'] ? 'checked' : '' ?>> تثبيت في الرئيسية (المقالات المختارة)</label>
        <label class="inline-label">ترتيب الظهور <input type="number" name="feature_order" min="0" max="999" value="<?= (int) $post['feature_order'] ?>" class="input-xs"></label>
        <small class="muted">الأصغر يظهر أولاً. المقال المثبّت الأول يظهر كبيراً.</small>
      <?php endif; ?>
    </section>

    <section class="panel side-panel">
      <h2>صورة الغلاف</h2>
      <div class="cover-pick" data-cover-pick>
        <img src="<?= e(upload_url($post['cover'])) ?>" alt="" <?= $post['cover'] ? '' : 'hidden' ?> data-cover-preview>
        <label class="cover-drop<?= isset($errors['cover']) ? ' has-error' : '' ?>" for="cover"><span><?= $post['cover'] ? 'تغيير الصورة' : 'اختر صورة الغلاف' ?></span><small>يُفضّل عرضية 1600×900</small></label>
        <input type="file" id="cover" name="cover" accept="image/jpeg,image/png,image/webp" class="sr-only">
        <?php if ($post['cover']): ?><label class="check"><input type="checkbox" name="remove_cover" value="1"> إزالة الغلاف</label><?php endif; ?>
        <?= $err('cover') ?>
      </div>
    </section>

    <section class="panel side-panel">
      <h2>رابط المقال</h2>
      <div class="field">
        <label for="slug">الرابط المختصر <small>(يُنشأ من العنوان تلقائياً)</small></label>
        <input id="slug" name="slug" value="<?= e($post['slug']) ?>" <?= $id && !$canPublish ? 'readonly' : '' ?> placeholder="يُنشأ تلقائياً">
      </div>
    </section>
  </aside>
</form>
<script src="<?= e(asset('js/editor.js')) ?>" defer></script>
<?php admin_footer();
