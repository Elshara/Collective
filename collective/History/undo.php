<?php
namespace Collective;

/**
 * Takes back what has been done: the values are again what they were. Somebody else's later changes to other values stay.
 *
 *     $post = make('post', ['title' => 'A'], ada());
 *     Action::run('edit', $post, ['title' => 'B'], ada());
 *     Action::run('edit', $post, ['text' => 'Something else'], ada());
 *     $entry = History::of(['idea' => $post->id])[1];
 *     History::undo($entry['id'], ada())  →  true
 *     [$post->title, $post->text]  →  ['A', '<p>Something else</p>']
 *     History::undo($entry['id'], ada())  →  false
 *     History::undo(History::of(['idea' => $post->id])[1]['id'], ben())  →  throws
 *
 * Connections come back as they were, too, as far as the person may make them.
 *
 *     $album = make('album', [], ada()); $list = make('collection', [], ada()); $list->add($post); Link::add($list->id, 'holds', $post->id, '', 5);
 *     $photo = make('photo', ['place' => $album->id], ada()); $list->add($photo);
 *     Action::run('collect', $photo, ['into' => [], 'was' => "$album->id,$list->id"], ada());
 *     [$photo->place, count($list->held())]  →  [0, 1]
 *     History::undo(History::of(['idea' => $photo->id])[0]['id'], ada());
 *     [$photo->place === $album->id, count($list->held())]  →  [true, 2]
 */
return function (int $id, ?Person $person = null): bool {
    $person ??= Person::current();
    $row = Db::row('SELECT * FROM {history} WHERE id = ?', [$id]);
    if (! $row || $row['was'] === null || (int) $row['undone']) { return false; }
    $action = Actions::find($row['action']);
    if (! (int) $row['idea']) {
        // Settings and the like: the action itself knows how to take it back
        if (! $action?->can('undo')) { return false; }
        if (! $person->may($action->name)) { throw new Problem(t('You are not allowed to do this.'), '', 403); }
        $action->undo(null, $row, $person);
        Db::update('history', ['undone' => time()], ['id' => $id]);
        History::add($person, 'undo', null, (array) json_decode((string) $row['became'], true), (array) json_decode($row['was'], true));
        return true;
    }
    $idea = Idea::get((int) $row['idea']);
    if (! $idea) { return false; }
    // Whoever may do it may take it back, unless it is something that everybody may do; people can also take back what they have done themselves
    $isOwn = (int) $row['person'] === $person->id && $person->id && ($person->sees($idea) || $idea->person === $person->id);
    if (! $isOwn && ! ($action && ! in_array('member', (array) $action->who, true) && $person->may($action->name, $idea)) && ! $person->may('edit', $idea)) { throw new Problem(t('You are not allowed to do this.'), '', 403); }
    $was = Idea::copyOf($idea);
    $values = (array) json_decode($row['was'], true);
    foreach (array_reverse((array) ($values['_links'] ?? [])) as [$source, $relation, $target, $old]) {
        [$holder, $other] = [Idea::get($source), Idea::get($target)];
        if (! $holder || ! $other || ! ($old ? $person->may('fill', $holder) : Action::fits(Actions::get('take_out'), $other, $person, ['in' => $source]))) { continue; }
        if ($old) { Link::add($source, $relation, $target, (string) $old['value'], $old['number'] === null ? null : (float) $old['number'], $old['data'] ? json_decode($old['data'], true) : null); } else { Link::remove($source, $relation, $target); }
    }
    unset($values['_links']);
    foreach ($values as $name => $value) { $idea->$name = $value; }
    if ($action?->can('undo')) { $action->undo($idea, $row, $person); }
    $idea->save();
    Db::update('history', ['undone' => time()], ['id' => $id]);
    [$old, $new] = Idea::diff($was, Idea::copyOf($idea));
    History::add($person, 'undo', $idea, $old ?: null, $new ?: null);
    return true;
};
