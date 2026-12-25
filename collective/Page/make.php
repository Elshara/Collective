<?php
namespace Collective;

/**
 * Makes the contents of a page, if the person may see it. A network can be closed: then guests see only the pages that they
 * need to come in.
 *
 *     $page = Page::find('/manage');
 *     Page::make($page)  →  throws
 *     Person::current(cora());
 *     str_contains((string) Page::make(Page::find('/manage')), 'number-tile')  →  true
 */
return function (Page $page): mixed {
    $person = Person::current();
    if (! array_intersect((array) $page->word->who, ['visitor', ...$person->rank()])) {
        throw $person->id ? new Problem(t('You are not allowed to see this page.'), '', 403) : new Problem(t('Please sign in first.'), '', 401);
    }
    if (! $person->id && Setting::get('privacy') === 'members' && ! $page->word->open) { throw new Problem(t('Only members can see this network.'), '', 401); }
    if ($page->thing && $page->thing->id && ! $person->sees($page->thing)) {
        // Whoever knows that something exists, but not more, is not told more
        throw $person->id ? new Problem(t('This page does not exist, or you are not allowed to see it.'), '', 404) : new Problem(t('Please sign in to see this page.'), '', 401);
    }
    return $page->word->show($page);
};
