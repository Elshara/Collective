<?php
namespace Collective;

/**
 * Suspends a person.
 *
 *     $post = make('post', [], ben());
 *     Action::run('suspend', ben(), ['why' => 'Advertising', 'posts' => '1'], cora());
 *     [ben()->state, ben()->why, Thing::get($post->id)->state, ben()->rank()]  →  ['hidden', 'Advertising', 'hidden', ['visitor']]
 *     Action::run('readmit', ben(), [], cora());
 *     [ben()->state, Thing::get($post->id)->state]  →  ['public', 'public']
 */
return function (Person $thing, array $values): void {
    $thing->state = 'hidden';
    $thing->why = $values['why'] ?? null;
    $thing->until = $values['until'] ?? null;
    $thing->save();
    Session::endOthers($thing->name);
    if (! empty($values['posts'])) {
        foreach (Db::column('SELECT id FROM {thing} WHERE person = ? AND state = \'public\' AND id <> ?', [$thing->id, $thing->id]) as $id) { $post = Thing::get((int) $id); $post->state = 'hidden'; $post->why = 'suspended'; $post->save(); }
    }
};
