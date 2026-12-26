<?php
namespace Collective;

/**
 * Returns a setting, or what it is as long as nobody has changed it.
 *
 *     Setting::get('currency')  →  'USD'
 *     Setting::get('something', 5)  →  5
 *     Setting::set('something', ['a' => 1]);
 *     Setting::get('something')  →  ['a' => 1]
 */
return function (string $name, mixed $default = null): mixed {
    $word = Settings::find($name);
    $value = \Collective_Settings::get((string) ($word?->stored ?? $name));
    if ($value === null) { return $default ?? $word?->default; }
    if ($word?->type === 'yes') { return (bool) $value; }
    if ($word?->type === 'number') { return is_numeric($value) ? 0 + $value : $word->default; }
    if ($value !== '' && ($value[0] === '[' || $value[0] === '{') && (! $word || $word->isList || is_array($word->default))) { return json_decode($value, true) ?? $value; }
    return $value;
};
