<?php
namespace Collective;

/**
 * Does an action with one idea (or, for some actions, with several together or none), after everything has been checked.
 * The functions in Actions/<name>/do.php only change values; keeping them, the history and telling others happen here.
 *
 *     $post = make('post', ['title' => 'Old'], ada()); Person::current(ada());
 *     Action::apply(Actions::get('edit'), $post, ['title' => 'New'], new Outcome(Actions::get('edit')), 'page');
 *     Db::value('SELECT title FROM {idea} WHERE id = ?', [$post->id])  →  'New'
 *     History::of(['idea' => $post->id])[0]['was']  →  ['title' => 'Old']
 *
 * Whatever else has changed meanwhile is written down as well, so that the whole step can be taken back, see Step.php.
 *
 *     $list = make('collection', ['title' => 'Best of'], ada()); $outcome = Action::run('collect', $post, ['into' => [$list->id]], ada());
 *     $entry = History::of(['idea' => $post->id])[0];
 *     $entry['was']  →  ['_links' => [[$list->id, 'holds', $post->id, null, ['value' => '', 'number' => null, 'data' => null]]]]
 *     $outcome->step === $entry['id']  →  true
 */
return function (Word $action, Idea|array|null $about, array $values, Outcome $outcome, string $via): void {
    $person = Person::current();
    $ideas = is_array($about) ? $about : ($about ? [$about] : []);
    $revisions = array_map(static fn ($idea) => $idea->revision, $ideas);
    // A button such as "Like" stays pressed, and the next click takes it back. With many ideas at once, that is no way
    $isNoted = ! $action->silent && ! $action->isFinal && ($action->can('do') || $action->group !== 'react' || str_contains($via, ' '));
    $made = null;
    $step = Step::take(static function (Step $step) use ($action, $about, $ideas, $revisions, $values, $person, $outcome, &$made) {
        $made = $action->can('do') ? $action->do($about, $values, $person, $outcome) : ($action->relation ? Action::toggle($action, $about, $values, $person) : null);
        // Many actions only change values; some have kept them already
        foreach ($ideas as $n => $idea) { if (Idea::diff($step->ideas[$idea->id], Idea::copyOf($idea))[1] && ($idea->revision === $revisions[$n] || ! $idea->isKept())) { $idea->save(); } }
        if ($made instanceof Idea && ! $made->isKept()) { $made->save(); }
    }, $ideas, $isNoted);
    $entries = $changes = [];
    foreach ($ideas as $idea) {
        [$old, $new] = Idea::diff($step->ideas[$idea->id], Idea::copyOf($idea));
        $outcome->done[] = $idea->id;
        $changes[] = [$idea, array_keys($new)];
        $entries[] = [$action->name, $idea, $old, $new];
    }
    if ($made instanceof Idea) {
        // Something new, such as an answer: others hear about it, not about what it answers
        $outcome->made = $made;
        if (! $ideas) { $outcome->done[] = $made->id; }
        $changes = [[$made, []]];
        if (! in_array($made, $ideas, true)) { $entries[] = [$ideas ? 'publish' : $action->name, $made, ...(isset($step->ideas[$made->id]) ? Idea::diff($step->ideas[$made->id], Idea::copyOf($made)) : [[], []])]; }
    }
    if ($action->silent) { return; }
    if (! $entries) { $entries[] = [$action->name, null, $outcome->was ?? [], $outcome->became ?? []]; $changes = [[null, []]]; }
    // What has changed besides goes into the last entry; when that is taken back, so are those without anything of their own
    $others = $isNoted ? $step->record(array_map(static fn ($entry) => (int) $entry[1]?->id, $entries)) : [];
    $last = 0;
    $alone = [];
    foreach ($entries as $n => [$name, $idea, $old, $new]) {
        if ($idea && $n === count($entries) - 1) { $old += $others; if ($old && $alone) { $old['_with'] = $alone; } }
        $id = History::add($person, $name, $idea, $old ?: null, $new ?: null, $via);
        if ($old) { $last = $id; } else { $alone[] = $id; }
    }
    if ($isNoted && $last && $outcome->step === null && History::mayTakeBack(History::of(['id' => $last], 1)[0], $person)) { $outcome->step = str_contains($via, ' ') ? $via : $last; }
    foreach ($changes as [$idea, $changed]) { Happening::tell($action, $idea, $person, $values, $via, $changed); }
};
