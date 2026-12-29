<?php
namespace Collective;

/**
 * Returns the entry that gives one answer at once, as it stands below its question in a menu: "do:shape_me?tone=dark". Where it stands alone, it says as well what
 * it is an answer to.
 *
 *     Person::current(ada());
 *     $dark = Action::oneAnswer(Actions::get('shape_me'), null, ['tone' => 'dark']);
 *     [$dark['title'], $dark['sends'], $dark['isNow']]  →  ['Light or dark: Dark', ['tone' => 'dark', '_alone' => 1], false]
 *     [Action::oneAnswer(Actions::get('shape_me'), null, ['tone' => 'purple']), Action::oneAnswer(Actions::get('shape_me'), null, ['title' => 'Ada'])]  →  [null, null]
 */
return function (Word $action, ?Idea $idea, array $given): ?array {
    foreach ($given as $name => $answer) {
        $asked = is_string($answer) ? Action::values($action, $idea, array_diff_key($given, [$name => 0]), [(string) $name])[$name] ?? null : null;
        foreach ($asked['holds'] ?? [] as $one) {
            if ((string) $one['sends'][$name] === $answer) { return ['title' => "$asked[title]: $one[title]", 'icon' => ($one['icon'] ?? '') ?: $asked['icon']] + $one; }
        }
    }
    return null;
};
