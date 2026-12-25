<?php
namespace Collective;

/**
 * Returns the names of all icons.
 *
 *     isset((new Field('icon', ['type' => 'icon']))->options()['calendar'])  →  true
 */
return function (Field $field): array {
    $names = Icon::names();
    return array_combine($names, array_map(static fn ($name) => ucfirst(str_replace('-', ' ', $name)), $names));
};
