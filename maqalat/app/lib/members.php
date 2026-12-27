<?php
/**
 * أدوات مشتركة للعضويات: الحفظ والترقيم، المستمسكات، الفلترة، الاستيراد.
 */

/* ---------- الملفات المؤقتة للاستمارة (حتى لا يعيد المتقدم رفعها عند وجود خطأ) ---------- */

function join_stash(): array
{
    $stash = $_SESSION['join_stash'] ?? [];
    $out = [];
    foreach ($stash as $name => $s) {
        $dir = $s['type'] === 'photo' ? 'photos' : 'docs';
        if (is_file(STORAGE . "/$dir/" . basename($s['file']))) {
            $out[$name] = $s;
        }
    }
    return $out;
}

function join_stash_put(string $name, string $type, string $file, string $orig): void
{
    $old = $_SESSION['join_stash'][$name] ?? null;
    if ($old) {
        @unlink(STORAGE . '/' . ($old['type'] === 'photo' ? 'photos' : 'docs') . '/' . basename($old['file']));
    }
    $orig = mb_substr(preg_replace('/[^\p{L}\p{N}\s._\-()]/u', '', basename($orig)), -60);
    $_SESSION['join_stash'][$name] = ['type' => $type, 'file' => $file, 'orig' => $orig ?: 'ملف', 't' => time()];
}

/** @param bool $delete حذف الملفات أيضاً (عند الإلغاء) أو تركها لأنها أصبحت لعضو */
function join_stash_clear(bool $delete): void
{
    if ($delete) {
        foreach ($_SESSION['join_stash'] ?? [] as $s) {
            @unlink(STORAGE . '/' . ($s['type'] === 'photo' ? 'photos' : 'docs') . '/' . basename($s['file']));
        }
    }
    unset($_SESSION['join_stash']);
}

/** يحذف الملفات المرفوعة التي لم تكتمل استمارتها (أقدم من يومين ولا تخص أي عضو) */
function cleanup_orphan_uploads(): void
{
    $limit = time() - 2 * 86400;
    foreach (['photos', 'docs'] as $dir) {
        foreach (glob(STORAGE . "/$dir/*") ?: [] as $path) {
            if (filemtime($path) > $limit) {
                continue;
            }
            $name = basename($path);
            $used = $dir === 'photos'
                ? q_value('SELECT 1 FROM members WHERE photo = ? LIMIT 1', [$name])
                : q_value('SELECT 1 FROM members WHERE data LIKE ? LIMIT 1', ['%' . $name . '%']);
            if (!$used) {
                @unlink($path);
            }
        }
    }
}

/* ---------- الحفظ والترقيم ---------- */

/**
 * يضيف عضواً ويمنحه رقم العضوية التالي (أو رقماً محدداً).
 * يعيد المحاولة تلقائياً إذا أُخذ الرقم في نفس اللحظة.
 */
function insert_member_with_number(array $row, ?string $fixedNo = null): int
{
    $pdo = db();
    for ($try = 0; ; $try++) {
        $seq = $fixedNo !== null ? membership_seq_of($fixedNo) : next_member_seq();
        $no = $fixedNo ?? format_membership_no($seq);
        $cols = array_merge($row, ['membership_no' => $no, 'member_seq' => $seq]);
        try {
            q('INSERT INTO members (' . implode(', ', array_keys($cols)) . ') VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')', array_values($cols));
            return (int) $pdo->lastInsertId();
        } catch (PDOException $e) {
            if ($fixedNo === null && $try < 4 && str_contains($e->getMessage(), 'uq_members_no')) {
                continue;
            }
            throw $e;
        }
    }
}

/** المسار الكامل لمستمسك عضو */
function member_doc_path(string $file): string
{
    return STORAGE . '/docs/' . basename($file);
}

