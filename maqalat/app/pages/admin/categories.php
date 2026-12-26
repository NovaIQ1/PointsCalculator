<?php
/** إدارة الأقسام */
const CATEGORY_COLORS = ['#4B2A6B', '#B4442C', '#1F6F78', '#C98A1B', '#2E5E9E', '#7A3E65', '#3F7D4E', '#5A5A66'];

$editId = (int) ($_GET['edit'] ?? 0);
$errors = [];
$form = ['name' => '', 'slug' => '', 'description' => '', 'color' => CATEGORY_COLORS[count(categories()) % count(CATEGORY_COLORS)], 'sort_order' => count(categories()) + 1];
if ($editId) {
    $form = q_row('SELECT * FROM categories WHERE id = ?', [$editId]) ?? abort(404, 'القسم غير موجود.');
}

if (is_post()) {
    csrf_verify();
    $action = (string) ($_POST['action'] ?? 'save');
    if ($action === 'delete') {
        $cat = q_row('SELECT * FROM categories WHERE id = ?', [(int) ($_POST['id'] ?? 0)]);
        if ($cat) {
            q('DELETE FROM categories WHERE id = ?', [$cat['id']]);
            log_activity('حذف قسماً', $cat['name']);
            flash('success', 'حُذف القسم «' . $cat['name'] . '». مقالاته باقية بدون قسم.');
        }
        redirect(admin_url('categories'));
    }
    if ($action === 'reorder') {
        foreach ((array) ($_POST['order'] ?? []) as $cid => $n) {
            q('UPDATE categories SET sort_order = ? WHERE id = ?', [(int) $n, (int) $cid]);
        }
        flash('success', 'حُفظ ترتيب الأقسام.');
        redirect(admin_url('categories'));
    }

    $form = [
        'name'        => trim((string) ($_POST['name'] ?? '')),
        'slug'        => trim((string) ($_POST['slug'] ?? '')),
        'description' => trim(mb_substr((string) ($_POST['description'] ?? ''), 0, 300)),
        'color'       => CATEGORY_COLORS[0],
        'sort_order'  => (int) ($_POST['sort_order'] ?? 0),
    ];
    $color = ($_POST['color'] ?? '') === 'custom' ? ($_POST['color_custom'] ?? '') : ($_POST['color'] ?? '');
    if (is_string($color) && preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
        $form['color'] = strtoupper($color);
    }
    if ($form['name'] === '' || mb_strlen($form['name']) > 100) {
        $errors['name'] = 'اكتب اسماً للقسم (حتى 100 حرف).';
    } elseif (q_value('SELECT id FROM categories WHERE name = ? AND id <> ?', [$form['name'], $editId])) {
        $errors['name'] = 'يوجد قسم بهذا الاسم.';
    }
    if (!$errors) {
        $slug = unique_slug('categories', $form['slug'] !== '' ? $form['slug'] : $form['name'], $editId);
        if ($editId) {
            q('UPDATE categories SET name = ?, slug = ?, description = ?, color = ?, sort_order = ? WHERE id = ?', [$form['name'], $slug, $form['description'], $form['color'], $form['sort_order'], $editId]);
            flash('success', 'حُدّث القسم.');
        } else {
            q('INSERT INTO categories (name, slug, description, color, sort_order) VALUES (?, ?, ?, ?, ?)', [$form['name'], $slug, $form['description'], $form['color'], $form['sort_order']]);
            log_activity('أضاف قسماً', $form['name']);
            flash('success', 'أُضيف القسم «' . $form['name'] . '».');
        }
        redirect(admin_url('categories'));
    }
}

