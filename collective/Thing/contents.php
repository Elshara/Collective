<?php
namespace Collective;

/**
 * Shows the fields of a thing in one part of its page: "head", "body", "facts", "tags" or "about". Fields that this person may not
 * see, that are empty or that do not apply are left out.
 *
 *     $thing = make('product', ['title' => 'Spade', 'deal' => 'give', 'text' => '<p>Used</p>']);
 *     str_contains(Thing::contents($thing, 'body'), '<p>Used</p>')  →  true
 *     str_contains(Thing::contents($thing, 'facts'), 'To give away')  →  true
 */
return function (Thing $thing, string $part): Html {
    $shown = [];
    foreach (Field::all($thing->kind) as $name => $field) {
        if ($field->auto || ($field->show ?? 'facts') !== $part) { continue; }
        $value = $thing->$name;
        if ($value === null || $value === '' || $value === [] || ! $field->applies($thing->data + $thing->row()) || ! Field::visible($field, $thing)) { continue; }
        $html = $name === 'text' && is_string($value) ? Html::div(['class' => 'prose'], Html::raw(Markup::shown($value, $thing))) : $field->show($value, $thing);
        if ($html->isEmpty()) { continue; }
        $shown[] = $part === 'facts' ? Html::div(Html::dt(t((string) $field->title)), Html::dd($html)) : $html;
    }
    return $part === 'facts' && $shown ? Html::dl(['class' => 'facts'], $shown) : Html::join($shown);
};