/** يحذف كل ملفات العضو (الصورة والبطاقة والمستمسكات) */
function delete_member_files(array $m): void
{
    $data = json_decode((string) $m['data'], true) ?: [];
    $paths = [];
    if ($m['photo']) {
        $paths[] = STORAGE . '/photos/' . basename($m['photo']);
    }
    if ($m['card_file']) {
        $paths[] = STORAGE . '/cards/' . basename($m['card_file']);
    }
    foreach (membership_file_fields() as $f) {
        if (!empty($data[$f['name']])) {
            $paths[] = member_doc_path($data[$f['name']]);
        }
    }
    foreach ($paths as $p) {
        if (is_file($p)) {
            @unlink($p);
        }
    }
}

/** يحدد تاريخ الإصدار والانتهاء عند قبول العضوية أو تجديدها */
function membership_dates_from(string $start): array
{
    return [$start, date('Y-m-d', strtotime($start . ' +' . membership_validity_months() . ' months'))];
}

/* ---------- الفلترة ---------- */

/** يبني شرط البحث في الأعضاء من مدخلات الفلترة */
function members_filter(array $in): array
{
    $where = ['1=1'];
    $args = [];
    $f = [
        'status' => in_array($in['status'] ?? '', ['pending', 'approved', 'rejected', 'expired'], true) ? $in['status'] : '',
        'q'      => trim((string) ($in['q'] ?? '')),
        'gov'    => in_array($in['gov'] ?? '', IRAQ_GOVERNORATES, true) ? $in['gov'] : '',
        'type'   => in_array($in['type'] ?? '', MEMBERSHIP_TYPES, true) ? $in['type'] : '',
        'source' => in_array($in['source'] ?? '', ['form', 'import', 'manual'], true) ? $in['source'] : '',
        'from'   => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($in['from'] ?? '')) ? $in['from'] : '',
        'to'     => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($in['to'] ?? '')) ? $in['to'] : '',
    ];
    if ($f['status'] === 'expired') {
        $where[] = "status = 'approved' AND (expires_at IS NULL OR expires_at < CURDATE())";
    } elseif ($f['status']) {
        $where[] = 'status = ?';
        $args[] = $f['status'];
    }
    if ($f['q'] !== '') {
        $like = '%' . addcslashes(latin_digits($f['q']), '%_\\') . '%';
        $where[] = '(full_name LIKE ? OR phone LIKE ? OR membership_no LIKE ? OR role_title LIKE ?)';
        array_push($args, $like, $like, $like, $like);
    }
    if ($f['gov']) {
        $where[] = "JSON_UNQUOTE(JSON_EXTRACT(data, '$.province')) = ?";
        $args[] = $f['gov'];
    }
    if ($f['type'] !== '') {
        $where[] = "JSON_UNQUOTE(JSON_EXTRACT(data, '$.membership_type')) = ?";
        $args[] = $f['type'];
    }
    if ($f['source']) {
        $where[] = 'source = ?';
        $args[] = $f['source'];
    }
    if ($f['from']) {
        $where[] = 'created_at >= ?';
        $args[] = $f['from'] . ' 00:00:00';
    }
    if ($f['to']) {
        $where[] = 'created_at <= ?';
        $args[] = $f['to'] . ' 23:59:59';
    }
    return [implode(' AND ', $where), $args, $f];
}

/** خيارات حقل معيّن في الاستمارة */
function membership_field(string $name): ?array
{
    foreach (membership_data_fields() as $f) {
        if ($f['name'] === $name) {
            return $f;
        }
    }
    return null;
}

function member_photo_url(array $m): string
{
    return admin_url('member-file', ['id' => $m['id'], 'type' => 'photo']);
}

function member_doc_url(array $m, string $field, bool $download = false): string
{
    return admin_url('member-file', ['id' => $m['id'], 'type' => 'doc', 'field' => $field] + ($download ? ['dl' => 1] : []));
}

const MEMBER_SOURCES = ['form' => 'الاستمارة', 'import' => 'السجل السابق', 'manual' => 'إضافة يدوية'];

/* ---------- الاستيراد من Excel أو CSV ---------- */