$cats = q_all("SELECT c.*, (SELECT COUNT(*) FROM posts p WHERE p.category_id = c.id) AS total,
                      (SELECT COUNT(*) FROM posts p WHERE p.category_id = c.id AND " . POST_PUBLIC . ") AS published
               FROM categories c ORDER BY c.sort_order, c.name");
admin_header('الأقسام', 'categories');
?>
<div class="split">
  <section class="panel">
    <header class="panel-head"><h2>أقسام الموقع</h2><span class="muted"><?= count($cats) ?> قسم</span></header>
    <?php if ($cats): ?>
    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="action" value="reorder">
      <div class="table-wrap">
      <table class="table">
        <thead><tr><th>القسم</th><th class="num">المقالات</th><th class="num">الترتيب</th><th><span class="sr-only">إجراءات</span></th></tr></thead>
        <tbody>
        <?php foreach ($cats as $c): ?>
          <tr class="<?= $editId === (int) $c['id'] ? 'is-selected' : '' ?>">
            <td><span class="cat-tag" style="--c:<?= e($c['color']) ?>"><?= e($c['name']) ?></span><?php if ($c['description']): ?><small class="cell-sub"><?= e(str_excerpt($c['description'], 80)) ?></small><?php endif; ?></td>
            <td class="num"><?= (int) $c['published'] ?><?= $c['total'] > $c['published'] ? ' <small class="muted">(+' . ($c['total'] - $c['published']) . ')</small>' : '' ?></td>
            <td class="num"><input class="order-input" type="number" name="order[<?= (int) $c['id'] ?>]" value="<?= (int) $c['sort_order'] ?>" aria-label="ترتيب <?= e($c['name']) ?>"></td>
            <td class="row-actions">
              <a href="<?= e(category_url($c['slug'])) ?>" target="_blank" title="عرض"><?= icon('eye') ?></a>
              <a href="<?= e(admin_url('categories', ['edit' => $c['id']])) ?>" title="تعديل"><?= icon('pen') ?></a>
              <button type="submit" form="del-<?= (int) $c['id'] ?>" class="danger" title="حذف"><?= admin_icon('trash') ?></button>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      </div>
      <div class="panel-foot"><button class="btn" type="submit">حفظ الترتيب</button></div>
    </form>
    <?php foreach ($cats as $c): ?>
      <form id="del-<?= (int) $c['id'] ?>" method="post" data-confirm="حذف قسم «<?= e($c['name']) ?>»؟ مقالاته ستبقى بدون قسم."><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"></form>
    <?php endforeach; ?>
    <?php else: ?>
      <p class="muted pad">لا توجد أقسام بعد. أضف أول قسم من النموذج.</p>
    <?php endif; ?>
  </section>

  <section class="panel form-panel">
    <h2 class="form-title"><?= $editId ? 'تعديل القسم' : 'قسم جديد' ?></h2>
    <form method="post" class="form-stack">
      <?= csrf_field() ?>
      <div class="field<?= isset($errors['name']) ? ' has-error' : '' ?>"><label for="c-name">الاسم</label><input id="c-name" name="name" value="<?= e($form['name']) ?>" required maxlength="100"><?= isset($errors['name']) ? '<p class="field-error">' . e($errors['name']) . '</p>' : '' ?></div>
      <div class="field"><label for="c-slug">الرابط <small>(اختياري)</small></label><input id="c-slug" name="slug" value="<?= e($form['slug']) ?>" placeholder="يُنشأ من الاسم"></div>
      <div class="field"><label for="c-desc">وصف قصير</label><textarea id="c-desc" name="description" rows="2" maxlength="300"><?= e($form['description']) ?></textarea></div>
      <div class="field">
        <span class="label">اللون</span>
        <div class="swatches">
          <?php foreach (CATEGORY_COLORS as $col): ?>
            <label class="swatch" style="--c:<?= $col ?>"><input type="radio" name="color" value="<?= $col ?>" <?= strtoupper($form['color']) === $col ? 'checked' : '' ?>><span class="sr-only"><?= $col ?></span></label>
          <?php endforeach; ?>
          <?php $custom = !in_array(strtoupper($form['color']), CATEGORY_COLORS, true); ?>
          <label class="swatch swatch-custom" title="لون آخر"><input type="radio" name="color" value="custom" <?= $custom ? 'checked' : '' ?>><input type="color" name="color_custom" value="<?= e($form['color']) ?>" aria-label="لون مخصص" data-custom-color></label>
        </div>
      </div>
      <div class="field"><label for="c-order">الترتيب</label><input id="c-order" type="number" name="sort_order" value="<?= (int) $form['sort_order'] ?>"></div>
      <div class="form-actions">
        <button class="btn btn-primary" type="submit"><?= $editId ? 'حفظ التعديل' : 'إضافة القسم' ?></button>
        <?php if ($editId): ?><a class="btn btn-ghost" href="<?= e(admin_url('categories')) ?>">إلغاء</a><?php endif; ?>
      </div>
    </form>
  </section>
</div>
<?php admin_footer();
