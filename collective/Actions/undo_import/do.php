<?php
namespace Collective;

/**
 * Puts everything that came with an import into the bin, gives back its old state to what the import has changed, and forgets
 * where it was, so that it can be imported anew.
 *
 *     Person::current(ada());
 *     $import = make('import')->bring([[archive(['a.md' => '# A', 'b.md' => '# B'])->path, 'x.zip']])->look()->start(['kinds' => ['article' => 'article']])->work(5);
 *     $a = Thing::written('A');
 *     Action::run('undo_import', $import, [], ada());
 *     [$a->state, $import->stage, $import->earlier('a.md')]  →  ['deleted', 'undone', null]
 *     $import->start(['kinds' => ['article' => 'article']])->work(5)->counts  →  ['made' => 2]
 *     $changing = make('import')->bring([[archive(['a.md' => '# Other'])->path, 'x.zip']])->look()->start(['kinds' => ['article' => 'article'], 'again' => 'replace'])->work(5);
 *     $title = Thing::get($import->earlier('a.md')->id)->title;
 *     Action::run('undo_import', $changing, [], ada());
 *     [$changing->counts, $title, Thing::get($import->earlier('a.md')->id)->title]  →  [['replaced' => 1], 'Other', 'A']
 */
return function (Thing $import, array $values, Person $person, Outcome $outcome): void {
    $ids = array_map('intval', Db::column('SELECT t.id FROM {thing_value} v JOIN {thing} t ON t.id = v.thing WHERE v.field = \'came\' AND v.number = ? AND t.kind <> \'person\' AND t.state <> \'deleted\' ORDER BY t.parent, t.id', [$import->id]));
    if ($ids) { Action::run('delete', $ids, [], $person, 'import'); }
    foreach (array_chunk($ids, 500) as $part) { Db::exec('DELETE FROM {thing_value} WHERE field = \'was\' AND thing IN (' . Db::marks($part) . ')', $part); }
    foreach (Db::column('SELECT id FROM {history} WHERE via = ? AND action = \'edit\' AND undone = 0 ORDER BY id DESC', ["import $import->id"]) as $entry) { History::undo((int) $entry, $import->author()); }
    Db::exec('DELETE FROM {link} WHERE data LIKE ?', ['%"came":' . $import->id . '}%']); // likes and memberships of people who were here before
    $import->stage = 'undone';
    $import->every = $import->next = null;
    $outcome->go = $import->url();
};
