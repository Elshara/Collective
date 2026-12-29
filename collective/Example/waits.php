<?php
namespace Collective;

/**
 * Says for which steps a step has to wait.
 *
 *     Kind::blank(); Person::current(olivia());
 *     $steps = Example::steps(Examples::get('forum'));
 *     [Example::waits($steps['about'], $steps), Example::waits($steps['list'], $steps)]  →  ['after step 1', 'after step 1 and 3']
 */
return function (array $step, array $steps): string {
    $numbers = array_filter(array_map(static fn ($name) => $steps[$name]['n'] ?? 0, $step['waits']));
    sort($numbers);
    return t('after step {n}', ['n' => Text::together(array_map('strval', $numbers))]);
};
