<?php
namespace Collective;

/**
 * Makes an answer a thing of its own. The answers to it stay with it.
 *
 *     $post = make('post', [], ada()); $first = Action::run('reply', $post, ['text' => 'a'], ben())->made; $second = Action::run('reply', $first, ['text' => 'b'], ada())->made;
 *     $first->detach();
 *     [$first->parent, $first->root, Thing::get($second->id)->root === $first->id, $post->replies]  →  [0, 0, true, 0]
 */
return function (Thing $thing): Thing {
    $root = Thing::get($thing->root);
    $thing->parent = $thing->root = 0;
    $thing->save();
    // Everything below it, level by level
    for ($ids = [$thing->id], $n = 0; $ids && $n < 50; $n++) {
        $ids = array_map('intval', Db::column('SELECT id FROM {thing} WHERE parent IN (' . Db::marks($ids) . ')', $ids));
        if ($ids) { Db::exec('UPDATE {thing} SET root = ?, circle = ? WHERE id IN (' . Db::marks($ids) . ')', array_merge([$thing->id, $thing->circle], $ids)); }
        foreach ($ids as $id) { Thing::known($id, false); }
    }
    $root?->recount();
    return $thing->recount();
};
