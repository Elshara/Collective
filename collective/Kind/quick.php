<?php
namespace Collective;

/**
 * Makes a small form for one more of a kind, right below their list: only what cannot be left out, and the way to all
 * questions. It stays where it is, so that several can be added one after the other. $list is the list that shows them, and
 * $values is what is certain already.
 *
 *     $project = make('project', [], ada());
 *     Kind::quick(Kinds::get('step'), $project)->isEmpty()  →  true
 *     Person::current(ada());
 *     $html = (string) Kind::quick(Kinds::get('step'), $project, 'list-step');
 *     [substr_count($html, 'name="title"'), str_contains($html, 'name="ends"'), str_contains($html, 'data-renews="list-step"')]  →  [1, false, true]
 *     str_contains($html, "/do/publish?kind=step&amp;place=$project->id")  →  true
 *     str_contains(Kind::quick(Kinds::get('step'), null, 'list', ['audience' => 'me']), '<input type="hidden" name="audience" value="me">')  →  true
 */
return function (Word $kind, ?Idea $place, string $list = '', array $values = []): Html {
    $person = Person::current();
    $values += $place ? ['place' => $place->id] : [];
    if (! $person->id || $place && ! $person->may('fill', $place) || ! $person->may('publish', Idea::make($kind->name, $values, $person))) { return Html::raw(''); }
    [$form, Field::$form] = [Field::$form, "quick-$kind->name"];
    try { $fields = Form::fields(array_filter(Field::askedIn($kind->name, $place), static fn ($field) => $field->required && ! $field->when), [], []); }
    finally { Field::$form = $form; }
    return Html::form(['method' => 'post', 'action' => '/do/publish', 'class' => 'quick', 'data-does' => 'act', 'data-renews' => $list ?: null],
        array_map(static fn ($name, $value) => Html::input(['type' => 'hidden', 'name' => $name, 'value' => $value]), ['kind', ...array_keys($values)], [$kind->name, ...array_values($values)]), $fields,
        Html::div(['class' => 'buttons'], Html::button(Icon::show('plus'), t('Add')), Html::a(t('More details'), ['href' => '/do/publish?' . http_build_query(['kind' => $kind->name] + $values), 'data-does' => 'ask', 'class' => 'button plain'])));
};
