<?php
namespace Collective;

/**
 * Changes the values. Only fields that have been sent are changed.
 *
 *     $post = make('post', ['title' => 'A', 'text' => '<p>x</p>'], ada());
 *     Action::run('edit', $post, ['title' => 'B', 'text' => '<p>x</p>'], ada())->isGood()  →  true
 *     $post->title  →  'B'
 *     Action::run('edit', $post, ['title' => 'C'], ben())->isGood()  →  false
 */
return function (Thing $thing, array $values, Person $person, Outcome $outcome): void {
    $thing->set($values);
    if ($thing->state !== 'draft') { $thing->mentions(); }
    if ($thing->state === 'public' && ! in_array($thing->kind, ['person', 'message'], true)) { $thing->edited = time(); }
    $outcome->go = $thing->url();
};
