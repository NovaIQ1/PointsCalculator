<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require dirname(__DIR__) . '/includes/card.php';
require __DIR__ . '/_layout.php';
require_perm('admin');

$cfg = card_config();

if (is_post()) {
    csrf_check();
    $action = $_POST['action'] ?? 'save';

    if ($action === 'reset') {
        set_setting('card_config', null);
        flash('success', 'تمت إعادة القالب والإعدادات الافتراضية.');
        redirect('admin/card-settings.php');
    }

    // رفع قالب جديد
    if (!empty($_FILES['template']['name'])) {
        $f = $_FILES['template'];
        $info = $f['error'] === UPLOAD_ERR_OK ? @getimagesize($f['tmp_name']) : false;
        if (!$info || !in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG], true)) {
            flash('error', 'القالب يجب أن يكون صورة PNG أو JPG.');
            redirect('admin/card-settings.php');
        }
        $ext = $info[2] === IMAGETYPE_PNG ? 'png' : 'jpg';
        $name = 'template-' . date('Ymd-His') . '.' . $ext;
        $img = imagecreatefromstring((string) file_get_contents($f['tmp_name']));
        $ext === 'png' ? imagepng($img, STORAGE . '/templates/' . $name) : imagejpeg($img, STORAGE . '/templates/' . $name, 95);
        imagedestroy($img);
        $oldW = imagesx(card_load_image(APP_ROOT . '/' . $cfg['template']) ?? imagecreatetruecolor(1012, 638));
        $cfg['template'] = 'storage/templates/' . $name;
        // إذا تغيّر حجم القالب نعيد تحجيم المواقع تقريبياً
        $ratio = $info[0] / max(1, $oldW);
        if (abs($ratio - 1) > 0.01) {
            foreach ($cfg['fields'] as &$fl) {
                $fl['x'] = (int) round($fl['x'] * $ratio);
                $fl['y'] = (int) round($fl['y'] * $ratio);
                $fl['size'] = round($fl['size'] * $ratio, 1);
                $fl['max_width'] = (int) round(($fl['max_width'] ?? 0) * $ratio);
            }
            unset($fl);
            foreach (['x', 'y', 'w', 'h', 'radius'] as $k) {
                $cfg['photo'][$k] = (int) round($cfg['photo'][$k] * $ratio);
            }
        }
        unset($cfg['_label_color']);
        set_setting('card_config', json_encode($cfg, JSON_UNESCAPED_UNICODE));
        flash('success', 'تم رفع القالب. الآن اسحب الحقول إلى أماكنها ثم احفظ.');
        redirect('admin/card-settings.php');
    }

    // حفظ المواقع
    $json = json_decode((string) ($_POST['config'] ?? ''), true);
    if (is_array($json) && isset($json['fields'], $json['photo'])) {
        $keys = array_keys(card_available_keys());
        $clean = ['template' => $cfg['template'], 'photo' => [
            'enabled' => !empty($json['photo']['enabled']),
            'x' => (int) $json['photo']['x'], 'y' => (int) $json['photo']['y'],
            'w' => max(10, (int) $json['photo']['w']), 'h' => max(10, (int) $json['photo']['h']),
            'radius' => max(0, (int) $json['photo']['radius']),
            'border' => max(0, (int) ($json['photo']['border'] ?? 0)),
            'border_color' => preg_match('/^#[0-9a-f]{6}$/i', $json['photo']['border_color'] ?? '') ? $json['photo']['border_color'] : '#A4161A',
        ], 'fields' => []];
        foreach ($json['fields'] as $fl) {
            if (!in_array($fl['key'] ?? '', $keys, true)) {
                continue;
            }
            $clean['fields'][] = [
                'key' => $fl['key'],
                'x' => (int) $fl['x'], 'y' => (int) $fl['y'],
                'size' => max(6, min(200, (float) $fl['size'])),
                'color' => preg_match('/^#[0-9a-f]{6}$/i', $fl['color'] ?? '') ? $fl['color'] : '#000000',
                'align' => in_array($fl['align'] ?? '', ['right', 'center', 'left'], true) ? $fl['align'] : 'right',
                'font' => array_key_exists($fl['font'] ?? '', CARD_FONTS) ? $fl['font'] : 'bold',
                'max_width' => max(0, (int) ($fl['max_width'] ?? 0)),
                'prefix' => mb_substr(trim((string) ($fl['prefix'] ?? '')), 0, 40),
            ];
        }
        set_setting('card_config', json_encode($clean, JSON_UNESCAPED_UNICODE));
        flash('success', 'تم حفظ إعدادات البطاقة. البطاقات الجديدة ستُولّد بهذا الشكل.');
    }
    redirect('admin/card-settings.php');
}

