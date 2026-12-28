<?php
namespace Collective;

/**
 * Makes one part of the menu: a heading that asks what somebody wants, and below it what they can choose. In the menu it stands
 * below its button; as a page of its own, the heading is that of the page.
 *
 *     $page = new Page(Pages::get('view'), '/view'); $page->frame = 'bare';
 *     (string) Menu::panel($page, Html::p('Nothing'))  →  '<h2>What do you want to see?</h2><p>Nothing</p>'
 *     $page = new Page(Pages::get('view'), '/view'); Menu::panel($page);
 *     $page->title  →  'What do you want to see?'
 */
return function (Page $page, mixed ...$content): Html {
    $page->isIndexed = false;
    if ($page->word->ask) { [$page->title, $page->about] = [t((string) $page->word->ask), '']; }
    return Html::join([$page->frame === 'bare' ? Html::h2($page->title) : null, ...$content]);
};
