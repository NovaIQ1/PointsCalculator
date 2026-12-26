<?php
/**
 * إعدادات الموقع — عدّل هذه القيم حسب الاستضافة.
 */
return [
    // قاعدة البيانات (MySQL / MariaDB)
    'db' => [
        'host'    => 'localhost',
        'port'    => 3306,
        'name'    => 'irea',
        'user'    => 'root',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],

    // اتركه null ليُكتشف تلقائياً، أو ضع المسار مثل '/irea' إذا كان الموقع داخل مجلد فرعي
    'base_url' => null,

    // بادئة رقم العضوية: MEM-2026-0001
    'membership_prefix' => 'MEM',

    // مدة صلاحية بطاقة العضوية بالأشهر
    'card_validity_months' => 12,

    // البريد المرسِل (يُستخدم لإرسال البطاقة لصاحب الموقع)
    'mail' => [
        'from_email' => 'no-reply@example.com',
        'from_name'  => '',   // فارغ = اسم الموقع من الإعدادات
    ],

    // SMTP (اختياري — أنصح بتفعيله لأن mail() غالباً تذهب للسبام)
    'smtp' => [
        'enabled' => false,
        'host'    => 'smtp.gmail.com',
        'port'    => 587,
        'secure'  => 'tls',   // tls أو ssl
        'user'    => '',
        'pass'    => '',      // في Gmail استخدم App Password
    ],

    // تيليگرام (اختياري) — ترسل البطاقة كصورة إلى محادثتك
    'telegram' => [
        'enabled'   => false,
        'bot_token' => '',
        'chat_id'   => '',
    ],

    'timezone' => 'Asia/Baghdad',
    'debug'    => false,
];
