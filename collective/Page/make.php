<?php
namespace Collective;

/**
 * Makes the contents of a page, if the person may see it.
 *
 *     $page = Page::find('/manage');
 *     Page::make($page)  →  throws
 *     Person::current(cora());
 *     str_contains((string) Page::make(Page::find('/manage')), 'number-tile')  →  true
 */
return function (Page $page): mixed {
    $page->allow();
    if (! empty($page->query['part']) && $page->word->pops) { $page->frame = 'bare'; } // it is shown in a dialog
    return $page->word->show($page);
};
