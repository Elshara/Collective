<?php
namespace Collective;

/**
 * Returns what can be said as well when the last question is asked, as buttons: the answer that has been written is kept, and that
 * question comes next. What is rare is folded.
 *
 *     $wizard = Wizard::of(Actions::get('report'), [make('post')], ['why' => 'spam']);
 *     str_contains(implode('', $wizard->besides(...$wizard->read())), 'name="_then" value="text"')  →  true
 *     Wizard::besides(Wizard::of(Actions::get('sign_in')), [], [])  →  []
 */
return function (Wizard $wizard, array $fields, array $values, array $problems = []): array {
    $button = static function (Field $field) use ($values) {
        $isThere = ! in_array($values[$field->name] ?? null, [null, '', [], false], true);
        return Html::li(Html::button([Icon::show($isThere ? 'check' : 'plus'), t((string) ($field->title ?? $field->name)), $isThere ? [': ', Wizard::text($field, $values[$field->name])] : null], ['name' => '_then', 'value' => $field->name, 'class' => 'plain', 'formnovalidate' => true]));
    };
    $some = array_filter($fields, static fn ($field) => ! $field->folds());
    $rare = array_diff_key($fields, $some);
    if (count($some) > 4) { [$some, $rare] = [array_slice($some, 0, 3, true), array_slice($some, 3, null, true) + $rare]; }
    return array_filter([
        $some ? Html::ul(['class' => 'ask-more', 'aria-label' => t('Add something')], array_map($button, array_values($some))) : null,
        $rare ? Html::details(['class' => 'more'], Html::summary(t('More options')), Html::ul(['class' => 'ask-more'], array_map($button, array_values($rare)))) : null,
    ]);
};
