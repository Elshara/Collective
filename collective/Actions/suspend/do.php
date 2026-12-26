<?php
namespace Collective;

/**
 * Suspends a person.
 *
 *     $post = make('post', [], ben());
 *     Action::run('suspend', ben(), ['why' => 'Advertising', 'posts' => '1'], cora());
 *     [ben()->state, ben()->why, Idea::get($post->id)->state, ben()->rank()]  →  ['hidden', 'Advertising', 'hidden', ['visitor']]
 *     Action::run('readmit', ben(), [], cora());
 *     [ben()->state, Idea::get($post->id)->state]  →  ['public', 'public']
 */
return function (Person $idea, array $values): void {
    $idea->state = 'hidden';
    $idea->why = $values['why'] ?? null;
    $idea->until = $values['until'] ?? null;
    $idea->save();
    Session::endOthers($idea->name);
    if (! empty($values['posts'])) {
        foreach (Db::column('SELECT id FROM {idea} WHERE person = ? AND state = \'public\' AND id <> ?', [$idea->id, $idea->id]) as $id) { $post = Idea::get((int) $id); $post->state = 'hidden'; $post->why = 'suspended'; $post->save(); }
    }
};
