<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/** Render a conservative subset of rich text; never copy untrusted HTML attributes. */
final class SafeContent
{
    private const TAGS = ['p','h2','h3','h4','h5','h6','strong','b','em','i','u','s','ul','ol','li','blockquote','pre','code','br','hr','table','thead','tbody','tr','th','td','a','img','figure','figcaption','div','span'];
    private const DROP = ['script','style','iframe','object','embed','svg','math','template','noscript','form','input','button','textarea','select','link','meta','base'];

    public static function html(?string $html): string
    {
        if (!$html) return '';
        $doc = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        try {
            if (!$doc->loadHTML('<!doctype html><html><head><meta charset="UTF-8"></head><body>'.$html.'</body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
                return e($html);
            }
            $body = $doc->getElementsByTagName('body')->item(0);
            return $body ? self::children($body) : '';
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    private static function children(DOMNode $node): string
    {
        $out = '';
        foreach ($node->childNodes as $child) $out .= self::render($child);
        return $out;
    }

    private static function render(DOMNode $node): string
    {
        if ($node->nodeType === XML_TEXT_NODE || $node->nodeType === XML_CDATA_SECTION_NODE) return e($node->nodeValue);
        if (!$node instanceof DOMElement) return '';
        $tag = strtolower($node->tagName);
        if (in_array($tag, self::DROP, true)) return '';
        $content = self::children($node);
        if (!in_array($tag, self::TAGS, true)) return $content;
        $attributes = '';
        if ($tag === 'a' || $tag === 'img') {
            $key = $tag === 'a' ? 'href' : 'src';
            $url = trim($node->getAttribute($key));
            // Do not allow protocol-relative URLs, backslashes, encoded control characters, or script schemes.
            $safe = $url !== '' && !preg_match('/[\x00-\x20\x7f\\\\]/', $url)
                && (preg_match('~^https?://~i', $url) || preg_match('~^/(?!/)~', $url)
                    || ($tag === 'a' && preg_match('~^#[a-zA-Z0-9_-]+$~', $url)));
            if ($safe) $attributes = ' '.$key.'="'.e($url).'"';
            elseif ($tag === 'img') return '';
            if ($tag === 'img') $attributes .= ' alt="'.e($node->getAttribute('alt')).'" loading="lazy"';
            if ($tag === 'a' && $safe) $attributes .= ' rel="noopener noreferrer"';
        }
        if (in_array($tag, ['br','hr','img'], true)) return '<'.$tag.$attributes.'>';
        return '<'.$tag.$attributes.'>'.$content.'</'.$tag.'>';
    }
}
