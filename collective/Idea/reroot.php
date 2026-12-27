<?php
namespace Collective;

/**
 * Everything that has been said about an answer, and about that in turn, belongs to the same conversation. Idea/save.php
 * calls this when an answer has become something of its own, or has moved into another conversation.
 *
 *     $post = make('post', [], ada()); $first = make('comment', ['parent' => $post->id], ben()); $second = make('comment', ['parent' => $first->id], ada()); $third = make('comment', ['parent' => $second->id], ben());
 *     $first->parent = $first->root = 0; $first->save();
 *     [$second->root === $first->id, $third->root === $first->id]  →  [true, true]
 *     $first->parent = $post->id; $first->save();
 *     [$second->root === $post->id, (int) Db::value('SELECT root FROM {idea} WHERE id = ?', [$third->id]) === $post->id]  →  [true, true]
 */
return function (Idea $idea): void {
    $root = $idea->root ?: $idea->id;
    for ($ids = [$idea->id], $depth = 0; $ids && $depth < 1000; $depth++) {
        $next = [];
        foreach (array_chunk($ids, 500) as $part) { array_push($next, ...array_map('intval', Db::column('SELECT id FROM {idea} WHERE parent IN (' . Db::marks($part) . ')', $part))); }
        foreach (array_chunk($next, 500) as $part) { Db::exec('UPDATE {idea} SET root = ? WHERE id IN (' . Db::marks($part) . ')', [$root, ...$part]); }
        foreach ($next as $id) { if ($known = Idea::known($id)) { $known->root = $root; } }
        $ids = $next;
    }
};
