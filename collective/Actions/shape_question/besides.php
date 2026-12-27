<?php
namespace Collective;

/**
 * Says what else leads on from a question: the button that takes it away, everything that is asked around it, and one more.
 *
 *     $besides = static fn ($values) => (string) Actions::get('shape_question')->besides([], $values + ['kind' => 'photo']);
 *     [str_contains($besides(['question' => 'spot']), 'action="/do/drop_question"'), str_contains($besides(['question' => 'image']), 'drop_question')]  →  [true, false]
 *     [str_contains($besides(['question' => 'image']), 'href="/do/shape?kind=photo"'), $besides([])]  →  [true, '']
 */
return function (array $ideas, array $given): ?Html {
    [$kind, , $row, $in] = Actions::get('shape_question')->row($given);
    if (! $row) { return null; }
    $go = static fn (array $of): string => '/do/shape_question?' . http_build_query(['kind' => $kind->name] + $of, '', '&', PHP_QUERY_RFC3986);
    $holder = $in === '' ? null : Actions::get('shape_question')->row(['kind' => $kind->name, 'question' => $in])[2];
    // A question of a profile is seen by whoever has one
    $sees = $kind->name === 'person' ? '/do/edit?about=' . Person::current()->id : "/do/publish?kind=$kind->name";
    $see = Kind::isOn($kind) || $kind->name === 'person' ? $sees . '&step=' . ($in === '' ? $row['name'] : $in) : '';
    $send = static fn (string $name, string $value) => Html::input(['type' => 'hidden', 'name' => $name, 'value' => $value]);
    return Html::join([
        ! empty($row['isNeeded']) ? null : Html::form(['method' => 'post', 'action' => '/do/drop_question', 'data-does' => 'act'], $send('kind', $kind->name), $send('question', (string) $given['question']), Html::button(Icon::show('trash'), t('Take this question away'), ['class' => 'plain'])),
        Talk::besides(array_filter([t('See how it is asked') => $see]) + ($holder ? [t('Everything about “{question}”', ['question' => (string) (($holder['ask'] ?? '') ?: $holder['title'])]) => $go(['question' => $in]), t('One more question in it') => $go(['in' => $in])]
            : [t('Everything about {what}', ['what' => $kind->name === 'person' ? t('profiles') : $kind->called('many')]) => "/do/shape?kind=$kind->name", t('One more question') => $go([])])),
    ]);
};
