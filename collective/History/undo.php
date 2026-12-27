<?php
namespace Collective;

/**
 * Takes back what has been done: the values are again what they were. Somebody else's later changes to other values stay.
 * Returns whether there was anything to take back; what has worked and what has not goes into the outcome.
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
 * That is written into the history as well, and can be taken back in turn: then it is done again.
 *
 *     $entry = History::of(['idea' => $post->id])[0];
 *     [$entry['action'], $entry['via'], History::undo($entry['id'], ada()), $post->title]  →  ['undo', 'edit', true, 'B']
 *     $entry = History::of(['idea' => $post->id])[0];
 *     [$entry['action'], $entry['via']]  →  ['edit', 'again']
 *
 * What is new goes into the bin, and connections come back as they were.
 *
 *     $answer = Action::run('reply', $post, ['text' => 'Yes'], ben())->made;
 *     History::undo(History::of(['idea' => $answer->id])[0]['id'], ben());
 *     [$answer->state, $post->replies]  →  ['deleted', 0]
 *     $album = make('album', [], ada()); $list = make('collection', [], ada()); $list->add($post); Link::add($list->id, 'holds', $post->id, '', 5);
 *     $photo = make('photo', ['place' => $album->id], ada()); $list->add($photo);
 *     Action::run('collect', $photo, ['into' => [], 'was' => "$album->id,$list->id"], ada());
 *     [$photo->place, count($list->held())]  →  [0, 1]
 *     History::undo(History::of(['idea' => $photo->id])[0]['id'], ada());
 *     [$photo->place === $album->id, count($list->held())]  →  [true, 2]
 */
return function (int $id, ?Person $person = null, ?Outcome $outcome = null): bool {
    $person ??= Person::current();
    $outcome ??= new Outcome(Actions::get('undo'));
    $row = History::of(['id' => $id], 1)[0] ?? null;
    if (! $row || $row['was'] === null || $row['undone']) { return false; }
    if (! History::mayTakeBack($row, $person)) { throw new Problem(t('You are not allowed to do this.'), '', 403); }
    $name = $row['action'] === 'undo' ? $row['via'] : $row['action'];
    $taken = History::taken($row); // it has taken something back itself, which is done again now
    $action = Actions::get($name);
    $idea = $row['idea'] ? Idea::get($row['idea']) : null;
    $isMade = $idea && in_array($idea->id, (array) ($row['was']['_made'] ?? []), true);
    $opposite = $idea && ! $isMade && $row['action'] !== 'undo' && is_string($action->undo) ? $action->undo : '';
    $step = Step::take(static function () use ($row, $person, $outcome, $action, $idea, $opposite, $name, $taken) {
        if ($opposite !== '') {
            $result = Action::run($opposite, $idea, [], $person, $taken === '' ? "undo:$name" : 'again');
            if (! $result->done) { throw new Problem($result->message, '', 403); }
            $outcome->step = $result->step;
        // An action can know better how it is taken back. If it returns false, the rest is done in the usual way
        } elseif ($action->can('undo') && $action->undo($idea, $row, $person) !== false) { return;
        } elseif ($idea) { Step::back($row, $person, $outcome); } else { Setting::restore($row); }
    }, $idea ? [$idea] : []);
    [$was, $is] = $idea ? Idea::diff($step->ideas[$idea->id], Idea::copyOf($idea)) : [(array) $row['became'], $row['was']];
    if ($idea) { $was += $step->record([$idea->id]); }
    if (! $was && $outcome->refused) { return false; } // nothing is as the step has left it
    foreach ([$id, ...(array) ($row['was']['_with'] ?? [])] as $one) { Db::update('history', ['undone' => time()], ['id' => $one]); }
    $actor = Idea::get($row['person']);
    $types = array_keys(Happening::notices($name));
    if ($idea && $types && $actor instanceof Person) { Notice::withdraw($idea, $actor, $types); }
    if ($idea && ! $isMade) { $outcome->done[] = $idea->id; }
    // Deleting something, or doing the opposite, has an entry of its own
    if (! $isMade && $opposite === '') {
        $entry = History::add($person, $taken ?: 'undo', $idea, $was ?: null, $is ?: null, $taken === '' ? $name : 'again');
        $outcome->step = History::mayTakeBack(History::of(['id' => $entry], 1)[0], $person) ? $entry : null;
    }
    return true;
};
