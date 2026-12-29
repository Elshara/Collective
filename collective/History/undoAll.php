<?php
namespace Collective;

/**
 * Takes back everything that somebody has done at once, the last first. $via is the name that all entries share, see
 * Step/mark.php. If there are many, the rest follows in the background; and what has not been done yet is not done any more.
 *
 *     $a = make('post', ['title' => 'A'], ada()); $b = make('post', ['title' => 'B'], ada()); $outcome = Action::run('tag', [$a, $b], ['add' => 'rose'], ada());
 *     [$a->tags, $b->tags, $outcome->step === History::of(['idea' => $a->id])[0]['via']]  →  [['rose'], ['rose'], true]
 *     $back = Action::run('undo', null, ['step' => $outcome->step], ada());
 *     [$a->tags, $b->tags, $back->message]  →  [null, null, 'Taken back: 2 ideas.']
 *     Action::run('undo', null, ['step' => $outcome->step], ada())->message  →  'This cannot be taken back any more.'
 *
 * Settings belong to it as well, although they are no ideas. It returns whether there was anything to take back.
 *
 *     $via = Step::mark('page'); Action::run('set_look', null, ['theme' => 'sky'], cora(), $via);
 *     [History::undoAll($via, cora(), new Outcome(Actions::get('undo'))), Setting::get('look', []), History::undoAll($via, cora(), new Outcome(Actions::get('undo')))]  →  [true, [], false]
 */
return function (string $via, Person $person, Outcome $outcome, int $before = PHP_INT_MAX, int $most = 100): bool {
    $ids = Db::column('SELECT id FROM {history} WHERE person = ? AND via = ? AND undone = 0 AND was IS NOT NULL AND action <> \'undo\' AND id < ? ORDER BY id DESC LIMIT ' . ($most + 1), [$person->id, $via, $before]);
    // A sign for what is still going on in the background, see Jobs/act.php
    if ($ids && $before === PHP_INT_MAX) { History::add($person, 'undo', null, null, null, $via); }
    $isDone = false;
    History::$together = $via;
    try {
        foreach (array_slice($ids, 0, $most) as $id) {
            try { $isDone = History::undo((int) $id, $person, $outcome) || $isDone; }
            catch (Problem $problem) { $outcome->refused[(int) Db::value('SELECT idea FROM {history} WHERE id = ?', [$id])] = $problem->getMessage(); }
        }
    } finally { History::$together = ''; }
    $outcome->done = array_values(array_unique($outcome->done));
    $outcome->step = null; // only the last one would come back
    if (count($ids) > $most) {
        $outcome->later = (int) Db::value('SELECT COUNT(*) FROM {history} WHERE person = ? AND via = ? AND undone = 0 AND was IS NOT NULL AND action <> \'undo\' AND id < ?', [$person->id, $via, $ids[$most - 1]]);
        Job::add('undo', ['via' => $via, 'person' => $person->id, 'before' => (int) $ids[$most - 1]]);
    }
    return $isDone;
};
