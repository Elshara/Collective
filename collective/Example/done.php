<?php
namespace Collective;

/**
 * Keeps in mind what a step has made, and goes on with the next one; after the last one, it leads to what has been built.
 *
 *     Person::current(olivia()); $page = make('page', ['title' => 'About us'], olivia());
 *     $outcome = new Outcome(Actions::get('release')); $outcome->message = 'Published.';
 *     Example::done('about.page', $page->id, $outcome);
 *     [str_starts_with($outcome->go, '/do/publish?kind=toolbar&'), $outcome->message]  →  [true, 'Published.']
 *     Example::done('about.link', true, $outcome);
 *     [$outcome->go, $outcome->message]  →  [$page->url(), 'Published. “About us” is finished. Everything can be changed at any time.']
 */
return function (string $code, int|string|bool $is, Outcome $outcome): void {
    Example::note($code, $is);
    $outcome->go = Example::goes($code);
    if (! str_starts_with($outcome->go, '/do/')) { $outcome->message = trim($outcome->message . ' ' . t('“{title}” is finished. Everything can be changed at any time.', ['title' => t((string) Examples::get(strtok($code, '.'))->title)])); }
};
