<?php
namespace Collective;

/**
 * Makes an answer an idea of its own. The answers to it stay with it.
 *
 *     $post = make('post', [], ada()); $first = Action::run('reply', $post, ['text' => 'a'], ben())->made; $second = Action::run('reply', $first, ['text' => 'b'], ada())->made;
 *     $first->detach();
 *     [$first->parent, $first->root, Idea::get($second->id)->root === $first->id, $post->replies]  →  [0, 0, true, 0]
 */
return function (Idea $idea): Idea {
    $root = Idea::get($idea->root);
    $idea->parent = $idea->root = 0;
    // Everything below it, level by level
    for ($ids = [$idea->id], $n = 0; $ids && $n < 50; $n++) {
        $ids = array_map('intval', Db::column('SELECT id FROM {idea} WHERE parent IN (' . Db::marks($ids) . ')', $ids));
        if ($ids) { Db::exec('UPDATE {idea} SET root = ? WHERE id IN (' . Db::marks($ids) . ')', array_merge([$idea->id], $ids)); }
        foreach ($ids as $id) { if ($known = Idea::known($id)) { $known->root = $idea->id; } }
    }
    $idea->save()->spread();
    $root?->recount();
    return $idea->recount();
};
