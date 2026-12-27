<?php
namespace Collective;

/**
 * Which list is shown: one of those that there are. What has been kept stays the first of them.
 *
 *     $html = (string) (new Field('view', ['type' => 'view']))->input(['kinds' => ['photo'], 'sort' => 'newest', 'display' => 'cards'], 'view');
 *     [str_contains($html, 'Photos · Newest · Cards'), str_contains($html, '&quot;photo&quot;'), str_contains($html, 'value="/people"')]  →  [true, true, true]
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    $facts = is_string($value) ? (array) json_decode($value, true) : (array) $value;
    $now = $facts ? Html::option($field->text($facts), ['value' => (string) json_encode($facts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'selected' => true]) : Html::option(t('Choose a list'), ['value' => '']);
    $lists = $field->options();
    return Html::select($attributes, $now, array_map(static fn ($address, $title) => Html::option($title, ['value' => $address]), array_keys($lists), $lists));
};
