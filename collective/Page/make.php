<?php
namespace Collective;

/**
 * Makes the contents of a page, if the person may see it.
 *
 *     $page = Page::find('/manage/overview');
 *     Page::make($page)  →  throws
 *     Person::current(cora());
 *     str_contains((string) Page::make(Page::find('/manage/overview')), 'number-tile')  →  true
 */
return function (Page $page): mixed {
    $page->allow();
    if (! empty($page->query['part']) && $page->word->pops) { $page->frame = 'bare'; } // it is shown in the panel below the menu
    return $page->word->show($page);
};
