<?php
/** تفاصيل عضو وإدارة طلبه */
require_once APP_ROOT . '/app/lib/members.php';
require_once APP_ROOT . '/app/lib/card.php';
require_once APP_ROOT . '/app/lib/mailer.php';

$m = q_row('SELECT m.*, u.name AS reviewer FROM members m LEFT JOIN users u ON u.id = m.reviewed_by WHERE m.id = ?', [(int) ($_GET['id'] ?? 0)])
    ?? abort(404, 'العضو غير موجود.');
$self = admin_url('member', ['id' => $m['id']]);

if (is_post()) {
    csrf_verify();
    if (!can('members.manage')) {
        abort(403, 'ليست لديك صلاحية إدارة العضويات.');
    }
    $action = (string) ($_POST['action'] ?? '');
    $uid = current_user()['id'];
    switch ($action) {
        case 'approve':
        case 'reject':
        case 'pending':
            $status = ['approve' => 'approved', 'reject' => 'rejected', 'pending' => 'pending'][$action];
            q('UPDATE members SET status = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?', [$status, $uid, $m['id']]);
            log_activity(['approved' => 'قبل عضوية', 'rejected' => 'رفض عضوية', 'pending' => 'أعاد عضوية للمراجعة'][$status], $m['full_name'], $self);
            flash('success', 'تم تغيير حالة الطلب إلى «' . member_status_label($status) . '».');
            break;
        case 'renew':
            $from = ($m['expires_at'] && strtotime($m['expires_at']) > time()) ? $m['expires_at'] : date('Y-m-d');
            $expires = date('Y-m-d', strtotime($from . ' +' . membership_validity_months() . ' months'));
            q('UPDATE members SET expires_at = ?, issued_at = ? WHERE id = ?', [$expires, date('Y-m-d'), $m['id']]);
            $m = array_merge($m, ['expires_at' => $expires, 'issued_at' => date('Y-m-d')]);
            q('UPDATE members SET card_file = ? WHERE id = ?', [generate_member_card($m), $m['id']]);
            log_activity('جدّد عضوية', $m['full_name'], $self);
            flash('success', 'جُدّدت العضوية حتى ' . ar_date($expires) . ' وأُعيد إصدار البطاقة.');
            break;
        case 'regenerate':
            q('UPDATE members SET card_file = ? WHERE id = ?', [generate_member_card($m), $m['id']]);
            flash('success', 'أُعيد إنشاء البطاقة بالقالب الحالي.');
            break;
        case 'notify':
            $m['card_file'] = $m['card_file'] ?: generate_member_card($m);
            if (notify_new_member($m)) {
                q('UPDATE members SET notified = 1 WHERE id = ?', [$m['id']]);
                flash('success', 'أُعيد إرسال الإشعار.');
            } else {
                flash('error', 'تعذّر الإرسال. تحقق من بريد الإشعارات في الإعدادات ومن إعدادات SMTP في config.php.');
            }
            break;
        case 'note':
            q('UPDATE members SET admin_note = ? WHERE id = ?', [mb_substr(trim((string) ($_POST['admin_note'] ?? '')), 0, 500), $m['id']]);
            flash('success', 'حُفظت الملاحظة.');
            break;
        case 'delete':
            q('DELETE FROM members WHERE id = ?', [$m['id']]);
            foreach ([STORAGE . '/photos/' . $m['photo'], STORAGE . '/cards/' . $m['card_file']] as $file) {
                if (basename($file) !== '' && is_file($file)) {
                    @unlink($file);
                }
            }
            log_activity('حذف عضوية', $m['full_name'] . ' (' . $m['membership_no'] . ')');
            flash('success', 'حُذف طلب العضوية.');
            redirect(admin_url('members'));
    }
    redirect($self);
}

$data = json_decode($m['data'], true) ?: [];
$expired = $m['expires_at'] && strtotime($m['expires_at']) < strtotime('today');
$fields = array_filter(membership_data_fields(), fn($f) => !in_array($f['type'], ['photo', 'agree'], true));
$prevId = q_value('SELECT id FROM members WHERE id < ? ORDER BY id DESC LIMIT 1', [$m['id']]);
$nextId = q_value('SELECT id FROM members WHERE id > ? ORDER BY id ASC LIMIT 1', [$m['id']]);
$nav = ($nextId ? '<a class="btn btn-ghost" href="' . e(admin_url('member', ['id' => $nextId])) . '">→ الأحدث</a>' : '')
    . ($prevId ? '<a class="btn btn-ghost" href="' . e(admin_url('member', ['id' => $prevId])) . '">الأقدم ←</a>' : '');
