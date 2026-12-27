<?php
namespace Collective;

/**
 * Keeps in mind that something about a draft has been left out on purpose: then it is not asked again.
 *
 *     $draft = make('event', ['title' => 'Tea', 'state' => 'draft'], ada());
 *     Actions::get('edit')->leave([$draft], 'text'); Actions::get('edit')->leave([$draft], 'text');
 *     Idea::get($draft->id)->_left  →  ['text']
 */
return function (array $ideas, string $name): void {
    foreach ($ideas as $idea) {
        if ($idea->state !== 'draft' || in_array($name, (array) $idea->_left, true)) { continue; }
        $idea->_left = [...(array) $idea->_left, $name];
        $idea->save();
    }
};
