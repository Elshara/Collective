<?php
namespace Collective;

/**
 * Stops whoever may not see a page. A network can be closed: then guests see only the pages that they need to come in.
 *
 *     Page::find('/manage')->allow()  →  throws
 *     Person::current(cora());
 *     Page::find('/manage')->allow()  →  null
 *     $diary = make('post', ['title' => 'Diary', 'audience' => 'me'], ada());
 *     Page::find($diary->url())->allow()  →  throws
 */
return function (Page $page): void {
    $person = Person::current();
    if (! array_intersect((array) $page->word->who, ['visitor', ...$person->rank()])) {
        throw $person->id ? new Problem(t('You are not allowed to see this page.'), '', 403) : new Problem(t('Please sign in first.'), '', 401);
    }
    if (! $person->id && Setting::get('privacy') === 'members' && ! $page->word->open) { throw new Problem(t('Only members can see this network.'), '', 401); }
    if ($page->thing && $page->thing->id && ! $person->sees($page->thing)) {
        // Whoever knows that something exists, but not more, is not told more
        throw $person->id ? new Problem(t('This page does not exist, or you are not allowed to see it.'), '', 404) : new Problem(t('Please sign in to see this page.'), '', 401);
    }
};
