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
        $text = $page->frame === 'bare' ? Page::outline((string) $content) : Page::frame($page, $content);
        $type = 'text/html; charset=utf-8';
    } elseif (is_string($content)) { $text = $content; $type = $page->type ?: ($page->word->type ?? 'text/plain; charset=utf-8'); }
    else { $text = json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE); $type = $page->type ?: ($page->word->type ?? 'application/json; charset=utf-8'); }
    if (headers_sent()) { echo $text; return $page->status; }
    header('X-Version: ' . Look::version()); // a page that is still open notices that there is a new one, see Scripts/renew.js
    header("Content-Type: $type");
    // Only our own scripts may run, whatever a text contains. Frames, pictures and sounds may come from elsewhere
    header('Content-Security-Policy: ' . ($page->word->policy ?? "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src * data: blob:; media-src * data: blob:; font-src * data:; connect-src 'self'; frame-src * blob:; object-src 'none'; base-uri 'self'; frame-ancestors 'self'"));
    if (! $page->isIndexed) { header('X-Robots-Tag: noindex'); }
    if ($page->word->isFramed) { header_remove('X-Frame-Options'); } // other websites may show it
    foreach ($page->headers as $name => $value) { header("$name: $value"); }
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
