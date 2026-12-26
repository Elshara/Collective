<?php
namespace Collective;

/**
 * Puts everything that came with an import into the bin, and forgets where it was, so that it can be imported anew.
 *
 *     Person::current(ada());
 *     $import = make('import')->bring([[archive(['a.md' => '# A', 'b.md' => '# B'])->path, 'x.zip']])->look()->start(['kinds' => ['article' => 'article']])->work(5);
 *     $a = Thing::written('A');
 *     Action::run('undo_import', $import, [], ada());
 *     [$a->state, $import->stage, $import->earlier('a.md')]  →  ['deleted', 'undone', null]
 *     $import->start(['kinds' => ['article' => 'article']])->work(5)->counts  →  ['made' => 2]
 */
return function (Thing $import, array $values, Person $person, Outcome $outcome): void {
    $ids = array_map('intval', Db::column('SELECT t.id FROM {thing_value} v JOIN {thing} t ON t.id = v.thing WHERE v.field = \'came\' AND v.number = ? AND t.kind <> \'person\' AND t.state <> \'deleted\' ORDER BY t.parent, t.id', [$import->id]));
    if ($ids) { Action::run('delete', $ids, [], $person, 'import'); }
    foreach (array_chunk($ids, 500) as $part) { Db::exec('DELETE FROM {thing_value} WHERE field = \'was\' AND thing IN (' . Db::marks($part) . ')', $part); }
    $import->stage = 'undone';
    $import->every = $import->next = null;
    $outcome->go = $import->url();
};
