<?php
namespace Collective;

/**
 * Returns an action by its name, as somebody has said it, or null. A button that somebody has built, and that this person cannot see, does not
 * exist for them: nothing may tell that there is one.
 *
 *     [Action::known('take-out')->name, Action::known('nonsense'), Action::known('any')]  →  ['take_out', null, null]
 *     $button = make('action', ['title' => 'Checked', 'does' => 'keep', 'kinds' => ['post'], 'audience' => 'me'], olivia());
 *     [Action::known("n$button->id", olivia())?->title, Action::known("n$button->id", ada())]  →  ['Checked', null]
 */
return function (string $name, ?Person $person = null): ?Word {
    $name = strtr($name, '-', '_');
    $action = preg_match('/^[a-z]\w*$/D', $name) && $name !== 'any' ? Actions::find($name) : null;
    return $action?->idea && ! (($button = Idea::get((int) $action->idea)) && ($person ?? Person::current())->sees($button)) ? null : $action;
};
