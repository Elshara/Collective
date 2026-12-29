<?php
namespace Collective;

/**
 * Shows what comes now: the start page, the question whose turn it is, or what has been said so far, with the button that finishes it.
 *
 *     $wizard = Wizard::of(Actions::get('report'), [make('post')]);
 *     str_contains($wizard->show(), 'name="_step" value="why"')  →  true
 *     str_contains(Wizard::of(Actions::get('report'), [make('post')], ['why' => 'spam'])->show(), 'Advertising')  →  true
 *     substr_count(Wizard::of(Actions::get('report'), [make('post')])->show(), '<form')  →  1
 *     Person::current(ada());
 *     $shown = static fn (array $look, array $given = []) => preg_match('~class="(begin|ask)"~', Wizard::of(Actions::get('publish'), [], ['kind' => 'event'] + $given, $look)->show(), $match) ? $match[1] : '';
 *     [$shown(['starts' => true]), $shown(['starts' => true], ['step' => 'title']), $shown([])]  →  ['begin', 'ask', 'ask']
 *
 * What it does stands above the start page, above a question that is the only one, and above all values; not above each question.
 *
 *     $says = static fn (array $given) => str_contains(Wizard::of(Actions::get('publish'), [], ['kind' => 'event'] + $given, ['starts' => true, 'says' => 'With a time'])->show(), 'data-says>With a time<');
 *     [$says([]), $says(['step' => 'title'])]  →  [true, false]
 */
return function (Wizard $wizard): Html {
    [$fields, $values] = $wizard->read();
    $isBeginning = $wizard->isBeginning();
    $wrong = array_key_first(array_intersect_key($wizard->problems, $fields));
    $wizard->at = $isBeginning ? '_start' : ($wrong ?? (isset($fields[$wizard->at]) ? $wizard->at : ($wizard->isOver ? '' : $wizard->next())));
    Wizard::$isAsking = true;
    $other = implode(' ', array_unique(array_diff_key($wizard->problems, $fields)));
    $says = ! $wizard->isAlone && ($isBeginning || $wizard->at === '' || count($wizard->steps()) < 2) ? (string) ($wizard->look['says'] ?? '') : '';
    $shown = $wizard->action->can('shown') ? $wizard->action->shown($wizard->ideas, $wizard->given) : null;
    return Html::section(['class' => ['wizard', $wizard->look['class'] ?? 'card'], 'data-does' => 'walk', 'data-title' => $wizard->title()],
        $says === '' ? null : Html::p($says, ['class' => 'muted', 'data-says' => true]),
        $shown && ! $shown->isEmpty() ? $shown : null,
        $other !== '' ? Html::p($other, ['class' => 'problem', 'role' => 'alert']) : null,
        $isBeginning ? $wizard->begin() : ($wizard->at === '' ? $wizard->sum($fields, $values) : $wizard->ask($fields[$wizard->at], $wizard->problems ? ($wizard->sent[$wizard->at] ?? $values[$wizard->at] ?? null) : ($values[$wizard->at] ?? null), $wizard->problems[$wizard->at] ?? '')));
};
