<?php
namespace Collective;

/**
 * Says what a function is called.
 *
 *     Person::current(ada());
 *     $field = new Field('what', ['type' => 'entry']);
 *     [$field->text('page:search'), $field->text('page:nothing')]  →  ['Search', 'It does not exist any more']
 */
return function (Field $field, mixed $value): string {
    return is_scalar($value) && (string) $value !== '' ? Menu::at()->means((string) $value) ?? t('It does not exist any more') : '';
};
