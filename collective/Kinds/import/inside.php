<?php
namespace Collective;

/**
 * Shows how far an import has come. While it is at work, the page that is open does the work itself, in small slices; see
 * Scripts/carry.js. Without the page, the jobs of the network do it.
 *
 *     $import = make('import', ['stage' => 'running', 'pass' => 'build', 'total' => 200, 'done' => 50]);
 *     [str_contains($import->inside(), '<progress max="200" value="50"'), str_contains($import->inside(), 'data-does="carry"')]  →  [true, true]
 *     str_contains(make('import', ['stage' => 'finished', 'counts' => ['made' => 3, 'same' => 1]])->inside(), 'carry')  →  false
 */
return function (Import $import, bool $isWhole = false): Html {
    $button = static fn (string $action, string $title, string $icon, string $class = '') => Html::form(['method' => 'post', 'action' => "/do/$action", 'data-does' => 'act'], Html::input(['type' => 'hidden', 'name' => 'about', 'value' => $import->id]), Html::button(['class' => $class], Icon::show($icon), t($title)));
    $counts = (array) $import->counts;
    $parts = [];
    if ($import->stage === 'running') {
        $isCounted = $import->pass === 'build' && $import->total;
        $does = ['unpack' => 'Reading the files …', 'build' => 'Taking over one after the other …', 'join' => 'Putting together what belongs together …', 'connect' => 'Making the links lead to the new pages …'][$import->pass] ?? '';
        $parts[] = Html::form(['method' => 'post', 'action' => '/do/carry_import', 'data-does' => 'carry', 'class' => 'import-work'], Html::input(['type' => 'hidden', 'name' => 'about', 'value' => $import->id]),
            Html::p(t($does), $isCounted ? [' ', Html::b(t('{n} of {all}', ['n' => Text::number((int) $import->done), 'all' => Text::number((int) $import->total)]))] : null, ['role' => 'status']),
            Html::progress(['max' => $isCounted ? (int) $import->total : null, 'value' => $isCounted ? (int) $import->done : null, 'aria-label' => t('Progress')]),
            Html::p(t('You can leave this page. The work goes on in the background, and you hear about it when it is done.'), ['class' => 'muted']),
            Html::noscript(Html::button(t('Carry on'), ['class' => 'main-button'])));
        $parts[] = $button('stop_import', 'Pause', 'pause');
    } elseif ($import->stage === 'paused') { $parts[] = Html::p(t('This import is paused.')); $parts[] = $button('carry_import', 'Go on', 'play', 'main-button'); }
    elseif ($import->stage === 'failed') { $parts[] = Html::p(['class' => 'problem', 'role' => 'alert'], (string) $import->error); $parts[] = $button('carry_import', 'Try again', 'rotate-ccw', 'main-button'); }
    $names = ['made' => 'New', 'replaced' => 'Replaced', 'same' => 'Here already', 'left' => 'Left out', 'files' => 'Files', 'people' => 'Accounts', 'spaces' => 'Spaces'];
    $numbers = array_filter(array_map(static fn ($name, $title) => empty($counts[$name]) && ! ($name === 'made' && $import->stage === 'finished') ? null : Html::span(['class' => 'number-tile'], Html::b(Text::number((int) ($counts[$name] ?? 0))), Html::small(t($title))), array_keys($names), $names));
    if ($numbers) { $parts[] = Html::div(['class' => 'numbers-row'], array_values($numbers)); }
    return Html::div(['data-inside' => $import->id, 'class' => 'import-state'], $parts);
};
