<?php
namespace Collective;

/**
 * Shows what comes now: the question whose turn it is, or what has been said so far, with the button that finishes it.
 *
 *     $wizard = Wizard::of(Actions::get('report'), [make('post')]);
 *     str_contains($wizard->show(), 'name="_step" value="why"')  →  true
 *     str_contains(Wizard::of(Actions::get('report'), [make('post')], ['why' => 'spam'])->show(), 'Advertising')  →  true
 *     substr_count(Wizard::of(Actions::get('report'), [make('post')])->show(), '<form')  →  1
 */
return function (Wizard $wizard): Html {
    [$fields, $values] = $wizard->read();
    $wrong = array_key_first(array_intersect_key($wizard->problems, $fields));
    $wizard->at = $wrong ?? (isset($fields[$wizard->at]) ? $wizard->at : ($wizard->isOver ? '' : $wizard->next()));
    Wizard::$isAsking = true;
    $other = implode(' ', array_unique(array_diff_key($wizard->problems, $fields)));
    $shown = $wizard->action->can('shown') ? $wizard->action->shown($wizard->ideas, $wizard->given) : null;
    return Html::section(['class' => ['wizard', $wizard->look['class'] ?? 'card'], 'data-does' => 'walk', 'data-title' => $wizard->title()],
        $shown && ! $shown->isEmpty() ? $shown : null,
        $other !== '' ? Html::p($other, ['class' => 'problem', 'role' => 'alert']) : null,
        $wizard->at === '' ? $wizard->sum($fields, $values) : $wizard->ask($fields[$wizard->at], $wizard->problems ? ($wizard->sent[$wizard->at] ?? $values[$wizard->at] ?? null) : ($values[$wizard->at] ?? null), $wizard->problems[$wizard->at] ?? ''));
};
