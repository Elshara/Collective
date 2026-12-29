<?php
namespace Collective;

/**
 * Returns what can be done with a whole step of an example while one of its questions is asked: take everything as it is suggested, or leave the step out.
 *
 *     Person::current(olivia());
 *     $html = (string) Example::ways(Wizard::of(Actions::get('shape'), [], ['example' => 'forum.topic']), 'title');
 *     [str_contains($html, 'name="_suggested"'), str_contains($html, 'example=forum.page')]  →  [true, true]
 */
return function (Wizard $wizard, string $name): Html {
    $step = $wizard->example;
    $steps = $wizard->steps();
    // As long as something is suggested that has not been answered yet
    $open = array_filter(array_keys(array_diff_key(array_intersect_key($step['with'], $steps), [$name => 0])), static fn ($one) => ! $steps[$one] || $wizard->isSuggested($one));
    $goes = Example::goes($step['code']);
    return Html::div(['class' => 'ask-step'],
        $open ? Html::button(t('Take everything that is suggested for this step'), ['name' => '_suggested', 'value' => '1', 'class' => 'plain small-button', 'formnovalidate' => true]) : null,
        Html::a(str_starts_with($goes, '/do/') ? t('Leave this step out') : t('Leave it at that'), ['href' => $goes, 'class' => 'button plain small-button', 'data-walks' => str_starts_with($goes, '/do/') ? 'on' : null]));
};
