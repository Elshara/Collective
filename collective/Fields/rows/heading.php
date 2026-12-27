<?php
namespace Collective;

/**
 * Says in a few words what is in a row, so that a closed one can be told from the others: the first two answers. The
 * script keeps them up to date while somebody types.
 *
 *     $field = new Field('stops', ['type' => 'rows', 'fields' => ['name' => ['title' => 'Name'], 'at' => ['type' => 'time', 'title' => 'Time'], 'note' => ['title' => 'Note']]]);
 *     (string) $field->heading(['name' => 'Rome', 'at' => '9:00', 'note' => 'x'])  →  '<span data-says="name">Rome</span> <span data-says="at">9:00</span>'
 *     (string) $field->heading([])  →  '<span data-says="name"></span> <span data-says="at"></span> <span data-else>New entry</span>'
 */
return function (Field $field, array $row): Html {
    $parts = [];
    $isEmpty = true;
    foreach ($field->fields($row) as $name => $one) {
        if ($one->folds() || $one->isGroup || $one->type()->is('hidden') || $one->type()->is('yes') || count($parts) === 2) { continue; }
        $value = $row[$name] ?? null;
        $text = is_scalar($value) && $value !== '' ? mb_strimwidth(trim(preg_replace('/\s+/u', ' ', $one->text($value))), 0, 60, '…') : '';
        $parts[] = Html::span($text, ['data-says' => $name]);
        $isEmpty = $isEmpty && $text === '';
    }
    return Html::join([...$parts, $isEmpty ? Html::span(t('New entry'), ['data-else' => true]) : null], ' ');
};
