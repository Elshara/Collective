<?php
namespace Collective;

/**
 * One thing says where it stands; the order is changed by many of them.
 *
 *     $album = make('album', [], ada()); $photo = make('photo', ['title' => 'A', 'place' => $album->id], ada());
 *     Actions::get('arrange')->says($photo, [])  →  'Where it stands'
 */
return static fn (Idea $idea, array $values): string => t('Where it stands');
