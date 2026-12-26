<?php
/**
 * أدوات مشتركة لصفحات العضويات والتصدير.
 */

/** يبني شرط البحث في الأعضاء من مدخلات الفلترة */
function members_filter(array $in): array
{
    $where = ['1=1'];
    $args = [];
    $f = [
        'status' => in_array($in['status'] ?? '', ['pending', 'approved', 'rejected'], true) ? $in['status'] : '',
        'q'      => trim((string) ($in['q'] ?? '')),
        'gov'    => in_array($in['gov'] ?? '', IRAQ_GOVERNORATES, true) ? $in['gov'] : '',
        'type'   => trim((string) ($in['type'] ?? '')),
        'from'   => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($in['from'] ?? '')) ? $in['from'] : '',
        'to'     => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($in['to'] ?? '')) ? $in['to'] : '',
    ];
    if ($f['status']) {
        $where[] = 'status = ?';
        $args[] = $f['status'];
    }
    if ($f['q'] !== '') {
        $like = '%' . addcslashes($f['q'], '%_\\') . '%';
        $where[] = '(full_name LIKE ? OR phone LIKE ? OR email LIKE ? OR membership_no LIKE ?)';
        array_push($args, $like, $like, $like, $like);
    }
    if ($f['gov']) {
        $where[] = "JSON_UNQUOTE(JSON_EXTRACT(data, '$.governorate')) = ?";
        $args[] = $f['gov'];
    }
    if ($f['type'] !== '') {
        $where[] = "JSON_UNQUOTE(JSON_EXTRACT(data, '$.membership_type')) = ?";
        $args[] = $f['type'];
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

/** خيارات حقل معيّن في الاستمارة (للفلترة) */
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
