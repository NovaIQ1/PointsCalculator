<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require dirname(__DIR__) . '/includes/card.php';
require dirname(__DIR__) . '/includes/mailer.php';
require __DIR__ . '/_layout.php';
require_perm('members');

$id = (int) ($_GET['id'] ?? 0);
$m = q('SELECT * FROM members WHERE id = ?', [$id])->fetch();
if (!$m) {
    flash('error', 'الطلب غير موجود.');
    redirect('admin/members.php');
}

if (is_post()) {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if (in_array($action, ['approve', 'reject', 'pending', 'delete'], true) && !can('members_manage')) {
        flash('error', 'ليست لديك صلاحية لتعديل الطلبات.');
        redirect('admin/member.php?id=' . $id);
    }
    switch ($action) {
        case 'approve':
        case 'reject':
        case 'pending':
            $new = ['approve' => 'approved', 'reject' => 'rejected', 'pending' => 'pending'][$action];
            q('UPDATE members SET status = ? WHERE id = ?', [$new, $id]);
            flash('success', 'تم تحديث حالة الطلب.');
            break;
        case 'regenerate':
            try {
                $file = generate_member_card($m);
                q('UPDATE members SET card_file = ? WHERE id = ?', [$file, $id]);
                flash('success', 'تم إعادة توليد البطاقة بالقالب الحالي.');
            } catch (Throwable $ex) {
                flash('error', 'تعذّر توليد البطاقة: ' . $ex->getMessage());
            }
            break;
        case 'resend':
            $m['card_file'] = $m['card_file'] ?: generate_member_card($m);
            if (notify_new_member($m)) {
                q('UPDATE members SET notified = 1 WHERE id = ?', [$id]);
                flash('success', 'تم إرسال البطاقة.');
            } else {
                flash('error', 'تعذّر الإرسال — تحقق من البريد المستلم في الإعدادات ومن إعدادات SMTP/تيليگرام في config.php.');
            }
            break;
        case 'delete':
            foreach (['photos' => $m['photo'], 'cards' => $m['card_file']] as $dir => $f) {
                if ($f && is_file(STORAGE . "/$dir/" . basename($f))) {
                    @unlink(STORAGE . "/$dir/" . basename($f));
                }
            }
            q('DELETE FROM members WHERE id = ?', [$id]);
            flash('success', 'تم حذف الطلب.');
            redirect('admin/members.php');
    }
    redirect('admin/member.php?id=' . $id);
}

$data = json_decode($m['data'], true) ?: [];
$v = $m['card_file'] && is_file(STORAGE . '/cards/' . $m['card_file']) ? filemtime(STORAGE . '/cards/' . $m['card_file']) : 0;

admin_header('طلب عضوية: ' . $m['full_name'], 'members');
?>
<div class="toolbar">
  <a class="btn btn-ghost" href="<?= url('admin/members.php') ?>">→ رجوع للقائمة</a>
  <div class="spacer"></div>
  <?php if (can('members_manage')): ?>
    <form method="post" class="inline"><?= csrf_field() ?>
      <?php if ($m['status'] !== 'approved'): ?><button class="btn btn-primary" name="action" value="approve">✓ قبول</button><?php endif; ?>
      <?php if ($m['status'] !== 'rejected'): ?><button class="btn btn-danger-light" name="action" value="reject">✗ رفض</button><?php endif; ?>
      <?php if ($m['status'] !== 'pending'): ?><button class="btn btn-light" name="action" value="pending">إرجاع لـ«جديد»</button><?php endif; ?>
    </form>
  <?php endif; ?>
</div>

<div class="member-view">
  <section class="panel pad">
    <div class="member-head">
      <?php if ($m['photo']): ?><a href="<?= url('media.php?type=photo&id=' . $id) ?>" target="_blank"><img class="member-photo" src="<?= url('media.php?type=photo&id=' . $id) ?>" alt=""></a><?php endif; ?>
      <div>
        <h2><?= e($m['full_name']) ?></h2>
        <p class="mono" dir="ltr"><?= e($m['membership_no']) ?></p>
        <p><?= member_status_badge($m['status']) ?> <span class="muted small">قُدّم في <?= e(ar_date($m['created_at'], true)) ?></span></p>
      </div>
    </div>
    <dl class="details">
      <?php foreach (membership_data_fields() as $f): if ($f['type'] === 'photo') continue; ?>
        <dt><?= e($f['label']) ?></dt>
        <dd<?= in_array($f['type'], ['email', 'tel'], true) ? ' dir="ltr"' : '' ?>><?= nl2br(e(field_display($data[$f['name']] ?? ''))) ?: '<span class="muted">—</span>' ?></dd>
      <?php endforeach; ?>
      <dt>عنوان IP</dt><dd dir="ltr" class="muted"><?= e($m['ip']) ?></dd>
      <dt>أُرسلت لك البطاقة؟</dt><dd><?= $m['notified'] ? 'نعم' : '<span class="muted">لا (تحقق من إعدادات الإرسال)</span>' ?></dd>
    </dl>
  </section>

  <section class="panel pad">
    <h3>بطاقة العضوية</h3>
    <?php if ($m['card_file']): ?>
      <img class="card-img" src="<?= url('media.php?type=card&id=' . $id . '&v=' . $v) ?>" alt="بطاقة العضوية">
    <?php else: ?>
      <p class="muted">لم تُولّد البطاقة بعد.</p>
    <?php endif; ?>
    <div class="stack">
      <?php if ($m['card_file']): ?><a class="btn btn-sun btn-block" href="<?= url('media.php?type=card&dl=1&id=' . $id) ?>">⇩ تحميل البطاقة</a><?php endif; ?>
      <form method="post"><?= csrf_field() ?>
        <button class="btn btn-light btn-block" name="action" value="regenerate">↻ إعادة توليد البطاقة</button>
        <button class="btn btn-light btn-block" name="action" value="resend">✉ إعادة إرسال البطاقة لي</button>
      </form>
      <p class="muted small">رابط البطاقة الخاص بالعضو:<br><input class="copy" readonly value="<?= e(full_url('membership-done.php?t=' . $m['token'])) ?>" onclick="this.select()"></p>
      <?php if (can('members_manage')): ?>
      <form method="post" onsubmit="return confirm('حذف الطلب وصورته وبطاقته نهائياً؟')"><?= csrf_field() ?>
        <button class="btn btn-danger btn-block" name="action" value="delete">حذف الطلب نهائياً</button>
      </form>
      <?php endif; ?>
    </div>
  </section>
</div>
<?php admin_footer(); ?>
