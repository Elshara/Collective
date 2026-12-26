<?php
namespace Collective;

/**
 * Says what the list shows and leads to it: a list is changed where people see it, not in a form.
 *
 *     $html = (string) (new Field('view', ['type' => 'view']))->input(['kinds' => ['photo'], 'sort' => 'newest', 'display' => 'cards'], 'view');
 *     [str_contains($html, '<p>Photos · Newest · Cards</p>'), str_contains($html, '&quot;photo&quot;'), str_contains($html, '<textarea')]  →  [true, true, false]
 *     str_contains((string) (new Field('view', ['type' => 'view']))->input(null, 'view'), 'Keep as a view')  →  true
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    $facts = is_string($value) ? (array) json_decode($value, true) : (array) $value;
    $kinds = array_filter(array_map(static fn ($kind) => is_string($kind) ? Kinds::find($kind)?->called('Many') : null, (array) ($facts['kinds'] ?? [])));
    $count = count((array) ($facts['where'] ?? []));
    $says = array_filter([implode(', ', $kinds) ?: ($facts ? t('Everything') : ''), $count ? Text::count($count, 'one condition', '{n} conditions') : '', ($sort = Measures::find((string) ($facts['sort'] ?? ''))) ? t((string) $sort->title) : '', ($display = Displays::find((string) ($facts['display'] ?? ''))) ? t((string) $display->title) : '']);
    unset($attributes['required']);
    return Html::join([Html::input($attributes, ['type' => 'hidden', 'value' => $facts ? (string) json_encode($facts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '']), $says ? Html::p(implode(' · ', $says)) : null,
        Html::p(['class' => 'help'], t('To change it, open the list, set it the way you like it, and choose “Keep as a view” under “Filter”.'))]);
};
