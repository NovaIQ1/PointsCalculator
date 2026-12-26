<?php
/** @var string $pageTitle @var string $active @var string|null $metaDescription */
$pageTitle = $pageTitle ?? '';
$active = $active ?? '';
$nav = [
    'home'       => ['index.php', 'الرئيسية'],
    'about'      => ['index.php#about', 'عن الجمعية'],
    'articles'   => ['articles.php', 'المقالات والأخبار'],
    'membership' => ['membership.php', 'العضوية'],
    'contact'    => ['#contact', 'تواصل معنا'],
];
?><!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(($pageTitle ? $pageTitle . ' | ' : '') . site_name()) ?></title>
<meta name="description" content="<?= e($metaDescription ?? setting('tagline', 'نحو مستقبل طاقة نظيفة ومستدامة في العراق')) ?>">
<meta property="og:title" content="<?= e($pageTitle ?: site_name()) ?>">
<?php if (!empty($ogImage)): ?><meta property="og:image" content="<?= e($ogImage) ?>"><?php endif; ?>
<meta name="theme-color" content="#0E3B36">
<link rel="icon" href="<?= asset('img/logo.svg') ?>" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@600;700;800&family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/style.css') ?>">
</head>
<body>
<a class="skip-link" href="#main">تخطَّ إلى المحتوى</a>
<header class="site-header">
  <div class="container header-inner">
    <a class="brand" href="<?= url('index.php') ?>">
      <img src="<?= asset('img/logo.svg') ?>" alt="" width="44" height="44">
      <span class="brand-text">
        <strong><?= e(site_name()) ?></strong>
        <small>Iraqi Renewable Energy Association</small>
      </span>
    </a>
    <button class="nav-toggle" aria-label="القائمة" aria-expanded="false" aria-controls="main-nav"><span></span><span></span><span></span></button>
    <nav id="main-nav" class="main-nav">
      <?php foreach ($nav as $key => [$href, $label]): ?>
        <a href="<?= str_starts_with($href, '#') ? $href : url($href) ?>"<?= $active === $key ? ' class="active" aria-current="page"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
      <a class="btn btn-sun btn-sm nav-cta" href="<?= url('membership.php') ?>">احصل على العضوية</a>
    </nav>
  </div>
</header>
<main id="main">
