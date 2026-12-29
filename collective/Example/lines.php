<?php
namespace Collective;

/**
 * Shows the steps of an example, one below the other: what comes of each, why, and where one stands. A step that is done leads to what has been made, an open one asks its
 * questions.
 *
 *     Kind::blank(); Person::current(olivia());
 *     $html = (string) Example::lines(Examples::get('about'));
 *     [substr_count($html, '<li'), str_contains($html, '/do/publish?kind=page&amp;example=about.page'), str_contains($html, 'after step 1')]  →  [2, true, true]
 */
return function (Word $example, ?Menu $menu = null): Html {
    $menu ??= Menu::at('/');
    $steps = Example::steps($example);
    return Html::ol(['class' => 'example-steps'], array_map(static function (array $step) use ($steps, $menu): Html {
        $made = is_int($step['made']) ? Idea::get($step['made']) : null;
        $goes = match ($step['state']) { 'waits' => null, 'done' => $made ? $made->landing() : null, default => $step['address'] };
        $state = match ($step['state']) {
            'done' => t('done'), 'begun' => t('begun'), 'open' => '',
            'waits' => Example::waits($step, $steps) };
        $found = Example::found($step, $menu);
        return Html::li(['class' => "is-$step[state]"],
            Html::div(['class' => 'example-step'], Icon::show($step['state'] === 'done' ? 'circle-check' : $step['icon']),
                $goes === null ? Html::b($step['title']) : Html::a($step['title'], ['href' => $goes, 'data-does' => $step['state'] === 'done' ? null : 'ask']), $state === '' ? null : [' ', Html::span($state, ['class' => 'badge'])]),
            $step['why'] === '' ? null : Html::p($step['why']),
            $found === '' ? null : Html::p(t('In the menu: {way}', ['way' => $found]), ['class' => 'muted small']));
    }, array_values($steps)));
};
