<?php
namespace Collective;

/**
 * Returns the values as a list, each leading to its question: first what has been said, or can be set, then what can be added.
 *
 *     $wizard = Wizard::of(Actions::get('report'), [make('post')], ['why' => 'spam']);
 *     [$said, $more] = $wizard->values(...$wizard->read());
 *     [str_contains($said, 'Advertising'), str_contains($more, 'step=text')]  →  [true, true]
 */
return function (Wizard $wizard, array $fields, array $values): array {
    $isThere = static fn (string $name) => ! in_array($values[$name] ?? null, [null, '', []], true);
    $line = static fn (Field $field) => Html::li(Html::a(['href' => $wizard->address($field->name), 'class' => 'value', 'data-walks' => 'on', 'autofocus' => $wizard->was === $field->name],
        Html::span(t((string) ($field->title ?? $field->name)), ['class' => 'value-name']), Html::span(':', ['class' => 'only-heard']), ' ',
        Html::span($isThere($field->name) ? Wizard::text($field, $values[$field->name]) : ($field->type()->is('yes') ? t('No') : ($field->without ? t((string) $field->without) : t('nothing yet'))), ['class' => ['value-text', $isThere($field->name) || $field->without ? '' : 'is-open']])));
    $isMade = ! $wizard->keeps || $wizard->finish();
    $said = $more = [];
    foreach ($fields as $name => $field) {
        if ($field->isFixed) { continue; } // its format says it already
        // Something that is being made shows what it has; everything else can be added. What exists shows all that is not rare
        $isMain = $isMade ? $isThere($name) && (! $field->folds() || array_key_exists($name, $wizard->sent)) && ! ($field->type()->is('yes') && ! $values[$name]) : ! $field->folds();
        if ($isMain) { $said[] = $line($field); } else { $more[] = $line($field); }
    }
    return [$said ? Html::ul(['class' => 'values', 'aria-label' => $isMade ? t('What you have said') : t('What can be set')], $said) : null,
        $more ? Html::details(['class' => 'more'], Html::summary($isMade ? t('Add something') : t('More options')), Html::ul(['class' => 'values'], $more)) : null];
};
