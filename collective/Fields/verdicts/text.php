<?php
namespace Collective;

/**
 * Says it in words.
 *
 *     (new Field('rules', ['type' => 'verdicts']))->text(['pin' => 'allow'])  →  'Pin: Allowed'
 */
return function (Field $field, mixed $value): string {
    return implode(', ', array_map(static fn ($name, $verdict) => (Actions::find($name)?->called('Do') ?? $name) . ': ' . ($verdict === 'allow' ? t('Allowed') : t('Never')), array_keys((array) $value), (array) $value));
};
