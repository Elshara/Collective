<?php
namespace Collective;

/**
 * Returns who sees something if nobody has said so: visitors only where the network is open to everyone. Where each thing says it for
 * itself, nothing is published before somebody has chosen it, so this is for what the program makes by itself.
 *
 *     Network::audience()  →  'everyone'
 *     Setting::set('privacy', 'chosen');
 *     [Network::audience(), make('tag', ['name' => 'roses'])->audience]  →  ['members', 'members']
 */
return function (): string {
    return Setting::get('privacy') === 'everyone' ? 'everyone' : 'members';
};
