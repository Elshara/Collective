<?php
namespace Collective;

/**
 * Changes settings and writes into the outcome what they were, so that the change is in the history and can be undone. What somebody has
 * chosen counts as decided, even if it is what it was: it is not asked again.
 *
 *     $outcome = new Outcome(Actions::get('configure'));
 *     Setting::change(['currency' => 'CHF', 'name' => (string) Setting::get('name')], $outcome);
 *     [$outcome->was, $outcome->became]  →  [['currency' => 'USD'], ['currency' => 'CHF']]
 *     $outcome->said = ['joining'];
 *     Setting::change(['joining' => 'everyone'], $outcome);
 *     [Setting::isSet('joining'), $outcome->was['joining'], $outcome->became['joining']]  →  [true, null, 'everyone']
 */
return function (array $values, Outcome $outcome): void {
    foreach ($values as $name => $value) {
        $was = Setting::get($name);
        $isSame = $was === $value || is_scalar($was) && is_scalar($value) && (string) $was === (string) $value;
        $isDecided = $isSame && $value !== null && in_array($name, $outcome->said, true) && ! Setting::isSet($name);
        if ($isSame && ! $isDecided) { continue; }
        $outcome->was[$name] = $isDecided ? null : $was;
        $outcome->became[$name] = $value;
        Setting::set($name, $value);
    }
};
