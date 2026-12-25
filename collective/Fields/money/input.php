<?php
namespace Collective;

/**
 * An amount and its currency.
 *
 *     str_contains((new Field('price', ['type' => 'money']))->input(['amount' => '12.50', 'currency' => 'EUR'], 'price'), 'name="price[amount]" value="12.50"')  →  true
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    $id = $attributes['id'] ?? Field::id($name);
    $currency = $value['currency'] ?? $field->currency ?? Money::usual();
    $amount = static fn ($part, $title) => Html::label(Html::span($title, ['class' => 'spoken']), Html::input(['type' => 'text', 'inputmode' => 'decimal', 'id' => "$id-$part", 'name' => "{$name}[$part]", 'value' => $value[$part] ?? '', 'size' => 9, 'maxlength' => 30, 'placeholder' => $part === 'to' ? t('to') : ($field->range ? t('from') : null)]));
    return Html::div(['class' => 'money-input'], $amount('amount', $field->range ? t('from') : t('Amount')), $field->range ? $amount('to', t('to')) : null,
        Html::label(Html::span(t('Currency'), ['class' => 'spoken']), Html::select(['name' => "{$name}[currency]"], array_map(static fn ($code, $title) => Html::option($code, ['value' => $code, 'title' => $title, 'selected' => $code === $currency]), array_keys(Money::currencies($currency)), Money::currencies($currency)))));
};
