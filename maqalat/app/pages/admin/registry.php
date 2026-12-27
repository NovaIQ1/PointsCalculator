<?php
/** سجل الأعضاء: كل الأعضاء (السجل السابق + المقبولون من الاستمارة + المضافون يدوياً) */
require_once APP_ROOT . '/app/lib/members.php';
require_once APP_ROOT . '/app/lib/card.php';

$addErrors = [];
$add = ['full_name' => '', 'membership_no' => '', 'role_title' => '', 'phone' => '', 'expires_at' => ''];
if (is_post()) {
    csrf_verify();
    $add = array_map(fn($v) => trim(preg_replace('/\s+/u', ' ', (string) $v)), array_intersect_key($_POST, $add)) + $add;
    $add['membership_no'] = strtoupper(latin_digits($add['membership_no']));
    $add['phone'] = preg_replace('/[^\d+]/', '', latin_digits($add['phone']));
    if ($add['full_name'] === '' || mb_strlen($add['full_name']) > 190) {
        $addErrors['full_name'] = 'الاسم مطلوب.';
    }
    if ($add['membership_no'] !== '' && (membership_seq_of($add['membership_no']) === null || mb_strlen($add['membership_no']) > 40)) {
        $addErrors['membership_no'] = 'رقم غير صالح.';
    } elseif ($add['membership_no'] !== '' && q_value('SELECT id FROM members WHERE membership_no = ?', [$add['membership_no']])) {
        $addErrors['membership_no'] = 'الرقم مستخدم لعضو آخر.';
    }
    if ($add['expires_at'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $add['expires_at'])) {
        $addErrors['expires_at'] = 'تاريخ غير صالح.';
    }
    if (!$addErrors) {
        [$issued, $expires] = membership_dates_from(date('Y-m-d'));
        $id = insert_member_with_number([
            'token' => random_token(20), 'full_name' => $add['full_name'], 'role_title' => mb_substr($add['role_title'], 0, 120),
            'phone' => $add['phone'], 'data' => json_encode(['full_name' => $add['full_name']], JSON_UNESCAPED_UNICODE),
            'status' => 'approved', 'issued_at' => $issued, 'expires_at' => $add['expires_at'] ?: $expires,
            'source' => 'manual', 'in_registry' => 1, 'reviewed_by' => current_user()['id'],
        ], $add['membership_no'] !== '' ? $add['membership_no'] : null);
        $row = q_row('SELECT * FROM members WHERE id = ?', [$id]);
        try {
            q('UPDATE members SET card_file = ? WHERE id = ?', [generate_member_card($row), $id]);
        } catch (Throwable $e) {
            error_log('card: ' . $e->getMessage());
        }
        log_activity('أضاف عضواً للسجل', $row['full_name'] . ' (' . $row['membership_no'] . ')', admin_url('member', ['id' => $id]));
        flash('success', 'أُضيف «' . $row['full_name'] . '» برقم العضوية ' . $row['membership_no'] . '.');
        redirect(admin_url('registry'));
    }
}

$q = trim((string) ($_GET['q'] ?? ''));
$state = in_array($_GET['state'] ?? '', ['valid', 'expired', 'hidden'], true) ? $_GET['state'] : '';
$where = ["(source <> 'form' OR status = 'approved')"];
$args = [];
if ($q !== '') {
    $like = '%' . addcslashes(latin_digits($q), '%_\\') . '%';
    $where[] = '(full_name LIKE ? OR membership_no LIKE ? OR role_title LIKE ? OR phone LIKE ?)';
    array_push($args, $like, $like, $like, $like);
}
if ($state === 'valid') {
    $where[] = "status = 'approved' AND expires_at >= CURDATE()";
} elseif ($state === 'expired') {
    $where[] = "status = 'approved' AND (expires_at IS NULL OR expires_at < CURDATE())";
} elseif ($state === 'hidden') {
    $where[] = 'in_registry = 0';
}
$whereSql = implode(' AND ', $where);
$total = (int) q_value("SELECT COUNT(*) FROM members WHERE {$whereSql}", $args);
$pg = paginate($total, 50);
$rows = q_all("SELECT * FROM members WHERE {$whereSql} ORDER BY member_seq IS NULL, member_seq, id LIMIT {$pg['per_page']} OFFSET {$pg['offset']}", $args);
$all = (int) q_value("SELECT COUNT(*) FROM members WHERE source <> 'form' OR status = 'approved'");

$actions = '<a class="btn btn-ghost" href="' . e(registry_url()) . '" target="_blank">' . admin_icon('external') . ' الصفحة العامة</a>'
    . '<a class="btn" href="' . e(admin_url('import')) . '">' . icon('upload') . ' استيراد من Excel</a>';
if (can('members.export')) {
    $actions .= '<a class="btn btn-primary" href="' . e(admin_url('export', ['status' => 'approved'])) . '">' . icon('download') . ' تصدير</a>';
}
admin_header('سجل الأعضاء', 'registry', $actions);
?>
<div class="registry-intro panel">
  <p>هذا هو سجل كل أعضاء المؤسسة: أعضاء السجل السابق (المستوردون)، ومن قُبلت طلباتهم من الاستمارة، ومن تضيفهم يدوياً.
  تظهر الأسماء والأرقام والصفات في <a href="<?= e(registry_url()) ?>" target="_blank">صفحة السجل العامة</a><?= opt('registry_enabled') === '1' ? '' : ' <b class="text-bad">(معطّلة حالياً من الإعدادات)</b>' ?> — الصفحة غير موجودة في القائمة ولا تظهر في محركات البحث، ويصلها من يملك الرابط فقط.</p>
  <p class="muted small">رابطها: <a href="<?= e(registry_url()) ?>" target="_blank" dir="ltr"><?= e(full_url(registry_url())) ?></a></p>
