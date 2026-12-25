<?php
namespace Collective;

/**
 * This is only for the page on which people choose.
 *
 *     (new Field('notices', ['type' => 'hearing']))->text(['reply' => ['mail' => 'never']])  →  ''
 */
return function (Field $field, mixed $value): string {
    return '';
};
