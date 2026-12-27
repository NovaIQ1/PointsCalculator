<?php
/**
 * إعدادات الموقع الأساسية.
 * عدّل بيانات قاعدة البيانات قبل فتح install.php لأول مرة.
 * باقي الإعدادات (اسم الموقع، الأقسام، العضوية...) تُدار من لوحة التحكم.
 */
return [
    // قاعدة البيانات (MySQL / MariaDB)
    'db' => [
        'host'    => 'localhost',
        'port'    => 3306,
        'name'    => 'maqalat',
        'user'    => 'root',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],

    // رابط الموقع الكامل بدون / في النهاية، مثل https://example.com
    // اتركه null ليُكتشف تلقائياً (متغير البيئة APP_BASE_URL يُستعمل إن وُجد، كما في Codespaces).
    'base_url' => getenv('APP_BASE_URL') ?: null,

    // الروابط المختصرة (/article/عنوان-المقال) تحتاج mod_rewrite (موجود في أغلب الاستضافات).
    // 'auto' = اكتشاف تلقائي، true = تشغيل دائماً، false = روابط عادية (index.php?r=...)
    'pretty_urls' => 'auto',

    // البريد الصادر (لإرسال بطاقة كل عضو جديد إليك)
    'mail' => [
        'from_email' => 'no-reply@example.com',
        'from_name'  => '', // فارغ = اسم الموقع
    ],

    // SMTP — يُنصح بتفعيله حتى لا تذهب الرسائل إلى البريد المزعج.
    // لـ Gmail: فعّل التحقق بخطوتين ثم أنشئ "كلمة مرور تطبيق" وضعها في pass.
    'smtp' => [
        'enabled' => false,
        'host'    => 'smtp.gmail.com',
        'port'    => 587,
        'secure'  => 'tls', // tls | ssl | ''
        'user'    => '',
        'pass'    => '',
    ],

    // إشعار تيليگرام (اختياري): ترسل البطاقة إلى محادثتك عبر بوت
    'telegram' => [
        'enabled'   => false,
        'bot_token' => '',
        'chat_id'   => '',
    ],

    'timezone' => 'Asia/Baghdad',

    // اجعلها true أثناء التطوير فقط لإظهار تفاصيل الأخطاء
    'debug' => false,
];
