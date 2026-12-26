<?php
namespace Collective;

/**
 * A field for finding a thing by its name. Its number works as well.
 *
 *     str_contains((new Field('about', ['type' => 'thing', 'kinds' => ['photo']]))->input(null, 'about'), 'data-from="/api/suggest/things?kinds=photo"')  →  true
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    $chosen = Thing::many(array_filter((array) $value, 'is_numeric'));
    $isPerson = $field->type()->is('person') || $field->type()->is('people');
    $shown = implode(', ', array_map(static fn ($thing) => $isPerson ? "@$thing->name" : $thing->headline(60) . " #$thing->id", $chosen));
    return Html::input($attributes, ['type' => 'text', 'value' => $shown, 'maxlength' => 2000, 'autocomplete' => 'off', 'data-does' => 'choose', 'data-many' => $field->many ? 'yes' : null, 'data-chosen' => $chosen ? json_encode(array_values(array_map(static fn ($thing) => Suggest::row($thing), $chosen)), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
        'data-from' => $isPerson ? '/api/suggest/people' : '/api/suggest/things' . ($field->kinds ? '?kinds=' . implode(',', (array) $field->kinds) : ''), 'placeholder' => $isPerson ? t('Name of a person') : t('Type to search')]);
};
