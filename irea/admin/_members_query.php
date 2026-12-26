<?php
/** بناء شروط البحث في الأعضاء (مشترك بين القائمة والتصدير) */
function members_filter(array $in): array
{
    $where = ['1=1'];
    $params = [];
    $status = $in['status'] ?? '';
    if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
        $where[] = 'status = ?';
        $params[] = $status;
    }
    $search = trim((string) ($in['q'] ?? ''));
    if ($search !== '') {
        $where[] = '(full_name LIKE ? OR phone LIKE ? OR email LIKE ? OR membership_no LIKE ?)';
        array_push($params, "%$search%", "%$search%", "%$search%", "%$search%");
    }
    $from = (string) ($in['from'] ?? '');
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
        $where[] = 'created_at >= ?';
        $params[] = $from . ' 00:00:00';
    }
    $to = (string) ($in['to'] ?? '');
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
        $where[] = 'created_at <= ?';
        $params[] = $to . ' 23:59:59';
    }
    return [implode(' AND ', $where), $params, array_filter(['status' => $status, 'q' => $search, 'from' => $from, 'to' => $to])];
}
