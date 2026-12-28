<?php
namespace Collective;

/**
 * Returns whether somebody may take back what an entry of the history says. Whoever may do something may also take it back,
 * no matter who has done it. People can take back what they have done themselves; if they could not do it any more, then only
 * for a few minutes. $row is an entry as History::of() returns it.
 *
 *     $post = make('post', ['title' => 'A'], ada()); $entry = static fn (Idea $idea) => History::of(['idea' => $idea->id])[0];
 *     Action::run('edit', $post, ['title' => 'B'], cora());
 *     array_map(static fn ($person) => History::mayTakeBack($entry($post), $person), [ada(), ben(), cora(), olivia()])  →  [true, false, true, true]
 *
 * What others have decided about somebody is not up to that person:
 *
 *     Action::run('hide', $post, ['why' => 'Advertising'], cora()); $hidden = $entry($post);
 *     Action::run('verify', ben(), [], olivia());
 *     [History::mayTakeBack($hidden, ada()), History::mayTakeBack($entry(ben()), ben())]  →  [false, false]
 *     Action::run('restore', $post, [], cora()); Action::run('delete', $post, [], cora());
 *     [History::mayTakeBack($entry($post), ada()), History::mayTakeBack($entry($post), cora())]  →  [false, true]
 *     Action::run('restore', $post, [], cora()); Action::run('lock', $post, [], cora());
 *     History::mayTakeBack($entry($post), ada())  →  false
 *
 * Whoever has given something away can have it back as long as it could be a mistake:
 *
 *     $gift = make('post', [], ada()); Action::run('give', $gift, ['person' => ben()->id], ada()); $row = $entry($gift);
 *     [History::mayTakeBack($row, ada()), History::mayTakeBack(['happened' => time() - 3600] + $row, ada())]  →  [true, false]
 */
return function (array $row, ?Person $person = null): bool {
    $person ??= Person::current();
    $was = $row['was'];
    $isTakenBack = $row['action'] === 'undo'; // then "via" says what has been taken back
    $action = Actions::find((string) ($isTakenBack ? $row['via'] : $row['action']));
    if (! $person->id || ! $action || $action->isFinal || $was === null || $row['undone'] || isset($was['_long']) || ($was['_left'] ?? null) === true) { return false; } // "_left" was its name once, see Step/record.php
    // Settings, or something for which the action knows itself how to do it
    if (! $row['idea']) { return ($action->can('undo') || $was && ! array_diff_key($was, Settings::all())) && $person->may($action->name); }
    $idea = Idea::get((int) $row['idea']);
    if (! $idea) { return false; }
    $isOwn = (int) $row['person'] === $person->id;
    // What everybody may do is only taken back by whoever has done it. What a button has changed, also by those who may change it anyway
    if (! $isOwn && (Action::isPrivate($action) || in_array('member', (array) $action->who, true) && ! ($action->idea && $person->may('edit', $idea)))) { return false; }
    if (in_array($idea->id, (array) ($was['_made'] ?? []), true)) { return Action::fits(Actions::get('delete'), $idea, $person); }
    if (is_string($action->undo) && ! $isTakenBack) { return Action::fits(Actions::get($action->undo), $idea, $person); }
    if ($isOwn && $row['happened'] > time() - History::SOON) { return true; }
    // Some decisions stay with those who have made them, see Actions/lock/fits.php
    return $person->may($action->name, $idea) && ! ($action->can('fits') && is_string($action->fits($idea, $person, [])));
};
