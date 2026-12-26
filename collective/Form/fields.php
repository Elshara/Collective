<?php
namespace Collective;

/**
 * Shows fields. Those with the fact "group" are behind a heading that opens when somebody clicks it.
 *
 *     $fields = Field::list(['title' => ['title' => 'Title'], 'note' => ['title' => 'Note', 'group' => 'More']]);
 *     $html = Form::fields($fields, ['title' => 'Roses']);
 *     [str_contains($html, 'value="Roses"'), str_contains($html, '<summary>More options</summary>'), str_contains($html, '<details open')]  →  [true, true, false]
 *     str_contains(Form::fields($fields, ['note' => 'x']), '<details class="more" open>')  →  true
 *     str_contains(Form::fields($fields, [], [], 'stops[0]'), 'name="stops[0][title]"')  →  true
 */
return function (array $fields, array $values = [], array $problems = [], string $prefix = ''): Html {
    $rows = $groups = $open = [];
    foreach ($fields as $name => $field) {
        $value = $values[$name] ?? $field->default;
        $row = $field->row($value, $problems[$name] ?? '', $prefix === '' ? $name : "{$prefix}[$name]");
        if (! $field->group) { $rows[] = $row; continue; }
        $groups[$field->group][] = $row;
        if (isset($problems[$name]) || isset($values[$name]) && ! in_array($values[$name], ['', [], 0, false, $field->default], true)) { $open[$field->group] = true; }
    }
    foreach ($groups as $title => $of) { $rows[] = Html::details(['class' => 'more', 'open' => isset($open[$title])], Html::summary($title === 'More' ? t('More options') : t($title)), $of); }
    return Html::join($rows);
};
