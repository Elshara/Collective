<?php
namespace Collective;

/**
 * Ends a suspension, and shows again what had been hidden with it.
 *
 *     Action::run('suspend', ben(), ['why' => 'x'], cora()); Action::run('readmit', ben(), [], cora());
 *     [ben()->state, ben()->why]  →  ['public', null]
 */
return function (Person $thing): void {
    $thing->state = 'public';
    $thing->why = $thing->until = null;
    $thing->save();
    foreach (Db::column('SELECT id FROM {thing} WHERE person = ? AND state = \'hidden\' AND id <> ?', [$thing->id, $thing->id]) as $id) {
        $post = Thing::get((int) $id);
        if ($post->why === 'suspended') { $post->state = 'public'; $post->why = null; $post->save(); }
    }
};
