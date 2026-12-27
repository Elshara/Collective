<?php
namespace Collective;

/**
 * Shows fields. Those with the fact "group" are behind a heading that opens when somebody clicks it.
 *
 * In a list, each row has the same fields again: $prefix is what stands in front of their names, and $says the id of the
 * element that says which row it is, so that somebody who only hears the headings can tell them apart.
 *
 *     $fields = Field::list(['title' => ['title' => 'Title'], 'note' => ['title' => 'Note', 'group' => 'More']]);
 *     $html = Form::fields($fields, ['title' => 'Roses']);
 *     [str_contains($html, 'value="Roses"'), str_contains($html, '<summary>More options</summary>'), str_contains($html, '<details open')]  →  [true, true, false]
 *     str_contains(Form::fields($fields, ['note' => 'x']), '<details class="more" open>')  →  true
 *     str_contains(Form::fields($fields, [], [], 'stops[0]'), 'name="stops[0][title]"')  →  true
 *     $fields = Field::list(['deal' => [], 'price' => ['when' => [['deal', 'is', 'sell']]]]);
 *     [str_contains(Form::fields($fields, ['deal' => 'give']), 'is-off'), str_contains(Form::fields($fields, ['deal' => 'sell']), 'is-off')]  →  [true, false]
 */
return function (array $fields, array $values = [], array $problems = [], string $prefix = '', string $says = ''): Html {
    $rows = $groups = $open = [];
    $has = $values;
    foreach ($fields as $name => $field) { $has[$name] ??= $field->default; }
    foreach ($fields as $name => $field) {
        $row = $field->row($has[$name], $problems[$name] ?? '', $prefix === '' ? $name : "{$prefix}[$name]", ! $field->applies($has));
        if (! $field->group) { $rows[] = $row; continue; }
        $groups[$field->group][] = $row;
        if (isset($problems[$name]) || isset($values[$name]) && ! in_array($values[$name], ['', [], 0, false, $field->default], true)) { $open[$field->group] = true; }
    }
    foreach ($groups as $title => $of) {
        $id = ($says === '' ? Field::id($prefix) : $says) . '-' . Text::slug($title);
        $of = [Html::summary($title === 'More' ? t('More options') : t($title), $says === '' ? [] : ['id' => $id, 'aria-labelledby' => "$id $says"]), $of];
        $rows[] = Html::details(['class' => 'more', 'open' => isset($open[$title])], $of);
    }
    return Html::join($rows);
};
