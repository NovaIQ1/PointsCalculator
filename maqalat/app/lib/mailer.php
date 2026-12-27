<?php
/**
 * إرسال البريد (SMTP أو mail()) وإشعارات تيليگرام.
 */

function encode_header(string $s): string
{
    return '=?UTF-8?B?' . base64_encode($s) . '?=';
}

/**
 * @param array $attachments [['path' => ..., 'name' => ..., 'type' => 'image/png'], ...]
 */
function send_mail(string $to, string $subject, string $html, array $attachments = []): bool
{
    $fromEmail = config('mail.from_email', 'no-reply@localhost');
    $fromName = config('mail.from_name') ?: site_name();
    $boundary = 'b_' . random_token(12);

    $headers = [
        'From' => encode_header($fromName) . " <{$fromEmail}>",
        'Reply-To' => $fromEmail,
        'MIME-Version' => '1.0',
        'Content-Type' => "multipart/mixed; boundary=\"{$boundary}\"",
        'X-Mailer' => 'PHP',
    ];

    $body = "--{$boundary}\r\n"
        . "Content-Type: text/html; charset=UTF-8\r\n"
        . "Content-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode($html)) . "\r\n";
    foreach ($attachments as $a) {
        if (!is_file($a['path'])) {
            continue;
        }
        $name = encode_header($a['name']);
        $body .= "--{$boundary}\r\n"
            . "Content-Type: {$a['type']}; name=\"{$name}\"\r\n"
            . "Content-Transfer-Encoding: base64\r\n"
            . "Content-Disposition: attachment; filename=\"{$name}\"\r\n\r\n"
            . chunk_split(base64_encode((string) file_get_contents($a['path']))) . "\r\n";
    }
    $body .= "--{$boundary}--\r\n";

    try {
        if (config('smtp.enabled')) {
            return smtp_send($to, encode_header($subject), $headers, $body);
        }
        $headerStr = '';
        foreach ($headers as $k => $v) {
            $headerStr .= "$k: $v\r\n";
        }
        return @mail($to, encode_header($subject), $body, rtrim($headerStr), '-f' . $fromEmail);
    } catch (Throwable $e) {
        error_log('mail error: ' . $e->getMessage());
        return false;
    }
}

function smtp_send(string $to, string $subject, array $headers, string $body): bool
{
    $c = config('smtp');
    $host = ($c['secure'] === 'ssl' ? 'ssl://' : '') . $c['host'];
    $fp = @stream_socket_client($host . ':' . $c['port'], $errno, $errstr, 15);
    if (!$fp) {
        throw new RuntimeException("SMTP connect failed: $errstr");
    }
    stream_set_timeout($fp, 15);
    $read = function () use ($fp) {
        $data = '';
        while (($line = fgets($fp, 515)) !== false) {
            $data .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        return $data;
    };
    $cmd = function (string $command, array $expect) use ($fp, $read) {
        fwrite($fp, $command . "\r\n");
        $resp = $read();
        if (!in_array((int) substr($resp, 0, 3), $expect, true)) {
            throw new RuntimeException('SMTP error after "' . explode(' ', $command)[0] . '": ' . trim($resp));
        }
        return $resp;
    };

    $read();
    $ehloHost = $_SERVER['SERVER_NAME'] ?? 'localhost';
    $cmd("EHLO {$ehloHost}", [250]);
    if ($c['secure'] === 'tls') {
        $cmd('STARTTLS', [220]);
        if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
            throw new RuntimeException('STARTTLS failed');
        }
        $cmd("EHLO {$ehloHost}", [250]);
    }
    if (!empty($c['user'])) {
        $cmd('AUTH LOGIN', [334]);
        $cmd(base64_encode($c['user']), [334]);
        $cmd(base64_encode($c['pass']), [235]);
    }
    $from = config('mail.from_email');
    $cmd("MAIL FROM:<{$from}>", [250]);
    $cmd("RCPT TO:<{$to}>", [250, 251]);
    $cmd('DATA', [354]);

    $msg = "To: <{$to}>\r\nSubject: {$subject}\r\nDate: " . date('r') . "\r\nMessage-ID: <" . random_token(8) . '@' . $ehloHost . ">\r\n";
    foreach ($headers as $k => $v) {
        $msg .= "$k: $v\r\n";
    }
    $msg .= "\r\n" . $body;
    $msg = preg_replace('/^\./m', '..', $msg); // dot-stuffing
    fwrite($fp, $msg . "\r\n.\r\n");
    $resp = $read();
    if ((int) substr($resp, 0, 3) !== 250) {
        throw new RuntimeException('SMTP DATA rejected: ' . trim($resp));
    }
    $cmd('QUIT', [221]);
    fclose($fp);
    return true;
}

