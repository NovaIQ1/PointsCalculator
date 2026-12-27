<?php
/** قالب بطاقة العضوية: رفع التصميم وتحديد أماكن البيانات بالسحب */
require_once APP_ROOT . '/app/lib/card.php';

$cfg = card_config();

if (is_post()) {
    csrf_verify();
    $action = (string) ($_POST['action'] ?? 'save');

    if ($action === 'reset') {
        set_setting('card_config', null);
        log_activity('أعاد قالب البطاقة الافتراضي');
        flash('success', 'أُعيد القالب الافتراضي.');
        redirect(admin_url('card'));
    }

    if ($action === 'upload') {
        $f = $_FILES['template'] ?? [];
        $info = ($f['error'] ?? 1) === UPLOAD_ERR_OK ? @getimagesize($f['tmp_name']) : false;
        if (!$info || !in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG], true) || $info[0] < 300 || $info[0] > 4000) {
            flash('error', 'القالب يجب أن يكون صورة PNG أو JPG بعرض بين 300 و4000 بكسل.');
            redirect(admin_url('card'));
        }
        $src = imagecreatefromstring((string) file_get_contents($f['tmp_name']));
        if (!is_dir(STORAGE . '/templates')) {
            mkdir(STORAGE . '/templates', 0775, true);
        }
        $name = 'template-' . date('Ymd-His') . '.png';
        imagealphablending($src, false);
        imagesavealpha($src, true);
        imagepng($src, STORAGE . '/templates/' . $name, 6);
        imagedestroy($src);

        // تحجيم مواقع الحقول تقريبياً إذا اختلف عرض القالب
        $old = card_load_image(APP_ROOT . '/' . $cfg['template']);
        $ratio = $info[0] / max(1, $old ? imagesx($old) : $info[0]);
        if (abs($ratio - 1) > 0.01) {
            foreach ($cfg['fields'] as &$fl) {
                foreach (['x', 'y', 'max_width'] as $k) {
                    $fl[$k] = (int) round(($fl[$k] ?? 0) * $ratio);
                }
                $fl['size'] = round($fl['size'] * $ratio, 1);
            }
            unset($fl);
            foreach (['x', 'y', 'w', 'h', 'radius', 'border'] as $k) {
                $cfg['photo'][$k] = (int) round(($cfg['photo'][$k] ?? 0) * $ratio);
            }
            foreach (['x', 'y', 'size'] as $k) {
                $cfg['qr'][$k] = (int) round(($cfg['qr'][$k] ?? 0) * $ratio);
            }
        }
        $cfg['template'] = 'storage/templates/' . $name;
        set_setting('card_config', json_encode($cfg, JSON_UNESCAPED_UNICODE));
        log_activity('رفع قالب بطاقة جديداً');
        flash('success', 'رُفع القالب. اسحب الحقول إلى أماكنها ثم اضغط «حفظ».');
        redirect(admin_url('card'));
    }

    $clean = card_clean_config(json_decode((string) ($_POST['config'] ?? ''), true), $cfg['template']);
    if ($clean) {
        set_setting('card_config', json_encode($clean, JSON_UNESCAPED_UNICODE));
        log_activity('عدّل تصميم البطاقة');
        flash('success', 'حُفظ تصميم الهوية. الهويات الجديدة ستصدر بهذا الشكل، ويمكنك إعادة إنشاء هوية أي عضو من صفحته.');
    }
    redirect(admin_url('card'));
}

$tpl = card_load_image(APP_ROOT . '/' . $cfg['template']) ?? card_load_image(APP_ROOT . '/assets/card/default-template.png');
$tw = $tpl ? imagesx($tpl) : 1200;
$th = $tpl ? imagesy($tpl) : 760;

admin_header('قالب الهوية', 'card', '<button type="button" class="btn btn-ghost" id="btn-preview">' . icon('eye') . ' معاينة ببيانات تجريبية</button>');
?>
<div class="card-editor">
  <section class="panel">
    <p class="hint">اسحب الحقول بالماوس لتغيير أماكنها، واسحب زاوية مربع الصورة لتغيير حجمه. النقطة الصغيرة هي نقطة ارتكاز النص على خط أسفله.</p>
    <div class="card-stage" id="stage" data-w="<?= $tw ?>" data-h="<?= $th ?>">
      <img src="<?= e(admin_url('card-preview', ['mode' => 'template', 'v' => md5($cfg['template'])])) ?>" alt="القالب" id="stage-img" draggable="false">
    </div>
    <div class="preview-out" id="preview-out" hidden>
      <h3>نتيجة المعاينة</h3>
      <img id="preview-img" alt="معاينة البطاقة">
    </div>
  </section>

  <aside class="card-side">
    <section class="panel side-panel">
      <h2>رفع تصميمك</h2>
      <p class="muted small">صمّم الهوية في أي برنامج (مع العناوين الثابتة مثل «الاسم») واترك أماكن البيانات فارغة، ثم ارفعها PNG أو JPG. الحجم الحالي <span dir="ltr"><?= $tw ?>×<?= $th ?></span>.</p>
      <form method="post" enctype="multipart/form-data" class="form-stack">
        <?= csrf_field() ?>
        <?= file_pick('template', 'image/png,image/jpeg', '', true) ?>
        <button class="btn" name="action" value="upload">رفع القالب</button>
      </form>
    </section>

    <form method="post" id="cfg-form" class="panel side-panel">
      <?= csrf_field() ?>
      <input type="hidden" name="config" id="cfg-json">
      <h2>البيانات على الهوية</h2>
      <div id="field-list" class="field-list"></div>
      <div class="add-row">
        <select id="add-key" aria-label="الحقل">
          <?php foreach (card_available_keys() as $k => $label): ?><option value="<?= e($k) ?>"><?= e($label) ?></option><?php endforeach; ?>
        </select>
        <button type="button" class="btn btn-sm" id="btn-add"><?= admin_icon('plus') ?> إضافة</button>
      </div>
      <h2>الصورة الشخصية</h2>
      <div id="photo-box"></div>
      <h2>رمز التحقق QR</h2>
      <p class="muted small">يفتح صفحة التحقق من الهوية مباشرة عند مسحه بكاميرا الهاتف.</p>
      <div id="qr-box"></div>
      <button class="btn btn-primary btn-block" name="action" value="save">حفظ التصميم</button>
    </form>
    <form method="post" data-confirm="إرجاع القالب الافتراضي وحذف تخصيصاتك؟">
      <?= csrf_field() ?><button class="btn btn-ghost btn-block" name="action" value="reset">إرجاع القالب الافتراضي</button>
    </form>
  </aside>
</div>
<script>
window.CARD_CFG = <?= json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
window.CARD_KEYS = <?= json_encode(card_available_keys(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
window.CARD_PREVIEW_URL = <?= json_encode(admin_url('card-preview', ['mode' => 'sample'])) ?>;
</script>
<script src="<?= e(asset('js/card-editor.js')) ?>" defer></script>
<?php admin_footer();
