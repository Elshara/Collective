<?php
namespace Collective;

/**
 * Changes a setting. With null, it is again what it was in the beginning.
 *
 *     Setting::set('currency', 'CHF');
 *     Setting::get('currency')  →  'CHF'
 *     Setting::set('currency', null);
 *     Setting::get('currency')  →  'USD'
 */
return function (string $name, mixed $value): void {
    if (is_bool($value)) { $value = $value ? '1' : '0'; }
    if (is_array($value)) { $value = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); }
    \Collective_Settings::set((string) (Settings::find($name)?->stored ?? $name), $value);
};
