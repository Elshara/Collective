<?php
namespace Collective;

/**
 * Ends a suspension, and shows again what had been hidden with it.
 *
 *     Action::run('suspend', ben(), ['why' => 'x'], cora()); Action::run('readmit', ben(), [], cora());
 *     [ben()->state, ben()->why]  →  ['public', null]
 */
return function (Person $idea): void {
    $idea->state = 'public';
    $idea->why = $idea->until = null;
    $idea->save();
    foreach (Db::column('SELECT id FROM {idea} WHERE person = ? AND state = \'hidden\' AND id <> ?', [$idea->id, $idea->id]) as $id) {
        $post = Idea::get((int) $id);
        if ($post->why === 'suspended') { $post->state = 'public'; $post->why = null; $post->save(); }
    }
};
