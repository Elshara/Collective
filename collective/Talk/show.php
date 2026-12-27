<?php
namespace Collective;

/**
 * Shows the conversation: what has been said, and beside it what is being built. The field for writing stands below every page,
 * see dock.php. Without scripts, each answer is a page of its own. $first is shown until something new comes up.
 *
 *     Person::current(ada());
 *     $html = (string) Talk::show(Talk::greet(ada()));
 *     [substr_count($html, '<textarea'), str_contains($html, 'role="log"')]  →  [0, true]
 */
return function (Html $said, ?Idea $draft = null, string $ask = '', ?Html $first = null): Html {
    [Talk::$draft, Talk::$ask] = [$draft, $ask];
    return Html::section(['class' => 'talk', 'aria-label' => t('Your conversation with {network}', ['network' => (string) Setting::get('name')])],
        Html::div(['class' => 'talk-main'], $first ? Html::div(['class' => 'talk-start'], $first) : null,
            Html::div(['class' => 'talk-log', 'role' => 'log', 'aria-live' => 'polite', 'aria-relevant' => 'additions'], $said),
            Talk::isOn() ? null : Html::div(['data-does' => 'talk', 'data-person' => Person::current()->id], Talk::field())),
        Html::div(['class' => 'talk-beside', 'data-beside' => true], $draft ? Talk::built($draft) : null));
};
