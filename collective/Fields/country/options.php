<?php
namespace Collective;

/**
 * Returns the countries and territories of ISO 3166: code => name.
 *
 *     (new Field('country', ['type' => 'country']))->options()['FR']  →  'France'
 */
return function (Field $field): array {
    $names = array_map(static fn ($name) => t($name), require __DIR__ . '/../../Text/list/countries.php');
    asort($names, SORT_LOCALE_STRING);
    return $names;
};
