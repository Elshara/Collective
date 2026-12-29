<?php
namespace Collective;

/**
 * Makes a page that also opens in a window: a heading that asks what somebody wants, and below it what they can choose. As a page of its own, the heading is that
 * of the page.
 *
 *     $page = new Page(Pages::get('add'), '/add'); $page->frame = 'bare';
 *     (string) Menu::panel($page, Html::p('Nothing'))  →  '<h2>What do you want to add?</h2><p>Nothing</p>'
 *     $page = new Page(Pages::get('add'), '/add'); Menu::panel($page);
 *     $page->title  →  'What do you want to add?'
 */
return function (Page $page, mixed ...$content): Html {
    $page->isIndexed = false;
    if ($page->word->ask) { [$page->title, $page->about] = [t((string) $page->word->ask), '']; }
    return Html::join([$page->frame === 'bare' ? Html::h2($page->title) : null, ...$content]);
};
