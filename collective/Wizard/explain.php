<?php
namespace Collective;

/**
 * Explains a question before it is asked: why it is asked, and what happens with an answer or without one. An answer that has been given already stands there instead.
 *
 *     Person::current(ada());
 *     $wizard = Wizard::of(Actions::get('publish'), [], ['kind' => 'event']);
 *     [$fields] = $wizard->read();
 *     (string) $wizard->explain($fields['time'], false)  →  '<b>When does it take place?</b> <span>It stands in the calendar on that day.</span> <small>Needed</small>'
 *     (string) $wizard->explain($fields['title'], true, 'Picnic')  →  '<b>What is it called?</b> <small class="is-done">Your answer: Picnic</small>'
 *     (string) $wizard->explain(new Field('size', ['title' => 'Size', 'help' => 'In metres', 'without' => 'Any size']), false)  →  '<b>Size</b> <span>In metres</span> <small>Can be left out: “Any size”</small>'
 */
return function (Wizard $wizard, Field $field, bool $isDone, mixed $value = null): Html {
    $isThere = ! in_array($value, [null, '', []], true);
    $isSuggested = $wizard->isSuggested($field->name);
    $why = trim((string) ($isDone ? '' : ($isSuggested ? $wizard->example['because'][$field->name] ?? '' : '')) ?: ($isDone ? '' : t((string) ($field->why ?? $field->help ?? ''))));
    $others = array_map(static fn ($other) => mb_strtolower(t((string) $other->title)), array_intersect_key($wizard->read()[0], array_diff_key(array_flip((array) $field->needs), [$field->name => 0])));
    $rule = match (true) {
        $isDone => $isThere ? t('Your answer: {answer}', ['answer' => Wizard::text($field, $value)]) : t('Left out'),
        $isThere => t('Suggested: {answer}', ['answer' => Wizard::text($field, $value)]),
        (bool) $others => t('Needed: this, or {what}', ['what' => Text::together(array_values($others), t('or'))]),
        (bool) $field->required => t('Needed'),
        $field->without !== null => t('Can be left out: “{button}”', ['button' => t((string) $field->without)]),
        default => t('Can be left out'),
    };
    return Html::join([Html::b(t((string) ($field->ask ?? $field->title ?? $field->name))), $why === '' ? null : Html::span($why), Html::small($rule, ['class' => $isDone ? 'is-done' : null])], ' ');
};
