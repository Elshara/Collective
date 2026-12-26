<?php
namespace Collective;

/**
 * Returns whether a row has to stay in the list, whatever else is changed about it.
 *
 *     (new Field('stops', ['type' => 'rows']))->isKept(['name' => 'Rome'])  →  false
 */
return function (Field $field, array $row): bool {
    return false;
};
