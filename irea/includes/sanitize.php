<?php
/**
 * تنظيف HTML المقالات: يسمح فقط بوسوم وخصائص آمنة (يمنع السكربتات و XSS).
 */
function sanitize_html(string $html): string
{
    $allowed = [
        'p' => [], 'br' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [],
        'h2' => [], 'h3' => [], 'h4' => [], 'ul' => [], 'ol' => [], 'li' => [], 'blockquote' => [],
        'a' => ['href', 'title'], 'img' => ['src', 'alt'], 'figure' => [], 'figcaption' => [],
        'hr' => [], 'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [], 'th' => [], 'td' => [],
    ];
    $html = trim($html);
    if ($html === '') {
        return '';
    }
    $doc = new DOMDocument('1.0', 'UTF-8');
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="UTF-8"><div id="__root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
    libxml_clear_errors();
    $root = $doc->getElementById('__root') ?? $doc->documentElement;

    $walk = function (DOMNode $node) use (&$walk, $allowed, $doc) {
        for ($i = $node->childNodes->length - 1; $i >= 0; $i--) {
            $child = $node->childNodes->item($i);
            if ($child instanceof DOMComment || $child instanceof DOMProcessingInstruction) {
                $node->removeChild($child);
                continue;
            }
            if (!$child instanceof DOMElement) {
                continue;
            }
            $tag = strtolower($child->tagName);
            if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select', 'svg', 'math'], true)) {
                $node->removeChild($child);
                continue;
            }
            $walk($child);
            if ($tag === 'div' || $tag === 'span' || $tag === 'font' || !isset($allowed[$tag])) {
                // نستبدل الوسم غير المسموح بمحتواه (div يصبح فقرة)
                if ($tag === 'div') {
                    $p = $doc->createElement('p');
                    while ($child->firstChild) {
                        $p->appendChild($child->firstChild);
                    }
                    $node->replaceChild($p, $child);
                } else {
                    while ($child->firstChild) {
                        $node->insertBefore($child->firstChild, $child);
                    }
                    $node->removeChild($child);
                }
                continue;
            }
            foreach (iterator_to_array($child->attributes) as $attr) {
                $name = strtolower($attr->name);
                if (!in_array($name, $allowed[$tag], true)) {
                    $child->removeAttribute($attr->name);
                    continue;
                }
                if (in_array($name, ['href', 'src'], true)) {
                    $val = trim($attr->value);
                    $ok = preg_match('#^(https?://|/|\.\./|uploads/|mailto:)#i', $val) && !preg_match('#^\s*(javascript|data|vbscript):#i', $val);
                    if (!$ok) {
                        $child->removeAttribute($attr->name);
                    }
                }
            }
            if ($tag === 'a') {
                $child->setAttribute('rel', 'noopener nofollow');
                if (preg_match('#^https?://#i', $child->getAttribute('href'))) {
                    $child->setAttribute('target', '_blank');
                }
            }
            if ($tag === 'img') {
                if (!$child->hasAttribute('src')) {
                    $node->removeChild($child);
                } else {
                    $child->setAttribute('loading', 'lazy');
                }
            }
        }
    };
    $walk($root);

    $out = '';
    foreach ($root->childNodes as $n) {
        $out .= $doc->saveHTML($n);
    }
    // إزالة الفقرات الفارغة
    $out = preg_replace('#<p>(\s|&nbsp;|<br>)*</p>#u', '', $out);
    return trim($out);
}
