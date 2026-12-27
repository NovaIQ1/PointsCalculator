<?php
/**
 * مقالات تجريبية اختيارية تُضاف أثناء التثبيت لمعاينة شكل الموقع.
 */

function sample_cover(string $file, string $c1, string $c2, int $seed): string
{
    $w = 1600;
    $h = 900;
    $im = imagecreatetruecolor($w, $h);
    [$r1, $g1, $b1] = sscanf($c1, '#%02x%02x%02x');
    [$r2, $g2, $b2] = sscanf($c2, '#%02x%02x%02x');
    for ($y = 0; $y < $h; $y++) {
        $t = $y / $h;
        imageline($im, 0, $y, $w, $y, imagecolorallocate($im, (int) ($r1 + ($r2 - $r1) * $t), (int) ($g1 + ($g2 - $g1) * $t), (int) ($b1 + ($b2 - $b1) * $t)));
    }
    mt_srand($seed);
    for ($i = 0; $i < 7; $i++) {
        $col = imagecolorallocatealpha($im, 255, 255, 255, mt_rand(96, 118));
        $d = mt_rand(220, 760);
        imagefilledellipse($im, mt_rand(0, $w), mt_rand(0, $h), $d, $d, $col);
    }
    imagesetthickness($im, 6);
    $line = imagecolorallocatealpha($im, 255, 255, 255, 100);
    for ($i = 0; $i < 5; $i++) {
        imagearc($im, mt_rand(0, $w), mt_rand(0, $h), mt_rand(300, 1200), mt_rand(300, 1200), 0, 360, $line);
    }
    $dir = UPLOADS . '/covers/samples';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    imagejpeg($im, "$dir/$file", 84);
    imagedestroy($im);
    return "covers/samples/$file";
}

function install_sample_posts(int $authorId): void
{
    $cat = fn(string $name) => q_value('SELECT id FROM categories WHERE name = ?', [$name]);
    $writer = q_value('SELECT id FROM users WHERE username = ?', ['demo.writer']);
    if (!$writer) {
        q("INSERT INTO users (name, username, email, bio, password_hash, permissions) VALUES (?, ?, '', ?, ?, 'posts.write')", [
            'عضو تجريبي', 'demo.writer', 'حساب تجريبي لعرض شكل المقالات — احذفه قبل الإطلاق.', password_hash(random_token(12), PASSWORD_DEFAULT),
        ]);
        $writer = (int) db()->lastInsertId();
    }
    $note = '<p><em>(مقال تجريبي لمعاينة شكل الموقع — احذفه أو عدّله من لوحة التحكم قبل الإطلاق.)</em></p>';
    $posts = [
        ['المؤسسة تعقد ورشة تدريبية في أساسيات العمل الصحفي', 'أخبار ونشاطات', 'ورشة تدريبية للأعضاء الجدد تناولت كتابة الخبر والتحقق من المعلومات وأخلاقيات المهنة.', ['#0E3B22', '#2C8F45'], 1, $authorId, 1,
            '<p>نظّمت المؤسسة ورشة تدريبية للأعضاء الجدد تناولت أساسيات كتابة الخبر الصحفي وبناء التقرير الميداني.</p><h2>محاور الورشة</h2><ul><li>بناء الخبر: الهرم المقلوب والأسئلة الخمسة.</li><li>التحقق من المعلومات والصور قبل النشر.</li><li>أخلاقيات المهنة وحقوق الصحفيين وفق القانون.</li></ul><p>وفي ختام الورشة وُزّعت شهادات المشاركة على الحاضرين.</p>'],
        ['حقوق الصحفي في القانون العراقي: ما الذي يجب أن يعرفه كل عضو؟', 'صحافة وإعلام', 'قراءة مبسطة في قانون حقوق الصحفيين رقم 21 لسنة 2011 وأهم المواد التي تحمي الصحفي أثناء عمله.', ['#7A1F1C', '#D86441'], 2, $authorId, 3,
            '<p>يمنح قانون حقوق الصحفيين رقم 21 لسنة 2011 الصحفي حماية واضحة أثناء تأدية عمله، وتجد تفاصيل الامتيازات في صفحة «امتيازات العضوية».</p><h2>حرية الحصول على المعلومة</h2><p>للصحفي حق الحصول على المعلومات والأنباء والبيانات من مصادرها المختلفة.</p><h2>الحماية أثناء العمل</h2><p>يعاقب من يعتدي على صحفي أثناء تأدية مهنته أو بسببها بالعقوبة المقررة لمن يعتدي على موظف أثناء تأدية وظيفته.</p>'],
        ['الثقافة مسؤولية: دور المثقف الشاب في بناء المجتمع', 'مقالات رأي', 'المثقف ليس من يقرأ كثيراً فقط، بل من يحوّل ما يقرأه إلى أثر في محيطه.', ['#1F4D2E', '#A69247'], 0, $writer, 5,
            '<p>كثيراً ما نختصر الثقافة في عدد الكتب التي قرأناها، لكن الثقافة الحقيقية هي ما يبقى فينا ويظهر في سلوكنا وطريقة حوارنا مع الآخرين.</p><h2>من القراءة إلى الفعل</h2><p>المثقف الشاب قادر على نقل المعرفة إلى محيطه: في الجامعة، وفي الحي، وعلى وسائل التواصل.</p><blockquote><p>صحافة حرة وثقافة مسؤولة.</p></blockquote>'],
        ['أمسية ثقافية للأعضاء في المقر العام ببغداد', 'ثقافة', 'أمسية شعرية وثقافية جمعت أعضاء المؤسسة من مختلف المحافظات.', ['#245A36', '#4AB74E'], 0, $authorId, 8,
            '<p>أقامت المؤسسة في مقرها العام ببغداد أمسية ثقافية شارك فيها عدد من الشعراء والكتّاب من أعضاء المؤسسة.</p><p>وتخللت الأمسية قراءات شعرية ونقاش مفتوح حول واقع الثقافة والصحافة في العراق.</p>'],
        ['كيف تكتب مقالاً للنشر في موقع المؤسسة؟', 'صحافة وإعلام', 'خطوات بسيطة لكتابة مقال واضح ومقنع وإرساله للنشر عبر لوحة التحكم.', ['#0E3B22', '#C8322E'], 0, $writer, 12,
            '<p>يحق لأعضاء المؤسسة نشر المقالات والتعبير عن الرأي في الموقع الإلكتروني للمؤسسة.</p><h2>قبل الكتابة</h2><p>حدد فكرة واحدة واضحة تستطيع أن تقولها في جملة.</p><h2>بعد الكتابة</h2><p>أرسل مقالك من لوحة التحكم، وسيظهر في الموقع بعد موافقة إدارة المؤسسة.</p>'],
    ];
    foreach ($posts as $i => [$title, $catName, $excerpt, $colors, $pin, $author, $daysAgo, $body]) {
        $cover = sample_cover('sample-' . ($i + 1) . '.jpg', $colors[0], $colors[1], $i + 7);
        q("INSERT INTO posts (title, slug, excerpt, body, cover, category_id, author_id, status, is_featured, feature_order, views, reading_minutes, published_at)
           VALUES (?, ?, ?, ?, ?, ?, ?, 'published', ?, ?, ?, ?, ?)", [
            $title, unique_slug('posts', $title), $excerpt, $note . $body, $cover, $cat($catName), $author, $pin ? 1 : 0, $pin,
            random_int(40, 900), reading_minutes($body), date('Y-m-d H:i:s', strtotime("-{$daysAgo} days")),
        ]);
    }
}
