<?php
namespace Collective;

/**
 * Shows the buttons that somebody has built for the format of an idea, in a row of their own: above what can be done with everything, on
 * profiles, on spaces, on tiles.
 *
 *     make('action', ['title' => 'Tried', 'does' => 'keep', 'kinds' => ['post']], olivia()); $post = make('post', [], ada()); Person::current(ben());
 *     str_starts_with(Button::row($post), "<div class=\"buttons own\" data-buttons=\"$post->id\"><form")  →  true
 *     Button::row(make('event'))->isEmpty()  →  true
 */
return function (Idea $on): Html {
    $shown = $on->id ? Button::shown($on) : [];
    return $shown ? Html::div(['class' => 'buttons own', 'data-buttons' => $on->id], $shown) : Html::raw('');
};
