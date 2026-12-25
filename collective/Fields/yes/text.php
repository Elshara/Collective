<?php
namespace Collective;

/**
 * Returns "Yes" or "No".
 *
 *     (new Field('remote', ['type' => 'yes']))->text(false)  →  'No'
 */
return function (Field $field, mixed $value): string {
    return $value ? t('Yes') : t('No');
};
