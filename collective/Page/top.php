<?php
namespace Collective;

/**
 * Makes what stands at the top of a page of the program: where its function is in the menu, its title, and what it is for. In a window it is part of the contents, so
 * whoever opens it hears the title and what it is for first; around a whole page, the frame does the same (see heading.php) and this gives null.
 *
 *     Person::current(ada());
 *     $page = Page::find('/settings/keys');
 *     Page::top($page)  →  null
 *     $page->frame = 'bare';
 *     $html = (string) Page::top($page);
 *     [str_contains($html, '>Settings</a> › <a'), str_contains($html, '<h2>Keys for programs</h2>'), str_contains($html, 'data-says')]  →  [true, true, true]
 */
return function (Page $page): ?Html {
    if ($page->frame !== 'bare') { return null; }
    return Html::join([Menu::crumbs(Page::stands($page)), Html::h2($page->title), $page->about === '' ? null : Html::p($page->about, ['class' => 'muted', 'data-says' => true])]);
};