/** يقرأ صفوف ملف CSV أو XLSX (الورقة الأولى) */
function read_table_file(string $path, string $origName): array
{
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    if ($ext === 'csv' || $ext === 'txt') {
        $text = (string) file_get_contents($path);
        $text = preg_replace('/^\xEF\xBB\xBF/', '', $text);
        if (!mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1256');
        }
        $first = strtok($text, "\n");
        $delim = substr_count((string) $first, ';') > substr_count((string) $first, ',') ? ';' : (substr_count((string) $first, "\t") > substr_count((string) $first, ',') ? "\t" : ',');
        $rows = [];
        $fh = fopen('php://memory', 'r+');
        fwrite($fh, $text);
        rewind($fh);
        while (($r = fgetcsv($fh, 0, $delim, '"', '\\')) !== false) {
            $rows[] = array_map(fn($c) => trim((string) $c), $r);
        }
        fclose($fh);
        return $rows;
    }
    if ($ext !== 'xlsx') {
        throw new RuntimeException('صيغة الملف غير مدعومة. ارفع ملف Excel (xlsx) أو CSV.');
    }
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) {
        throw new RuntimeException('تعذّر فتح ملف Excel.');
    }
    $shared = [];
    if (($xml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
        $sx = simplexml_load_string($xml);
        foreach ($sx->si as $si) {
            $t = '';
            if (isset($si->t)) {
                $t = (string) $si->t;
            }
            foreach ($si->r as $r) {
                $t .= (string) $r->t;
            }
            $shared[] = $t;
        }
    }
    $sheetPath = 'xl/worksheets/sheet1.xml';
    if (($wb = $zip->getFromName('xl/workbook.xml')) !== false && ($rels = $zip->getFromName('xl/_rels/workbook.xml.rels')) !== false) {
        $wbx = simplexml_load_string($wb);
        $rid = (string) ($wbx->sheets->sheet[0]->attributes('r', true)->id ?? '');
        $rx = simplexml_load_string($rels);
        foreach ($rx->Relationship as $rel) {
            if ((string) $rel['Id'] === $rid) {
                $sheetPath = 'xl/' . ltrim(preg_replace('#^/?xl/#', '', (string) $rel['Target']), '/');
            }
        }
    }
    $xml = $zip->getFromName($sheetPath);
    $zip->close();
    if ($xml === false) {
        throw new RuntimeException('لم يُعثر على ورقة بيانات في الملف.');
    }
    $sx = simplexml_load_string($xml);
    $rows = [];
    foreach ($sx->sheetData->row as $row) {
        $cells = [];
        foreach ($row->c as $c) {
            $ref = (string) $c['r'];
            $col = 0;
            foreach (str_split(preg_replace('/\d+/', '', $ref)) as $ch) {
                $col = $col * 26 + (ord($ch) - 64);
            }
            $type = (string) $c['t'];
            $v = $type === 'inlineStr' ? (string) $c->is->t : (string) $c->v;
            if ($type === 's') {
                $v = $shared[(int) $v] ?? '';
            }
            $cells[max(0, $col - 1)] = trim($v);
        }
        if ($cells) {
            $max = max(array_keys($cells));
            $rows[] = array_map(fn($i) => $cells[$i] ?? '', range(0, $max));
        }
    }
    return $rows;
}

/** يتعرّف على الأعمدة من صف العناوين */
function import_columns(array $header): array
{
    $map = [
        'no'      => ['رقم العضوية', 'رقم الهوية', 'الرقم', 'رقم', 'ت', 'no', 'number'],
        'name'    => ['الاسم', 'الاسم الرباعي', 'الاسم الرباعي واللقب', 'اسم العضو', 'name'],
        'role'    => ['الصفة', 'المنصب', 'العنوان الوظيفي', 'role', 'title'],
        'phone'   => ['الهاتف', 'رقم الهاتف', 'الموبايل', 'phone'],
        'expires' => ['تاريخ الانتهاء', 'صالحة حتى', 'نفاذ', 'expires'],
    ];
    $cols = [];
    foreach ($header as $i => $h) {
        $h = trim(preg_replace('/\s+/u', ' ', mb_strtolower((string) $h)));
        foreach ($map as $key => $names) {
            if (!isset($cols[$key]) && in_array($h, $names, true)) {
                $cols[$key] = $i;
            }
        }
    }
    return $cols;
}

