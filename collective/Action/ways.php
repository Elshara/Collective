<?php
namespace Collective;

/**
 * Returns where people can go on after an action: to have a look at what has been made or changed, and to what often comes
 * next. The fact "next" of an action names it. Each way has a title and an address; "asks" says that a dialog can open there.
 *
 *     $post = make('post', ['title' => 'Roses'], ben()); Person::current(ada());
 *     Action::ways(Action::run('save', $post))  →  [['title' => 'Add to …', 'address' => "/do/collect?about=$post->id", 'asks' => true]]
 *     $list = make('collection', ['title' => 'Best of'], ada());
 *     Action::ways(Action::run('collect', $post, ['into' => [$list->id]]))  →  [['title' => 'Have a look', 'address' => $list->url(), 'asks' => false]]
 *     Action::ways(Action::run('save', $post))  →  []
 */
return function (Outcome $outcome): array {
    $ways = [];
    $look = $outcome->made?->id ? $outcome->made : $outcome->see;
    if ($look) { $ways[] = ['title' => t('Have a look'), 'address' => $look->url(), 'asks' => false]; }
    $next = $outcome->action->next && $outcome->isGood() && count($outcome->done) === 1 ? Actions::find((string) $outcome->action->next) : null;
    $idea = $next ? Idea::get($outcome->done[0]) : null;
    // After something has been taken back, nothing follows
    if ($idea && (! $outcome->action->back || Action::isOn($outcome->action, $idea)) && Action::fits($next, $idea)) { $ways[] = ['title' => $next->called('Do', [], $idea), 'address' => "/do/$next->name?about=$idea->id", 'asks' => true]; }
    return $ways;
};
