<?php
namespace Collective;

/**
 * Gives an idea another place among the others: before or after a certain one, or a step earlier or later.
 *
 *     $album = make('album', [], ada()); $a = make('photo', ['title' => 'A', 'place' => $album->id]); $b = make('photo', ['title' => 'B', 'place' => $album->id]); $c = make('photo', ['title' => 'C', 'place' => $album->id]);
 *     $order = static fn ($in) => implode('', array_map(static fn ($id) => Idea::get($id)->title, $in->held()));
 *     Action::run('arrange', $c, ['before' => $a->id], ada());
 *     $order($album)  →  'CAB'
 *     Action::run('arrange', $c, ['turn' => 'later'], ada());
 *     $order($album)  →  'ACB'
 *     Action::run('arrange', $a, ['turn' => 'last'], ada());
 *     $order($album)  →  'CBA'
 *     Action::run('arrange', $c, ['after' => $b->id], ada());
 *     $order($album)  →  'BCA'
 *
 * What an idea only points to has its place there, whatever place it has where it is.
 *
 *     $list = make('collection', [], ada()); Link::add($list->id, 'holds', $a->id, '', 1); Link::add($list->id, 'holds', $b->id, '', 2);
 *     Action::run('arrange', $b, ['in' => $list->id, 'before' => $a->id], ada());
 *     [$order($list), $order($album)]  →  ['BA', 'BCA']
 *
 * A step earlier means: among those that stand together with it on the page.
 *
 *     $folder = make('folder', [], ada()); foreach (['A' => 'post', 'B' => 'album', 'C' => 'post'] as $title => $kind) { $all[$title] = make($kind, ['title' => $title, 'place' => $folder->id], ada()); }
 *     Action::run('arrange', $all['C'], ['turn' => 'earlier'], ada());
 *     $order($folder)  →  'CAB'
 */
return function (Idea $idea, array $values, Person $person): void {
    $holder = Idea::get((int) (($values['in'] ?? 0) ?: $idea->place));
    if (! $holder || ! $person->may('edit', $holder)) { throw new Problem(t('You cannot change this order.'), '', 403); }
    $ranks = $holder->ranks();
    $ids = array_keys($ranks);
    $at = array_search($idea->id, $ids, true);
    if ($at === false) { throw new Problem(t('It is not in here any more.')); }
    array_splice($ids, $at, 1);
    $turn = (string) ($values['turn'] ?? '');
    if (preg_match('/^after-(\d+)$/', $turn, $match)) { [$turn, $values['after']] = ['', $match[1]]; }
    $near = static fn (string $name) => array_search((int) ($values[$name] ?? 0), $ids, true);
    $to = match ($turn) { 'first' => 0, 'earlier' => $at - 1, 'later' => $at + 1, default => count($ids) };
    if ($turn === '') { $to = $near('before') !== false ? $near('before') : ($near('after') !== false ? $near('after') + 1 : count($ids)); }
    elseif ($turn === 'earlier' || $turn === 'later') {
        // Others that stand somewhere else on the page are passed over
        $alike = array_keys(array_merge(...array_values(array_filter($holder->parts(), static fn ($kinds) => isset($kinds[$idea->kind])))));
        $isPassed = static fn (int $n) => isset($ids[$n]) && ! in_array($ranks[$ids[$n]][1], $alike, true);
        while ($turn === 'earlier' && $isPassed($to)) { $to--; }
        while ($turn === 'later' && $isPassed($to - 1)) { $to++; }
        $to = max(0, min(count($ids), $to));
    }
    // Its rank lies between those of its neighbours. Where there is no room, all are counted anew
    $before = $to > 0 ? $ranks[$ids[$to - 1]][0] : null;
    $after = isset($ids[$to]) ? $ranks[$ids[$to]][0] : null;
    $rank = $before === null ? ($after ?? 2) - 1 : ($after === null ? $before + 1 : ($before + $after) / 2);
    array_splice($ids, $to, 0, [$idea->id]);
    if ($before !== null && $rank <= $before || $after !== null && $rank >= $after) { $holder->order($ids); return; }
    if ($rank == floor($rank)) { $rank = (int) $rank; }
    if ($ranks[$idea->id][2]) { if (Step::$open) { Step::connects($holder->id, 'holds', $idea->id); } Db::update('link', ['number' => $rank], ['source' => $holder->id, 'relation' => 'holds', 'target' => $idea->id]); } else { Idea::keep($idea, 'position', $rank); }
    $holder->repaint();
};
