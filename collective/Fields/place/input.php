<?php
namespace Collective;

/**
 * A list of the places in which the person can put something. With the fact "grows", any other can be entered: by its
 * address, its number or its name.
 *
 *     Person::current(ada()); $post = make('post', ['title' => 'Our trip'], ben());
 *     str_contains((new Field('place', ['type' => 'place']))->input($post->id, 'place'), ">Our trip</option>")  →  true
 *     str_contains((new Field('place', ['type' => 'place', 'grows' => true]))->input(null, 'place'), '<datalist')  →  true
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    $options = $field->options();
    $now = is_numeric($value) && (int) $value ? Thing::get((int) $value) : null;
    if ($field->grows) {
        $list = ($attributes['id'] ?? Field::id($name)) . '-list';
        unset($options['']);
        return Html::join([Html::input($attributes, ['type' => 'text', 'value' => $now ? $now->headline(80) . " #$now->id" : '', 'maxlength' => 500, 'list' => $list, 'autocomplete' => 'off', 'placeholder' => t('My page')]),
            Html::datalist(['id' => $list], array_map(static fn ($id, $title) => Html::option(['value' => "$title #$id"]), array_keys($options), $options))]);
    }
    if ($now && ! isset($options[(string) $now->id])) { $options[(string) $now->id] = $now->headline(80); }
    return Html::select($attributes, array_map(static fn ($id, $title) => Html::option($title, ['value' => (string) $id, 'selected' => (int) $id === (int) $now?->id]), array_keys($options), $options));
};
