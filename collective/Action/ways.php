<?php
namespace Collective;

/**
 * Returns where people can go on after an action: to have a look at what has been made or changed, to what often comes next,
 * or back to how it was. The fact "next" of an action names what comes next; as a function it returns the name and the idea,
 * see Actions/tick/next.php. Each way has a title and an address; "asks" says that a dialog can open there, and "sends" that
 * it can be done at once.
 *
 *     $post = make('post', ['title' => 'Roses'], ben()); Person::current(ada());
 *     Action::ways(Action::run('save', $post))  →  [['title' => 'Add to …', 'address' => "/do/collect?about=$post->id", 'asks' => true]]
 *     $list = make('collection', ['title' => 'Best of'], ada()); $outcome = Action::run('collect', $post, ['into' => [$list->id]]);
 *     Action::ways($outcome)  →  [['title' => 'Have a look', 'address' => $list->url(), 'asks' => false], ['title' => 'Undo', 'address' => '/do/undo', 'asks' => false, 'sends' => ['step' => $outcome->step]]]
 *     Action::ways(Action::run('save', $post))  →  []
 *     $project = make('project', ['title' => 'Pond'], ada()); $step = make('step', ['title' => 'Dig', 'place' => $project->id], ada());
 *     Action::ways(Action::run('tick', $step))[0]  →  ['title' => 'Mark as done: Pond', 'address' => '/do/tick', 'asks' => false, 'sends' => ['about' => $project->id, 'state' => 'on']]
 *
 * With $isSeen, people have it before their eyes already.
 *
 *     array_column(Action::ways(Action::run('publish', null, ['kind' => 'post', 'text' => 'Hello']), true), 'title')  →  ['Undo']
 */
return function (Outcome $outcome, bool $isSeen = false): array {
    $ways = [];
    $look = $outcome->made?->id ? $outcome->made : $outcome->see;
    if ($look && ! $isSeen) { $ways[] = ['title' => t('Have a look'), 'address' => $look->word()->can('goes') ? $look->word()->goes($look) : $look->url(), 'asks' => false]; }
    $action = $outcome->action;
    $done = $outcome->isGood() && count($outcome->done) === 1 ? Idea::get($outcome->done[0]) : null;
    // After something has been switched off, nothing follows
    if ($done && (! $action->relation && ! $action->switch || Action::isOn($action, $done))) {
        [$name, $idea] = ($action->can('next') ? $action->next($done) : ($action->next ? [$action->next, $done] : null)) ?? ['', null];
        $next = $idea ? Actions::find((string) $name) : null;
        if ($next && Action::fits($next, $idea)) {
            $title = $idea === $done ? $next->called('Do', [], $idea) : $idea->label($next->called('Do', [], $idea));
            $ways[] = $next->quick ? ['title' => $title, 'address' => "/do/$next->name", 'asks' => false, 'sends' => ['about' => $idea->id] + ($next->relation || $next->switch ? ['state' => 'on'] : [])]
                : ['title' => $title, 'address' => "/do/$next->name?about=$idea->id", 'asks' => true];
        }
    }
    $isTaken = $action->name === 'undo' && is_int($outcome->step) && History::taken(History::of(['id' => $outcome->step], 1)[0]) !== '';
    if ($outcome->step !== null) { $ways[] = ['title' => $isTaken ? t('Do it again') : t('Undo'), 'address' => '/do/undo', 'asks' => false, 'sends' => ['step' => $outcome->step]]; }
    return $ways;
};
