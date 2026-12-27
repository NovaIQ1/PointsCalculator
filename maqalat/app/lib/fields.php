<?php
/**
 * حقول «استمارة الانتماء والتجديد» — نفس حقول استمارة المؤسسة السابقة، مقسّمة إلى خطوات.
 * الاستمارة والتحقق وصفحة العضو وملف Excel والبطاقة والإشعار كلها تُبنى من هذه القائمة،
 * فلإضافة حقل أو حذفه أو تعديله يكفي تعديله هنا.
 *
 * type:    text | email | tel | date | number | select | radio | textarea | photo | file | agree
 * col:     full | half | quarter
 * show_if: [اسم الحقل, القيمة] — يظهر الحقل (ويصبح مطلوباً إن كان required) فقط عند تحقق الشرط
 */

/** المحافظات بنفس ترتيب الاستمارة السابقة */
const IRAQ_GOVERNORATES = [
    'بغداد', 'البصرة', 'نينوى', 'الأنبار', 'كركوك', 'أربيل', 'دهوك', 'السليمانية', 'كربلاء', 'النجف',
    'ذي قار', 'واسط', 'القادسية', 'ميسان', 'بابل', 'ديالى', 'صلاح الدين', 'المثنى', 'حلبجة',
];

const EDUCATION_LEVELS = ['ابتدائية', 'متوسطة', 'إعدادية', 'دبلوم', 'بكالوريوس', 'دبلوم عالي', 'ماجستير', 'دكتوراه'];

const MEMBERSHIP_TYPES = ['انتماء أول مرة', 'تجديد'];
const RENEWAL_TYPE = 'تجديد';

/** الحقول التي تُحفظ أيضاً في أعمدة جدول الأعضاء */
const MEMBER_NAME_FIELD = 'full_name';
const MEMBER_PHONE_FIELD = 'phone_number';
const MEMBER_PHOTO_FIELD = 'personal_photo';

/** أقصى حجم لكل مستمسك */
const MEMBER_DOC_MAX = 10_000_000;

