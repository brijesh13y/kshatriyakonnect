<?php

namespace App\Support;

use DOMComment;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use RuntimeException;

class RichTextSanitizer
{
    private const ALLOWED_TAGS = [
        'a', 'blockquote', 'br', 'code', 'em', 'h2', 'h3', 'h4',
        'i', 'li', 'ol', 'p', 'pre', 'strong', 'u', 'ul',
    ];

    private const DROP_CONTENT_TAGS = [
        'iframe', 'object', 'script', 'style', 'svg', 'template',
    ];

    public function sanitize(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        if (!preg_match('/<\/?[a-z][^>]*>/i', $html)) {
            $html = $this->plainTextToHtml($html);
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $previousErrorMode = libxml_use_internal_errors(true);
        try {
            $loaded = $document->loadHTML(
                '<?xml encoding="UTF-8"><div id="rich-text-root">'.$html.'</div>',
                LIBXML_HTML_NODEFDTD | LIBXML_HTML_NOIMPLIED | LIBXML_NONET,
            );
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrorMode);
        }

        if (!$loaded) {
            throw new RuntimeException('Rich text content could not be parsed.');
        }

        $root = (new DOMXPath($document))->query('//*[@id="rich-text-root"]')?->item(0);
        if (!$root instanceof DOMElement) {
            throw new RuntimeException('Rich text content could not be sanitized.');
        }

        $this->sanitizeChildren($root);

        $sanitized = '';
        foreach (iterator_to_array($root->childNodes) as $child) {
            $sanitized .= $document->saveHTML($child);
        }

        return $sanitized;
    }

    private function plainTextToHtml(string $text): string
    {
        $paragraphs = preg_split('/(?:\r\n|\r|\n){2,}/', trim($text)) ?: [];

        return implode('', array_map(
            static fn (string $paragraph): string => '<p>'.nl2br(
                htmlspecialchars(trim($paragraph), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
                false,
            ).'</p>',
            array_filter($paragraphs, static fn (string $paragraph): bool => trim($paragraph) !== ''),
        ));
    }

    private function sanitizeChildren(DOMNode $parent): void
    {
        foreach (iterator_to_array($parent->childNodes) as $node) {
            $this->sanitizeNode($parent, $node);
        }
    }

    private function sanitizeNode(DOMNode $parent, DOMNode $node): void
    {
        if ($node instanceof DOMComment) {
            $parent->removeChild($node);
            return;
        }

        if (!$node instanceof DOMElement) {
            return;
        }

        $tag = strtolower($node->tagName);
        if (in_array($tag, self::DROP_CONTENT_TAGS, true)) {
            $parent->removeChild($node);
            return;
        }

        $href = $tag === 'a' ? $this->safeHref($node->getAttribute('href')) : null;
        if (!in_array($tag, self::ALLOWED_TAGS, true) || ($tag === 'a' && $href === null)) {
            foreach (iterator_to_array($node->childNodes) as $child) {
                $parent->insertBefore($child, $node);
                $this->sanitizeNode($parent, $child);
            }
            $parent->removeChild($node);
            return;
        }

        while ($node->attributes->length > 0) {
            $node->removeAttributeNode($node->attributes->item(0));
        }

        if ($tag === 'a') {
            $node->setAttribute('href', $href);
        }

        $this->sanitizeChildren($node);
    }

    private function safeHref(string $href): ?string
    {
        $scheme = strtolower((string) parse_url($href, PHP_URL_SCHEME));
        if (in_array($scheme, ['http', 'https'], true) && filter_var($href, FILTER_VALIDATE_URL)) {
            return $href;
        }

        if ($scheme === 'mailto' && filter_var(substr($href, 7), FILTER_VALIDATE_EMAIL)) {
            return $href;
        }

        return null;
    }
}
