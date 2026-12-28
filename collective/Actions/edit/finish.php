<?php
namespace Collective;

/**
 * Returns the last button of a draft: it is published. What others see already is finished; there, every answer counts at once.
 *
 *     Reader::find('Actions/edit', 'finish')([make('post', ['state' => 'draft'], ada())], [])['to']  →  '/do/release'
 *     Reader::find('Actions/edit', 'finish')([make('post')], [])  →  null
 *     $album = make('album', ['title' => 'Summer', 'audience' => 'friends'], ada());
 *     Reader::find('Actions/edit', 'finish')([make('photo', ['state' => 'draft', 'place' => $album->id], ada())], [])['says']  →  'Everyone who can see “Summer” can see it'
 */
return function (array $ideas, array $given): ?array {
    $idea = $ideas[0] ?? null;
    if ($idea?->state !== 'draft') { return null; }
    // Who sees it stands among the answers if somebody has chosen it; otherwise it is said here
    $isPart = $idea->place && Idea::get($idea->place)?->kind === 'page';
    return ['title' => $isPart ? t('Put it on the page') : ($idea->kind === 'action' ? t('Put it there') : t('Publish')), 'says' => $idea->audience === '' || $idea->gate ? Idea::shownTo($idea) : '', 'to' => '/do/release', 'sends' => ['about' => $idea->id],
        'besides' => [t('See how it looks') => $idea->word()->isPiece ? null : $idea->url(), t('Keep it as a template') => "/do/keep_template?about=$idea->id", t('Throw it away') => "/do/delete?about=$idea->id"]];
};
