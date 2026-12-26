<?php
/**
 * حقول استمارة العضوية — مقسّمة إلى خطوات.
 * الاستمارة والتحقق وصفحة العضو وملف Excel والبطاقة كلها تُبنى من هذه القائمة،
 * فلإضافة حقل أو حذفه أو تعديله يكفي تعديله هنا.
 *
 * type: text | email | tel | date | number | select | radio | checkboxes | textarea | photo | agree
 * col:  full | half
 * card: اسم مختصر يظهر في معاينة البطاقة الحيّة أثناء التعبئة (اختياري)
 */

const IRAQ_GOVERNORATES = [
    'بغداد', 'البصرة', 'نينوى', 'أربيل', 'النجف', 'كربلاء', 'بابل', 'الأنبار', 'ديالى', 'ذي قار',
    'كركوك', 'صلاح الدين', 'واسط', 'ميسان', 'المثنى', 'القادسية', 'دهوك', 'السليمانية', 'حلبجة',
];

function membership_steps(): array
{
    return [
        [
            'title' => 'البيانات الشخصية',
            'hint'  => 'اكتب اسمك كما تريده أن يظهر على البطاقة.',
            'fields' => [
                ['name' => 'full_name', 'label' => 'الاسم الرباعي واللقب', 'type' => 'text', 'required' => true, 'col' => 'full', 'max' => 150],
                ['name' => 'gender', 'label' => 'الجنس', 'type' => 'radio', 'required' => true, 'col' => 'half', 'options' => ['ذكر', 'أنثى']],
                ['name' => 'birth_date', 'label' => 'تاريخ الميلاد', 'type' => 'date', 'required' => true, 'col' => 'half'],
                ['name' => 'governorate', 'label' => 'المحافظة', 'type' => 'select', 'required' => true, 'col' => 'half', 'options' => IRAQ_GOVERNORATES],
                ['name' => 'address', 'label' => 'عنوان السكن', 'type' => 'text', 'required' => false, 'col' => 'half', 'max' => 200],
                ['name' => 'phone', 'label' => 'رقم الهاتف', 'type' => 'tel', 'required' => true, 'col' => 'half', 'placeholder' => '07XXXXXXXXX'],
                ['name' => 'email', 'label' => 'البريد الإلكتروني', 'type' => 'email', 'required' => true, 'col' => 'half', 'placeholder' => 'name@example.com'],
            ],
        ],
        [
            'title' => 'المؤهلات والعمل',
            'hint'  => 'تساعدنا هذه المعلومات على التعرّف على اهتماماتك.',
            'fields' => [
                ['name' => 'education', 'label' => 'التحصيل الدراسي', 'type' => 'select', 'required' => true, 'col' => 'half',
                    'options' => ['طالب', 'إعدادية', 'دبلوم', 'بكالوريوس', 'دبلوم عالي', 'ماجستير', 'دكتوراه']],
                ['name' => 'specialization', 'label' => 'الاختصاص', 'type' => 'text', 'required' => true, 'col' => 'half', 'max' => 150],
                ['name' => 'workplace', 'label' => 'جهة العمل', 'type' => 'text', 'required' => false, 'col' => 'half', 'max' => 150],
                ['name' => 'job_title', 'label' => 'العنوان الوظيفي', 'type' => 'text', 'required' => false, 'col' => 'half', 'max' => 150],
                ['name' => 'experience_years', 'label' => 'سنوات الخبرة', 'type' => 'number', 'required' => false, 'col' => 'half', 'min' => 0, 'max' => 70],
                ['name' => 'membership_type', 'label' => 'نوع العضوية', 'type' => 'select', 'required' => true, 'col' => 'half',
                    'options' => ['عضو عامل', 'عضو مشارك', 'عضو طالب']],
                ['name' => 'interests', 'label' => 'مجالات الاهتمام', 'type' => 'checkboxes', 'required' => false, 'col' => 'full',
                    'options' => ['الرأي والتحليل', 'الثقافة والفكر', 'الأدب', 'العلوم والتقنية', 'الاقتصاد', 'المجتمع', 'التاريخ']],
            ],
        ],
        [
            'title' => 'الصورة والتأكيد',
            'hint'  => 'الصورة تُطبع على بطاقة العضوية.',
            'fields' => [
                ['name' => 'photo', 'label' => 'صورة شخصية حديثة', 'type' => 'photo', 'required' => true, 'col' => 'full'],
                ['name' => 'notes', 'label' => 'نبذة مختصرة أو ملاحظات', 'type' => 'textarea', 'required' => false, 'col' => 'full', 'max' => 1000],
                ['name' => 'agree', 'label' => 'أتعهد بصحة المعلومات أعلاه وألتزم بسياسة المنصة', 'type' => 'agree', 'required' => true, 'col' => 'full'],
            ],
        ],
    ];
}

/** كل الحقول في قائمة واحدة */
function membership_data_fields(): array
{
    return array_merge(...array_column(membership_steps(), 'fields'));
}

