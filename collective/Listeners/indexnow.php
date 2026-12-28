<?php
namespace Collective;

/** Collects the addresses of public pages that are new, changed or gone, and reports them to search engines a few minutes later. */
return ['title' => 'Tell search engines', 'order' => 40, 'hears' => static fn (string $action): bool => Happening::heard($action, ['publish', 'publish_directly', 'approve', 'edit', 'delete', 'restore', 'move', 'reply']),
    'do' => static function (array $what): void {
        if (! Setting::get('indexnow') || Network::isClosed() || ! Network::isPublic()) { return; }
        $idea = Idea::get((int) $what['idea']);
        if ($idea && $idea->parent) { $idea = Idea::get($idea->root ?: $idea->parent); } // a new answer changes the page of the question
        if ($idea && $idea->word()->isPiece) { $idea = Idea::get($idea->place); } // and so does a part of a page
        if (! $idea || ! Idea::isFindable($idea) && $idea->state !== 'deleted' || $idea->audience !== 'everyone') { return; }
        $waiting = (array) json_decode((string) \Collective_Settings::get('indexnow.waiting'), true);
        \Collective_Settings::set('indexnow.waiting', json_encode(array_slice(array_values(array_unique([...$waiting, $idea->url()])), -5000)));
        if (! Job::planned('indexnow')) { Job::add('indexnow', [], 600); }
    }];
