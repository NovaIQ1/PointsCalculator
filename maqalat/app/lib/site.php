<?php
/**
 * قالب الواجهة العامة: الرأس والتذييل وصفحات الخطأ.
 */
require_once __DIR__ . '/icons.php';

/** رابط واتساب من رقم عراقي محلي أو دولي */
function whatsapp_link(string $phone, string $text = ''): string
{
    $digits = preg_replace('/\D/', '', latin_digits($phone));
    $digits = preg_replace('/^00/', '', $digits);
    if (str_starts_with($digits, '0')) {
        $digits = '964' . substr($digits, 1);
    }
    return 'https://wa.me/' . $digits . ($text !== '' ? '?text=' . rawurlencode($text) : '');
}

function tel_link(string $phone): string
{
    return 'tel:' . preg_replace('/[^\d+]/', '', latin_digits($phone));
}

/** أرقام الهواتف المضافة في الإعدادات */
function contact_phones(): array
{
    return array_values(array_filter([opt('contact_phone'), opt('contact_phone2')]));
}

function social_links(): array
{
    $labels = ['facebook' => 'فيسبوك', 'instagram' => 'إنستغرام', 'x' => 'X (تويتر)', 'telegram' => 'تيليگرام', 'youtube' => 'يوتيوب'];
    $out = [];
    foreach ($labels as $key => $label) {
        if (($link = opt('social_' . $key)) !== '') {
            $out[$key] = [$label, $link];
        }
    }
    return $out;
}

/**
 * @param array $meta title, description, image, type, canonical, active, noindex, jsonld, body_class
 */
