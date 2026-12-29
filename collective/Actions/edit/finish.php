<?php
namespace Collective;

/**
 * Returns the last button of a draft: it is published. What others see already is finished; there, every answer counts at once.
 *
 *     Reader::find('Actions/edit', 'finish')([make('post', ['state' => 'draft'], ada())], [])['to']  →  '/do/release'
 *     Reader::find('Actions/edit', 'finish')([make('post')], [])  →  null
 *     $album = make('album', ['title' => 'Summer', 'audience' => 'friends'], ada());
 *     Reader::find('Actions/edit', 'finish')([make('photo', ['state' => 'draft', 'place' => $album->id], ada())], [])['says']  →  'Everyone who can see “Summer” can see it'
 *
 * What only its author can see is not published, but kept; and a kind can have words of its own, such as those for a button.
 *
 *     $title = static fn (string $kind, array $values) => Reader::find('Actions/edit', 'finish')([make($kind, ['state' => 'draft'] + $values, ada())], [])['title'];
 *     [$title('post', []), $title('post', ['audience' => 'me']), $title('toolbar', ['stands' => 'top'])]  →  ['Publish', 'Keep it', 'Put it there']
 */
return function (array $ideas, array $given): ?array {
    $idea = $ideas[0] ?? null;
    if ($idea?->state !== 'draft') { return null; }
    // Who sees it stands among the answers if somebody has chosen it; otherwise it is said here
    $isPart = $idea->place && Idea::get($idea->place)?->kind === 'page';
    $isFixed = (bool) (Field::askedIn($idea->kind, $idea->place ? Idea::get($idea->place) : null, $idea->data + $idea->row())['audience']->isFixed ?? false);
    $title = match (true) { $isPart => t('Put it on the page'), (bool) $idea->word()->ready => t((string) $idea->word()->ready), $idea->audience === 'me' => t('Keep it'), default => t('Publish') };
    return ['title' => $title, 'says' => $idea->audience === '' || $idea->gate || $isFixed ? Idea::shownTo($idea) : '', 'to' => '/do/release', 'sends' => ['about' => $idea->id],
        'besides' => [t('See how it looks') => $idea->word()->isPiece ? null : $idea->url(), t('Keep it as a template') => "/do/keep_template?about=$idea->id", t('Throw it away') => "/do/delete?about=$idea->id"]];
};
