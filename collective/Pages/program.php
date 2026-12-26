<?php
namespace Collective;

/**
 * Runs a program that somebody has put into a text: /program/25/1 is the first one in thing 25. The page belongs to nobody:
 * the browser gives it an origin of its own, so that it can see neither cookies nor anything else of the network. While
 * writing, the editor sends the program that is to be tried.
 */
return ['title' => 'Program', 'inner' => true, 'frame' => 'bare', 'type' => 'text/html; charset=utf-8', 'policy' => "sandbox allow-scripts allow-forms allow-pointer-lock allow-downloads; default-src * data: blob: 'unsafe-inline' 'unsafe-eval'; frame-ancestors 'self'", 'show' => static function (Page $page): string {
    $page->isIndexed = false;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (! Person::current()->may('run_programs')) { throw new Problem(t('You are not allowed to do this.'), '', 403); }
        $source = (string) ($_POST['source'] ?? '');
    } else {
        $thing = Thing::get((int) ($page->rest[0] ?? 0));
        if (! $thing || ! Person::current()->sees($thing)) { throw new Problem(t('It does not exist any more.'), '', 404); }
        preg_match_all('/<iframe\b[^>]*\ssrcdoc="([^"]*)"/', $thing->text, $match);
        $source = html_entity_decode($match[1][max(1, (int) ($page->rest[1] ?? 1)) - 1] ?? throw new Problem(t('It does not exist any more.'), '', 404), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
    return (stripos($source, '<!doctype') === false ? "<!DOCTYPE html>\n<meta charset=\"utf-8\"><meta name=\"viewport\" content=\"width=device-width\"><style>body{font:16px/1.5 system-ui,sans-serif;margin:.75rem;color-scheme:light dark}</style>\n" : '') . $source;
}];
