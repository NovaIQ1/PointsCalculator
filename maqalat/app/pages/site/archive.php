<?php
/** قوائم المقالات: الكل، القسم، الكاتب، ونتائج البحث */

$where = [];
$args = [];
$cat = null;
$author = null;
$q = trim(mb_substr((string) ($_GET['q'] ?? ''), 0, 100));
$query = [];

if (!empty($params['cat'])) {
    $cat = q_row('SELECT * FROM categories WHERE slug = ?', [$params['cat']]);
    if (!$cat) {
        abort(404, 'هذا القسم غير موجود.');
    }
    $where[] = 'p.category_id = ?';
    $args[] = $cat['id'];
}
if (!empty($params['author'])) {
    $author = q_row('SELECT * FROM users WHERE username = ? AND is_active = 1', [$params['author']]);
    if (!$author) {
        abort(404, 'هذا الكاتب غير موجود.');
    }
    $where[] = 'p.author_id = ?';
    $args[] = $author['id'];
}
if ($q !== '') {
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $where[] = '(p.title LIKE ? OR p.excerpt LIKE ? OR p.body LIKE ? OR p.author_id IN (SELECT id FROM users WHERE name LIKE ?))';
    array_push($args, $like, $like, $like, $like);
    $query['q'] = $q;
}

$sort = ($_GET['sort'] ?? '') === 'popular' ? 'popular' : 'latest';
if ($sort === 'popular') {
    $query['sort'] = 'popular';
}
$whereSql = implode(' AND ', $where);
$total = count_public_posts($whereSql, $args);
$pg = paginate($total, 12);
$posts = public_posts($whereSql, $args, $pg['per_page'], $pg['offset'], $sort === 'popular' ? 'p.views DESC, p.published_at DESC' : 'p.published_at DESC, p.id DESC');

if ($cat) {
    $base = fn(array $qq = []) => category_url($cat['slug'], $qq);
    $title = $cat['name'];
    $active = 'articles';
} elseif ($author) {
    $base = fn(array $qq = []) => author_url($author['username'], $qq);
    $title = 'مقالات ' . $author['name'];
    $active = 'articles';
} else {
    $base = fn(array $qq = []) => url('articles', $qq);
    $title = $q !== '' ? 'نتائج البحث عن «' . $q . '»' : 'كل المقالات';
    $active = 'articles';
}
$pageLink = fn(int $n) => $base($query + ['page' => $n > 1 ? $n : null]);

site_header([
    'title'       => $title . ($pg['page'] > 1 ? ' — صفحة ' . $pg['page'] : ''),
    'description' => $cat['description'] ?? ($author ? str_excerpt((string) $author['bio'], 160) : null),
    'active'      => $active,
    'active_cat'  => $cat['slug'] ?? '',
    'canonical'   => $q === '' ? $pageLink($pg['page']) : null,
    'noindex'     => $q !== '',
]);
?>

<?php if ($author): ?>
<section class="author-hero">
  <div class="wrap author-hero-inner">
    <?= avatar_html($author['name'], $author['avatar'], 'avatar-xl') ?>
    <div>
      <span class="eyebrow">من كتّاب <?= e(site_name()) ?></span>
      <h1><?= e($author['name']) ?></h1>
      <?php if ($author['bio']): ?><p><?= e($author['bio']) ?></p><?php endif; ?>
      <span class="muted"><?= e(ar_count($total, W_POSTS)) ?></span>
    </div>
  </div>
</section>
<?php else: ?>
<section class="page-hero" <?= $cat ? 'style="--c:' . e($cat['color']) . '"' : '' ?>>
  <div class="wrap">
    <nav class="crumbs" aria-label="مسار التنقل"><a href="<?= e(url()) ?>">الرئيسية</a><span>/</span><?php if ($cat): ?><a href="<?= e(url('articles')) ?>">المقالات</a><span>/</span><span><?= e($cat['name']) ?></span><?php else: ?><span>المقالات</span><?php endif; ?></nav>
    <h1><?php if ($cat): ?><span class="cat-dot"></span><?php endif; ?><?= e($cat ? $cat['name'] : ($q !== '' ? 'البحث' : 'كل المقالات')) ?></h1>
    <?php if ($cat && $cat['description']): ?><p><?= e($cat['description']) ?></p><?php endif; ?>
    <form class="inline-search" action="<?= e($cat ? category_url($cat['slug']) : url('articles')) ?>" method="get" role="search">
      <?php if (!pretty_urls()): ?><input type="hidden" name="r" value="<?= e($cat ? 'category/' . $cat['slug'] : 'articles') ?>"><?php endif; ?>
      <?= icon('search') ?>
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="<?= $cat ? 'ابحث داخل ' . e($cat['name']) . '…' : 'ابحث في كل المقالات…' ?>" aria-label="كلمات البحث">
      <button class="btn btn-primary btn-sm" type="submit">بحث</button>
    </form>
  </div>
</section>
<?php endif; ?>

<div class="wrap archive">
  <?php $cats = categories(); if ($cats && !$author): ?>
  <nav class="cat-chips" aria-label="أقسام المقالات">
    <a href="<?= e(url('articles')) ?>" class="<?= !$cat ? 'is-active' : '' ?>">الكل</a>
    <?php foreach ($cats as $c): ?><a href="<?= e(category_url($c['slug'])) ?>" style="--c:<?= e($c['color']) ?>" class="<?= $cat && $cat['id'] == $c['id'] ? 'is-active' : '' ?>"><span class="cat-dot"></span><?= e($c['name']) ?></a><?php endforeach; ?>
  </nav>
  <?php endif; ?>
  <div class="archive-bar">
    <p class="muted">
      <?php if ($q !== ''): ?>
        <?= $total ? 'وجدنا ' . e(ar_count($total, W_POSTS)) . ' تطابق «' . e($q) . '»' : 'لا توجد نتائج تطابق «' . e($q) . '»' ?>
        · <a href="<?= e($base()) ?>">مسح البحث</a>
      <?php else: ?>
        <?= e(ar_count($total, W_POSTS)) ?>
      <?php endif; ?>
    </p>
    <?php if ($total > 1): ?>
    <div class="sort-tabs" role="tablist" aria-label="الترتيب">
      <a href="<?= e($base(array_diff_key($query, ['sort' => 1]))) ?>" class="<?= $sort === 'latest' ? 'is-active' : '' ?>">الأحدث</a>
      <a href="<?= e($base($query + ['sort' => 'popular'])) ?>" class="<?= $sort === 'popular' ? 'is-active' : '' ?>">الأكثر قراءة</a>
    </div>
    <?php endif; ?>
  </div>

  <?php if ($posts): ?>
    <div class="card-grid">
      <?php foreach ($posts as $p): require __DIR__ . '/_card.php'; endforeach; ?>
    </div>
    <?= pagination_html($pg, $pageLink) ?>
  <?php else: ?>
    <div class="empty-block">
      <?= icon('search', 'icon-xl') ?>
      <h2><?= $q !== '' ? 'لم نجد ما تبحث عنه' : 'لا توجد مقالات هنا بعد' ?></h2>
      <p><?= $q !== '' ? 'جرّب كلمات أقل أو مختلفة.' : 'عُد لاحقاً، سننشر قريباً.' ?></p>
      <a class="btn btn-ghost" href="<?= e(url('articles')) ?>">تصفّح كل المقالات</a>
    </div>
  <?php endif; ?>
</div>

<?php site_footer();
