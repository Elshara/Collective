<?php
namespace Collective;

/**
 * Makes a button for doing something with a thing. What needs no answers happens with one click; everything else opens a
 * form.
 *
 * $look can have: inside (what is on the button), label (for people who listen), class, values.
 *
 *     $post = make('post'); Person::current(ben());
 *     str_contains(Action::button('like', $post), '<form method="post" action="/do/like"')  →  true
 *     str_contains(Action::button('like', $post), 'aria-pressed="false"')  →  true
 *     str_contains(Action::button('move', $post), "href=\"/do/move?about=$post->id\"")  →  true
 */
return function (Word|string $action, Thing $thing, array $look = []): Html {
    $action = is_string($action) ? Actions::get($action) : $action;
    $isOn = Action::isOn($action, $thing);
    $title = t((string) ($isOn && $action->back ? $action->back : $action->title));
    $inside = $look['inside'] ?? [Icon::show($action->icon), Html::span($title)];
    $attributes = ['class' => $look['class'] ?? null, 'aria-label' => $look['label'] ?? (isset($look['inside']) && ! is_string($look['inside']) ? $title : null), 'title' => $look['title'] ?? null];
    if (! $action->quick && ! ($look['now'] ?? $action->fields === null && ! $action->confirm && ! $action->can('fields'))) { return Html::a($attributes, ['href' => "/do/$action->name?about=$thing->id", 'data-does' => 'ask', 'rel' => 'nofollow', 'class' => ['button', $look['class'] ?? '']], $inside); }
    return Html::form(['method' => 'post', 'action' => "/do/$action->name", 'data-does' => 'act'], Html::input(['type' => 'hidden', 'name' => 'about', 'value' => $thing->id]),
        array_map(static fn ($name, $value) => Html::input(['type' => 'hidden', 'name' => $name, 'value' => $value]), array_keys($look['values'] ?? []), $look['values'] ?? []),
        Html::button($attributes, ['aria-pressed' => $action->relation || $action->switch ? ($isOn ? 'true' : 'false') : null], $inside));
};