function membership_steps(): array
{
    $renewal = ['membership_type', RENEWAL_TYPE];
    return [
        [
            'title' => 'بيانات المتقدم',
            'hint'  => 'اكتب البيانات كما هي في مستمسكاتك الرسمية، فالاسم يُطبع على هوية المؤسسة.',
            'fields' => [
                ['name' => 'full_name', 'label' => 'الاسم الرباعي واللقب', 'type' => 'text', 'required' => true, 'col' => 'full', 'max' => 150,
                    'placeholder' => 'أدخل اسمك الرباعي واللقب'],
                ['name' => 'education_level', 'label' => 'التحصيل الدراسي', 'type' => 'select', 'required' => true, 'col' => 'half',
                    'options' => EDUCATION_LEVELS, 'placeholder' => 'اختر التحصيل الدراسي'],
                ['name' => 'birth_place', 'label' => 'محل الولادة', 'type' => 'select', 'required' => true, 'col' => 'half',
                    'options' => [...IRAQ_GOVERNORATES, 'خارج العراق'], 'placeholder' => 'اختر المحافظة'],
                ['name' => 'birth_date', 'label' => 'تاريخ الولادة', 'type' => 'date', 'required' => true, 'col' => 'half', 'min_age' => 18],
                ['name' => 'membership_type', 'label' => 'نوع العضوية', 'type' => 'radio', 'required' => true, 'col' => 'half',
                    'options' => MEMBERSHIP_TYPES],
                ['name' => 'membership_number', 'label' => 'رقم العضوية', 'type' => 'text', 'required' => true, 'col' => 'half', 'max' => 40,
                    'show_if' => $renewal, 'placeholder' => 'رقم العضوية المطبوع على الهوية السابقة', 'ltr' => true],
                ['name' => 'membership_date', 'label' => 'تاريخ العضوية', 'type' => 'date', 'required' => true, 'col' => 'half',
                    'show_if' => $renewal],
                ['name' => 'institution_id', 'label' => 'صورة هوية المؤسسة السابقة (إن وجدت)', 'type' => 'file', 'required' => false, 'col' => 'full',
                    'show_if' => $renewal, 'hint' => 'اختياري — صورة أو ملف PDF'],
            ],
        ],
        [
            'title' => 'السكن والعمل',
            'hint'  => 'عنوان السكن الحالي ورقم هاتف نتواصل معك عليه بخصوص الطلب.',
            'fields' => [
                ['name' => 'current_country', 'label' => 'السكن الحالي (اكتب اسم الدولة)', 'type' => 'text', 'required' => true, 'col' => 'full', 'max' => 80,
                    'placeholder' => 'أدخل اسم الدولة'],
                ['name' => 'province', 'label' => 'المحافظة', 'type' => 'text', 'required' => true, 'col' => 'quarter', 'max' => 80, 'datalist' => IRAQ_GOVERNORATES],
                ['name' => 'district', 'label' => 'المحلة', 'type' => 'text', 'required' => true, 'col' => 'quarter', 'max' => 80],
                ['name' => 'street', 'label' => 'الزقاق', 'type' => 'text', 'required' => true, 'col' => 'quarter', 'max' => 40],
                ['name' => 'house', 'label' => 'الدار', 'type' => 'text', 'required' => true, 'col' => 'quarter', 'max' => 40],
                ['name' => 'current_job', 'label' => 'الوظيفة / العمل الحالي', 'type' => 'text', 'required' => false, 'col' => 'half', 'max' => 150,
                    'placeholder' => 'أدخل وظيفتك الحالية'],
                ['name' => 'phone_number', 'label' => 'رقم الهاتف', 'type' => 'tel', 'required' => true, 'col' => 'half',
                    'placeholder' => 'أدخل رقم هاتفك'],
            ],
        ],
        [
            'title' => 'المستمسكات الرسمية',
            'hint'  => 'ارفع صوراً واضحة للمستمسكات (صورة أو PDF). الصورة الشخصية تُطبع على هوية المؤسسة.',
            'fields' => [
                ['name' => 'personal_photo', 'label' => 'الصورة الشخصية', 'type' => 'photo', 'required' => true, 'col' => 'full'],
                ['name' => 'unified_card', 'label' => 'البطاقة الموحدة', 'type' => 'file', 'required' => true, 'col' => 'half',
                    'hint' => 'يمكن رفع صورة تجمع الوجهين أو ملف PDF'],
                ['name' => 'housing_card', 'label' => 'بطاقة السكن', 'type' => 'file', 'required' => true, 'col' => 'half'],
                ['name' => 'graduation_doc', 'label' => 'تأييد تخرج أو نسخة من وثيقة التخرج', 'type' => 'file', 'required' => true, 'col' => 'full'],
                ['name' => 'pledge', 'label' => 'أتعهد بصحة المعلومات المقدمة والالتزام بالتعليمات الصادرة من المؤسسة وعدم استغلال هوية المؤسسة لأغراض مخالفة للقانون والنظام الداخلي.',
                    'type' => 'agree', 'required' => true, 'col' => 'full'],
            ],
        ],
    ];
}

/** كل الحقول في قائمة واحدة */
function membership_data_fields(): array
{
    return array_merge(...array_column(membership_steps(), 'fields'));
}

/** الحقول النصية التي تُعرض كبيانات (بدون الصور والملفات والتعهد) */
function membership_value_fields(): array
{
    return array_values(array_filter(membership_data_fields(), fn($f) => !in_array($f['type'], ['photo', 'file', 'agree'], true)));
}

/** حقول المستمسكات المرفوعة */
function membership_file_fields(): array
{
    return array_values(array_filter(membership_data_fields(), fn($f) => $f['type'] === 'file'));
}

/** هل الحقل ظاهر حسب شرطه (show_if) */
function field_visible(array $f, array $data): bool
{
    if (empty($f['show_if'])) {
        return true;
    }
    [$other, $value] = $f['show_if'];
    return ($data[$other] ?? '') === $value;
}

