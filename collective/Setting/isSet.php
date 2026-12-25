<?php
namespace Collective;

/**
 * Returns whether somebody has changed a setting.
 *
 *     Setting::isSet('currency')  →  false
 *     Setting::set('currency', 'CHF');
 *     Setting::isSet('currency')  →  true
 */
return function (string $name): bool {
    return \Collective_Settings::get((string) (Settings::find($name)?->stored ?? $name)) !== null;
};
