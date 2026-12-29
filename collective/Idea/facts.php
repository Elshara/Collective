<?php
namespace Collective;

/**
 * Shows some fields of an idea in one line, separated by dots. Without $names, those that belong into lists: they have the
 * fact "brief", which can also say how, such as "by {value}".
 *
 *     Idea::facts(make('product', ['title' => 'Spade', 'price' => ['amount' => '5.00', 'currency' => 'EUR'], 'deal' => 'sell']), ['price', 'deal', 'stock'])  →  '€5 · For sale'
 *     Idea::facts(make('song', ['title' => 'Rain', 'artist' => 'The Ponds']))  →  'The Ponds'
 *     Idea::facts(make('step', ['title' => 'Dig']))  →  ''
 *     Idea::$group = 'artist';
 *     Idea::facts(make('song', ['title' => 'Rain', 'artist' => 'The Ponds']))  →  ''
 *     Idea::$group = '';
 */
return function (Idea $idea, ?array $names = null): Html {
    $fields = Field::all($idea->kind);
    $shown = [];
    foreach ($names ?? Field::brief($idea->kind) as $name) {
        $field = $fields[$name] ?? null;
        $value = $idea->$name;
        if ($names === null && $name === Idea::$group) { continue; }
        if (! $field || in_array($value, [null, '', []], true) || ! $field->applies($idea->data + $idea->row()) || ! Field::visible($field, $idea)) { continue; }
        $html = Html::join([$field->show($value, $idea)]);
        if (! $html->isEmpty()) { $shown[] = $names === null && is_string($field->brief) ? Text::html($field->brief, ['value' => $html]) : $html; }
    }
    return Html::join($shown, ' · ');
};