$tpl = card_load_image(APP_ROOT . '/' . $cfg['template']);
$tw = $tpl ? imagesx($tpl) : 1012;
$th = $tpl ? imagesy($tpl) : 638;
unset($cfg['_label_color']);

admin_header('قالب بطاقة العضوية', 'card');
?>
<div class="card-editor-wrap">
  <section class="panel pad">
    <div class="panel-head plain">
      <h2>المعاينة</h2>
      <div class="row-actions">
        <button type="button" class="btn btn-light" id="btn-preview">معاينة ببيانات تجريبية</button>
      </div>
    </div>
    <p class="hint">اسحب الحقول بالماوس لتغيير أماكنها. النقطة الصغيرة تمثل نقطة الارتكاز (حسب المحاذاة) على خط أسفل النص.</p>
    <div class="card-stage" id="stage" data-w="<?= $tw ?>" data-h="<?= $th ?>">
      <img src="<?= url('admin/card-preview.php?mode=template&v=' . md5($cfg['template'])) ?>" alt="القالب" id="stage-img" draggable="false">
    </div>
    <div class="preview-out" id="preview-out" hidden>
      <h3>نتيجة المعاينة</h3>
      <img id="preview-img" alt="">
    </div>
  </section>

  <aside class="panel pad card-side">
    <form method="post" enctype="multipart/form-data" class="stack">
      <?= csrf_field() ?>
      <h3>رفع قالب جديد</h3>
      <p class="muted small">صمّم البطاقة (مع العناوين الثابتة مثل «الاسم:») واترك أماكن البيانات فارغة، ثم ارفعها هنا بصيغة PNG أو JPG. الحجم الحالي: <span dir="ltr"><?= $tw ?>×<?= $th ?></span></p>
      <input type="file" name="template" accept="image/png,image/jpeg" required>
      <button class="btn btn-sun">رفع القالب</button>
    </form>
    <hr>
    <form method="post" id="cfg-form" class="stack">
      <?= csrf_field() ?>
      <input type="hidden" name="config" id="cfg-json">
      <h3>الحقول على البطاقة</h3>
      <div id="field-list" class="field-list"></div>
      <div class="row-2">
        <select id="add-key">
          <?php foreach (card_available_keys() as $k => $label): ?><option value="<?= e($k) ?>"><?= e($label) ?></option><?php endforeach; ?>
        </select>
        <button type="button" class="btn btn-light" id="btn-add">+ إضافة حقل</button>
      </div>
      <h3>الصورة الشخصية</h3>
      <div id="photo-box"></div>
      <button class="btn btn-primary btn-block" name="action" value="save">حفظ الإعدادات</button>
    </form>
    <form method="post" onsubmit="return confirm('إرجاع القالب الافتراضي وحذف التخصيصات؟')">
      <?= csrf_field() ?><button class="btn btn-ghost btn-block" name="action" value="reset">إرجاع الافتراضي</button>
    </form>
  </aside>
</div>
<script>
window.CARD_CFG = <?= json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
window.CARD_KEYS = <?= json_encode(card_available_keys(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
window.CARD_PREVIEW_URL = <?= json_encode(url('admin/card-preview.php')) ?>;
</script>
<?php admin_footer(['card-editor.js']); ?>
