<?php
namespace Collective;

/**
 * Takes back a change of settings, with what the history says about it.
 *
 *     Setting::set('currency', 'CHF');
 *     Setting::restore(['was' => '{"currency":"EUR"}']);
 *     Setting::get('currency')  →  'EUR'
 */
return function (array $row): void {
    foreach ((array) json_decode((string) $row['was'], true) as $name => $value) { Setting::set((string) $name, $value); }
};