admin_header($m['full_name'], 'member', $nav);
?>
<div class="member-layout">
  <div class="member-main">
    <section class="panel member-head">
      <img class="member-photo" src="<?= e(member_photo_url($m)) ?>" alt="صورة <?= e($m['full_name']) ?>">
      <div>
        <div class="member-title"><h2><?= e($m['full_name']) ?></h2><?= member_badge($m['status']) ?><?php if ($expired): ?> <span class="badge badge-rejected">منتهية</span><?php endif; ?></div>
        <dl class="facts">
          <div><dt>رقم العضوية</dt><dd dir="ltr"><?= e($m['membership_no']) ?></dd></div>
          <div><dt>رمز التحقق</dt><dd dir="ltr"><?= e(member_verify_code($m)) ?></dd></div>
          <div><dt>تاريخ الطلب</dt><dd><?= e(ar_date($m['created_at'], true)) ?></dd></div>
          <div><dt>صالحة حتى</dt><dd><?= e(ar_date($m['expires_at'])) ?></dd></div>
          <?php if ($m['reviewer']): ?><div><dt>راجعه</dt><dd><?= e($m['reviewer']) ?> · <?= e(time_ago($m['reviewed_at'])) ?></dd></div><?php endif; ?>
          <div><dt>الإشعار</dt><dd><?= $m['notified'] ? 'أُرسل' : '<span class="muted">لم يُرسل</span>' ?></dd></div>
        </dl>
        <div class="contact-links">
          <?php if ($m['phone']): ?><a class="btn btn-sm btn-ghost" href="tel:<?= e($m['phone']) ?>"><?= icon('phone') ?> <span dir="ltr"><?= e($m['phone']) ?></span></a>
          <a class="btn btn-sm btn-ghost" href="https://wa.me/<?= e(preg_replace('/^0/', '964', preg_replace('/\D/', '', $m['phone']))) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?> واتساب</a><?php endif; ?>
          <?php if ($m['email']): ?><a class="btn btn-sm btn-ghost" href="mailto:<?= e($m['email']) ?>"><?= icon('mail') ?> <span dir="ltr"><?= e($m['email']) ?></span></a><?php endif; ?>
        </div>
      </div>
    </section>

    <section class="panel">
      <header class="panel-head"><h2>بيانات الاستمارة</h2></header>
      <dl class="data-list">
        <?php foreach ($fields as $f): $val = field_display($data[$f['name']] ?? ''); ?>
          <div><dt><?= e($f['label']) ?></dt><dd <?= in_array($f['type'], ['email', 'tel'], true) ? 'dir="ltr"' : '' ?>><?= $val !== '' ? nl2br(e($val)) : '<span class="muted">—</span>' ?></dd></div>
        <?php endforeach; ?>
      </dl>
    </section>
  </div>

  <aside class="member-side">
    <?php if (can('members.manage')): ?>
    <section class="panel side-panel">
      <h2>القرار</h2>
      <form method="post" class="decision">
        <?= csrf_field() ?>
        <?php if ($m['status'] !== 'approved'): ?><button class="btn btn-success btn-block" name="action" value="approve"><?= icon('check') ?> قبول العضوية</button><?php endif; ?>
        <?php if ($m['status'] !== 'rejected'): ?><button class="btn btn-danger-soft btn-block" name="action" value="reject">رفض الطلب</button><?php endif; ?>
        <?php if ($m['status'] !== 'pending'): ?><button class="btn btn-block" name="action" value="pending">إعادة للمراجعة</button><?php endif; ?>
      </form>
    </section>
    <?php endif; ?>

    <section class="panel side-panel">
      <h2>البطاقة</h2>
      <?php if ($m['card_file']): ?>
        <a href="<?= e(admin_url('member-file', ['id' => $m['id'], 'type' => 'card'])) ?>" target="_blank"><img class="card-thumb" src="<?= e(admin_url('member-file', ['id' => $m['id'], 'type' => 'card'])) ?>&amp;v=<?= is_file(STORAGE . '/cards/' . $m['card_file']) ? filemtime(STORAGE . '/cards/' . $m['card_file']) : 0 ?>" alt="بطاقة العضوية"></a>
        <a class="btn btn-block" href="<?= e(admin_url('member-file', ['id' => $m['id'], 'type' => 'card', 'dl' => 1])) ?>"><?= icon('download') ?> تنزيل البطاقة</a>
      <?php else: ?><p class="muted">لم تُنشأ البطاقة.</p><?php endif; ?>
      <?php if (can('members.manage')): ?>
      <form method="post" class="decision">
        <?= csrf_field() ?>
        <button class="btn btn-block" name="action" value="renew" data-confirm-btn="تجديد العضوية <?= membership_validity_months() ?> شهراً وإعادة إصدار البطاقة؟">تجديد العضوية</button>
        <button class="btn btn-block btn-ghost" name="action" value="regenerate">إعادة إنشاء البطاقة</button>
        <button class="btn btn-block btn-ghost" name="action" value="notify">إعادة إرسال الإشعار</button>
      </form>
      <?php endif; ?>
    </section>

    <?php if (can('members.manage')): ?>
    <section class="panel side-panel">
      <h2>ملاحظة داخلية</h2>
      <form method="post">
        <?= csrf_field() ?>
        <textarea name="admin_note" rows="3" maxlength="500" placeholder="لا تظهر للعضو"><?= e($m['admin_note']) ?></textarea>
        <button class="btn btn-sm" name="action" value="note">حفظ الملاحظة</button>
      </form>
    </section>
    <form method="post" data-confirm="حذف طلب «<?= e($m['full_name']) ?>» وصورته وبطاقته نهائياً؟">
      <?= csrf_field() ?><button class="link-danger" name="action" value="delete"><?= admin_icon('trash') ?> حذف الطلب نهائياً</button>
    </form>
    <?php endif; ?>
  </aside>
</div>
<?php admin_footer();
