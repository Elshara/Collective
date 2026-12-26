<?php
namespace Collective;

/**
 * Makes a button for doing something with an idea. What needs no answers happens with one click; everything else opens a
 * form.
 *
 * $look can have: inside (what is on the button), label (for people who listen; usually the button and the idea), isAlone (what
 * it is about is clear, as in a menu), class, values.
 *
 *     $post = make('post'); Person::current(ben());
 *     str_contains(Action::button('like', $post), '<form method="post" action="/do/like"')  →  true
 *     str_contains(Action::button('like', $post), 'aria-pressed="false"')  →  true
 *     str_contains(Action::button('like', $post), 'aria-label="Like: Post"')  →  true
 *     str_contains(Action::button('move', $post), "href=\"/do/move?about=$post->id\"")  →  true
 */
return function (Word|string $action, Idea $idea, array $look = []): Html {
    $action = is_string($action) ? Actions::get($action) : $action;
    $isOn = Action::isOn($action, $idea);
    $title = $action->called($isOn && $action->back ? 'Undo' : 'Do', [], $idea);
    $inside = $look['inside'] ?? [Icon::show($action->icon), Html::span($title)];
    $label = $look['label'] ?? (empty($look['isAlone']) ? $idea->label(is_string($look['inside'] ?? null) ? $look['inside'] : $title) : null);
    $attributes = ['class' => $look['class'] ?? null, 'aria-label' => $label, 'title' => $look['title'] ?? null];
    if (! $action->quick && ! ($look['now'] ?? $action->fields === null && ! $action->confirm && ! $action->can('fields'))) { return Html::a($attributes, ['href' => "/do/$action->name?about=$idea->id", 'data-does' => 'ask', 'rel' => 'nofollow', 'class' => ['button', $look['class'] ?? '']], $inside); }
    return Html::form(['method' => 'post', 'action' => "/do/$action->name", 'data-does' => 'act'], Html::input(['type' => 'hidden', 'name' => 'about', 'value' => $idea->id]),
        array_map(static fn ($name, $value) => Html::input(['type' => 'hidden', 'name' => $name, 'value' => $value]), array_keys($look['values'] ?? []), $look['values'] ?? []),
        Html::button($attributes, ['aria-pressed' => $action->relation || $action->switch ? ($isOn ? 'true' : 'false') : null], $inside));
};
