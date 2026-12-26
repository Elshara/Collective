<?php
namespace Collective;

/**
 * Returns where people can go on after an action: to have a look at what has been made or changed, and to what often comes
 * next. The fact "next" of an action names it; as a function it returns the name and the idea, see Actions/tick/next.php.
 * Each way has a title and an address; "asks" says that a dialog can open there, and "sends" that it can be done at once.
 *
 *     $post = make('post', ['title' => 'Roses'], ben()); Person::current(ada());
 *     Action::ways(Action::run('save', $post))  →  [['title' => 'Add to …', 'address' => "/do/collect?about=$post->id", 'asks' => true]]
 *     $list = make('collection', ['title' => 'Best of'], ada());
 *     Action::ways(Action::run('collect', $post, ['into' => [$list->id]]))  →  [['title' => 'Have a look', 'address' => $list->url(), 'asks' => false]]
 *     Action::ways(Action::run('save', $post))  →  []
 *     $project = make('project', ['title' => 'Pond'], ada()); $step = make('step', ['title' => 'Dig', 'place' => $project->id], ada());
 *     Action::ways(Action::run('tick', $step))  →  [['title' => 'Mark as done: Pond', 'address' => '/do/tick', 'asks' => false, 'sends' => ['about' => $project->id, 'state' => 'on']]]
 */
return function (Outcome $outcome): array {
    $ways = [];
    $look = $outcome->made?->id ? $outcome->made : $outcome->see;
    if ($look) { $ways[] = ['title' => t('Have a look'), 'address' => $look->url(), 'asks' => false]; }
    $action = $outcome->action;
    $done = $outcome->isGood() && count($outcome->done) === 1 ? Idea::get($outcome->done[0]) : null;
    // After something has been taken back, nothing follows
    if (! $done || ($action->relation || $action->switch) && ! Action::isOn($action, $done)) { return $ways; }
    [$name, $idea] = ($action->can('next') ? $action->next($done) : ($action->next ? [$action->next, $done] : null)) ?? ['', null];
    $next = $idea ? Actions::find((string) $name) : null;
    if (! $next || ! Action::fits($next, $idea)) { return $ways; }
    $title = $idea === $done ? $next->called('Do', [], $idea) : $idea->label($next->called('Do', [], $idea));
    $ways[] = $next->quick ? ['title' => $title, 'address' => "/do/$next->name", 'asks' => false, 'sends' => ['about' => $idea->id] + ($next->relation || $next->switch ? ['state' => 'on'] : [])]
        : ['title' => $title, 'address' => "/do/$next->name?about=$idea->id", 'asks' => true];
    return $ways;
};
