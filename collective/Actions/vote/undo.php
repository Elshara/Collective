<?php
namespace Collective;

/**
 * A vote can be taken back until the poll ends.
 *
 *     $poll = make('poll', ['options' => ['A', 'B'], 'ends' => time() + 60], ben());
 *     Action::run('vote', $poll, ['choice' => '1'], ada());
 *     $row = History::of(['idea' => $poll->id])[0]; $poll->ends = time() - 1;
 *     History::undo($row['id'], ada())  →  throws
 *     $poll->ends = time() + 60;
 *     [History::undo($row['id'], ada()), Link::exists(ada()->id, 'voted', $poll->id)]  →  [true, false]
 */
return function (Idea $poll, array $row, Person $person): bool {
    if (! Action::fits(Actions::get('vote'), $poll, $person)) { throw new Problem(t('The vote is over.')); }
    return false;
};