/**
 * يستورد الأعضاء من صفوف الجدول.
 * @return array{added:int, updated:int, skipped:int, errors:string[]}
 */
function import_members(array $rows, bool $update): array
{
    $res = ['added' => 0, 'updated' => 0, 'skipped' => 0, 'empty' => 0, 'errors' => []];
    $seen = [];
    if (!$rows) {
        $res['errors'][] = 'الملف فارغ.';
        return $res;
    }
    $cols = import_columns($rows[0]);
    $hasHeader = isset($cols['name']);
    if (!$hasHeader) {
        $cols = ['no' => 0, 'name' => 1, 'role' => 2]; // بدون عناوين: رقم، اسم، صفة
    } else {
        array_shift($rows);
    }
    foreach ($rows as $i => $r) {
        $line = $i + ($hasHeader ? 2 : 1);
        $name = trim(preg_replace('/\s+/u', ' ', (string) ($r[$cols['name']] ?? '')));
        $no = isset($cols['no']) ? strtoupper(trim(latin_digits((string) ($r[$cols['no']] ?? '')))) : '';
        if ($name === '' && $no === '') {
            continue;
        }
        if ($name === '' && $no !== '') {
            $res['empty']++; // رقم شاغر في السجل القديم (بدون اسم)
            continue;
        }
        if ($no === '' || membership_seq_of($no) === null) {
            $res['skipped']++;
            if (count($res['errors']) < 15) {
                $res['errors'][] = "السطر {$line}: يحتاج رقم عضوية واسماً.";
            }
            continue;
        }
        if (isset($seen[$no])) {
            $res['skipped']++;
            $res['errors'][] = "السطر {$line}: الرقم {$no} مكرر في الملف (سبق في السطر {$seen[$no]}) — لم يُستورد «{$name}»، أضفه يدوياً برقم آخر.";
            continue;
        }
        $seen[$no] = $line;
        $role = mb_substr(trim(preg_replace('/\s+/u', ' ', (string) ($r[$cols['role'] ?? -1] ?? ''))), 0, 120);
        $phone = isset($cols['phone']) ? preg_replace('/[^\d+]/', '', latin_digits((string) ($r[$cols['phone']] ?? ''))) : '';
        $expires = null;
        if (isset($cols['expires']) && ($raw = trim((string) ($r[$cols['expires']] ?? ''))) !== '') {
            $expires = is_numeric($raw) ? date('Y-m-d', ((int) $raw - 25569) * 86400) : (($t = strtotime(str_replace('/', '-', $raw))) ? date('Y-m-d', $t) : null);
        }
        $existing = q_row('SELECT id FROM members WHERE membership_no = ?', [$no]);
        if ($existing) {
            if ($update) {
                q('UPDATE members SET full_name = ?, role_title = ?' . ($phone ? ', phone = ?' : '') . ($expires ? ', expires_at = ?' : '') . ' WHERE id = ?',
                    array_values(array_filter([$name, $role, $phone ?: null, $expires, $existing['id']], fn($v) => $v !== null)));
                $res['updated']++;
            } else {
                $res['skipped']++;
            }
            continue;
        }
        insert_member_with_number([
            'token' => random_token(20), 'full_name' => $name, 'role_title' => $role, 'phone' => $phone,
            'data' => json_encode(['full_name' => $name], JSON_UNESCAPED_UNICODE), 'status' => 'approved',
            'expires_at' => $expires, 'source' => 'import', 'in_registry' => 1,
        ], $no);
        $res['added']++;
    }
    return $res;
}
