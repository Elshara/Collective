<?php
namespace Collective;

/**
 * Answers a request: finds the page, lets it make its contents, and sends them. This is where everything begins.
 *
 *     ob_start(); $status = Page::serve('/nothing/like/this'); $html = ob_get_clean();
 *     [$status, str_contains($html, 'This page does not exist.')]  →  [404, true]
 *     $post = make('post', ['title' => 'Roses', 'was' => ['old.example/2019/roses', '/2019/roses']]);
 *     ob_start(); $status = Page::serve('/2019/Roses/'); ob_end_clean();
 *     $status  →  301
 */
return function (string $path): int {
    if (preg_match('~^/api(/|$)~D', $path)) { return Api::serve(substr($path, 4)); } // programs, with a key instead of a cookie
    $page = Page::find($path, $_GET + View::usual($path)) ?? new Page(Pages::get('any'), $path);
    $page = $page->wanted();
    Page::current($page);
    if ($page->word->starts !== false) { Page::begin(); }
    try {
        // The network may have been another website before, with other addresses
        if (($page->word->name === 'any' || $page->path === '/' && $_GET) && ($new = Import::moved($path . (($_SERVER['QUERY_STRING'] ?? '') === '' ? '' : "?$_SERVER[QUERY_STRING]")) ?? ($_GET && $path !== '/' ? Import::moved($path) : null))) { $page->go($new, 301); return Page::send($page, null); }
        // Where not everything is open, visitors are not told whether something is there that they cannot see
        if ($page->word->name === 'any' && (Person::current()->id || $page->isOpen())) { throw new Problem(t('This page does not exist.'), '', 404); }
        $content = Page::make($page);
    } catch (Problem $problem) {
        $content = Page::refuse($page, $problem);
    }
    return Page::send($page, $content);
};
