<?php
namespace Collective;

/**
 * Returns what somebody has done last and could take back now: the number of its entry, or the name of everything that was
 * done at once. After a few minutes there is nothing to return any more: then it is a choice for the page with the history.
 *
 *     $post = make('post', ['title' => 'A'], ada()); Action::run('edit', $post, ['title' => 'B'], ada());
 *     History::last(ada()) === History::of(['idea' => $post->id])[0]['id']  →  true
 *     Action::run('undo', null, ['step' => 'last'], ada());
 *     [$post->title, History::last(ada())]  →  ['A', null]
 *     Action::run('publish', null, ['kind' => 'post', 'text' => 'Hello'], ada()); Action::run('undo', null, ['step' => 'last'], ada());
 *     History::last(ada())  →  null
 */
return function (Person $person): int|string|null {
    foreach (History::of(['person' => $person->id, 'since' => time() - History::SOON], 30) as $row) {
        if (History::taken($row) === '' && History::mayTakeBack($row, $person)) { return str_contains($row['via'], ' ') ? $row['via'] : $row['id']; }
    }
    return null;
};
