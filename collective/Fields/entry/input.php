<?php
namespace Collective;

/**
 * A field in which somebody finds a function by its words. With scripts, what fits appears while they type; without, the title is enough, or the short name.
 *
 *     Person::current(ada());
 *     $field = new Field('what', ['type' => 'entry']);
 *     str_contains($field->input('page:search', 'what'), 'value="Search (page:search)"')  →  true
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    $what = is_scalar($value) ? (string) $value : '';
    $menu = Menu::at();
    $title = $what === '' ? null : $menu->means($what);
    return Html::input($attributes, ['type' => 'text', 'value' => $title === null ? $what : "$title ($what)", 'maxlength' => 400, 'autocomplete' => 'off', 'data-does' => 'choose', 'data-from' => '/part/suggest/functions', 'placeholder' => t('Type to search'),
        'data-chosen' => $title === null ? null : json_encode([['id' => $what, 'title' => $title]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
};
