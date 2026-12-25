<?php
namespace Collective;

/**
 * Changes settings and writes into the outcome what they were, so that the change is in the history and can be undone.
 *
 *     $outcome = new Outcome(Actions::get('configure'));
 *     Setting::change(['currency' => 'CHF', 'name' => (string) Setting::get('name')], $outcome);
 *     [$outcome->was, $outcome->became]  →  [['currency' => 'USD'], ['currency' => 'CHF']]
 */
return function (array $values, Outcome $outcome): void {
    foreach ($values as $name => $value) {
        $was = Setting::get($name);
        if ($was === $value || is_scalar($was) && is_scalar($value) && (string) $was === (string) $value) { continue; }
        $outcome->was[$name] = $was;
        $outcome->became[$name] = $value;
        Setting::set($name, $value);
    }
};
