<?php
namespace Collective;

/**
 * Fields for the beginning and the end.
 *
 *     substr_count((new Field('time', ['type' => 'span']))->input(['from' => 3600], 'time'), 'type="datetime-local"')  →  2
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    $moment = static fn ($part, $title, $isNeeded) => Html::label($title, ' ', Html::input(['type' => 'datetime-local', 'name' => "{$name}[$part]", 'value' => empty($value[$part]) ? null : Time::field((int) $value[$part]), 'required' => $isNeeded]));
    return Html::div(['class' => 'span-input'], $moment('from', t('From'), (bool) $field->required), $moment('to', t('To'), false),
        Html::label(['class' => 'tick'], Html::input(['type' => 'checkbox', 'name' => "{$name}[whole]", 'value' => '1', 'checked' => ! empty($value['whole'])]), ' ', t('The whole day')));
};