</div>

<details class="panel add-member" <?= $addErrors ? 'open' : '' ?>>
  <summary><h2><?= admin_icon('plus') ?> إضافة عضو يدوياً</h2><span class="muted">مثلاً عضو قديم غير موجود في السجل</span></summary>
  <form method="post" class="form-grid" novalidate>
    <?= csrf_field() ?>
    <div class="field field-full <?= isset($addErrors['full_name']) ? 'has-error' : '' ?>"><label for="a-name">الاسم <span class="req">*</span></label><input id="a-name" name="full_name" value="<?= e($add['full_name']) ?>" required maxlength="190"><?php if (isset($addErrors['full_name'])): ?><small class="field-error"><?= e($addErrors['full_name']) ?></small><?php endif; ?></div>
    <div class="field <?= isset($addErrors['membership_no']) ? 'has-error' : '' ?>"><label for="a-no">رقم العضوية</label><input id="a-no" name="membership_no" value="<?= e($add['membership_no']) ?>" dir="ltr" maxlength="40" placeholder="اتركه فارغاً لرقم تلقائي (<?= e(format_membership_no(next_member_seq())) ?>)"><?php if (isset($addErrors['membership_no'])): ?><small class="field-error"><?= e($addErrors['membership_no']) ?></small><?php endif; ?></div>
    <div class="field"><label for="a-role">الصفة</label><input id="a-role" name="role_title" value="<?= e($add['role_title']) ?>" maxlength="120" placeholder="عضو"></div>
    <div class="field"><label for="a-phone">الهاتف</label><input id="a-phone" name="phone" value="<?= e($add['phone']) ?>" dir="ltr" inputmode="tel"></div>
    <div class="field <?= isset($addErrors['expires_at']) ? 'has-error' : '' ?>"><label for="a-exp">صالحة حتى</label><input id="a-exp" type="date" name="expires_at" value="<?= e($add['expires_at']) ?>"><small class="muted">فارغ = <?= membership_validity_months() ?> شهراً من اليوم</small></div>
    <div class="field-full"><button class="btn btn-primary" type="submit">إضافة إلى السجل</button></div>
  </form>
</details>

<nav class="tabs" aria-label="تصفية">
  <?php foreach (['' => 'الكل', 'valid' => 'سارية', 'expired' => 'منتهية', 'hidden' => 'مخفية من الصفحة'] as $k => $label): ?>
    <a href="<?= e(admin_url('registry', ['state' => $k, 'q' => $q])) ?>" class="<?= $state === $k ? 'is-active' : '' ?>"><?= e($label) ?><?= $k === '' ? ' <em>' . $all . '</em>' : '' ?></a>
  <?php endforeach; ?>
</nav>
<form class="filter-bar" method="get" action="<?= e(base_path() . '/admin/') ?>">
  <input type="hidden" name="p" value="registry"><?php if ($state): ?><input type="hidden" name="state" value="<?= e($state) ?>"><?php endif; ?>
  <input type="search" name="q" value="<?= e($q) ?>" placeholder="الاسم أو رقم العضوية أو الصفة…" aria-label="بحث">
  <button class="btn" type="submit">بحث</button>
  <?php if ($q !== ''): ?><a class="btn btn-ghost" href="<?= e(admin_url('registry', ['state' => $state])) ?>">مسح</a><?php endif; ?>
</form>

<?php if ($rows): ?>
<div class="table-wrap">
<table class="table">
  <thead><tr><th>رقم العضوية</th><th>الاسم</th><th>الصفة</th><th>حالة العضوية</th><th>المصدر</th><th>في الصفحة</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $m): [$st, $cls] = membership_state($m); ?>
    <tr>
      <td class="nowrap" dir="ltr"><b><?= e($m['membership_no']) ?></b></td>
      <td><a href="<?= e(admin_url('member', ['id' => $m['id']])) ?>"><b><?= e($m['full_name']) ?></b></a></td>
      <td><?= e($m['role_title']) ?></td>
      <td><span class="badge badge-<?= $cls === 'ok' ? 'published' : ($cls === 'bad' ? 'rejected' : 'pending') ?>"><?= e($st) ?></span></td>
      <td class="muted"><?= e(MEMBER_SOURCES[$m['source']] ?? $m['source']) ?></td>
      <td><?= $m['in_registry'] ? '✓' : '<span class="muted">مخفي</span>' ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?= pagination_html($pg, fn($n) => admin_url('registry', ['q' => $q, 'state' => $state, 'page' => $n > 1 ? $n : null])) ?>
<?php else: ?>
<div class="empty-state">
  <h2><?= $q !== '' || $state ? 'لا توجد نتائج مطابقة' : 'السجل فارغ' ?></h2>
  <?php if ($q === '' && !$state): ?><p class="muted">استورد السجل السابق من ملف Excel أو CSV، أو أضف الأعضاء يدوياً.</p>
  <a class="btn btn-primary" href="<?= e(admin_url('import')) ?>"><?= icon('upload') ?> استيراد السجل</a><?php endif; ?>
</div>
<?php endif; ?>
<?php admin_footer();
