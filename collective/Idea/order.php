<?php
namespace Collective;

/**
 * Gives what is in an idea a certain order, from the first to the last. What is not in the list stays behind it.
 *
 *     $album = make('album', [], ada()); $a = make('photo', ['place' => $album->id], ada()); $b = make('photo', ['place' => $album->id], ada()); $c = make('photo', [], ben());
 *     Link::add($album->id, 'holds', $c->id);
 *     $album->order([$c->id, $b->id]);
 *     $album->held() === [$c->id, $b->id, $a->id]  →  true
 */
return function (Idea $idea, array $ids): void {
    $ranks = $idea->ranks();
    Db::transaction(static function () use ($idea, $ids, $ranks) {
        $n = 0;
        foreach ($ids as $id) {
            if (! isset($ranks[$id])) { continue; }
            [$rank, , $isPointedTo] = $ranks[$id];
            if ($rank === (float) ++$n) { continue; }
            if ($isPointedTo) { if (Step::$open) { Step::connects($idea->id, 'holds', $id); } Db::update('link', ['number' => $n], ['source' => $idea->id, 'relation' => 'holds', 'target' => $id]); }
            elseif ($one = Idea::get($id)) { Idea::keep($one, 'position', $n); }
        }
    });
    $idea->repaint();
};
