<?php
namespace Collective;

/**
 * Shows the conversation: what has been said, and below it the line for writing. Without scripts, each answer is a page of its own.
 *
 *     Person::current(ada());
 *     $html = (string) Talk::show(Talk::help());
 *     [substr_count($html, '<textarea'), str_contains($html, 'role="log"')]  →  [1, true]
 */
return function (Html $said, ?Idea $draft = null, string $ask = ''): Html {
    [Talk::$draft, Talk::$ask] = [$draft, $ask];
    return Html::section(['class' => 'talk', 'data-does' => 'talk', 'aria-label' => t('Your conversation with {network}', ['network' => (string) Setting::get('name')])],
        Html::div(['class' => 'talk-log', 'role' => 'log', 'aria-live' => 'polite', 'aria-relevant' => 'additions'], $said), Talk::field());
};
