<?php
namespace Collective;

/** Whoever writes something together with its author. What stands on a page belongs to the page: whoever writes that can change it as well, unless somebody has kept it for themselves. */
return ['title' => 'Co-authors', 'one' => 'Co-author', 'about' => 'People who write it together with the author', 'icon' => 'users', 'order' => 11,
    'fits' => static function (Person $person, Idea $idea): bool {
        if (! $person->id) { return false; }
        $page = $idea->place && $idea->word()->group === 'building' && $idea->audience !== 'me' && $idea->state !== 'draft' ? Idea::get($idea->place) : null;
        return Link::exists($person->id, 'writes', $idea->id) || $page?->kind === 'page' && ($page->person === $person->id || Link::exists($person->id, 'writes', $page->id));
    }];
