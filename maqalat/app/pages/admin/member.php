<?php
/** تفاصيل عضو وإدارة طلبه */
require_once APP_ROOT . '/app/lib/members.php';
require_once APP_ROOT . '/app/lib/card.php';
require_once APP_ROOT . '/app/lib/mailer.php';

$m = q_row('SELECT m.*, u.name AS reviewer FROM members m LEFT JOIN users u ON u.id = m.reviewed_by WHERE m.id = ?', [(int) ($_GET['id'] ?? 0)])
    ?? abort(404, 'العضو غير موجود.');
$self = admin_url('member', ['id' => $m['id']]);
$data = json_decode($m['data'], true) ?: [];

// طلب التجديد: الرقم القديم الذي كتبه المتقدم والسجل المطابق له إن وُجد
$isRenewal = ($data['membership_type'] ?? '') === RENEWAL_TYPE;
$oldNo = $isRenewal ? strtoupper(trim(latin_digits((string) ($data['membership_number'] ?? '')))) : '';
$oldRecord = ($oldNo !== '' && $oldNo !== $m['membership_no'])
    ? q_row('SELECT * FROM members WHERE membership_no = ? AND id <> ?', [$oldNo, $m['id']]) : null;

/** يعيد إصدار الهوية بعد أي تغيير يظهر عليها */
$refreshCard = function (int $id): void {
    $row = q_row('SELECT * FROM members WHERE id = ?', [$id]);
    try {
        q('UPDATE members SET card_file = ? WHERE id = ?', [generate_member_card($row), $id]);
    } catch (Throwable $e) {
        error_log('card: ' . $e->getMessage());
    }
};