/** يتحقق من بيانات الاستمارة ويعيد [البيانات النظيفة, الأخطاء] — الصورة تُعالج بشكل منفصل */
function validate_membership(array $input): array
{
    $data = [];
    $errors = [];
    foreach (membership_data_fields() as $f) {
        $name = $f['name'];
        $label = $f['label'];
        $raw = $input[$name] ?? null;

        if ($f['type'] === 'photo') {
            continue;
        }
        if ($f['type'] === 'checkboxes') {
            $vals = array_values(array_intersect((array) $raw, $f['options']));
            if ($f['required'] && !$vals) {
                $errors[$name] = "يرجى اختيار {$label}.";
            }
            $data[$name] = $vals;
            continue;
        }
        if ($f['type'] === 'agree') {
            if ($f['required'] && empty($raw)) {
                $errors[$name] = 'يجب الموافقة على التعهد للمتابعة.';
            }
            $data[$name] = empty($raw) ? 'لا' : 'نعم';
            continue;
        }

        $val = is_string($raw) ? trim(preg_replace('/\s+/u', ' ', $raw)) : '';
        if ($f['type'] === 'textarea' && is_string($raw)) {
            $val = trim($raw);
        }
        // تحويل الأرقام العربية/الفارسية إلى لاتينية
        if (in_array($f['type'], ['tel', 'number', 'date'], true)) {
            $val = strtr($val, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
                '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9']);
        }
        if ($val === '') {
            if (!empty($f['required'])) {
                $errors[$name] = "حقل «{$label}» مطلوب.";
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
                $d = DateTime::createFromFormat('Y-m-d', $val);
                if (!$d || $d->format('Y-m-d') !== $val || $d > new DateTime() || (int) $d->format('Y') < 1900) {
                    $errors[$name] = "«{$label}» غير صحيح.";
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

/** رسم حقل واحد في الاستمارة */
function render_field(array $f, array $old = [], array $errors = []): string
{
    $name = $f['name'];
    $id = 'f_' . $name;
    $req = !empty($f['required']);
    $val = $old[$name] ?? '';
    $err = $errors[$name] ?? null;
    $star = $req ? ' <span class="req">*</span>' : '';
    $reqAttr = $req ? ' required' : '';
    $cls = 'field field-' . ($f['col'] ?? 'full') . ($err ? ' has-error' : '');
    $ph = isset($f['placeholder']) ? ' placeholder="' . e($f['placeholder']) . '"' : '';

    $html = '<div class="' . $cls . '">';
    switch ($f['type']) {
        case 'select':
            $html .= '<label for="' . $id . '">' . e($f['label']) . $star . '</label><select id="' . $id . '" name="' . e($name) . '"' . $reqAttr . '><option value="">— اختر —</option>';
            foreach ($f['options'] as $opt) {
                $html .= '<option' . ($val === $opt ? ' selected' : '') . '>' . e($opt) . '</option>';
            }
            $html .= '</select>';
            break;
        case 'radio':
            $html .= '<span class="label">' . e($f['label']) . $star . '</span><div class="choices">';
            foreach ($f['options'] as $opt) {
                $html .= '<label class="choice"><input type="radio" name="' . e($name) . '" value="' . e($opt) . '"' . ($val === $opt ? ' checked' : '') . $reqAttr . '><span>' . e($opt) . '</span></label>';
            }
            $html .= '</div>';
            break;
        case 'checkboxes':
            $vals = (array) $val;
            $html .= '<span class="label">' . e($f['label']) . $star . '</span><div class="choices">';
            foreach ($f['options'] as $opt) {
                $html .= '<label class="choice"><input type="checkbox" name="' . e($name) . '[]" value="' . e($opt) . '"' . (in_array($opt, $vals, true) ? ' checked' : '') . '><span>' . e($opt) . '</span></label>';
            }
            $html .= '</div>';
            break;
        case 'textarea':
            $html .= '<label for="' . $id . '">' . e($f['label']) . $star . '</label><textarea id="' . $id . '" name="' . e($name) . '" rows="4"' . $reqAttr . $ph . '>' . e($val) . '</textarea>';
            break;
        case 'photo':
            $html .= '<span class="label">' . e($f['label']) . $star . '</span>'
                . '<label class="photo-drop" for="' . $id . '"><img class="photo-preview" alt="" hidden><span class="photo-hint"><b>اضغط لاختيار صورة</b><small>صورة واضحة للوجه بخلفية فاتحة — JPG أو PNG حتى 6 ميغابايت</small></span></label>'
                . '<input type="file" id="' . $id . '" name="' . e($name) . '" accept="image/jpeg,image/png,image/webp"' . $reqAttr . ' class="visually-hidden">';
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
                $extra .= ' max="' . date('Y-m-d') . '"';
            }
            $dir = in_array($type, ['email', 'tel'], true) ? ' dir="ltr"' : '';
            $html .= '<label for="' . $id . '">' . e($f['label']) . $star . '</label><input type="' . e($type) . '" id="' . $id . '" name="' . e($name) . '" value="' . e($val) . '"' . $reqAttr . $ph . $extra . $dir . '>';
    }
    if ($err) {
        $html .= '<p class="field-error">' . e($err) . '</p>';
    }
    return $html . '</div>';
}
