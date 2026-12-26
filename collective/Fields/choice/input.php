<?php
namespace Collective;

/**
 * A list to choose from.
 *
 *     (new Field('size', ['type' => 'choice', 'options' => ['s' => 'Small', 'l' => 'Large'], 'required' => true]))->input('l', 'size')  →  '<select><option value="s">Small</option><option value="l" selected>Large</option></select>'
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    $options = $field->options();
    if ($field->grows) {
        // People may add answers that are not in the list yet
        $list = ($attributes['id'] ?? Field::id($name)) . '-list';
        return Html::join([Html::input($attributes, ['type' => 'text', 'value' => $value, 'maxlength' => $field->most ?? 100, 'list' => $list]), Html::datalist(['id' => $list], array_map(static fn ($title) => Html::option(['value' => $title]), array_values($options + Field::used($field))))]);
    }
    if (! isset($options['']) && (! $field->required || ! $value && $field->default === null)) { $options = ['' => t('–')] + $options; }
    if ($value !== null && $value !== '' && is_scalar($value) && ! isset($options[$value])) { $options[$value] = $value; }
    return Html::select($attributes, array_map(static fn ($key, $title) => Html::option($title, ['value' => (string) $key, 'selected' => (string) $key === (string) (is_scalar($value) ? $value : '')]), array_keys($options), $options));
};
