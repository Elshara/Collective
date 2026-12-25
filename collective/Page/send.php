<?php
namespace Collective;

/**
 * Sends a page: Html in its frame, an array as JSON, a text as it is. Returns the status.
 */
return function (Page $page, mixed $content): int {
    http_response_code($page->status);
    if ($page->goes !== '') { if (! headers_sent()) { header("Location: $page->goes", true, $page->status); header('Cache-Control: private, no-store'); } return $page->status; }
    if ($content === null) { return $page->status; } // the page has sent everything itself
    if ($content instanceof Html) {
        $text = $page->frame === 'bare' ? (string) $content : Page::frame($page, $content);
        $type = 'text/html; charset=utf-8';
    } elseif (is_string($content)) { $text = $content; $type = $page->word->type ?? 'text/plain; charset=utf-8'; }
    else { $text = json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE); $type = $page->word->type ?? 'application/json; charset=utf-8'; }
    if (headers_sent()) { echo $text; return $page->status; }
    header("Content-Type: $type");
    if (! $page->isIndexed) { header('X-Robots-Tag: noindex'); }
    $keep = (int) $page->word->keep;
    if ($page->status === 200 && $_SERVER['REQUEST_METHOD'] !== 'POST') {
        // Whoever has the page already does not get it again
        $tag = '"' . substr(md5($text), 0, 20) . '"';
        header($keep && ! Person::current()->id ? "Cache-Control: public, max-age=$keep" : 'Cache-Control: private, no-cache');
        header('Vary: Cookie, Accept');
        header("ETag: $tag");
        if (str_contains($_SERVER['HTTP_IF_NONE_MATCH'] ?? '', trim($tag, '"'))) { http_response_code(304); return 304; }
    } else { header('Cache-Control: private, no-store'); }
    echo $text;
    return $page->status;
};
