<?php
declare(strict_types=1);
namespace App\Core;

/**
 * Rich-text sanitizer (allow-list). Everything not listed is removed:
 * scripts, styles, event handlers, javascript: links, iframes, forms …
 */
final class Html
{
    private const TAGS = ['p', 'br', 'h2', 'h3', 'h4', 'strong', 'b', 'em', 'i', 'u', 's', 'ul', 'ol', 'li', 'a', 'blockquote', 'code', 'pre', 'hr', 'img', 'figure', 'figcaption', 'table', 'thead', 'tbody', 'tr', 'th', 'td', 'span'];
    private const ATTR = ['a' => ['href', 'title', 'target', 'rel'], 'img' => ['src', 'alt', 'width', 'height', 'loading'], 'th' => ['colspan', 'rowspan'], 'td' => ['colspan', 'rowspan'], 'h2' => ['id'], 'h3' => ['id'], 'h4' => ['id']];

    public static function clean(string $html): string
    {
        $html = trim($html);
        if ($html === '') return '';
        $doc = new \DOMDocument();
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?><div id="__root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        $root = $doc->getElementById('__root');
        if (!$root) return '';
        self::walk($root);
        $out = '';
        foreach ($root->childNodes as $n) $out .= $doc->saveHTML($n);
        return trim($out);
    }

    private static function walk(\DOMNode $node): void
    {
        for ($i = $node->childNodes->length - 1; $i >= 0; $i--) {
            $c = $node->childNodes->item($i);
            if ($c instanceof \DOMComment) { $node->removeChild($c); continue; }
            if (!$c instanceof \DOMElement) continue;
            $tag = strtolower($c->tagName);
            if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select', 'svg', 'math', 'link', 'meta', 'base'], true)) { $node->removeChild($c); continue; }
            self::walk($c);
            if (!in_array($tag, self::TAGS, true)) {                     // unwrap unknown tags, keep their text
                while ($c->firstChild) $node->insertBefore($c->firstChild, $c);
                $node->removeChild($c); continue;
            }
            $allowed = self::ATTR[$tag] ?? [];
            foreach (iterator_to_array($c->attributes) as $a) {
                $name = strtolower($a->name);
                if (!in_array($name, $allowed, true)) { $c->removeAttribute($a->name); continue; }
                if (in_array($name, ['href', 'src'], true) && !self::safeUrl($a->value, $name === 'src')) $c->removeAttribute($a->name);
            }
            if ($tag === 'a' && $c->getAttribute('target') === '_blank') $c->setAttribute('rel', 'noopener noreferrer');
            if ($tag === 'a' && $c->hasAttribute('target') && $c->getAttribute('target') !== '_blank') $c->removeAttribute('target');
        }
    }

    private static function safeUrl(string $u, bool $img): bool
    {
        $u = trim(html_entity_decode($u, ENT_QUOTES, 'UTF-8'));
        $u = preg_replace('/[\x00-\x20]+/', '', $u) ?? '';
        if ($img) return (bool)preg_match('~^(https?://|/|uploads/|assets/)~i', $u);
        return (bool)preg_match('~^(https?://|/|#|mailto:|tel:|[a-z0-9_-]+(\.html|\.php)?([?#]|$))~i', $u);
    }

    /** headings → [{id, text, level}] and adds matching id="" to the HTML */
    public static function toc(string &$html): array
    {
        $toc = []; $used = [];
        $html = preg_replace_callback('~<h([23])(?:\s[^>]*)?>(.*?)</h\1>~is', function ($m) use (&$toc, &$used) {
            $text = trim(html_entity_decode(strip_tags($m[2]), ENT_QUOTES, 'UTF-8'));
            if ($text === '') return $m[0];
            $id = $base = slugify($text, 60); $n = 2;
            while (isset($used[$id])) $id = $base . '-' . $n++;
            $used[$id] = true;
            $toc[] = ['id' => $id, 'text' => $text, 'level' => (int)$m[1]];
            return '<h' . $m[1] . ' id="' . $id . '">' . $m[2] . '</h' . $m[1] . '>';
        }, $html) ?? $html;
        return $toc;
    }

    public static function readingMinutes(string $html): int
    {
        $words = str_word_count(strip_tags($html));
        return max(1, (int)ceil($words / 200));
    }
}
