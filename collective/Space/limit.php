<?php
namespace Collective;

/**
 * Returns who can see at most what is in a space: "everyone", "members" (everyone who has signed in) or "place" (only those
 * who have joined it). Nobody sees what is in a space that they cannot find.
 *
 *     make('space', ['title' => 'Open'])->limit()  →  'everyone'
 *     make('space', ['title' => 'Inside', 'contents' => 'members'])->limit()  →  'members'
 *     make('space', ['title' => 'Secret', 'audience' => 'place'])->limit()  →  'place'
 */
return function (Space $space): string {
    if ($space->contents === 'insiders' || ! in_array($space->audience, ['', 'everyone', 'members'], true)) { return 'place'; }
    return ($space->contents ?: Network::audience()) === 'members' || $space->audience === 'members' ? 'members' : 'everyone';
};