function telegram_send_photo(string $photoPath, string $caption): bool
{
    if (!config('telegram.enabled') || !function_exists('curl_init')) {
        return false;
    }
    $ch = curl_init('https://api.telegram.org/bot' . config('telegram.bot_token') . '/sendPhoto');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_POSTFIELDS => [
            'chat_id' => config('telegram.chat_id'),
            'caption' => mb_substr($caption, 0, 1000),
            'photo' => new CURLFile($photoPath, 'image/png', 'card.png'),
        ],
    ]);
    $resp = curl_exec($ch);
    $ok = $resp !== false && (json_decode((string) $resp, true)['ok'] ?? false);
    curl_close($ch);
    return (bool) $ok;
}

/** يرسل بطاقة العضو الجديد وبياناته إلى صاحب الموقع (بريد + تيليگرام) */
function notify_new_member(array $member): bool
{
    $data = json_decode((string) $member['data'], true) ?: [];
    $cardPath = STORAGE . '/cards/' . basename((string) $member['card_file']);
    $renewal = ($data['membership_type'] ?? '') === RENEWAL_TYPE;
    $title = $renewal ? 'طلب تجديد عضوية' : 'طلب انتماء جديد';
    $rows = '';
    foreach (membership_value_fields() as $f) {
        if (!field_visible($f, $data)) {
            continue;
        }
        $rows .= '<tr><th style="text-align:right;padding:8px 12px;background:#EEF7EF;border:1px solid #D7ECDA;white-space:nowrap;color:#0E3B22">' . e($f['label']) . '</th>'
            . '<td style="padding:8px 12px;border:1px solid #D7ECDA">' . e(field_display($data[$f['name']] ?? '')) . '</td></tr>';
    }
    $docs = [];
    foreach (membership_file_fields() as $f) {
        if ($f['type'] === 'file' && !empty($data[$f['name']])) {
            $docs[] = $f['label'];
        }
    }
    $link = full_url(admin_url('member', ['id' => $member['id']]));
    $html = '<div dir="rtl" style="font-family:Tahoma,Arial,sans-serif;color:#15201A;line-height:1.7">'
        . '<h2 style="color:#0E3B22;margin:0 0 6px">' . $title . '</h2>'
        . '<p style="margin:0 0 16px;color:#5B6660">' . e(site_name()) . ' — رقم الطلب <b dir="ltr">' . e($member['membership_no']) . '</b></p>'
        . '<p>وصل ' . $title . ' عبر استمارة الموقع، والهوية المولّدة مرفقة بهذه الرسالة. الطلب بانتظار مراجعتك وقبولك.</p>'
        . '<table style="border-collapse:collapse;font-size:14px">' . $rows . '</table>'
        . ($docs ? '<p style="margin-top:14px">المستمسكات المرفوعة: ' . e(implode('، ', $docs)) . ' — تجدها في لوحة التحكم.</p>' : '')
        . '<p style="margin-top:20px"><a href="' . e($link) . '" style="background:#1F7A35;color:#fff;padding:11px 20px;border-radius:999px;text-decoration:none;display:inline-block">فتح الطلب في لوحة التحكم</a></p>'
        . '</div>';

    $sent = false;
    $hasCard = $member['card_file'] && is_file($cardPath);
    $to = (string) setting('notify_email', '');
    if ($to !== '' && filter_var($to, FILTER_VALIDATE_EMAIL)) {
        $sent = send_mail($to, $title . ': ' . $member['full_name'], $html, $hasCard ? [
            ['path' => $cardPath, 'name' => 'card-' . $member['membership_no'] . '.png', 'type' => 'image/png'],
        ] : []);
    }
    $caption = $title . "\n" . $member['full_name'] . "\n" . $member['membership_no'] . "\n" . ($member['phone'] ?? '')
        . ($renewal && !empty($data['membership_number']) ? "\nالرقم السابق: " . $data['membership_number'] : '') . "\n" . $link;
    $sent = ($hasCard ? telegram_send_photo($cardPath, $caption) : false) || $sent;
    return $sent;
}
