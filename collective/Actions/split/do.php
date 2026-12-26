<?php
namespace Collective;

/**
 * Starts a new conversation with the chosen answers. The oldest one becomes its beginning.
 *
 *     $post = make('post', [], ada()); $a = Action::run('reply', $post, ['text' => 'a'], ben())->made; $b = Action::run('reply', $post, ['text' => 'b'], ada())->made; $c = Action::run('reply', $post, ['text' => 'c'], ada())->made;
 *     $outcome = Action::run('split', [$a, $c], ['title' => 'New topic', 'kind' => 'topic'], cora());
 *     [$a->kind, $a->title, $a->person === ben()->id, $c->root === $a->id, $a->replies, $post->replies]  →  ['topic', 'New topic', true, true, 1, 1]
 */
return function (array $things, array $values, Person $person, Outcome $outcome): void {
    usort($things, static fn ($a, $b) => [$a->created, $a->id] <=> [$b->created, $b->id]);
    $first = array_shift($things);
    $old = Thing::get($first->root);
    $first->detach();
    $first->kind = (string) ($values['kind'] ?? 'topic');
    $first->title = (string) $values['title'];
    $first->save();
    foreach ($things as $thing) {
        if ($thing->root === $first->id) { continue; }
        $thing->detach();
        $thing->parent = $first->id;
        $thing->save();
        Db::exec('UPDATE {thing} SET root = ? WHERE root = ?', [$first->id, $thing->id]);
        foreach (Db::column('SELECT id FROM {thing} WHERE root = ?', [$first->id]) as $id) { Thing::known((int) $id)?->id && Thing::known((int) $id)->root = $first->id; }
    }
    $first->spread();
    $first->liven();
    $old?->recount();
    $outcome->made = $first;
    $outcome->go = $first->url();
};
