<?php
namespace Collective;

/**
 * Makes one thing of several. The others lead to it from then on.
 *
 *     $a = make('post', ['title' => 'A', 'text' => '<p>a</p>', 'tags' => ['x'], 'created' => 5], ada()); $b = make('post', ['title' => 'B', 'text' => '<p>b</p>', 'tags' => ['y'], 'created' => 9], ada());
 *     Action::run('reply', $b, ['text' => 'c'], ben()); Link::add(cora()->id, 'likes', $b->id);
 *     $outcome = Action::run('merge', [$b, $a], ['texts' => '1'], ada());
 *     [$a->text, $a->tags, $a->replies, $a->reactions]  →  ['<p>a</p><p>b</p>', ['x', 'y'], 1, 1]
 *     [$b->state, $b->moved === $a->id, $outcome->go === $a->url()]  →  ['deleted', true, true]
 */
return function (array $things, array $values, Person $person, Outcome $outcome): void {
    if (count($things) < 2) { throw new Problem(t('Please choose at least two.')); }
    if (count(array_unique(array_map(static fn ($thing) => $thing instanceof Space, $things))) > 1) { throw new Problem(t('A space and a post cannot be merged.')); }
    usort($things, static fn ($a, $b) => [$a->created, $a->id] <=> [$b->created, $b->id]);
    $into = $things[0];
    foreach ($things as $thing) { if ($thing->id === (int) ($values['into'] ?? 0)) { $into = $thing; } }
    foreach ($things as $thing) { if ($thing !== $into) { Thing::absorb($into, $thing, ! empty($values['texts'])); } }
    $into->save();
    $into->recount();
    $outcome->made = $into;
    $outcome->go = $into->url();
};
