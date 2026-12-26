<?php if (setting('membership_open', '1') === '1'): ?>
<section class="join-box">
  <div class="mini-card" aria-hidden="true">
    <span class="mini-photo"><?= icon('user') ?></span>
    <span class="mini-lines"><i></i><i></i><i></i></span>
  </div>
  <h2>بطاقة عضوية باسمك</h2>
  <p>املأ الاستمارة واحصل على بطاقتك الرقمية فوراً.</p>
  <a class="btn btn-accent btn-block" href="<?= e(url('join')) ?>">انضم الآن</a>
</section>
<?php endif; ?>
