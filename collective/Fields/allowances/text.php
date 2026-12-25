<?php
namespace Collective;

/**
 * Says it in words.
 *
 *     (new Field('allows', ['type' => 'allowances']))->text(['write' => 'friends'])  →  'Write a message: Friends'
 */
return function (Field $field, mixed $value): string {
    $who = ['everyone' => t('Everyone'), 'followers' => t('Followers'), 'friends' => t('Friends'), 'place' => t('Members of the space'), 'nobody' => t('Nobody')];
    return implode(', ', array_map(static fn ($name, $one) => t((string) (Actions::find($name)?->title ?? $name)) . ': ' . ($who[$one] ?? $one), array_keys((array) $value), (array) $value));
};