/** يتحقق من بيانات الاستمارة ويعيد [البيانات النظيفة, الأخطاء] — الصورة والملفات تُعالج بشكل منفصل */
function validate_membership(array $input): array
{
    $data = [];
    $errors = [];
    $fields = membership_data_fields();
    // نقرأ الحقول التي تتحكم بظهور غيرها أولاً
    foreach ($fields as $f) {
        if (in_array($f['type'], ['select', 'radio'], true)) {
            $v = is_string($input[$f['name']] ?? null) ? trim($input[$f['name']]) : '';
            $data[$f['name']] = in_array($v, $f['options'], true) ? $v : '';
        }
    }
    foreach ($fields as $f) {
        $name = $f['name'];
        $label = $f['label'];
        $raw = $input[$name] ?? null;

        if (in_array($f['type'], ['photo', 'file'], true)) {
            continue;
        }
        if (!field_visible($f, $data)) {
            $data[$name] = '';
            continue;
        }
        if ($f['type'] === 'agree') {
            if (!empty($f['required']) && empty($raw)) {
                $errors[$name] = 'يجب الموافقة على التعهد لإرسال الطلب.';
            }
            $data[$name] = empty($raw) ? 'لا' : 'نعم';
            continue;
        }

        $val = is_string($raw) ? trim(preg_replace('/\s+/u', ' ', $raw)) : '';
        if ($f['type'] === 'textarea' && is_string($raw)) {
            $val = trim($raw);
        }
        if (in_array($f['type'], ['tel', 'number', 'date'], true) || !empty($f['ltr'])) {
            $val = latin_digits($val);
        }
        if ($val === '') {
            if (!empty($f['required'])) {
                $errors[$name] = in_array($f['type'], ['select', 'radio'], true) ? "يرجى اختيار {$label}." : "حقل «{$label}» مطلوب.";
            }
            $data[$name] = '';
            continue;
        }
        if (isset($f['max']) && in_array($f['type'], ['text', 'textarea'], true) && mb_strlen($val) > $f['max']) {
            $errors[$name] = "«{$label}» أطول من المسموح.";
        }
        switch ($f['type']) {
            case 'email':
                if (!filter_var($val, FILTER_VALIDATE_EMAIL)) {
                    $errors[$name] = 'البريد الإلكتروني غير صحيح.';
                }
                break;
            case 'tel':
                $val = preg_replace('/[\s\-()]/', '', $val);
                if (!preg_match('/^\+?\d{7,15}$/', $val)) {
                    $errors[$name] = 'رقم الهاتف غير صحيح.';
                }
                break;
            case 'date':
                $d = DateTime::createFromFormat('!Y-m-d', $val);
                if (!$d || $d->format('Y-m-d') !== $val || $d > new DateTime() || (int) $d->format('Y') < 1900) {
                    $errors[$name] = "«{$label}» غير صحيح.";
                } elseif (!empty($f['min_age']) && $d > new DateTime('-' . (int) $f['min_age'] . ' years')) {
                    $errors[$name] = 'يشترط أن يكون عمر المتقدم ' . (int) $f['min_age'] . ' سنة فأكثر (شروط الانتماء).';
                }
                break;
            case 'number':
                if (!is_numeric($val) || (isset($f['min']) && $val < $f['min']) || (isset($f['max']) && $val > $f['max'])) {
                    $errors[$name] = "«{$label}» غير صحيح.";
                }
                break;
            case 'select':
            case 'radio':
                if (!in_array($val, $f['options'], true)) {
                    $errors[$name] = "يرجى اختيار {$label}.";
                }
                break;
        }
        $data[$name] = $val;
    }
    return [$data, $errors];
}

/** تحويل قيمة الحقل لنص قابل للعرض */
function field_display($value): string
{
    if (is_array($value)) {
        return implode('، ', $value);
    }
    return (string) ($value ?? '');
}

/**
 * يحفظ مستمسكاً مرفوعاً (صورة أو PDF) في مجلد خاص غير متاح للعموم.
 * الصور يُعاد ترميزها (تُزال أي شيفرة مخفية)، وملفات PDF يُتحقق من توقيعها.
 */
