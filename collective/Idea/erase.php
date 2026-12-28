<?php
namespace Collective;

/**
 * Removes an idea for good, with its answers, its links and its history. The action "delete" only sets it aside, so that
 * it can be restored; this is what happens to it later.
 *
 *     $post = make('post', ['title' => 'Roses']); $id = $post->id;
 *     make('comment', ['parent' => $id, 'text' => 'Nice']);
 *     $post->erase();
 *     Idea::get($id)  →  null
 *     (int) Db::value('SELECT COUNT(*) FROM {idea} WHERE root = ?', [$id])  →  0
 */
return function (Idea $idea): void {
    if (! $idea->id) { return; }
    // What stood only there goes with it. Everything else stays with those who have made it, and nobody else sees it
    foreach (Db::column('SELECT id FROM {idea} WHERE place = ? AND parent = 0 AND id <> ?', [$idea->id, $idea->id]) as $id) {
        $one = Idea::get((int) $id);
        if ($one?->word()->isPiece) { $one->erase(); } elseif ($one) { [$one->place, $one->gate, $one->audience] = [0, 0, 'me']; $one->save(); }
    }
    if ($idea->kind === 'action') { Db::exec('DELETE FROM {link} WHERE relation = ?', ["n$idea->id"]); } // what the button has remembered
    $ids = array_map('intval', array_merge([$idea->id], Db::column('SELECT id FROM {idea} WHERE root = ? OR parent = ?', [$idea->id, $idea->id])));
    foreach (array_chunk($ids, 200) as $part) {
        $marks = Db::marks($part);
        $tags = Db::column("SELECT DISTINCT text FROM {idea_value} WHERE field = 'tags' AND idea IN ($marks)", $part);
        Db::transaction(static function () use ($part, $marks) {
            Db::exec("DELETE FROM {idea} WHERE id IN ($marks)", $part);
            Db::exec("DELETE FROM {idea_value} WHERE idea IN ($marks)", $part);
            Db::exec("DELETE FROM {idea_search} WHERE idea IN ($marks)", $part);
            Db::exec("DELETE FROM {link} WHERE source IN ($marks) OR target IN ($marks)", array_merge($part, $part));
            Db::exec("DELETE FROM {history} WHERE idea IN ($marks)", $part);
            Db::exec("DELETE FROM {notice} WHERE idea IN ($marks) OR person IN ($marks)", array_merge($part, $part));
        });
        foreach ($part as $id) { Idea::known($id, false); }
        if ($tags) { Tag::count($tags); }
    }
};
