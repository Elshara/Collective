<?php
namespace Collective;

/**
 * Returns the page in the form that a program asks for with its header "Accept": a thing as JSON or Markdown, a list as
 * a feed. Browsers get the page itself.
 *
 *     $photo = make('photo', ['title' => 'Our garden']);
 *     $of = function ($path, $accept) { $_SERVER['HTTP_ACCEPT'] = $accept; $page = Page::find($path)->wanted(); return [$page->word->name, $page->rest]; };
 *     $of($photo->url(), 'text/markdown;q=0.9')  →  ['written', ['md']]
 *     $of($photo->url(), 'application/json')  →  ['written', ['json']]
 *     $of('/photos', 'application/atom+xml')  →  ['feed', ['atom']]
 *     $of('/photos', 'text/html, application/json')  →  ['kind', ['photo']]
 *     $of('/do/like', 'application/json')  →  ['do', ['like']]
 */
return function (Page $page): Page {
    $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
    $isThing = $page->word->inner && $page->thing && $page->thing->id && ! $page->rest && ! $page->of;
    if ($accept === '' || str_contains($accept, 'text/html') || ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET' || $page->word->isData || $page->of || ! $isThing && ! $page->word->can('view')) { return $page; }
    foreach (Formats::all() as $name => $format) {
        $type = strtok((string) $format->type, ';');
        if (! in_array($isThing ? 'thing' : 'feed', (array) $format->for, true) || ! str_contains($accept, $type) && ! ($format->ending === 'json' && str_contains($accept, 'application/json'))) { continue; }
        $path = $isThing ? strtok($page->thing->url(), '#') . ".$format->ending" : rtrim($page->path, '/') . "/feed.$name";
        return Page::find(rawurldecode($path), $page->query) ?? $page;
    }
    return $page;
};
