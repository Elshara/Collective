<?php
namespace Collective;

/**
 * Shows the rows, and an empty one at the end. With JavaScript, rows can be added, removed and moved.
 *
 *     $field = new Field('stops', ['type' => 'rows', 'fields' => ['name' => ['title' => 'Name']]]);
 *     $html = (string) $field->input([['name' => 'Rome']], 'stops');
 *     [str_contains($html, 'name="stops[0][name]"'), str_contains($html, 'name="stops[1][name]"'), str_contains($html, 'value="Rome"')]  →  [true, true, true]
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    $rows = array_values(array_filter((array) $value, 'is_array'));
    $most = (int) $field->most;
    if (count($rows) < $most) { $rows[] = []; }
    $tools = static fn (int $n) => Html::div(['class' => 'row-tools'], Html::button(['type' => 'button', 'class' => 'round plain small-button', 'data-moves' => 'up', 'aria-label' => t('Move entry {n} up', ['n' => $n])], Icon::show('chevron-up')), Html::button(['type' => 'button', 'class' => 'round plain small-button', 'data-moves' => 'down', 'aria-label' => t('Move entry {n} down', ['n' => $n])], Icon::show('chevron-down')),
        Html::button(['type' => 'button', 'class' => 'round plain small-button', 'data-drops' => 'row', 'aria-label' => t('Remove entry {n}', ['n' => $n])], Icon::show('close')));
    return Html::div(['class' => 'rows', 'data-does' => 'rows', 'data-name' => $name, 'data-most' => $most, 'data-title' => t((string) ($field->row_title ?? 'One more'))], array_map(static fn ($row, $n) => Html::div(['class' => 'row-of', 'data-row' => true, 'role' => 'group', 'aria-label' => t('Entry {n}', ['n' => $n + 1])], Html::div(['class' => 'row-fields'], Form::fields($field->fields($row), $row, [], "{$name}[$n]")), $tools($n + 1)), $rows, array_keys($rows)));
};
