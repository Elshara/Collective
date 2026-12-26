<?php
namespace Collective;

/**
 * Shows how far the work has come. While it goes on, the page that is open does it, in small slices; see Scripts/carry.js.
 * What the passes and the numbers are called is said by the kind: "passes", "counts" and "counted" (the pass with a number).
 *
 *     $import = make('import', ['stage' => 'running', 'pass' => 'build', 'total' => 200, 'done' => 50]);
 *     [str_contains($import->progress(), '<progress max="200" value="50"'), str_contains($import->progress(), 'data-does="carry"')]  →  [true, true]
 *     str_contains(make('import', ['stage' => 'finished', 'counts' => ['made' => 3, 'same' => 1]])->progress(), 'carry')  →  false
 */
return function (Work $work): Html {
    $button = static fn (string $action, string $title, string $icon, string $class = '') => Html::form(['method' => 'post', 'action' => "/do/$action", 'data-does' => 'act'], Html::input(['type' => 'hidden', 'name' => 'about', 'value' => $work->id]), Html::button(['class' => $class], Icon::show($icon), t($title)));
    $kind = $work->word();
    $counts = (array) $work->counts;
    $parts = [];
    if ($work->stage === 'running') {
        $isCounted = $work->pass === $kind->counted && $work->total;
        $parts[] = Html::form(['method' => 'post', 'action' => '/do/carry', 'data-does' => 'carry', 'class' => 'import-work'], Html::input(['type' => 'hidden', 'name' => 'about', 'value' => $work->id]),
            Html::p(t((string) ($kind->passes[$work->pass] ?? '')), $isCounted ? [' ', Html::b(t('{n} of {all}', ['n' => Text::number((int) $work->done), 'all' => Text::number((int) $work->total)]))] : null, ['role' => 'status']),
            Html::progress(['max' => $isCounted ? (int) $work->total : null, 'value' => $isCounted ? (int) $work->done : null, 'aria-label' => t('Progress')]),
            Html::p(t('You can leave this page. The work goes on in the background, and you hear about it when it is done.'), ['class' => 'muted']),
            Html::noscript(Html::button(t('Carry on'), ['class' => 'main-button'])));
        $parts[] = $button('pause', 'Pause', 'pause');
    } elseif ($work->stage === 'paused') { $parts[] = Html::p(t('This is paused.')); $parts[] = $button('carry', 'Go on', 'play', 'main-button'); }
    elseif ($work->stage === 'failed') { $parts[] = Html::p(['class' => 'problem', 'role' => 'alert'], (string) $work->error); $parts[] = $button('carry', 'Try again', 'rotate-ccw', 'main-button'); }
    $numbers = [];
    foreach ((array) $kind->counts as $name => $title) {
        if (empty($counts[$name]) && ! ($name === array_key_first($kind->counts) && $work->stage === 'finished')) { continue; }
        $numbers[] = Html::span(['class' => 'number-tile'], Html::b(Text::number((int) ($counts[$name] ?? 0))), Html::small(t((string) $title)));
    }
    if ($numbers) { $parts[] = Html::div(['class' => 'numbers-row'], $numbers); }
    return Html::div(['data-inside' => $work->id, 'class' => 'import-state'], $parts);
};
