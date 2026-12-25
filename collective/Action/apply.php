<?php
namespace Collective;

/**
 * Does an action with one thing (or, for some actions, with several together or none), after everything has been checked.
 * The functions in Actions/<name>/do.php only change values; keeping them, the history and telling others happen here.
 *
 *     $post = make('post', ['title' => 'Old'], ada()); Person::current(ada());
 *     Action::apply(Actions::get('edit'), $post, ['title' => 'New'], new Outcome(Actions::get('edit')), 'page');
 *     Db::value('SELECT title FROM {thing} WHERE id = ?', [$post->id])  →  'New'
 *     json_decode(Db::value('SELECT was FROM {history} WHERE thing = ?', [$post->id]), true)  →  ['title' => 'Old']
 */
return function (Word $action, Thing|array|null $about, array $values, Outcome $outcome, string $via): void {
    $person = Person::current();
    $things = is_array($about) ? $about : ($about ? [$about] : []);
    $was = [];
    foreach ($things as $thing) { $was[$thing->id] = Thing::copyOf($thing); }
    $made = $action->relation && ! $action->can('do') ? Action::toggle($action, $about, $values, $person) : ($action->can('do') ? $action->do($about, $values, $person, $outcome) : null);
    $changes = [];
    foreach ($things as $thing) {
        [$old, $new] = Thing::diff($was[$thing->id], Thing::copyOf($thing));
        if ($new) { $thing->save(); }
        $outcome->done[] = $thing->id;
        $changes[] = [$thing, array_keys($new)];
        if (! $action->silent) { History::add($person, $action->name, $thing, $old ?: null, $new ?: null, $via); }
    }
    if ($made instanceof Thing) {
        // Something new, such as an answer: others hear about it, not about what it answers
        if (! $made->id) { $made->save(); }
        $outcome->made = $made;
        if (! $things) { $outcome->done[] = $made->id; }
        $changes = [[$made, []]];
        if (! $action->silent) { History::add($person, $things ? 'publish' : $action->name, $made, null, null, $via); }
    }
    if ($action->silent) { return; }
    if (! $changes) { History::add($person, $action->name, null, $outcome->was, $outcome->became, $via); $changes = [[null, []]]; }
    foreach ($changes as [$thing, $changed]) { Happening::tell($action, $thing, $person, $values, $via, $changed); }
};
