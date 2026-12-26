<?php
/**
 * قالب الواجهة العامة: الرأس والتذييل وصفحات الخطأ.
 */
require_once __DIR__ . '/icons.php';

/**
 * @param array $meta title, description, image, type, canonical, active, noindex, jsonld
 */
function site_header(array $meta = []): void
{
    $site = site_name();
    $title = !empty($meta['title']) ? $meta['title'] . ' — ' . $site : $site . ' — ' . site_tagline();
    $desc = $meta['description'] ?? setting('site_description', site_tagline());
    $active = $meta['active'] ?? '';
    $canonical = $meta['canonical'] ?? null;
    $image = $meta['image'] ?? null;
    $cats = categories();
    $navCats = array_slice($cats, 0, 5);
    ?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e(str_excerpt((string) $desc, 160)) ?>">
<?php if (!empty($meta['noindex'])): ?><meta name="robots" content="noindex"><?php endif; ?>
<?php if ($canonical): ?><link rel="canonical" href="<?= e(full_url($canonical)) ?>"><?php endif; ?>
<meta property="og:site_name" content="<?= e($site) ?>">
<meta property="og:title" content="<?= e($meta['title'] ?? $site) ?>">
<meta property="og:description" content="<?= e(str_excerpt((string) $desc, 200)) ?>">
<meta property="og:type" content="<?= e($meta['type'] ?? 'website') ?>">
<meta property="og:locale" content="ar_IQ">
<?php if ($canonical): ?><meta property="og:url" content="<?= e(full_url($canonical)) ?>"><?php endif; ?>
<?php if ($image): ?><meta property="og:image" content="<?= e(full_url($image)) ?>"><meta name="twitter:card" content="summary_large_image"><?php endif; ?>
<link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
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
<header class="site-header">
  <div class="wrap header-row">
    <a class="brand" href="<?= e(url()) ?>" aria-label="<?= e($site) ?> — الرئيسية">
      <img src="<?= e(asset('img/logo.svg')) ?>" alt="" width="40" height="40">
      <span class="brand-text"><b><?= e($site) ?></b><small><?= e(site_tagline()) ?></small></span>
    </a>

    <nav class="main-nav" id="main-nav" aria-label="القائمة الرئيسية">
      <div class="nav-head">
        <b><?= e($site) ?></b>
        <button class="icon-btn" type="button" data-nav-close aria-label="إغلاق القائمة"><?= icon('close') ?></button>
      </div>
      <a href="<?= e(url()) ?>" class="<?= $active === 'home' ? 'is-active' : '' ?>">الرئيسية</a>
      <a href="<?= e(url('articles')) ?>" class="<?= $active === 'articles' ? 'is-active' : '' ?>">كل المقالات</a>
      <?php if ($cats): ?>
      <div class="nav-drop">
        <button type="button" class="nav-drop-btn <?= $active === 'category' ? 'is-active' : '' ?>" aria-expanded="false" aria-controls="cats-panel">الأقسام <?= icon('chevron', 'icon-sm') ?></button>
        <div class="drop-panel" id="cats-panel">
          <?php foreach ($cats as $c): ?>
            <a href="<?= e(category_url($c['slug'])) ?>" style="--c:<?= e($c['color']) ?>"><span class="cat-dot"></span><?= e($c['name']) ?><small><?= (int) $c['posts_count'] ?></small></a>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
      <a href="<?= e(url('about')) ?>" class="<?= $active === 'about' ? 'is-active' : '' ?>">من نحن</a>
      <a href="<?= e(url('join')) ?>" class="nav-join <?= $active === 'join' ? 'is-active' : '' ?>">العضوية</a>
    </nav>

    <div class="header-actions">
      <button class="icon-btn" type="button" data-search-open aria-label="بحث"><?= icon('search') ?></button>
      <a class="btn btn-accent btn-sm header-cta" href="<?= e(url('join')) ?>">انضم إلينا</a>
      <button class="icon-btn menu-btn" type="button" data-nav-open aria-controls="main-nav" aria-label="القائمة"><?= icon('menu') ?></button>
    </div>
  </div>
  <?php if ($navCats && in_array($active, ['home', 'articles', 'category'], true)): ?>
  <div class="topic-bar">
    <div class="wrap topic-row">
      <?php foreach ($cats as $c): ?>
        <a href="<?= e(category_url($c['slug'])) ?>" class="<?= ($meta['active_cat'] ?? '') === $c['slug'] ? 'is-active' : '' ?>" style="--c:<?= e($c['color']) ?>"><?= e($c['name']) ?></a>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>
  <div class="read-progress" aria-hidden="true"><span></span></div>
</header>

<div class="search-layer" id="search-layer" hidden>
  <div class="search-box" role="dialog" aria-modal="true" aria-label="البحث في المقالات">
    <form action="<?= e(url('articles')) ?>" method="get" role="search">
      <?php if (!pretty_urls()): ?><input type="hidden" name="r" value="articles"><?php endif; ?>
      <?= icon('search') ?>
      <input type="search" name="q" placeholder="ابحث عن مقال أو موضوع أو كاتب…" aria-label="كلمات البحث" autocomplete="off">
      <button class="btn btn-primary" type="submit">بحث</button>
    </form>
    <button class="icon-btn search-close" type="button" data-search-close aria-label="إغلاق"><?= icon('close') ?></button>
  </div>
</div>
<div class="nav-backdrop" data-nav-close hidden></div>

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
    $cats = categories();
    $socials = ['facebook' => 'فيسبوك', 'instagram' => 'إنستغرام', 'x' => 'X', 'telegram' => 'تيليگرام', 'youtube' => 'يوتيوب'];
    ?>
</main>
<footer class="site-footer">
  <div class="wrap footer-grid">
    <div class="footer-brand">
      <a class="brand brand-light" href="<?= e(url()) ?>"><img src="<?= e(asset('img/logo.svg')) ?>" alt="" width="40" height="40"><span class="brand-text"><b><?= e($site) ?></b><small><?= e(site_tagline()) ?></small></span></a>
      <p><?= e(str_excerpt((string) setting('site_description', 'مساحة مفتوحة للكتابة الرصينة: مقالات رأي وتحليل وثقافة بأقلام كتّاب من مختلف الاختصاصات.'), 220)) ?></p>
      <div class="socials">
        <?php foreach ($socials as $key => $label): if ($link = setting('social_' . $key)): ?>
          <a href="<?= e($link) ?>" target="_blank" rel="noopener" aria-label="<?= e($label) ?>"><?= icon($key) ?></a>
        <?php endif; endforeach; ?>
        <a href="<?= e(url('feed')) ?>" aria-label="خلاصة RSS"><?= icon('feed') ?></a>
      </div>
    </div>
    <?php if ($cats): ?>
    <div>
      <h2 class="footer-title">الأقسام</h2>
      <ul class="footer-links cols-2">
        <?php foreach ($cats as $c): ?><li><a href="<?= e(category_url($c['slug'])) ?>"><?= e($c['name']) ?></a></li><?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>
    <div>
      <h2 class="footer-title">المنصة</h2>
      <ul class="footer-links">
        <li><a href="<?= e(url('articles')) ?>">كل المقالات</a></li>
        <li><a href="<?= e(url('about')) ?>">من نحن</a></li>
        <li><a href="<?= e(url('join')) ?>">طلب العضوية</a></li>
        <?php if (setting('verify_enabled', '1') === '1'): ?><li><a href="<?= e(url('verify')) ?>">التحقق من بطاقة عضوية</a></li><?php endif; ?>
        <li><a href="<?= e(admin_url()) ?>">دخول الكتّاب</a></li>
      </ul>
    </div>
    <div>
      <h2 class="footer-title">تواصل معنا</h2>
      <ul class="footer-contact">
        <?php if ($v = setting('contact_email')): ?><li><?= icon('mail') ?><a href="mailto:<?= e($v) ?>" dir="ltr"><?= e($v) ?></a></li><?php endif; ?>
        <?php if ($v = setting('contact_phone')): ?><li><?= icon('phone') ?><a href="tel:<?= e(preg_replace('/[^\d+]/', '', $v)) ?>" dir="ltr"><?= e($v) ?></a></li><?php endif; ?>
        <?php if ($v = setting('contact_address')): ?><li><?= icon('pin') ?><span><?= e($v) ?></span></li><?php endif; ?>
        <?php if (!setting('contact_email') && !setting('contact_phone') && !setting('contact_address')): ?><li><span>أضف بيانات التواصل من لوحة التحكم.</span></li><?php endif; ?>
      </ul>
    </div>
  </div>
  <div class="wrap footer-bottom">
    <span>© <?= date('Y') ?> <?= e($site) ?>. جميع الحقوق محفوظة.</span>
    <span>الآراء المنشورة تعبّر عن كتّابها.</span>
  </div>
</footer>
<script src="<?= e(asset('js/site.js')) ?>" defer></script>
</body>
</html>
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
      <p><?= e($message ?: 'ربما حُذفت الصفحة أو تغيّر رابطها. جرّب البحث أو تصفّح أحدث المقالات.') ?></p>
      <div class="error-actions">
        <a class="btn btn-primary" href="<?= e(url()) ?>">الصفحة الرئيسية</a>
        <a class="btn btn-ghost" href="<?= e(url('articles')) ?>">كل المقالات</a>
      </div>
    </section>
    <?php
    site_footer();
}
