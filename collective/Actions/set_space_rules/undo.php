<?php
namespace Collective;

/**
 * Nothing more is to be done: the space has its values back already.
 *
 *     Actions::get('set_space_rules')->undo(make('space'), [], ada())  →  null
 */
return function (?Thing $thing, array $row, Person $person): void { };