function save_member_document(array $file): string
{
    $err = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($err !== UPLOAD_ERR_OK) {
        throw new RuntimeException(in_array($err, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) ? 'حجم الملف أكبر من المسموح على الخادم.' : 'تعذّر رفع الملف، أعد اختياره.');
    }
    if ($file['size'] > MEMBER_DOC_MAX) {
        throw new RuntimeException('حجم الملف كبير جداً (الحد الأقصى ' . (MEMBER_DOC_MAX / 1_000_000) . ' ميغابايت).');
    }
    $head = (string) file_get_contents($file['tmp_name'], false, null, 0, 5);
    if ($head === '%PDF-') {
        $dir = STORAGE . '/docs';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('تعذّر إنشاء مجلد المستمسكات، تحقق من صلاحيات المجلدات.');
        }
        $name = random_token(12) . '.pdf';
        $ok = is_uploaded_file($file['tmp_name']) ? move_uploaded_file($file['tmp_name'], "$dir/$name") : copy($file['tmp_name'], "$dir/$name");
        if (!$ok) {
            throw new RuntimeException('تعذّر حفظ الملف على الخادم.');
        }
        return $name;
    }
    if (!@getimagesize($file['tmp_name'])) {
        throw new RuntimeException('صيغة الملف غير مدعومة. المسموح: صورة (JPG أو PNG) أو ملف PDF.');
    }
    return save_uploaded_image($file, STORAGE . '/docs', 2200, MEMBER_DOC_MAX);
}

/** نص قصير يصف المستمسكات المطلوبة (لصفحة الشروط) */
function required_documents(): array
{
    return array_map(fn($f) => $f['label'], array_values(array_filter(membership_data_fields(), fn($f) => in_array($f['type'], ['photo', 'file'], true) && empty($f['show_if']))));
}

