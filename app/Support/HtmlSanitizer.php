<?php

namespace App\Support;

/**
 * Small allow-list HTML sanitizer for blog editor content
 * (13 Dec 2026). No external package: DOMDocument walk keeping
 * only safe tags; links keep only http/https/mailto/relative
 * hrefs. Script-like elements are dropped with their contents;
 * other disallowed tags are unwrapped (text kept).
 */
class HtmlSanitizer
{
    private const ALLOWED = [
        'p', 'h2', 'h3', 'strong', 'b', 'em', 'i', 'u',
        'ul', 'ol', 'li', 'blockquote', 'a', 'br',
    ];

    /** Dropped together with everything inside them. */
    private const DROP_WITH_CONTENTS = [
        'script', 'style', 'iframe', 'object', 'embed', 'form',
        'input', 'button', 'textarea', 'select', 'link', 'meta',
        'title', 'head', 'svg', 'math', 'video', 'audio', 'source',
        'img', 'table', 'thead', 'tbody', 'tr', 'td', 'th',
    ];

    public static function looksLikeHtml(string $text): bool
    {
        return (bool) preg_match(
            '/<\s*(?:p|h2|h3|strong|b|em|i|u|ul|ol|li|blockquote|a|br|div|span|script|style)\b/i',
            $text
        );
    }

    public static function clean(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }

        $previous = libxml_use_internal_errors(true);
        $doc = new \DOMDocument('1.0', 'UTF-8');
        $doc->loadHTML(
            '<?xml encoding="UTF-8"><div id="__sanitize_root">'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $doc->getElementById('__sanitize_root');
        if (! $root) {
            return '';
        }

        self::walk($root);

        $out = '';
        foreach (iterator_to_array($root->childNodes) as $child) {
            $out .= $doc->saveHTML($child);
        }

        // Drop empty paragraphs the editor leaves behind.
        $out = preg_replace('#<p>(?:\s|&nbsp;|<br\s*/?>)*</p>#i', '', $out) ?? $out;

        return trim($out);
    }

    private static function walk(\DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof \DOMComment) {
                $node->removeChild($child);
                continue;
            }
            if (! $child instanceof \DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::DROP_WITH_CONTENTS, true)) {
                $node->removeChild($child);
                continue;
            }

            if (! in_array($tag, self::ALLOWED, true)) {
                // Unwrap: keep children, drop the tag itself.
                self::walk($child);
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }

            // Strip every attribute except a safe href on links.
            $href = $tag === 'a' ? self::safeHref($child->getAttribute('href')) : null;
            while ($child->attributes->length > 0) {
                $child->removeAttributeNode($child->attributes->item(0));
            }
            if ($tag === 'a') {
                if ($href === null) {
                    // Unsafe/missing href: unwrap the link, keep text.
                    self::walk($child);
                    while ($child->firstChild) {
                        $node->insertBefore($child->firstChild, $child);
                    }
                    $node->removeChild($child);
                    continue;
                }
                $child->setAttribute('href', $href);
                if (preg_match('#^https?://#i', $href)) {
                    $child->setAttribute('rel', 'noopener noreferrer');
                }
            }

            self::walk($child);
        }
    }

    private static function safeHref(string $href): ?string
    {
        $href = trim(html_entity_decode($href, ENT_QUOTES, 'UTF-8'));
        // Strip control characters / whitespace tricks (java\tscript:).
        $probe = preg_replace('/[\x00-\x20\x7f]/', '', $href) ?? '';

        if ($probe === '') {
            return null;
        }
        if (preg_match('#^(?:https?://|mailto:)#i', $probe)) {
            return $href;
        }
        // Relative URLs and in-page anchors are fine; protocol-relative
        // (//evil.example) and any other scheme are not.
        if (str_starts_with($probe, '//')) {
            return null;
        }
        if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $probe)) {
            return null;
        }

        return $href;
    }
}
