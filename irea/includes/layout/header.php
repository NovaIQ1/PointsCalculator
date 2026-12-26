<?php
/** @var string $pageTitle @var string $active @var string|null $metaDescription */
$pageTitle = $pageTitle ?? '';
$active = $active ?? '';
$activeCat = $activeCat ?? '';
?><!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(($pageTitle ? $pageTitle . ' | ' : '') . site_name()) ?></title>
<meta name="description" content="<?= e($metaDescription ?? site_tagline()) ?>">
<meta property="og:site_name" content="<?= e(site_name()) ?>">
<meta property="og:title" content="<?= e($pageTitle ?: site_name()) ?>">
<meta property="og:type" content="<?= isset($article) ? 'article' : 'website' ?>">
<?php if (!empty($ogImage)): ?><meta property="og:image" content="<?= e($ogImage) ?>"><?php endif; ?>
<meta name="theme-color" content="#1C1B1A">
<link rel="icon" href="<?= asset('img/logo.svg') ?>" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Noto+Naskh+Arabic:wght@400;500;600;700&family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/style.css') ?>">
</head>
<body>
<a class="skip-link" href="#main">تخطَّ إلى المحتوى</a>
<div class="read-progress" aria-hidden="true"><i></i></div>

<div class="utility">
  <div class="container utility-inner">
    <span class="today"><?= e(ar_today()) ?></span>
    <nav class="utility-links" aria-label="روابط">
      <a href="<?= url('about.php') ?>">من نحن</a>
      <a href="#contact">تواصل معنا</a>
      <a href="<?= url('admin/login.php') ?>">دخول الكتّاب</a>
    </nav>
  </div>
</div>

<header class="masthead">
  <div class="container masthead-inner">
    <form class="masthead-search" action="<?= url('articles.php') ?>" method="get" role="search">
      <input type="search" name="q" placeholder="ابحث في المقالات…" aria-label="بحث" value="<?= e($_GET['q'] ?? '') ?>">
      <button aria-label="بحث"><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><circle cx="11" cy="11" r="7" fill="none" stroke="currentColor" stroke-width="2"/><path d="M20 20l-3.5-3.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></button>
    </form>
    <a class="brand" href="<?= url('index.php') ?>">
      <img src="<?= asset('img/logo.svg') ?>" alt="" width="52" height="52">
      <span class="brand-text">
        <strong><?= e(site_name()) ?></strong>
        <small><?= e(site_tagline()) ?></small>
      </span>
    </a>
    <div class="masthead-cta">
      <a class="search-mobile" href="<?= url('articles.php') ?>" aria-label="بحث"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><circle cx="11" cy="11" r="7" fill="none" stroke="currentColor" stroke-width="2"/><path d="M20 20l-3.5-3.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></a>
      <a class="btn btn-accent" href="<?= url('membership.php') ?>">احصل على العضوية</a>
    </div>
  </div>
</header>

<nav class="catnav" aria-label="التصنيفات">
  <div class="container catnav-inner">
    <a href="<?= url('index.php') ?>"<?= $active === 'home' ? ' class="active" aria-current="page"' : '' ?>>الرئيسية</a>
    <a href="<?= url('articles.php') ?>"<?= $active === 'articles' && $activeCat === '' ? ' class="active"' : '' ?>>كل المقالات</a>
    <?php foreach (article_categories() as $c): ?>
      <a href="<?= url('articles.php?cat=' . urlencode($c)) ?>"<?= $activeCat === $c ? ' class="active" aria-current="page"' : '' ?>><?= e($c) ?></a>
    <?php endforeach; ?>
    <a href="<?= url('membership.php') ?>" class="catnav-join<?= $active === 'membership' ? ' active' : '' ?>">العضوية</a>
  </div>
</nav>
<main id="main">