if (is_post()) {
    csrf_verify();
    if (!can('members.manage')) {
        abort(403, 'ليست لديك صلاحية إدارة العضويات.');
    }
    $action = (string) ($_POST['action'] ?? '');
    $uid = current_user()['id'];
    switch ($action) {
        case 'approve':
            // تاريخ الإصدار يبدأ من يوم القبول (إلا إذا كانت العضوية سارية أصلاً)
            $valid = $m['status'] === 'approved' && $m['expires_at'] && strtotime($m['expires_at']) >= strtotime('today');
            [$issued, $expires] = $valid ? [$m['issued_at'], $m['expires_at']] : membership_dates_from(date('Y-m-d'));
            q("UPDATE members SET status = 'approved', issued_at = ?, expires_at = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?", [$issued, $expires, $uid, $m['id']]);
            $refreshCard($m['id']);
            log_activity('قبل عضوية', $m['full_name'], $self);
            flash('success', 'قُبلت العضوية وصدرت الهوية صالحة حتى ' . ar_date($expires) . '.');
            break;
        case 'reject':
        case 'pending':
            $status = $action === 'reject' ? 'rejected' : 'pending';
            q('UPDATE members SET status = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?', [$status, $uid, $m['id']]);
            log_activity($status === 'rejected' ? 'رفض عضوية' : 'أعاد عضوية للمراجعة', $m['full_name'], $self);
            flash('success', 'تم تغيير حالة الطلب إلى «' . member_status_label($status) . '».');
            break;
        case 'merge':
            // دمج طلب التجديد مع الرقم القديم: يأخذ الطلب الرقم القديم وصفته، ويُحذف السجل القديم
            if ($oldNo === '' || membership_seq_of($oldNo) === null) {
                flash('error', 'رقم العضوية القديم غير صالح. عدّله من «تعديل البيانات» ثم أعد المحاولة.');
                break;
            }
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $role = $m['role_title'];
                if ($oldRecord) {
                    $role = $role ?: $oldRecord['role_title'];
                    q('DELETE FROM members WHERE id = ?', [$oldRecord['id']]);
                }
                [$issued, $expires] = membership_dates_from(date('Y-m-d'));
                q("UPDATE members SET membership_no = ?, member_seq = ?, role_title = ?, status = 'approved', issued_at = ?, expires_at = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?",
                    [$oldNo, membership_seq_of($oldNo), $role, $issued, $expires, $uid, $m['id']]);
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }
            if ($oldRecord) {
                delete_member_files($oldRecord);
            }
            $refreshCard($m['id']);
            log_activity('جدّد عضوية', $m['full_name'] . ' (' . $oldNo . ')', $self);
            flash('success', 'جُدّدت العضوية رقم ' . $oldNo . ' حتى ' . ar_date($expires) . ' وصدرت الهوية الجديدة.');
            break;
        case 'edit':
            $no = strtoupper(trim(latin_digits((string) ($_POST['membership_no'] ?? ''))));
            $name = trim(preg_replace('/\s+/u', ' ', (string) ($_POST['full_name'] ?? '')));
            $dates = [];
            foreach (['issued_at', 'expires_at'] as $k) {
                $v = (string) ($_POST[$k] ?? '');
                $dates[$k] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
            }
            if ($name === '' || mb_strlen($name) > 190) {
                flash('error', 'الاسم مطلوب.');
                break;
            }
            if ($no === '' || membership_seq_of($no) === null || mb_strlen($no) > 40) {
                flash('error', 'رقم العضوية غير صالح (يجب أن ينتهي بأرقام، مثل 125 أو YJ-125).');
                break;
            }
            if (q_value('SELECT id FROM members WHERE membership_no = ? AND id <> ?', [$no, $m['id']])) {
                flash('error', 'رقم العضوية ' . $no . ' مستخدم لعضو آخر.');
                break;
            }
            $data['full_name'] = $name;
            q('UPDATE members SET full_name = ?, membership_no = ?, member_seq = ?, role_title = ?, in_registry = ?, issued_at = ?, expires_at = ?, data = ? WHERE id = ?', [
                $name, $no, membership_seq_of($no), mb_substr(trim((string) ($_POST['role_title'] ?? '')), 0, 120),
                empty($_POST['in_registry']) ? 0 : 1, $dates['issued_at'], $dates['expires_at'],
                json_encode($data, JSON_UNESCAPED_UNICODE), $m['id'],
            ]);
            $refreshCard($m['id']);
            log_activity('عدّل بيانات عضو', $name . ' (' . $no . ')', $self);
            flash('success', 'حُفظت البيانات وأُعيد إصدار الهوية.');
            break;
        case 'renew':
            $from = ($m['expires_at'] && strtotime($m['expires_at']) > time()) ? $m['expires_at'] : date('Y-m-d');
            $expires = date('Y-m-d', strtotime($from . ' +' . membership_validity_months() . ' months'));
            q("UPDATE members SET expires_at = ?, issued_at = ?, status = 'approved' WHERE id = ?", [$expires, date('Y-m-d'), $m['id']]);
            $refreshCard($m['id']);
            log_activity('جدّد عضوية', $m['full_name'], $self);
            flash('success', 'جُدّدت العضوية حتى ' . ar_date($expires) . ' وأُعيد إصدار الهوية.');
            break;
        case 'regenerate':
            $refreshCard($m['id']);
            flash('success', 'أُعيد إنشاء الهوية بالقالب الحالي.');
            break;
        case 'notify':
            if (!$m['card_file']) {
                $refreshCard($m['id']);
                $m = q_row('SELECT * FROM members WHERE id = ?', [$m['id']]);
            }
            if (notify_new_member($m)) {
                q('UPDATE members SET notified = 1 WHERE id = ?', [$m['id']]);
                flash('success', 'أُعيد إرسال الإشعار.');
            } else {
                flash('error', 'تعذّر الإرسال. تحقق من بريد الإشعارات وتيليجرام في الإعدادات ومن إعدادات SMTP في config.php.');
            }
            break;
        case 'note':
            q('UPDATE members SET admin_note = ? WHERE id = ?', [mb_substr(trim((string) ($_POST['admin_note'] ?? '')), 0, 500), $m['id']]);
            flash('success', 'حُفظت الملاحظة.');
            break;
        case 'delete':
            q('DELETE FROM members WHERE id = ?', [$m['id']]);
            delete_member_files($m);
            log_activity('حذف عضوية', $m['full_name'] . ' (' . $m['membership_no'] . ')');
            flash('success', 'حُذف العضو وكل ملفاته.');
            redirect(admin_url($m['source'] === 'form' ? 'members' : 'registry'));
    }
    redirect($self);
}

