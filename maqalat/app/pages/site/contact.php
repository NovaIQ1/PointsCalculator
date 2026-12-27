<?php
/** اتصل بنا: العنوان والهواتف والواتساب والبريد ومواقع التواصل */
$phones = contact_phones();
$whatsapp = opt('contact_whatsapp');
$socials = social_links();
site_header(['title' => 'اتصل بنا', 'active' => 'contact', 'canonical' => url('contact'),
    'description' => 'عنوان ' . site_name() . ' وأرقام الهواتف والواتساب ومواقع التواصل الاجتماعي.']);
page_hero('اتصل بنا', 'يسعدنا تواصلكم للاستفسار عن العضوية والهوية أو أي شأن يخص المؤسسة.');
?>
<div class="wrap contact-page">
  <div class="contact-grid">
    <?php if ($v = opt('contact_address')): ?>
    <div class="contact-card">
      <span class="contact-icon"><?= icon('pin') ?></span>
      <h2>العنوان</h2>
      <p><?= e($v) ?></p>
      <?php if ($m = opt('contact_map')): ?><a class="btn btn-sm btn-ghost" href="<?= e($m) ?>" target="_blank" rel="noopener"><?= icon('map', 'icon-sm') ?> الموقع على الخريطة</a><?php endif; ?>
    </div>
    <?php endif; ?>
    <?php if ($phones): ?>
    <div class="contact-card">
      <span class="contact-icon"><?= icon('phone') ?></span>
      <h2>الهاتف</h2>
      <?php foreach ($phones as $p): ?><p><a class="contact-big" href="<?= e(tel_link($p)) ?>" dir="ltr"><?= e($p) ?></a></p><?php endforeach; ?>
      <a class="btn btn-sm btn-ghost" href="<?= e(tel_link($phones[0])) ?>"><?= icon('phone', 'icon-sm') ?> اتصال مباشر</a>
    </div>
    <?php endif; ?>
    <?php if ($whatsapp): ?>
    <div class="contact-card is-whatsapp">
      <span class="contact-icon"><?= icon('whatsapp') ?></span>
      <h2>واتساب</h2>
      <p><a class="contact-big" href="<?= e(whatsapp_link($whatsapp)) ?>" target="_blank" rel="noopener" dir="ltr"><?= e($whatsapp) ?></a></p>
      <a class="btn btn-sm btn-whatsapp" href="<?= e(whatsapp_link($whatsapp, 'السلام عليكم، أود الاستفسار عن ')) ?>" target="_blank" rel="noopener"><?= icon('whatsapp', 'icon-sm') ?> مراسلة على واتساب</a>
    </div>
    <?php endif; ?>
    <?php if ($v = opt('contact_email')): ?>
    <div class="contact-card">
      <span class="contact-icon"><?= icon('mail') ?></span>
      <h2>البريد الإلكتروني</h2>
      <p><a class="contact-big" href="mailto:<?= e($v) ?>" dir="ltr"><?= e($v) ?></a></p>
      <a class="btn btn-sm btn-ghost" href="mailto:<?= e($v) ?>"><?= icon('mail', 'icon-sm') ?> إرسال رسالة</a>
    </div>
    <?php endif; ?>
    <?php if ($v = opt('contact_hours')): ?>
    <div class="contact-card">
      <span class="contact-icon"><?= icon('clock') ?></span>
      <h2>أوقات الدوام</h2>
      <p><?= nl2br(e($v)) ?></p>
    </div>
    <?php endif; ?>
  </div>

  <?php if ($socials): ?>
  <section class="social-band" aria-labelledby="social-title">
    <h2 id="social-title">تابعونا على مواقع التواصل الاجتماعي</h2>
    <div class="social-list">
      <?php foreach ($socials as $key => [$label, $link]): ?>
        <a class="social-item is-<?= e($key) ?>" href="<?= e($link) ?>" target="_blank" rel="noopener"><?= icon($key) ?> <span><?= e($label) ?></span></a>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <section class="contact-help">
    <div><?= icon('id') ?><p><b>للانتماء أو تجديد الهوية</b>املأ <a href="<?= e(url('join')) ?>">استمارة الانتماء والتجديد</a> وارفع المستمسكات المطلوبة.</p></div>
    <?php if (opt('verify_enabled') === '1'): ?><div><?= icon('shield') ?><p><b>للتأكد من هوية عضو</b>استخدم صفحة <a href="<?= e(url('verify')) ?>">التحقق من هوية عضو</a> برقم العضوية ورمز التحقق.</p></div><?php endif; ?>
  </section>
</div>
<?php site_footer();