function site_header(array $meta = []): void
{
    $site = site_name();
    $title = !empty($meta['title']) ? $meta['title'] . ' — ' . $site : $site . ' — ' . site_tagline();
    $desc = $meta['description'] ?? opt('site_description');
    $active = $meta['active'] ?? '';
    $canonical = $meta['canonical'] ?? null;
    $image = $meta['image'] ?? asset('img/logo-256.png');
    $phones = contact_phones();
    ?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e(str_excerpt((string) $desc, 160)) ?>">
<meta name="theme-color" content="#0E3B22">
<?php if (!empty($meta['noindex'])): ?><meta name="robots" content="noindex, nofollow"><?php endif; ?>
<?php if ($canonical): ?><link rel="canonical" href="<?= e(full_url($canonical)) ?>"><?php endif; ?>
<meta property="og:site_name" content="<?= e($site) ?>">
<meta property="og:title" content="<?= e($meta['title'] ?? $site) ?>">
<meta property="og:description" content="<?= e(str_excerpt((string) $desc, 200)) ?>">
<meta property="og:type" content="<?= e($meta['type'] ?? 'website') ?>">
<meta property="og:locale" content="ar_IQ">
<?php if ($canonical): ?><meta property="og:url" content="<?= e(full_url($canonical)) ?>"><?php endif; ?>
<meta property="og:image" content="<?= e(full_url(preg_replace('/\?v=\d+$/', '', $image))) ?>">
<?php if (!empty($meta['image'])): ?><meta name="twitter:card" content="summary_large_image"><?php endif; ?>
<link rel="icon" href="<?= e(asset('img/favicon.png')) ?>" type="image/png">
<link rel="apple-touch-icon" href="<?= e(asset('img/apple-touch-icon.png')) ?>">
<link rel="alternate" type="application/rss+xml" title="<?= e($site) ?>" href="<?= e(url('feed')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Noto+Naskh+Arabic:wght@400;500;600;700&family=Readex+Pro:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('css/site.css')) ?>">
<?php if (!empty($meta['jsonld'])): ?><script type="application/ld+json"><?= json_encode(array_filter($meta['jsonld'], fn($v) => $v !== null), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script><?php endif; ?>
<script>document.documentElement.classList.add('js')</script>
</head>
<body class="<?= e($meta['body_class'] ?? '') ?>">
<a class="skip-link" href="#main">تخطَّ إلى المحتوى</a>

<div class="top-bar">
  <div class="wrap top-row">
    <ul class="top-contact">
      <?php if ($phones): ?><li><?= icon('phone', 'icon-sm') ?><a href="<?= e(tel_link($phones[0])) ?>" dir="ltr"><?= e($phones[0]) ?></a></li><?php endif; ?>
      <?php if ($v = opt('contact_email')): ?><li><?= icon('mail', 'icon-sm') ?><a href="mailto:<?= e($v) ?>" dir="ltr"><?= e($v) ?></a></li><?php endif; ?>
      <?php if ($v = opt('contact_address')): ?><li class="top-address"><?= icon('pin', 'icon-sm') ?><span><?= e($v) ?></span></li><?php endif; ?>
    </ul>
    <div class="top-social">
      <?php if (opt('verify_enabled') === '1'): ?><a class="top-verify" href="<?= e(url('verify')) ?>"><?= icon('shield', 'icon-sm') ?> التحقق من هوية عضو</a><?php endif; ?>
      <?php foreach (social_links() as $key => [$label, $link]): ?>
        <a href="<?= e($link) ?>" target="_blank" rel="noopener" aria-label="<?= e($label) ?>"><?= icon($key, 'icon-sm') ?></a>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<header class="site-header">
  <div class="wrap brand-row">
    <a class="brand" href="<?= e(url()) ?>" aria-label="<?= e($site) ?> — الرئيسية">
      <img src="<?= e(asset('img/logo-256.png')) ?>" alt="شعار <?= e($site) ?>" width="72" height="72">
      <span class="brand-text">
        <b><?= e($site) ?></b>
        <small><?= e(site_tagline()) ?></small>
        <?php if ($en = opt('site_name_en')): ?><i dir="ltr" lang="en"><?= e($en) ?></i><?php endif; ?>
      </span>
    </a>
    <div class="header-actions">
      <button class="icon-btn" type="button" data-search-open aria-label="البحث في المقالات"><?= icon('search') ?></button>
      <a class="btn btn-accent header-cta" href="<?= e(url('join')) ?>"><?= icon('id', 'icon-sm') ?> <?= e(opt('home_invite_button')) ?></a>
      <button class="icon-btn menu-btn" type="button" data-nav-open aria-controls="main-nav" aria-expanded="false" aria-label="القائمة"><?= icon('menu') ?></button>
    </div>
  </div>
  <div class="nav-bar">
    <nav class="wrap main-nav" id="main-nav" aria-label="القائمة الرئيسية">
      <div class="nav-head">
        <span class="nav-head-brand"><img src="<?= e(asset('img/logo-96.png')) ?>" alt="" width="40" height="40"><b><?= e($site) ?></b></span>
        <button class="icon-btn" type="button" data-nav-close aria-label="إغلاق القائمة"><?= icon('close') ?></button>
      </div>
      <?php foreach (main_nav() as [$key, $label, $href]): ?>
        <a href="<?= e($href) ?>" class="<?= $active === $key ? 'is-active' : '' ?>"<?= $active === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
      <div class="nav-extra">
        <?php if (opt('verify_enabled') === '1'): ?><a href="<?= e(url('verify')) ?>"><?= icon('shield', 'icon-sm') ?> التحقق من هوية عضو</a><?php endif; ?>
        <?php if ($phones): ?><a href="<?= e(tel_link($phones[0])) ?>"><?= icon('phone', 'icon-sm') ?> <span dir="ltr"><?= e($phones[0]) ?></span></a><?php endif; ?>
      </div>
    </nav>
  </div>
  <div class="read-progress" aria-hidden="true"><span></span></div>
  <div class="nav-backdrop" data-nav-close hidden></div>
</header>

<div class="search-layer" id="search-layer" hidden>
  <div class="search-box" role="dialog" aria-modal="true" aria-label="البحث في المقالات">
    <form action="<?= e(url('articles')) ?>" method="get" role="search">
      <?php if (!pretty_urls()): ?><input type="hidden" name="r" value="articles"><?php endif; ?>
      <?= icon('search') ?>
      <input type="search" name="q" placeholder="ابحث في مقالات وأخبار المؤسسة…" aria-label="كلمات البحث" autocomplete="off">
      <button class="btn btn-primary" type="submit">بحث</button>
    </form>
    <button class="icon-btn search-close" type="button" data-search-close aria-label="إغلاق"><?= icon('close') ?></button>
  </div>
</div>
<main id="main">
<?php
    $f = flashes_html();
    if ($f) {
        echo '<div class="wrap flash-wrap">' . $f . '</div>';
    }
}

function site_footer(): void
{
    $site = site_name();
    $phones = contact_phones();
    ?>
</main>
<footer class="site-footer">
  <div class="wrap footer-grid">
    <div class="footer-brand">
      <a class="brand brand-light" href="<?= e(url()) ?>">
        <img src="<?= e(asset('img/logo-96.png')) ?>" alt="" width="56" height="56">
        <span class="brand-text"><b><?= e($site) ?></b><small><?= e(site_tagline()) ?></small></span>
      </a>
      <p><?= e(str_excerpt(opt('site_description'), 240)) ?></p>
      <div class="socials">
        <?php foreach (social_links() as $key => [$label, $link]): ?>
          <a href="<?= e($link) ?>" target="_blank" rel="noopener" aria-label="<?= e($label) ?>"><?= icon($key) ?></a>
        <?php endforeach; ?>
        <?php if ($w = opt('contact_whatsapp')): ?><a href="<?= e(whatsapp_link($w)) ?>" target="_blank" rel="noopener" aria-label="واتساب"><?= icon('whatsapp') ?></a><?php endif; ?>
      </div>
    </div>
    <div>
      <h2 class="footer-title">أقسام الموقع</h2>
      <ul class="footer-links">
        <?php foreach (main_nav() as [$key, $label, $href]): ?><li><a href="<?= e($href) ?>"><?= e($label) ?></a></li><?php endforeach; ?>
      </ul>
    </div>
    <div>
      <h2 class="footer-title">العضوية</h2>
      <ul class="footer-links">
        <li><a href="<?= e(url('join')) ?>">الانتماء أول مرة</a></li>
        <li><a href="<?= e(url('join')) ?>">تجديد العضوية</a></li>
        <?php if (opt('verify_enabled') === '1'): ?><li><a href="<?= e(url('verify')) ?>">التحقق من هوية عضو</a></li><?php endif; ?>
        <li><a href="<?= e(admin_url()) ?>">دخول الإدارة</a></li>
      </ul>
    </div>
    <div>
      <h2 class="footer-title">تواصل معنا</h2>
      <ul class="footer-contact">
        <?php if ($v = opt('contact_address')): ?><li><?= icon('pin') ?><span><?= e($v) ?></span></li><?php endif; ?>
        <?php foreach ($phones as $p): ?><li><?= icon('phone') ?><a href="<?= e(tel_link($p)) ?>" dir="ltr"><?= e($p) ?></a></li><?php endforeach; ?>
        <?php if ($v = opt('contact_whatsapp')): ?><li><?= icon('whatsapp') ?><a href="<?= e(whatsapp_link($v)) ?>" target="_blank" rel="noopener">واتساب: <span dir="ltr"><?= e($v) ?></span></a></li><?php endif; ?>
        <?php if ($v = opt('contact_email')): ?><li><?= icon('mail') ?><a href="mailto:<?= e($v) ?>" dir="ltr"><?= e($v) ?></a></li><?php endif; ?>
      </ul>
    </div>
  </div>
  <div class="wrap footer-bottom">
    <span>© <?= date('Y') ?> <?= e($site) ?> — <?= e(site_tagline()) ?>. جميع الحقوق محفوظة.</span>
    <?php if ($n = opt('footer_note')): ?><span><?= e($n) ?></span><?php endif; ?>
  </div>
</footer>
<script src="<?= e(asset('js/site.js')) ?>" defer></script>
</body>
</html>
<?php
}

/** رأس الصفحات الداخلية */
function page_hero(string $title, string $lead = '', string $crumb = '', string $class = ''): void
{
    ?>
<section class="page-hero <?= e($class) ?>">
  <div class="wrap">
    <nav class="crumbs" aria-label="مسار التنقل"><a href="<?= e(url()) ?>">الرئيسية</a><span>/</span><span><?= e($crumb ?: $title) ?></span></nav>
    <h1><?= e($title) ?></h1>
    <?php if ($lead !== ''): ?><p><?= e($lead) ?></p><?php endif; ?>
  </div>
</section>
<?php
}

/** شريط دعوة التسجيل (يظهر في الرئيسية وأسفل صفحات المؤسسة) */
function join_invite(string $class = ''): void
{
    if (opt('membership_open') !== '1') {
        return;
    }
    ?>
<section class="invite <?= e($class) ?>" aria-label="دعوة للتسجيل">
  <div class="wrap invite-row">
    <img class="invite-logo" src="<?= e(asset('img/logo-96.png')) ?>" alt="" width="64" height="64">
    <p class="invite-text">( <?= e(opt('home_invite')) ?> <a href="<?= e(url('join')) ?>">-<?= e(opt('home_invite_button')) ?>-</a> )</p>
    <a class="btn btn-accent btn-lg" href="<?= e(url('join')) ?>"><?= icon('id') ?> <?= e(opt('home_invite_button')) ?></a>
  </div>
</section>
<?php
}

function render_error_page(int $code, string $message = ''): void
{
    $titles = [403 => 'غير مسموح', 404 => 'الصفحة غير موجودة', 419 => 'انتهت صلاحية الصفحة', 429 => 'طلبات كثيرة'];
    $title = $titles[$code] ?? 'خطأ';
    if (defined('IN_ADMIN') && function_exists('admin_header') && current_user()) {
        admin_header($title);
        echo '<div class="empty-state"><h2>' . e($title) . '</h2><p>' . e($message ?: 'لا يمكن عرض هذه الصفحة.') . '</p><a class="btn" href="' . e(admin_url()) . '">العودة للوحة التحكم</a></div>';
        admin_footer();
        return;
    }
    site_header(['title' => $title, 'noindex' => true]);
    ?>
    <section class="wrap error-page">
      <div class="error-code"><?= (int) $code ?></div>
      <h1><?= e($title) ?></h1>
      <p><?= e($message ?: 'ربما حُذفت الصفحة أو تغيّر رابطها. تصفّح أقسام الموقع من القائمة أعلاه.') ?></p>
      <div class="error-actions">
        <a class="btn btn-primary" href="<?= e(url()) ?>">الصفحة الرئيسية</a>
        <a class="btn btn-ghost" href="<?= e(url('articles')) ?>">المقالات</a>
      </div>
    </section>
    <?php
    site_footer();
}
