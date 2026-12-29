<?php
namespace Collective;

/**
 * Asks one question: what has been said before, how many there are, the question itself, its answer, and "Next" and "Previous". If one
 * of a few answers can be chosen, pressing it is enough. The last answer finishes it; what could be said as well stands below it.
 *
 *     $wizard = Wizard::of(Actions::get('sign_in'));
 *     $asked = (string) $wizard->ask($wizard->read()[0]['name']);
 *     [str_contains($asked, 'Question 1 of 2'), str_contains($asked, '>Next<'), str_contains($asked, 'Previous')]  →  [true, true, false]
 *     str_contains($wizard->ask($wizard->read()[0]['password']), 'Previous')  →  true
 */
return function (Wizard $wizard, Field $field, mixed $value = null, string $problem = ''): Html {
    [$action, $name, $type, $around] = [$wizard->action, $field->name, $field->type(), Field::$form];
    Field::$form = 'ask-' . $action->name;
    try {
        $id = Field::id($name);
        $names = array_keys($wizard->steps());
        $n = array_search($name, $names, true);
        $isLast = $wizard->isLast($name);
        [$fields, $values] = $wizard->read();
        $count = $n !== false && count($names) > 1 ? t('Question {n} of {all}', ['n' => $n + 1, 'all' => count($names)]) : '';
        // In an example, an answer is suggested, and it says why. What the whole step is for stands on the start page, if there is one
        $example = $n === false ? null : $wizard->example;
        $because = $example && ! array_key_exists($name, $wizard->sent) ? trim(($n === 0 && ! $wizard->hasStart() ? $example['why'] : '') . ' ' . ($example['because'][$name] ?? '')) : '';
        $title = t((string) ($field->ask ?? $field->title ?? $name));
        $told = implode(' ', array_filter([$problem !== '' ? "$id-problem" : '', $count !== '' ? "$id-count" : '', $field->help ? "$id-help" : '', $because !== '' ? "$id-because" : '']));
        $ways = Wizard::ways($field, $value, ['aria-labelledby' => "$id-title", 'aria-describedby' => $told ?: null], $action->can('sentences'), $wizard->keeps || $action->can('before') && $action->before($wizard->ideas, $values) || array_key_exists($name, $wizard->sent) || $field->isNow ? ($example && $wizard->isSuggested($name) ? 'suggested' : 'as it is now') : 'suggested');
        $isGroup = $ways || $field->isGroup || $field->isLabelled;
        $isFree = ! $field->required && count($fields) === 1; // the only question of something that also works without an answer
        $control = $ways ?? $field->input($value, $name, ['id' => $id, 'name' => $name, 'required' => ! $isGroup && ! $isFree && ! $type->is('rich'), 'aria-describedby' => $told ?: null, 'aria-invalid' => $problem !== '' ? 'true' : null]);
        $does = $wizard->isAlone ? t('Keep it') : ($isLast ? $wizard->finish()['title'] : ($wizard->keeps && $n === false ? t('Keep it') : t('Next')));
        // Where the usual conditions can be chosen with one press, everything else can be built below them
        if ($ways && $type->is('conditions')) { $control = Html::div($ways, Html::details(['class' => 'more'], Html::summary(t('Something else')), $field->input($value, $name, ['aria-labelledby' => "$id-title"]), Html::div(['class' => 'buttons'], Html::button($does, ['class' => 'main-button'])))); }
        $hidden = static fn (string $key, mixed $sent) => is_scalar($sent) && (string) $sent !== '' ? Html::input(['type' => 'hidden', 'name' => $key, 'value' => (string) $sent]) : null;
        // Back to the question before, to the page with which it began, or to what has been said so far; before the first question of all, back to where somebody came from
        $back = match (true) {
            $wizard->isAlone => '',
            (bool) $n => $wizard->address($names[$n - 1]),
            $n === 0 && $wizard->hasStart() => $wizard->address('_start'),
            $n === false || $wizard->keeps && ! isset($wizard->look['here']) && $wizard->next() !== $name => $wizard->address($wizard->next()),
            default => '',
        };
        $leave = $back === '' && ! empty($wizard->look['starts']) ? $wizard->leave() : null;
        // Without a start page, the only question says itself why it is asked
        $why = $n === 0 && ! $wizard->keeps && ! $example && count($names) === 1 ? t((string) $field->why) : '';
        $isThere = ! in_array($value, [null, '', [], false], true);
        // On the last question, whatever else can be said stands below it already
        $instead = $isLast || $wizard->isAlone ? [] : array_filter((array) ($field->needs ?? $field->instead ?? []), static fn ($other) => isset($fields[$other]));
        $who = $type->is('password') ? (string) ($values['email'] ?? $values['name'] ?? '') : '';
        $known = array_diff_key($wizard->known(), [$name => 0]);
        return Html::form(['method' => 'post', 'action' => "/do/$action->name", 'enctype' => 'multipart/form-data', 'class' => 'ask', 'data-does' => 'act'],
            $hidden('_form', '1'), $hidden('_step', $name), $isLast ? $hidden('_done', '1') : null, array_map($hidden, array_keys($known), $known),
            $wizard->seal(),
            $action->can('hides') && ! isset($wizard->given['sent_at']) ? $action->hides() : null,
            $who !== '' ? Html::input(['type' => 'text', 'autocomplete' => 'username', 'value' => $who, 'hidden' => true, 'readonly' => true]) : null, // for the keeper of passwords
            $example ? Html::p(Example::place($example), ['class' => 'ask-count']) : null,
            $count !== '' ? Html::p($count, ['class' => 'ask-count', 'id' => "$id-count"]) : null,
            Html::h2(['class' => 'ask-title', 'id' => "$id-title"], $isGroup ? $title : Html::label($title, ['for' => $id])),
            $field->help || $why !== '' ? Html::p(trim($why . ' ' . t((string) $field->help)), ['class' => 'help', 'id' => "$id-help"]) : null,
            $because !== '' ? Html::p(['class' => 'because', 'id' => "$id-because"], Icon::show('lightbulb'), Html::span($because)) : null,
            $problem !== '' ? Html::p($problem, ['class' => 'problem', 'id' => "$id-problem", 'role' => 'alert']) : null,
            $isGroup && ! $ways ? Html::div(['class' => ['field', "field-$type->name"], 'role' => 'group', 'id' => $id, 'aria-labelledby' => "$id-title", 'aria-describedby' => $told ?: null], $control) : Html::div(['class' => ['field', "field-$type->name"]], $control),
            Html::div(['class' => 'buttons'],
                $ways ? null : Html::button($does, ['class' => 'main-button']),
                $back !== '' ? Html::a(t('Previous'), ['href' => $back, 'class' => 'button', 'data-walks' => 'on']) : $leave,
                ! $field->required && ! $field->needs && ! $field->isNeeded && ! $type->is('yes') && ! $isFree && ($isThere || $n !== false) ? Html::button(t((string) ($field->without ?? ($isThere ? 'Take it away' : 'Leave it out'))), ['name' => '_empty', 'value' => '1', 'class' => 'plain', 'formnovalidate' => true]) : null,
                $wizard->isAlone && ! $leave ? Html::a(t('Cancel'), ['href' => (string) ($wizard->look['back'] ?? '') ?: '/', 'class' => 'button plain', 'data-closes' => true]) : null,
                ! $wizard->isAlone && ($later = $action->can('later') ? $action->later() : (string) $action->later) !== '' ? Html::a(t('Not now'), ['href' => $later, 'class' => 'button plain']) : null,
                array_map(static fn ($other) => Html::a(t('{what} instead', ['what' => t((string) $fields[$other]->title)]), ['href' => $wizard->address($other), 'class' => 'button plain', 'data-walks' => 'on']), array_values($instead))),
            $example ? Example::ways($wizard, $name) : null,
            $isLast ? $wizard->besides(array_diff_key($fields, $wizard->steps(), array_diff_key($wizard->given, $wizard->sent)), $values) : null, $wizard->look['more'] ?? null);
    } finally { Field::$form = $around; }
};