[$stateText, $stateCls] = membership_state($m);
$valueFields = array_filter(membership_value_fields(), fn($f) => field_visible($f, $data) || ($data[$f['name']] ?? '') !== '');
$docs = array_filter(membership_file_fields(), fn($f) => $f['type'] === 'file' && !empty($data[$f['name']]));
$back = $m['source'] === 'form' ? 'members' : 'registry';
$prevId = q_value('SELECT id FROM members WHERE id < ? AND source ' . ($back === 'members' ? "= 'form'" : "<> 'form'") . ' ORDER BY id DESC LIMIT 1', [$m['id']]);
$nextId = q_value('SELECT id FROM members WHERE id > ? AND source ' . ($back === 'members' ? "= 'form'" : "<> 'form'") . ' ORDER BY id ASC LIMIT 1', [$m['id']]);
$nav = ($nextId ? '<a class="btn btn-ghost" href="' . e(admin_url('member', ['id' => $nextId])) . '">→ الأحدث</a>' : '')
    . ($prevId ? '<a class="btn btn-ghost" href="' . e(admin_url('member', ['id' => $prevId])) . '">الأقدم ←</a>' : '');
admin_header($m['full_name'], $back === 'members' ? 'member' : 'registry', $nav);
?>
<div class="member-layout">
  <div class="member-main">
    <?php if ($isRenewal && $m['membership_no'] !== $oldNo): ?>
    <section class="panel renewal-panel">
      <header class="panel-head"><h2><?= icon('id') ?> طلب تجديد</h2></header>
      <p>كتب المتقدم أن رقم عضويته السابق <b dir="ltr"><?= e($oldNo ?: '—') ?></b><?= !empty($data['membership_date']) ? ' بتاريخ ' . e(ar_date($data['membership_date'])) : '' ?>.</p>
      <?php if ($oldRecord): ?>
        <div class="renewal-match">
          <span>السجل الموجود بهذا الرقم:</span>
          <a href="<?= e(admin_url('member', ['id' => $oldRecord['id']])) ?>"><b><?= e($oldRecord['full_name']) ?></b></a>
          <?php if ($oldRecord['role_title']): ?><span class="muted">— <?= e($oldRecord['role_title']) ?></span><?php endif; ?>
          <span class="badge badge-draft"><?= e(MEMBER_SOURCES[$oldRecord['source']] ?? $oldRecord['source']) ?></span>
        </div>
        <?php if (mb_strtolower(preg_replace('/\s+/u', '', $oldRecord['full_name'])) !== mb_strtolower(preg_replace('/\s+/u', '', $m['full_name']))): ?>
          <p class="alert alert-warning">الاسم في السجل يختلف عن الاسم في الطلب. تأكد أنه نفس الشخص قبل الدمج.</p>
        <?php endif; ?>
      <?php elseif ($oldNo !== ''): ?>
        <p class="muted">لا يوجد عضو بهذا الرقم في سجل الأعضاء حالياً (ربما لم يُستورد السجل القديم بعد).</p>
      <?php endif; ?>
      <?php if (can('members.manage') && $oldNo !== ''): ?>
      <form method="post" data-confirm="سيأخذ هذا الطلب رقم العضوية <?= e($oldNo) ?><?= $oldRecord ? ' ويُحذف السجل القديم' : '' ?> وتُقبل العضوية وتصدر هوية جديدة. متابعة؟">
        <?= csrf_field() ?>
        <button class="btn btn-success" name="action" value="merge"><?= icon('check') ?> قبول التجديد على الرقم <?= e($oldNo) ?></button>
      </form>
      <?php endif; ?>
    </section>
    <?php endif; ?>

    <section class="panel member-head">
      <img class="member-photo" src="<?= e(member_photo_url($m)) ?>" alt="صورة <?= e($m['full_name']) ?>">
      <div>
        <div class="member-title"><h2><?= e($m['full_name']) ?></h2><?= member_badge($m['status']) ?><?php if ($m['status'] === 'approved'): ?><span class="badge badge-<?= $stateCls === 'ok' ? 'published' : 'pending' ?>"><?= e($stateText) ?></span><?php endif; ?></div>
        <dl class="facts">
          <div><dt>رقم العضوية</dt><dd dir="ltr"><?= e($m['membership_no']) ?></dd></div>
          <div><dt>الصفة</dt><dd><?= e($m['role_title'] ?: '—') ?></dd></div>
          <div><dt>رمز التحقق</dt><dd dir="ltr"><?= e(member_verify_code($m)) ?></dd></div>
          <div><dt>المصدر</dt><dd><?= e(MEMBER_SOURCES[$m['source']] ?? $m['source']) ?></dd></div>
          <div><dt>تاريخ الطلب</dt><dd><?= e(ar_date($m['created_at'], true)) ?></dd></div>
          <div><dt>الإصدار — الانتهاء</dt><dd><?= e($m['issued_at'] ? ar_date($m['issued_at']) : '—') ?> — <?= e($m['expires_at'] ? ar_date($m['expires_at']) : '—') ?></dd></div>
          <?php if ($m['reviewer']): ?><div><dt>راجعه</dt><dd><?= e($m['reviewer']) ?> · <?= e(time_ago($m['reviewed_at'])) ?></dd></div><?php endif; ?>
          <div><dt>في سجل الأعضاء</dt><dd><?= $m['in_registry'] ? 'يظهر' : '<span class="muted">مخفي</span>' ?></dd></div>
        </dl>
        <div class="contact-links">
          <?php if ($m['phone']): ?><a class="btn btn-sm btn-ghost" href="tel:<?= e($m['phone']) ?>"><?= icon('phone') ?> <span dir="ltr"><?= e($m['phone']) ?></span></a>
          <a class="btn btn-sm btn-ghost" href="<?= e(whatsapp_link($m['phone'])) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?> واتساب</a><?php endif; ?>
          <a class="btn btn-sm btn-ghost" href="<?= e(url('verify', ['no' => $m['membership_no'], 'code' => member_verify_code($m)])) ?>" target="_blank"><?= icon('shield') ?> صفحة التحقق</a>
        </div>
      </div>
    </section>

    <?php if ($docs || $m['source'] === 'form'): ?>
    <section class="panel">
      <header class="panel-head"><h2>المستمسكات الرسمية</h2></header>
      <?php if ($docs): ?>
      <div class="doc-files">
        <?php foreach ($docs as $f): $file = (string) $data[$f['name']]; $isPdf = str_ends_with(strtolower($file), '.pdf'); $exists = is_file(member_doc_path($file)); ?>
          <div class="doc-file">
            <a class="doc-file-thumb" href="<?= e(member_doc_url($m, $f['name'])) ?>" target="_blank" rel="noopener">
              <?php if (!$exists): ?><span class="muted">الملف غير موجود</span>
              <?php elseif ($isPdf): ?><span class="pdf-badge"><?= icon('file') ?> PDF</span>
              <?php else: ?><img src="<?= e(member_doc_url($m, $f['name'])) ?>" alt="" loading="lazy"><?php endif; ?>
            </a>
            <div class="doc-file-meta">
              <b><?= e($f['label']) ?></b>
              <?php if ($exists): ?>
              <span><a href="<?= e(member_doc_url($m, $f['name'])) ?>" target="_blank" rel="noopener">عرض</a> · <a href="<?= e(member_doc_url($m, $f['name'], true)) ?>">تنزيل</a></span>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      <?php else: ?><p class="muted">لا توجد مستمسكات مرفوعة.</p><?php endif; ?>
    </section>
    <?php endif; ?>

    <section class="panel">
      <header class="panel-head"><h2>بيانات الاستمارة</h2></header>
      <?php if ($m['source'] !== 'form' && count($data) <= 1): ?>
        <p class="muted">هذا العضو من <?= e(MEMBER_SOURCES[$m['source']] ?? '') ?> ولا توجد له بيانات استمارة. عند تقديمه طلب تجديد سيظهر هنا للدمج.</p>
      <?php else: ?>
      <dl class="data-list">
        <?php foreach ($valueFields as $f): $val = field_display($data[$f['name']] ?? ''); if ($f['type'] === 'date' && $val !== '') { $val = ar_date($val); } ?>
          <div><dt><?= e($f['label']) ?></dt><dd <?= in_array($f['type'], ['email', 'tel'], true) || !empty($f['ltr']) ? 'dir="ltr"' : '' ?>><?= $val !== '' ? nl2br(e($val)) : '<span class="muted">—</span>' ?></dd></div>
        <?php endforeach; ?>
      </dl>
      <?php endif; ?>
    </section>

    <?php if (can('members.manage')): ?>
    <details class="panel edit-member" <?= $m['source'] !== 'form' ? '' : '' ?>>
      <summary><h2>تعديل البيانات</h2><span class="muted">الاسم، رقم العضوية، الصفة، التواريخ، الظهور في السجل</span></summary>
      <form method="post" class="form-grid">
        <?= csrf_field() ?>
        <div class="field field-full"><label for="m-name">الاسم</label><input id="m-name" name="full_name" value="<?= e($m['full_name']) ?>" required maxlength="190"></div>
        <div class="field"><label for="m-no">رقم العضوية</label><input id="m-no" name="membership_no" value="<?= e($m['membership_no']) ?>" dir="ltr" required maxlength="40"></div>
        <div class="field"><label for="m-role">الصفة</label><input id="m-role" name="role_title" value="<?= e($m['role_title']) ?>" maxlength="120" placeholder="عضو، إعلامي، الأمين العام…" list="role-list">
          <datalist id="role-list"><?php foreach (q_all("SELECT role_title, COUNT(*) n FROM members WHERE role_title <> '' GROUP BY role_title ORDER BY n DESC LIMIT 30") as $r): ?><option value="<?= e($r['role_title']) ?>"><?php endforeach; ?></datalist></div>
        <div class="field"><label for="m-issued">تاريخ الإصدار</label><input id="m-issued" type="date" name="issued_at" value="<?= e((string) $m['issued_at']) ?>"></div>
        <div class="field"><label for="m-exp">تاريخ الانتهاء</label><input id="m-exp" type="date" name="expires_at" value="<?= e((string) $m['expires_at']) ?>"></div>
        <label class="check field-full"><input type="checkbox" name="in_registry" value="1" <?= $m['in_registry'] ? 'checked' : '' ?>> يظهر في صفحة سجل الأعضاء</label>
        <div class="field-full"><button class="btn btn-primary" name="action" value="edit">حفظ التعديلات</button></div>
      </form>
    </details>
    <?php endif; ?>
  </div>

  <aside class="member-side">
    <?php if (can('members.manage')): ?>
    <section class="panel side-panel">
      <h2>القرار</h2>
      <form method="post" class="decision">
        <?= csrf_field() ?>
        <?php if ($m['status'] !== 'approved'): ?><button class="btn btn-success btn-block" name="action" value="approve"><?= icon('check') ?> قبول <?= $isRenewal && $m['membership_no'] !== $oldNo ? 'برقم جديد' : 'العضوية' ?></button><?php endif; ?>
        <?php if ($m['status'] !== 'rejected'): ?><button class="btn btn-danger-soft btn-block" name="action" value="reject">رفض الطلب</button><?php endif; ?>
        <?php if ($m['status'] !== 'pending'): ?><button class="btn btn-block" name="action" value="pending">إعادة للمراجعة</button><?php endif; ?>
      </form>
    </section>
    <?php endif; ?>

    <section class="panel side-panel">
      <h2>الهوية</h2>
      <?php if ($m['card_file']): $cardUrl = admin_url('member-file', ['id' => $m['id'], 'type' => 'card']); ?>
        <a href="<?= e($cardUrl) ?>" target="_blank"><img class="card-thumb" src="<?= e($cardUrl) ?>&amp;v=<?= is_file(STORAGE . '/cards/' . $m['card_file']) ? filemtime(STORAGE . '/cards/' . $m['card_file']) : 0 ?>" alt="هوية العضوية"></a>
        <a class="btn btn-block" href="<?= e(admin_url('member-file', ['id' => $m['id'], 'type' => 'card', 'dl' => 1])) ?>"><?= icon('download') ?> تنزيل الهوية</a>
      <?php else: ?><p class="muted">لم تُنشأ الهوية بعد.</p><?php endif; ?>
      <?php if (can('members.manage')): ?>
      <form method="post" class="decision">
        <?= csrf_field() ?>
        <button class="btn btn-block" name="action" value="renew" data-confirm-btn="تجديد العضوية <?= membership_validity_months() ?> شهراً وإعادة إصدار الهوية؟">تجديد العضوية</button>
        <button class="btn btn-block btn-ghost" name="action" value="regenerate"><?= $m['card_file'] ? 'إعادة إنشاء الهوية' : 'إنشاء الهوية' ?></button>
        <button class="btn btn-block btn-ghost" name="action" value="notify">إرسال الهوية إليّ (بريد/تيليجرام)</button>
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
    <form method="post" data-confirm="حذف «<?= e($m['full_name']) ?>» وصورته ومستمسكاته وهويته نهائياً؟">
      <?= csrf_field() ?><button class="link-danger" name="action" value="delete"><?= admin_icon('trash') ?> حذف العضو نهائياً</button>
    </form>
    <?php endif; ?>
  </aside>
</div>
<?php admin_footer();
