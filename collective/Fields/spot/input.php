<?php
namespace Collective;

/**
 * A field for the address, and two for its place on the map, which a button fills in.
 *
 *     substr_count((new Field('spot', ['type' => 'spot']))->input(['address' => 'Rome'], 'spot'), '<input')  →  3
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    $input = static fn ($part, $title, $size) => Html::label(Html::span($title, ['class' => $part === 'address' ? 'spoken' : '']), ' ', Html::input(['type' => 'text', 'name' => "{$name}[$part]", 'value' => $value[$part] ?? '', 'size' => $size, 'maxlength' => 250, 'placeholder' => $part === 'address' ? t('Address or name of the place') : null, 'inputmode' => $part === 'address' ? null : 'decimal']));
    return Html::div(['class' => 'spot-input', 'data-does' => 'spot'], $input('address', t('Address'), 40), Html::details(['open' => ! empty($value['latitude'])], Html::summary(t('Place on the map')), $input('latitude', t('Latitude'), 10), $input('longitude', t('Longitude'), 10)));
};
