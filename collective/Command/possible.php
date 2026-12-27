<?php
namespace Collective;

/**
 * Returns the actions that somebody can do by a command or with a program: those that are allowed in general, and those that
 * are allowed with ideas of one's own. Name => Word.
 *
 *     $names = array_keys(Command::possible(ada()));
 *     [in_array('like', $names), in_array('edit', $names), in_array('configure', $names), in_array('sign_in', $names)]  →  [true, true, false, false]
 */
return function (?Person $person = null): array {
    $person ??= Person::current();
    $own = $person->id ? Idea::make('post', [], $person) : null;
    return array_filter(Actions::all(), static fn ($action) => $action->name !== 'any' && ! $action->inPerson && ($action->can('do') || $action->relation) && ($person->may($action->name) || $own && $person->may($action->name, $own)));
};
