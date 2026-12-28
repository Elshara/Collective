<?php
namespace Collective;

/**
 * Stops whoever may not see a page. Visitors see only what has been opened for them, see Page/isOpen.php. They are not told whether
 * something else exists.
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
    if (! $person->id && ! $page->isOpen()) { throw new Problem(Network::isClosed() ? t('Only members can see this network.') : t('There is nothing at this address that visitors can see. Please sign in if you have an account here.'), '', 401); }
    if ($page->idea && $page->idea->id && ! $person->sees($page->idea)) {
        // Whoever knows that something exists, but not more, is not told more
        throw $person->id ? new Problem(t('This page does not exist, or you are not allowed to see it.'), '', 404) : new Problem(t('Please sign in to see this page.'), '', 401);
    }
};
