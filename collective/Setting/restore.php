<?php
namespace Collective;

/**
 * Takes back a change of settings, with what the history says about it. What somebody has changed since stays as it is.
 *
 *     Setting::set('currency', 'CHF');
 *     Setting::restore(['was' => ['currency' => 'EUR'], 'became' => ['currency' => 'CHF']]);
 *     Setting::get('currency')  →  'EUR'
 *     Setting::restore(['was' => ['currency' => 'USD'], 'became' => ['currency' => 'CHF']])  →  throws
 *     Setting::restore(['was' => ['currency' => 'USD'], 'became' => ['currency' => 'EUR']]);
 *     Setting::isSet('currency')  →  false
 */
return function (array $row): void {
    $words = static fn (mixed $value) => is_scalar($value) ? (string) $value : (string) json_encode($value);
    $became = (array) ($row['became'] ?? []);
    foreach ((array) $row['was'] as $name => $value) {
        if (! array_key_exists($name, $became) || $words(Setting::get((string) $name)) === $words($became[$name]) || $became[$name] === null && ! Setting::isSet((string) $name)) { continue; }
        throw new Problem(t('It has been changed since.'));
    }
    foreach ((array) $row['was'] as $name => $value) {
        Setting::set((string) $name, null);
        // What had not been decided is open again, and the other way round
        if ($value !== null && (array_key_exists($name, $became) && $became[$name] === null || $words(Setting::get((string) $name)) !== $words($value))) { Setting::set((string) $name, $value); }
    }
};
