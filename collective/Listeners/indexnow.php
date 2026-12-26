<?php
namespace Collective;

/** Collects the addresses of public pages that are new, changed or gone, and reports them to search engines a few minutes later. */
return ['title' => 'Tell search engines', 'order' => 40, 'hears' => static fn (string $action): bool => in_array($action, ['publish', 'publish_directly', 'approve', 'edit', 'delete', 'restore', 'move', 'reply'], true),
    'do' => static function (array $what): void {
        if (! Setting::get('indexnow') || Setting::get('privacy') === 'members' || ! Network::isPublic()) { return; }
        $thing = Thing::get((int) $what['thing']);
        if ($thing && $thing->parent) { $thing = Thing::get($thing->root ?: $thing->parent); } // a new answer changes the page of the question
        if (! $thing || ! Thing::isFindable($thing) && $thing->state !== 'deleted' || $thing->audience !== 'everyone') { return; }
        $waiting = (array) json_decode((string) \Collective_Settings::get('indexnow.waiting'), true);
        \Collective_Settings::set('indexnow.waiting', json_encode(array_slice(array_values(array_unique([...$waiting, $thing->url()])), -5000)));
        if (! Job::planned('indexnow')) { Job::add('indexnow', [], 600); }
    }];