/** رسم حقل واحد في الاستمارة */
function render_field(array $f, array $old = [], array $errors = [], array $stash = []): string
{
    $name = $f['name'];
    $id = 'f_' . $name;
    $visible = field_visible($f, $old);
    $req = !empty($f['required']);
    $val = $old[$name] ?? '';
    $err = $errors[$name] ?? null;
    $star = $req ? ' <span class="req">*</span>' : '';
    // الحقل المشروط لا يكون مطلوباً في المتصفح إلا عند ظهوره (يتولاها site.js)
    $reqAttr = $req && $visible ? ' required' : '';
    $cls = 'field field-' . ($f['col'] ?? 'full') . ($err ? ' has-error' : '');
    $ph = isset($f['placeholder']) ? ' placeholder="' . e($f['placeholder']) . '"' : '';
    $cond = '';
    if (!empty($f['show_if'])) {
        $cond = ' data-show-if="' . e($f['show_if'][0]) . '" data-show-value="' . e($f['show_if'][1]) . '"' . ($req ? ' data-required' : '') . ($visible ? '' : ' hidden');
    }
    $hint = !empty($f['hint']) ? '<small class="field-hint">' . e($f['hint']) . '</small>' : '';

    $html = '<div class="' . $cls . '"' . $cond . '>';
    switch ($f['type']) {
        case 'select':
            $html .= '<label for="' . $id . '">' . e($f['label']) . $star . '</label><select id="' . $id . '" name="' . e($name) . '"' . $reqAttr . '><option value="">' . e($f['placeholder'] ?? '— اختر —') . '</option>';
            foreach ($f['options'] as $opt) {
                $html .= '<option' . ($val === $opt ? ' selected' : '') . '>' . e($opt) . '</option>';
            }
            $html .= '</select>';
            break;
        case 'radio':
            $html .= '<span class="label">' . e($f['label']) . $star . '</span><div class="choices choices-cards">';
            foreach ($f['options'] as $opt) {
                $html .= '<label class="choice"><input type="radio" name="' . e($name) . '" value="' . e($opt) . '"' . ($val === $opt ? ' checked' : '') . $reqAttr . '><span>' . e($opt) . '</span></label>';
            }
            $html .= '</div>';
            break;
        case 'textarea':
            $html .= '<label for="' . $id . '">' . e($f['label']) . $star . '</label><textarea id="' . $id . '" name="' . e($name) . '" rows="4"' . $reqAttr . $ph . '>' . e($val) . '</textarea>';
            break;
        case 'photo':
            $kept = $stash[$name] ?? null;
            $html .= '<span class="label">' . e($f['label']) . $star . '</span>'
                . '<label class="photo-drop' . ($kept ? ' is-kept' : '') . '" for="' . $id . '"><img class="photo-preview" alt="" hidden><span class="photo-hint"><b>' . ($kept ? 'تم رفع الصورة ✓ — اضغط لتغييرها' : 'اضغط لاختيار صورة') . '</b><small>صورة حديثة وواضحة للوجه بخلفية فاتحة — JPG أو PNG</small></span></label>'
                . '<input type="file" id="' . $id . '" name="' . e($name) . '" accept="image/jpeg,image/png,image/webp" data-photo-input' . ($req && !$kept ? ' required' : '') . ' class="visually-hidden">';
            break;
        case 'file':
            $kept = $stash[$name] ?? null;
            $html .= '<span class="label" id="' . $id . '_l">' . e($f['label']) . $star . '</span>'
                . '<label class="doc-pick' . ($kept ? ' is-kept' : '') . '" for="' . $id . '">'
                . '<span class="doc-icon" aria-hidden="true">' . icon('upload') . '</span>'
                . '<span class="doc-text"><b data-doc-name>' . ($kept ? 'تم الرفع ✓ ' . e($kept['orig']) : 'اختر صورة أو ملف PDF') . '</b><small>' . ($kept ? 'اضغط لاستبدال الملف' : 'JPG أو PNG أو PDF حتى ' . (MEMBER_DOC_MAX / 1_000_000) . ' ميغابايت') . '</small></span></label>'
                . '<input type="file" id="' . $id . '" name="' . e($name) . '" accept="image/jpeg,image/png,image/webp,application/pdf" data-doc-input aria-labelledby="' . $id . '_l"'
                . ($req && $visible && !$kept ? ' required' : '') . ($kept ? ' data-kept' : '') . ' class="visually-hidden">';
            break;
        case 'agree':
            $html .= '<label class="choice agree"><input type="checkbox" name="' . e($name) . '" value="1"' . (!empty($val) && $val !== 'لا' ? ' checked' : '') . $reqAttr . '><span>' . e($f['label']) . $star . '</span></label>';
            break;
        default:
            $type = $f['type'];
            $extra = '';
            if ($type === 'number') {
                $extra .= isset($f['min']) ? ' min="' . (int) $f['min'] . '"' : '';
                $extra .= isset($f['max']) ? ' max="' . (int) $f['max'] . '"' : '';
            } elseif (isset($f['max'])) {
                $extra .= ' maxlength="' . (int) $f['max'] . '"';
            }
            if ($type === 'date') {
                $extra .= ' max="' . date('Y-m-d', strtotime('-' . (int) ($f['min_age'] ?? 0) . ' years')) . '"';
            }
            if (!empty($f['datalist'])) {
                $extra .= ' list="' . $id . '_list" autocomplete="off"';
            }
            if ($type === 'tel') {
                $extra .= ' inputmode="tel" autocomplete="tel"';
            }
            $dir = in_array($type, ['email', 'tel'], true) || !empty($f['ltr']) ? ' dir="ltr"' : '';
            $html .= '<label for="' . $id . '">' . e($f['label']) . $star . '</label><input type="' . e($type) . '" id="' . $id . '" name="' . e($name) . '" value="' . e($val) . '"' . $reqAttr . $ph . $extra . $dir . '>';
            if (!empty($f['datalist'])) {
                $html .= '<datalist id="' . $id . '_list">' . implode('', array_map(fn($o) => '<option value="' . e($o) . '">', $f['datalist'])) . '</datalist>';
            }
    }
    $html .= $hint;
    if ($err) {
        $html .= '<p class="field-error">' . e($err) . '</p>';
    }
    return $html . '</div>';
}
