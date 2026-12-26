<?php
/** خلاصة RSS لآخر المقالات */
$posts = public_posts('', [], 20);
header('Content-Type: application/rss+xml; charset=utf-8');
$x = fn($s) => htmlspecialchars((string) $s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom" xmlns:dc="http://purl.org/dc/elements/1.1/">
<channel>
  <title><?= $x(site_name()) ?></title>
  <link><?= $x(full_url(url())) ?></link>
  <description><?= $x(site_tagline()) ?></description>
  <language>ar</language>
  <atom:link href="<?= $x(full_url(url('feed'))) ?>" rel="self" type="application/rss+xml"/>
<?php foreach ($posts as $p): ?>
  <item>
    <title><?= $x($p['title']) ?></title>
    <link><?= $x(full_url(post_url($p))) ?></link>
    <guid isPermaLink="true"><?= $x(full_url(post_url($p))) ?></guid>
    <pubDate><?= date(DATE_RSS, strtotime((string) $p['published_at'])) ?></pubDate>
    <?php if ($p['author_name']): ?><dc:creator><?= $x($p['author_name']) ?></dc:creator><?php endif; ?>
    <?php if ($p['cat_name']): ?><category><?= $x($p['cat_name']) ?></category><?php endif; ?>
    <description><?= $x($p['excerpt'] ?: str_excerpt($p['body'], 300)) ?></description>
  </item>
<?php endforeach; ?>
</channel>
</rss>
