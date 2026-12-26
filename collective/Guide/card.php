<?php
namespace Collective;

/**
 * Shows a guide: how far somebody is, the next three steps, and on demand the later ones and what has been done.
 *
 *     $html = (string) Guide::card(Guides::get('start'));
 *     [str_contains($html, 'First steps'), str_contains($html, 'href="/do/publish"'), str_contains($html, '<progress')]  →  [true, true, true]
 *     str_contains($html, 'action="/do/put_away"')  →  true
 *     str_contains($html, 'more steps</summary>')  →  true
 */
return function (Word $guide): Html {
    $steps = Guide::steps($guide);
    $left = array_values(array_filter($steps, static fn ($step) => ! $step['isDone']));
    $done = array_values(array_filter($steps, static fn ($step) => $step['isDone']));
    $said = t('{done} of {all} done', ['done' => count($done), 'all' => count($steps)]);
    $list = static fn (array $steps) => Html::ul(['class' => 'guide-steps'], array_map(static fn ($step) => Html::li(Icon::show($step['icon']), Html::div(['class' => 'grow'], Html::a($step['title'], ['href' => $step['address'], 'class' => 'title', 'data-does' => str_starts_with($step['address'], '/do/') ? 'ask' : null]), Html::small($step['about'], ['class' => 'muted']))), $steps));
    return Html::section(['class' => 'card guide'],
        Html::div(['class' => 'row'], Icon::show($guide->icon), Html::h2(t((string) $guide->title), ['class' => 'grow']), Html::form(['method' => 'post', 'action' => '/do/put_away', 'data-does' => 'act'], Html::input(['type' => 'hidden', 'name' => 'guide', 'value' => $guide->name]), Html::button(t('Put away'), ['class' => 'plain small-button', 'aria-label' => t('Put away') . ': ' . t((string) $guide->title)]))),
        Html::p(t((string) $guide->about), ['class' => 'muted']),
        Html::progress(['value' => count($done), 'max' => count($steps), 'aria-label' => $said], $said), Html::p($said, ['class' => 'muted small', 'aria-hidden' => 'true']),
        $list(array_slice($left, 0, 3)),
        count($left) > 3 ? Html::details(Html::summary(Text::count(count($left) - 3, 'One more step', '{n} more steps')), $list(array_slice($left, 3))) : null,
        $done ? Html::details(Html::summary(t('What has been done')), Html::ul(['class' => 'guide-done'], array_map(static fn ($step) => Html::li(Icon::show('check'), Html::span($step['title'])), $done))) : null);
};
