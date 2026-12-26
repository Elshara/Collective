<?php
namespace Collective;

/**
 * Answers a request: finds the page, lets it make its contents, and sends them. This is where everything begins.
 *
 *     ob_start(); $status = Page::serve('/nothing/like/this'); $html = ob_get_clean();
 *     [$status, str_contains($html, 'This page does not exist.')]  →  [404, true]
 */
return function (string $path): int {
    $page = Page::find($path, $_GET) ?? new Page(Pages::get('any'), $path);
    $page = $page->wanted();
    Page::current($page);
    if ($page->word->starts !== false) { Page::begin(); }
    try {
        if ($page->word->name === 'any') { throw new Problem(t('This page does not exist.'), '', 404); }
        $content = Page::make($page);
    } catch (Problem $problem) {
        $content = Page::refuse($page, $problem);
    }
    return Page::send($page, $content);
};
