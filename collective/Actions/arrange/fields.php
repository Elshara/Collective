<?php
namespace Collective;

/**
 * Asks where something stands among the others: after which of them. Where there are many, it can be moved step by step, and so it can by a
 * program or in the terminal.
 *
 *     $album = make('album', [], ada()); $a = make('photo', ['title' => 'A', 'place' => $album->id], ada()); $b = make('photo', ['title' => 'B', 'place' => $album->id], ada());
 *     $turn = Actions::get('arrange')->fields([$b], [])['turn'];
 *     [$turn->options(), $turn->default === "after-$a->id"]  →  [['first' => 'At the beginning', "after-$a->id" => 'After “A”'], true]
 *     array_keys(Actions::get('arrange')->fields([$b], ['turn' => 'later'])['turn']->options())  →  ['first', 'earlier', 'later', 'last']
 *     make('photo', ['title' => 'Secret', 'place' => $album->id, 'audience' => 'me'], ben());
 *     Person::current(ada());
 *     count(Actions::get('arrange')->fields([$b], [])['turn']->options())  →  2
 *     Action::run('arrange', $a, ['turn' => "after-$b->id"], ada());
 *     array_slice($album->held(), 0, 2) === [$b->id, $a->id]  →  true
 */
return function (array $ideas, array $values = []): array {
    $idea = $ideas ? reset($ideas) : null;
    $steps = ['first' => 'To the beginning', 'earlier' => 'One place earlier', 'later' => 'One place later', 'last' => 'To the end'];
    $turn = ['type' => 'choice', 'title' => 'Where to?', 'ask' => 'Where does it stand?', 'required' => true];
    $holder = $idea ? Idea::get((int) (($values['in'] ?? 0) ?: $idea->place)) : null;
    $ids = $holder ? $holder->held() : [];
    // Nobody learns from it what else is there, apart from what they can see
    $others = $idea && count($ids) <= 40 ? array_filter(Idea::many(array_diff($ids, [$idea->id])), static fn ($one) => Person::current()->sees($one)) : [];
    // A program says before or after what
    if (! empty($values['before']) || ! empty($values['after'])) { return Field::list(['turn' => ['required' => false, 'options' => $steps] + $turn]); }
    if (count($ideas) !== 1 || ! $others || in_array($values['turn'] ?? '', ['earlier', 'later', 'last'], true)) { return Field::list(['turn' => ['options' => $steps] + $turn]); }
    $options = ['first' => t('At the beginning')];
    $now = 'first';
    $isBefore = true;
    foreach ($ids as $id) {
        if ($id === $idea->id) { $isBefore = false; }
        if (! isset($others[$id])) { continue; }
        $options["after-$id"] = t('After “{title}”', ['title' => $others[$id]->headline(50)]);
        if ($isBefore) { $now = "after-$id"; }
    }
    return Field::list(['turn' => ['options' => $options, 'literal' => true, 'isNow' => true, 'default' => $now] + $turn]);
};
