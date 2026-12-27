<?php
namespace Collective;

/**
 * Makes the form for an action: its questions, what it is about, and the button.
 *
 * $look can have: class, id, button (text), avatar (a person), puts (where the result appears), go (where to go then), sends
 * ("enter" if the key Enter sends it).
 *
 *     $post = make('post', ['title' => 'Roses'], ada()); Person::current(ada());
 *     $html = (string) Action::form(Actions::get('edit'), [$post]);
 *     [str_contains($html, 'action="/do/edit"'), str_contains($html, 'value="Roses"'), str_contains($html, 'name="_form"')]  →  [true, true, true]
 */
return function (Word $action, array $ideas = [], array $values = [], array $problems = [], array $look = []): Html {
    $ideas = array_values($ideas);
    $fields = Action::fields($action, $ideas, $values);
    // Files are only taken from people who are known here
    if (! Person::current()->id) { $fields = array_filter($fields, static fn ($field) => ! $field->type()->is('files')); }
    if ($action->can('before')) { $values += (array) $action->before($ideas, $values); }
    $hidden = static fn (string $name, mixed $value) => $value === null || $value === '' ? null : Html::input(['type' => 'hidden', 'name' => $name, 'value' => $value]);
    $ids = $look['about'] ?? implode(',', array_map(static fn ($idea) => $idea->id, $ideas));
    $title = isset($look['button']) || $action->button ? t((string) ($look['button'] ?? $action->button)) : $action->called('Do');
    $isInline = isset($look['avatar']);
    $around = Field::$form;
    Field::$form = $action->name . (ctype_digit((string) $ids) ? "-$ids" : (is_string($values['kind'] ?? null) ? "-$values[kind]" : ''));
    // Every pop-up with more than a few fields asks the same four questions
    $isLong = ! $isInline && Person::current()->id && ! $action->inPerson && count(array_filter($fields, static fn ($field) => ! $field->type()->is('hidden'))) > 3 && empty($look['puts']) && empty($look['plain']);
    // Some actions ask in sentences with blanks
    $sentences = $action->can('sentences') ? $action->sentences($ideas, $values) : [];
    try { $rows = $sentences ? Form::sentences($sentences, $fields, $values, $problems) : ($isLong || isset($look['asks']) ? Form::questions($fields, $values, $problems, $look['asks'] ?? []) : Form::fields($fields, $values, $problems)); } finally { Field::$form = $around; }
    return Html::form(['method' => 'post', 'action' => '/do/' . $action->name, 'enctype' => 'multipart/form-data', 'class' => $look['class'] ?? 'card', 'id' => $look['id'] ?? null, 'data-does' => 'act', 'data-puts' => $look['puts'] ?? null, 'data-sends' => $look['sends'] ?? null, 'novalidate' => $isInline ?: null],
        $hidden('_form', '1'), $hidden('about', $ids), $hidden('go', $values['go'] ?? $look['go'] ?? null), array_map(static fn ($name) => is_scalar($values[$name] ?? null) && ! isset($fields[$name]) ? $hidden($name, $values[$name]) : null, (array) $action->takes),
        $isInline ? Idea::avatar($look['avatar'], '', false) : null,
        Html::div(['class' => 'grow'], isset($problems['']) ? Html::p($problems[''], ['class' => 'problem', 'role' => 'alert']) : ($problems ? Html::p(t('Please check what is marked.'), ['class' => 'problem', 'role' => 'alert']) : null),
            $rows,
            Html::div(['class' => 'buttons'], Html::button($title, ['class' => $action->isDangerous ? 'main-button bad-button' : 'main-button']), $look['more'] ?? null)));
};
