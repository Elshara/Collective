<?php
namespace Collective;

/**
 * Says what a list shows: its formats, conditions, order and display.
 *
 *     $field = new Field('view', ['type' => 'view']);
 *     $field->text(['kinds' => ['photo'], 'sort' => 'newest', 'display' => 'cards'])  →  'Photos · Newest · Cards'
 *     [$field->text(['sort' => 'best']), $field->text(null)]  →  ['Everything · Best', '']
 */
return function (Field $field, mixed $value): string {
    $facts = is_string($value) ? (array) json_decode($value, true) : (array) $value;
    if (! $facts) { return ''; }
    $kinds = array_filter(array_map(static fn ($kind) => is_string($kind) ? Kinds::find($kind)?->called('Many') : null, (array) ($facts['kinds'] ?? [])));
    $count = count((array) ($facts['where'] ?? []));
    return implode(' · ', array_filter([implode(', ', $kinds) ?: t('Everything'), $count ? Text::count($count, 'one condition', '{n} conditions') : '',
        ($sort = Measures::find((string) ($facts['sort'] ?? ''))) ? t((string) $sort->title) : '', ($display = Displays::find((string) ($facts['display'] ?? ''))) ? t((string) $display->title) : '']));
};
