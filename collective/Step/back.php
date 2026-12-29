<?php
namespace Collective;

/**
 * Takes back what an entry of the history says: connections, values of other ideas and of the idea itself. What was made goes
 * into the bin. What somebody else has changed since stays as it is, and the outcome says so.
 *
 *     $album = make('album', ['title' => 'Summer'], ada()); $photo = make('photo', ['place' => $album->id], ada()); $list = make('collection', [], ada());
 *     Action::run('collect', $photo, ['into' => [$list->id], 'was' => (string) $album->id, 'new' => 'Best of', 'as' => 'collection'], ada());
 *     $new = Idea::written('Best of');
 *     [$photo->place, $list->held() === [$photo->id], $new->held() === [$photo->id]]  →  [0, true, true]
 *     Step::back(History::of(['idea' => $photo->id])[0], ada(), new Outcome(Actions::get('undo')));
 *     [$photo->place === $album->id, $list->held(), $new->state]  →  [true, [], 'deleted']
 *
 * Something new stays if others have added to it already.
 *
 *     $post = Action::run('publish', null, ['kind' => 'post', 'text' => 'Hello'], ada())->made; make('comment', ['parent' => $post->id], ben());
 *     Step::back(History::of(['idea' => $post->id])[0], ada(), $outcome = new Outcome(Actions::get('undo')));
 *     [$post->state, $outcome->refused]  →  ['public', [$post->id => 'Something has been added to it since.']]
 */
return function (array $row, Person $person, Outcome $outcome): void {
    $was = (array) $row['was'];
    $concerned = $orders = [];
    foreach (array_reverse((array) ($was['_links'] ?? [])) as [$source, $relation, $target, $old, $left]) {
        [$from, $to] = [Idea::get($source), Idea::get($target)];
        if (! $from || ! $to) { continue; }
        $other = $source === $row['idea'] ? $target : $source;
        if (json_encode(Link::row($source, $relation, $target)) !== json_encode($left)) { $outcome->refused[$other] = t('It has been changed since.'); continue; }
        if (! Link::mayChange($person, $from, $relation, $to, $old, $left)) { $outcome->refused[$other] = t('You are not allowed to do this.'); continue; }
        if ($old) { Link::add($source, $relation, $target, (string) $old['value'], $old['number'] === null ? null : (float) $old['number'], $old['data'] ? json_decode($old['data'], true) : null); } else { Link::remove($source, $relation, $target); }
        $concerned[] = $target;
    }
    $give = static function (Idea $idea, array $was, array $left, array $free = []) use ($person, $outcome, &$concerned, &$orders): void {
        array_push($concerned, $idea->parent, $idea->root);
        $why = Step::give($idea, $was, $left, $person, $free);
        if ($why !== '') { $outcome->refused[$idea->id] = $why; }
        if (array_key_exists('position', $was)) { $orders[$idea->place] = true; }
        array_push($concerned, $idea->parent, $idea->root);
    };
    foreach ((array) ($was['_ideas'] ?? []) as $id => $values) {
        if ($idea = Idea::get((int) $id)) { $give($idea, array_map(static fn ($pair) => $pair[0], $values), array_map(static fn ($pair) => $pair[1], $values)); }
    }
    $idea = Idea::get($row['idea']);
    // What the program has noted for itself stays as it is, apart from the questions that a draft has left out
    $values = array_filter($was, static fn ($name) => $name[0] !== '_' || in_array($name, ['_left', '_given', '_open', '_example'], true), ARRAY_FILTER_USE_KEY);
    // Whoever may write in a field may make it again what it was, whatever has become of it since
    if ($idea && $values) { $give($idea, $values, (array) $row['became'], $person->may('edit', $idea) ? array_diff(array_keys(Field::asked($idea->kind)), ['place']) : []); }
    foreach (array_reverse((array) ($was['_made'] ?? [])) as $id) {
        $made = Idea::get((int) $id);
        if (! $made || $made->state === 'deleted') { continue; }
        if (Db::value('SELECT id FROM {idea} WHERE (place = ? OR root = ? OR parent = ?) AND id <> ? AND state <> \'deleted\' LIMIT 1', [$id, $id, $id, $id]) || Db::value('SELECT id FROM {link} WHERE source = ? AND relation = \'holds\' AND created > ? LIMIT 1', [$id, $row['happened'] ?? 0])) { $outcome->refused[$id] = t('Something has been added to it since.'); continue; }
        $result = Action::run('delete', $made, [], $person, "undo:$row[action]");
        $outcome->step = count($was['_made']) === 1 ? $result->step : null;
        $outcome->done = [...$outcome->done, ...$result->done];
        $outcome->refused += $result->refused;
    }
    foreach (array_unique($concerned) as $id) { Idea::get((int) $id)?->recount(); }
    foreach (array_keys($orders) as $id) { Idea::get($id)?->repaint(); }
};
