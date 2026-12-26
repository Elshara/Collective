<?php
namespace Collective;

/**
 * Makes one idea of several. The others lead to it from then on.
 *
 *     $a = make('post', ['title' => 'A', 'text' => '<p>a</p>', 'tags' => ['x'], 'created' => 5], ada()); $b = make('post', ['title' => 'B', 'text' => '<p>b</p>', 'tags' => ['y'], 'created' => 9], ada());
 *     Action::run('reply', $b, ['text' => 'c'], ben()); Link::add(cora()->id, 'likes', $b->id);
 *     $outcome = Action::run('merge', [$b, $a], ['texts' => '1'], ada());
 *     [$a->text, $a->tags, $a->replies, $a->reactions]  →  ['<p>a</p><p>b</p>', ['x', 'y'], 1, 1]
 *     [$b->state, $b->moved === $a->id, $outcome->go === $a->url()]  →  ['deleted', true, true]
 */
return function (array $ideas, array $values, Person $person, Outcome $outcome): void {
    if (count($ideas) < 2) { throw new Problem(t('Please choose at least two.')); }
    if (count(array_unique(array_map(static fn ($idea) => $idea instanceof Space, $ideas))) > 1) { throw new Problem(t('A space and a post cannot be merged.')); }
    usort($ideas, static fn ($a, $b) => [$a->created, $a->id] <=> [$b->created, $b->id]);
    $into = $ideas[0];
    foreach ($ideas as $idea) { if ($idea->id === (int) ($values['into'] ?? 0)) { $into = $idea; } }
    foreach ($ideas as $idea) { if ($idea !== $into) { Idea::absorb($into, $idea, ! empty($values['texts'])); } }
    $into->save();
    $into->recount();
    $outcome->made = $into;
    $outcome->go = $into->url();
};
