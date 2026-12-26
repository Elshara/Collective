<?php
namespace Collective;

/**
 * Puts a list into a form for doing something with many ideas: mark some, or take all that have been found, choose what
 * to do. What is offered is what the person may do with this kind of ideas.
 *
 *     Person::current(cora()); make('photo', ['title' => 'Roses']); make('photo');
 *     $html = (string) (new View(['kinds' => ['photo'], 'bulk' => true, 'display' => 'table', 'size' => 1], [], '/manage/content'))->contents();
 *     [str_contains($html, 'name="about[]"'), str_contains($html, '<option value="delete">'), str_contains($html, 'name="all"')]  →  [true, true, true]
 */
return function (View $view, Html $list): Html {
    $kinds = (array) ($view->find->view['kinds'] ?? []) ?: array_keys(Kind::used());
    $in = (int) ($view->find->view['in'] ?? 0);
    $groups = [];
    foreach (Actions::all() as $name => $action) {
        if ($action->inner || $action->on === 'kind' || $action->on === 'nothing' && ! $action->page || in_array($name, ['reply', 'report', 'block', 'attend', 'vote', 'join', 'leave', 'attach'], true)) { continue; }
        if (! $in && in_array('in', (array) $action->takes, true)) { continue; }
        $of = (array) $action->kinds;
        if (! array_filter($kinds, static fn ($kind) => array_intersect(['*', $kind, Kinds::find($kind)?->group], $of))) { continue; }
        $groups[$action->group][$name] = $action;
    }
    $titles = ['manage' => 'Change', 'moderate' => 'Moderate', 'people' => 'People', 'react' => 'React', 'use' => 'Use', 'members' => 'Members', 'safety' => 'Safety'];
    $many = $view->page > 1 || count($view->find->ids($view->size() + 1)) > $view->size();
    return Html::form(['method' => 'get', 'action' => '/do', 'data-does' => 'bulk'], $list,
        Html::div(['class' => 'bulk'], Html::label(['class' => 'choice'], Html::input(['type' => 'checkbox', 'data-marks' => 'all']), Html::span(t('Mark all'), ['data-marked' => t('{n} marked')])),
            $many ? Html::label(['class' => 'choice'], Html::input(['type' => 'checkbox', 'name' => 'all', 'value' => $view->sealed()]), Text::count($view->count(), 'The one that was found', 'All {n} that were found')) : null,
            Html::input(['type' => 'hidden', 'name' => 'go', 'value' => $view->address(['page' => null])]), $in ? Html::input(['type' => 'hidden', 'name' => 'in', 'value' => $in]) : null,
            Html::label(['class' => 'grow'], Html::span(t('What to do with them'), ['class' => 'only-heard']), Html::select(['name' => 'action', 'required' => true], Html::option(t('What to do with them?'), ['value' => '']),
                array_map(static function ($group, $actions) use ($titles) { uasort($actions, static fn ($a, $b) => $a->order <=> $b->order); return Html::optgroup(['label' => t($titles[$group] ?? 'Other')], array_map(static fn ($name, $action) => Html::option($action->called('Do'), ['value' => $name]), array_keys($actions), $actions)); }, array_keys($groups), $groups))),
            Html::button(t('Go on'), ['class' => 'main-button'])));
};
