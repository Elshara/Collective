<?php
namespace Collective;

/**
 * Shows what only this kind of idea has: the answers of a poll, the guests of an event, the pictures of an album. A script
 * replaces it after an action.
 *
 *     $poll = make('poll', ['options' => ['Red', 'Blue']]);
 *     str_starts_with(Idea::inside($poll), "<div class=\"inside\" data-inside=\"$poll->id\">")  →  true
 *     Idea::inside(make('post'))->isEmpty()  →  true
 *
 * What is to be done has its buttons here, and a project says in lists how far it has come.
 *
 *     $project = make('project', [], ada()); $step = make('step', ['place' => $project->id], ada()); make('step', ['place' => $project->id, 'done' => 3600]);
 *     str_contains(Idea::inside($project), '<progress max="2" value="1"')  →  true
 *     [Idea::inside($project, true)->isEmpty(), Idea::inside($step)->isEmpty()]  →  [true, true]
 *     Person::current(ada());
 *     [str_contains(Idea::inside($step), 'action="/do/tick"'), str_contains(Idea::inside($step), 'action="/do/help"')]  →  [true, true]
 */
return function (Idea $idea, bool $isWhole = false): Html {
    $kind = $idea->word();
    $html = $kind->can('inside') ? $kind->inside($idea, $isWhole) : Html::raw('');
    if (Kind::tick($kind)?->tick === true) {
        $buttons = array_map(static fn ($name) => Action::fits(Actions::get($name), $idea) ? Action::button($name, $idea, ['class' => 'small-button']) : null, ['tick', 'help']);
        if (array_filter($buttons)) { $html = Html::join([$html, Html::div(['class' => 'buttons'], $buttons)]); }
    } elseif (! $isWhole && ([$done, $all] = $idea->howFar()) && $all) {
        $html = Html::join([$html, Html::div(['class' => 'how-far'], Html::p($idea->amount()), Html::progress(['max' => $all, 'value' => $done, 'aria-hidden' => 'true']))]);
    }
    return $html->isEmpty() ? $html : Html::div(['class' => 'inside', 'data-inside' => $idea->id], $html);
};
