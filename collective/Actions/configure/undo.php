<?php
namespace Collective;

/**
 * The settings are again as they were.
 *
 *     Setting::set('currency', 'CHF');
 *     Actions::get('configure')->undo(null, ['was' => '{"currency":"EUR"}'], cora());
 *     Setting::get('currency')  →  'EUR'
 */
return function (?Thing $thing, array $row, Person $person): void {
    Setting::restore($row);
};
