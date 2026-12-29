<?php
namespace Collective;

/**
 * Returns the address of the list of everything of one kind, if whoever looks at the page can open it. Otherwise nothing.
 *
 *     Person::current(ada());
 *     [Kind::leads(Kinds::get('event')), Kind::leads(Kinds::get('person'))]  →  ['/events', '/people']
 *     Action::run('switch_kind', null, ['kind' => 'event', 'state' => 'off'], cora());
 *     Kind::leads(Kinds::get('event'))  →  null
 */
return function (Word $kind): ?string {
    return (! Kind::isFormat($kind) || Kind::isOn($kind)) && Person::current()->may('see', $kind->name) && Page::opens("/$kind->address") ? "/$kind->address" : null;
};
