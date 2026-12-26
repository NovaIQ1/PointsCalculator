</main>
<footer class="site-footer" id="contact">
  <div class="container footer-top">
    <a class="brand brand-light" href="<?= url('index.php') ?>">
      <img src="<?= asset('img/logo.svg') ?>" alt="" width="46" height="46">
      <span class="brand-text"><strong><?= e(site_name()) ?></strong><small><?= e(site_tagline()) ?></small></span>
    </a>
    <a class="btn btn-accent" href="<?= url('membership.php') ?>">انضم إلينا</a>
  </div>
  <div class="container footer-grid">
    <div>
      <h4>الأقسام</h4>
      <ul class="footer-links cols-2">
        <?php foreach (article_categories() as $c): ?>
          <li><a href="<?= url('articles.php?cat=' . urlencode($c)) ?>"><?= e($c) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <div>
      <h4>الموقع</h4>
      <ul class="footer-links">
        <li><a href="<?= url('about.php') ?>">من نحن</a></li>
        <li><a href="<?= url('articles.php') ?>">كل المقالات</a></li>
        <li><a href="<?= url('membership.php') ?>">طلب العضوية</a></li>
        <li><a href="<?= url('admin/login.php') ?>">دخول الكتّاب</a></li>
      </ul>
    </div>
    <div>
      <h4>تواصل معنا</h4>
      <ul class="footer-contact">
        <?php if ($v = setting('contact_address')): ?><li><span>العنوان</span><?= e($v) ?></li><?php endif; ?>
        <?php if ($v = setting('contact_phone')): ?><li><span>الهاتف</span><a href="tel:<?= e(preg_replace('/\s+/', '', $v)) ?>" dir="ltr"><?= e($v) ?></a></li><?php endif; ?>
        <?php if ($v = setting('contact_email')): ?><li><span>البريد</span><a href="mailto:<?= e($v) ?>"><?= e($v) ?></a></li><?php endif; ?>
      </ul>
      <div class="socials">
        <?php foreach (['facebook' => 'فيسبوك', 'instagram' => 'إنستغرام', 'telegram' => 'تيليگرام', 'x' => 'X', 'youtube' => 'يوتيوب'] as $k => $label): ?>
          <?php if ($v = setting('social_' . $k)): ?><a href="<?= e($v) ?>" target="_blank" rel="noopener"><?= e($label) ?></a><?php endif; ?>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <div class="container footer-bottom">
    <span>© <?= date('Y') ?> <?= e(site_name()) ?>. جميع الحقوق محفوظة.</span>
    <span>الآراء الواردة في المقالات تعبّر عن كتّابها.</span>
  </div>
</footer>
<script src="<?= asset('js/site.js') ?>" defer></script>
</body>
</html>
