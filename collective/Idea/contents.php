<?php
namespace Collective;

/**
 * Shows the fields of an idea in one part of its page: "head", "body", "facts", "tags" or "about". Fields that this person may not
 * see, that are empty or that do not apply are left out.
 *
 *     $idea = make('product', ['title' => 'Spade', 'deal' => 'give', 'text' => '<p>Used</p>']);
 *     str_contains(Idea::contents($idea, 'body'), '<p>Used</p>')  →  true
 *     str_contains(Idea::contents($idea, 'facts'), 'To give away')  →  true
 */
return function (Idea $idea, string $part): Html {
    $shown = [];
    // What depends on other answers, such as what a button does, knows its answers only for this idea
    foreach (($idea->word()->can('asked') ? Field::of($idea) : []) + Field::all($idea->kind) as $name => $field) {
        if ($field->auto || ($field->show ?? 'facts') !== $part) { continue; }
        $value = $idea->$name;
        if ($value === null || $value === '' || $value === [] || ! $field->applies($idea->data + $idea->row()) || ! Field::visible($field, $idea)) { continue; }
        $html = $name === 'text' && is_string($value) ? Html::join([Html::div(['class' => 'prose'], Html::raw(Markup::shown(Sentence::shown($value, $idea), $idea))), Sentence::under($idea)]) : $field->show($value, $idea);
        if ($html->isEmpty()) { continue; }
        $shown[] = $part === 'facts' ? Html::div(['class' => $field->broad ? 'broad' : null], Html::dt(t((string) $field->title)), Html::dd($html)) : $html;
    }
    return $part === 'facts' && $shown ? Html::dl(['class' => 'facts'], $shown) : Html::join($shown);
};
