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
return function (Idea $idea, array $values, Person $person, Outcome $outcome): void {
    $idea->set($values);
    if ($idea->_open) { $idea->_open = array_values(array_diff($idea->_open, $outcome->said)) ?: null; }
    if ($idea->state !== 'draft') { $idea->mentions(); }
    if ($idea->state === 'public' && ! in_array($idea->kind, ['person', 'message'], true)) { $idea->edited = time(); }
    if ($idea->state === 'draft') { $outcome->message = t('Kept.'); }
    $outcome->go = $idea->url();
};
