<?php
namespace Collective;

/**
 * Makes a button for doing something with an idea. What needs no answers happens with one click; everything else opens a
 * form.
 *
 * $look can have: inside (what is on the button), label (for people who listen; usually the button and the idea), isAlone (what
 * it is about is clear, as in a menu), class, values, isBox (it looks and sounds like a box to tick).
 *
 *     $post = make('post'); Person::current(ben());
 *     str_contains(Action::button('like', $post), '<form method="post" action="/do/like"')  →  true
 *     str_contains(Action::button('like', $post), 'aria-pressed="false"')  →  true
 *     str_contains(Action::button('like', $post), 'aria-label="Like: Post"')  →  true
 *     str_contains(Action::button('move', $post), "href=\"/do/move?about=$post->id\"")  →  true
 *
 * An action can say itself what is on its button, when its name alone would not be clear.
 *
 *     str_contains(Action::button('attach', make('album', [], ben())), 'Add something you have')  →  true
 */
return function (Word|string $action, Idea $idea, array $look = []): Html {
    $action = is_string($action) ? Actions::get($action) : $action;
    $isOn = Action::isOn($action, $idea);
    $isBox = ! empty($look['isBox']);
    $values = $look['values'] ?? [];
    $title = $action->can('says') ? $action->says($idea, $values) : $action->called($isOn && $action->back ? 'Undo' : 'Do', [], $idea);
    $inside = $look['inside'] ?? [Icon::show($action->icon), Html::span($title)];
    $label = $look['label'] ?? (empty($look['isAlone']) ? $idea->label(is_string($look['inside'] ?? null) ? $look['inside'] : $title) : null);
    $attributes = ['class' => $look['class'] ?? null, 'aria-label' => $label, 'title' => $look['title'] ?? null];
    if (! $action->quick && ! ($look['now'] ?? $action->fields === null && ! $action->confirm && ! $action->can('fields'))) { return Html::a($attributes, ['href' => "/do/$action->name?" . http_build_query(['about' => $idea->id] + $values), 'data-does' => 'ask', 'rel' => 'nofollow', 'class' => ['button', $look['class'] ?? '']], $inside); }
    return Html::form(['method' => 'post', 'action' => "/do/$action->name", 'data-does' => 'act'], Html::input(['type' => 'hidden', 'name' => 'about', 'value' => $idea->id]),
        array_map(static fn ($name, $value) => Html::input(['type' => 'hidden', 'name' => $name, 'value' => $value]), array_keys($values), $values),
        Html::button($attributes, ['role' => $isBox ? 'checkbox' : null, $isBox ? 'aria-checked' : 'aria-pressed' => $action->relation || $action->switch ? ($isOn ? 'true' : 'false') : null], $inside));
};
