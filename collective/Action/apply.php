<?php
namespace Collective;

/**
 * Does an action with one idea (or, for some actions, with several together or none), after everything has been checked.
 * The functions in Actions/<name>/do.php only change values; keeping them, the history and telling others happen here.
 *
 *     $post = make('post', ['title' => 'Old'], ada()); Person::current(ada());
 *     Action::apply(Actions::get('edit'), $post, ['title' => 'New'], new Outcome(Actions::get('edit')), 'page');
 *     Db::value('SELECT title FROM {idea} WHERE id = ?', [$post->id])  →  'New'
 *     json_decode(Db::value('SELECT was FROM {history} WHERE idea = ?', [$post->id]), true)  →  ['title' => 'Old']
 */
return function (Word $action, Idea|array|null $about, array $values, Outcome $outcome, string $via): void {
    $person = Person::current();
    $ideas = is_array($about) ? $about : ($about ? [$about] : []);
    $was = [];
    foreach ($ideas as $idea) { $was[$idea->id] = Idea::copyOf($idea); }
    $made = $action->relation && ! $action->can('do') ? Action::toggle($action, $about, $values, $person) : ($action->can('do') ? $action->do($about, $values, $person, $outcome) : null);
    $changes = [];
    foreach ($ideas as $idea) {
        [$old, $new] = Idea::diff($was[$idea->id], Idea::copyOf($idea));
        if ($new) { $idea->save(); }
        $outcome->done[] = $idea->id;
        $changes[] = [$idea, array_keys($new)];
        if (! $action->silent) { History::add($person, $action->name, $idea, $old ?: null, $new ?: null, $via); }
    }
    if ($made instanceof Idea) {
        // Something new, such as an answer: others hear about it, not about what it answers
        if (! $made->id) { $made->save(); }
        $outcome->made = $made;
        if (! $ideas) { $outcome->done[] = $made->id; }
        $changes = [[$made, []]];
        if (! $action->silent) { History::add($person, $ideas ? 'publish' : $action->name, $made, null, null, $via); }
    }
    if ($action->silent) { return; }
    if (! $changes) { History::add($person, $action->name, null, $outcome->was, $outcome->became, $via); $changes = [[null, []]]; }
    foreach ($changes as [$idea, $changed]) { Happening::tell($action, $idea, $person, $values, $via, $changed); }
};
