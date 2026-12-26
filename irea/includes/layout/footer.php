</main>
<footer class="site-footer" id="contact">
  <div class="container footer-grid">
    <div class="footer-about">
      <a class="brand brand-light" href="<?= url('index.php') ?>">
        <img src="<?= asset('img/logo.svg') ?>" alt="" width="44" height="44">
        <span class="brand-text"><strong><?= e(site_name()) ?></strong><small>Iraqi Renewable Energy Association</small></span>
      </a>
      <p><?= e(setting('tagline', 'نحو مستقبل طاقة نظيفة ومستدامة في العراق')) ?></p>
    </div>
    <div>
      <h4>روابط</h4>
      <ul class="footer-links">
        <li><a href="<?= url('index.php#about') ?>">عن الجمعية</a></li>
        <li><a href="<?= url('articles.php') ?>">المقالات والأخبار</a></li>
        <li><a href="<?= url('membership.php') ?>">طلب العضوية</a></li>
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
        <?php foreach (['facebook' => 'فيسبوك', 'instagram' => 'إنستغرام', 'telegram' => 'تيليگرام', 'youtube' => 'يوتيوب', 'linkedin' => 'لينكدإن'] as $k => $label): ?>
          <?php if ($v = setting('social_' . $k)): ?><a href="<?= e($v) ?>" target="_blank" rel="noopener"><?= e($label) ?></a><?php endif; ?>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <div class="container footer-bottom">
    <span>© <?= date('Y') ?> <?= e(site_name()) ?>. جميع الحقوق محفوظة.</span>
    <a href="<?= url('admin/login.php') ?>">دخول الإدارة</a>
  </div>
</footer>
<script src="<?= asset('js/site.js') ?>" defer></script>
</body>
</html>
