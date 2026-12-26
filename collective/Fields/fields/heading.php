<?php
namespace Collective;

/**
 * Says what a field is called, what goes into it, and whether it is needed or left out.
 *
 *     $field = new Field('fields', ['type' => 'fields']);
 *     (string) $field->heading(['title' => 'Minutes', 'type' => 'number', 'required' => true])  →  '<span data-says="title">Minutes</span> <span data-says="type">Number</span> <span>needed</span>'
 *     (string) $field->heading(['title' => 'Location', 'type' => 'spot', 'base' => true, 'off' => true])  →  '<span data-says="title">Location</span> <span>Location</span> <span>left out</span>'
 *     (string) $field->heading([])  →  '<span data-says="title"></span> <span data-says="type"></span> <span data-else>New field</span>'
 */
return function (Field $field, array $row): Html {
    $title = is_string($row['title'] ?? null) ? mb_strimwidth($row['title'], 0, 60, '…') : '';
    $state = ! empty($row['off']) ? t('left out') : (! empty($row['required']) ? t('needed') : '');
    return Html::join([Html::span($title, ['data-says' => 'title']), Html::span($title === '' ? '' : t((string) Fields::find(is_string($row['type'] ?? null) ? $row['type'] : 'line')?->title), empty($row['base']) ? ['data-says' => 'type'] : []),
        $state !== '' ? Html::span($state) : null, $title === '' ? Html::span($field->isInside ? t('New inner field') : t('New field'), ['data-else' => true]) : null], ' ');
};
