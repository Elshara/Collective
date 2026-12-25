<?php
namespace Collective;

/**
 * Takes back what has been done: the values are again what they were. Somebody else's later changes to other values stay.
 *
 *     $post = make('post', ['title' => 'A'], ada());
 *     Action::run('edit', $post, ['title' => 'B'], ada());
 *     Action::run('edit', $post, ['text' => 'Something else'], ada());
 *     $entry = History::of(['thing' => $post->id])[1];
 *     History::undo($entry['id'], ada())  →  true
 *     [$post->title, $post->text]  →  ['A', '<p>Something else</p>']
 *     History::undo($entry['id'], ada())  →  false
 *     History::undo(History::of(['thing' => $post->id])[1]['id'], ben())  →  throws
 */
return function (int $id, ?Person $person = null): bool {
    $person ??= Person::current();
    $row = Db::row('SELECT * FROM {history} WHERE id = ?', [$id]);
    if (! $row || $row['was'] === null || (int) $row['undone']) { return false; }
    $thing = Thing::get((int) $row['thing']);
    if (! $thing) { return false; }
    $action = Actions::find($row['action']);
    // Whoever may do it may take it back; people can also take back what they have done themselves
    $isOwn = (int) $row['person'] === $person->id && $person->id && ($person->sees($thing) || $thing->person === $person->id);
    if (! $isOwn && ! ($action && $person->may($action->name, $thing)) && ! $person->may('edit', $thing)) { throw new Problem(t('You are not allowed to do this.'), '', 403); }
    $was = Thing::copyOf($thing);
    foreach ((array) json_decode($row['was'], true) as $name => $value) { $thing->$name = $value; }
    if ($action?->can('undo')) { $action->undo($thing, $row, $person); }
    $thing->save();
    Db::update('history', ['undone' => time()], ['id' => $id]);
    [$old, $new] = Thing::diff($was, Thing::copyOf($thing));
    History::add($person, 'undo', $thing, $old ?: null, $new ?: null);
    return true;
};
