<?php
namespace Collective;

/**
 * Starts a new conversation with the chosen answers. The oldest one becomes its beginning.
 *
 *     $post = make('post', [], ada()); $a = Action::run('reply', $post, ['text' => 'a'], ben())->made; $b = Action::run('reply', $post, ['text' => 'b'], ada())->made; $c = Action::run('reply', $post, ['text' => 'c'], ada())->made;
 *     $outcome = Action::run('split', [$a, $c], ['title' => 'New topic', 'kind' => 'topic'], cora());
 *     [$a->kind, $a->title, $a->person === ben()->id, $c->root === $a->id, $a->replies, $post->replies]  →  ['topic', 'New topic', true, true, 1, 1]
 */
return function (array $ideas, array $values, Person $person, Outcome $outcome): void {
    usort($ideas, static fn ($a, $b) => [$a->created, $a->id] <=> [$b->created, $b->id]);
    $first = array_shift($ideas);
    $old = Idea::get($first->root);
    $first->detach();
    $first->kind = (string) ($values['kind'] ?? 'topic');
    $first->title = (string) $values['title'];
    $first->save();
    foreach ($ideas as $idea) {
        if ($idea->root === $first->id) { continue; }
        $idea->detach();
        $idea->parent = $first->id;
        $idea->save();
        Db::exec('UPDATE {idea} SET root = ? WHERE root = ?', [$first->id, $idea->id]);
        foreach (Db::column('SELECT id FROM {idea} WHERE root = ?', [$first->id]) as $id) { Idea::known((int) $id)?->id && Idea::known((int) $id)->root = $first->id; }
    }
    $first->spread();
    $first->liven();
    $old?->recount();
    $outcome->made = $first;
    $outcome->go = $first->url();
};
