<?php
namespace Collective;

/**
 * Removes a thing for good, with its answers, its links and its history. The action "delete" only sets it aside, so that
 * it can be restored; this is what happens to it later.
 *
 *     $post = make('post', ['title' => 'Roses']); $id = $post->id;
 *     make('comment', ['parent' => $id, 'text' => 'Nice']);
 *     $post->erase();
 *     Thing::get($id)  →  null
 *     (int) Db::value('SELECT COUNT(*) FROM {thing} WHERE root = ?', [$id])  →  0
 */
return function (Thing $thing): void {
    if (! $thing->id) { return; }
    $ids = array_map('intval', array_merge([$thing->id], Db::column('SELECT id FROM {thing} WHERE root = ? OR parent = ?', [$thing->id, $thing->id])));
    foreach (array_chunk($ids, 200) as $part) {
        $marks = Db::marks($part);
        $tags = Db::column("SELECT DISTINCT text FROM {thing_value} WHERE field = 'tags' AND thing IN ($marks)", $part);
        Db::transaction(static function () use ($part, $marks) {
            Db::exec("DELETE FROM {thing} WHERE id IN ($marks)", $part);
            Db::exec("DELETE FROM {thing_value} WHERE thing IN ($marks)", $part);
            Db::exec("DELETE FROM {thing_search} WHERE thing IN ($marks)", $part);
            Db::exec("DELETE FROM {link} WHERE source IN ($marks) OR target IN ($marks)", array_merge($part, $part));
            Db::exec("DELETE FROM {history} WHERE thing IN ($marks)", $part);
            Db::exec("DELETE FROM {notice} WHERE thing IN ($marks) OR person IN ($marks)", array_merge($part, $part));
        });
        foreach ($part as $id) { Thing::known($id, false); }
        if ($tags) { Tag::count($tags); }
    }
};
