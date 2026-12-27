<?php
namespace Collective;

/**
 * Returns the last button of a draft: it is published. What others see already is finished; there, every answer counts at once.
 *
 *     Reader::find('Actions/edit', 'finish')([make('post', ['state' => 'draft'], ada())], [])['to']  →  '/do/release'
 *     Reader::find('Actions/edit', 'finish')([make('post')], [])  →  null
 */
return function (array $ideas, array $given): ?array {
    $idea = $ideas[0] ?? null;
    if ($idea?->state !== 'draft') { return null; }
    return ['title' => t('Publish'), 'to' => '/do/release', 'sends' => ['about' => $idea->id],
        'besides' => [t('See how it looks') => $idea->url(), t('Keep it as a template') => "/do/keep_template?about=$idea->id", t('Throw it away') => "/do/delete?about=$idea->id"]];
};
