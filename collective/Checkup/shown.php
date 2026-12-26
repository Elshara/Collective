<?php
namespace Collective;

/**
 * Shows what a checkup has found: what works, what does not yet, and what to do about it.
 *
 *     $html = (string) Checkup::shown(['pictures' => ['warn', 'Pictures are slow.', 'Switch on “gd”.', []]]);
 *     [str_contains($html, '<b>Pictures</b>'), str_contains($html, 'could be better'), str_contains($html, 'Switch on “gd”.')]  →  [true, true, true]
 *     str_contains(Checkup::shown(['mail' => ['good', 'Fine.', '', ['/do/set_mail', 'Settings for e-mail']]]), '<a href="/do/set_mail"')  →  true
 */
return function (array $found): Html {
    $states = ['good' => t('good'), 'warn' => t('could be better'), 'bad' => t('has to be repaired')];
    return Html::ul(['class' => 'lines'], array_map(static function ($name, $result) use ($states) {
        [$state, $text, $how, $helps] = $result + ['good', '', '', []];
        $word = Checkups::get($name);
        return Html::li(['class' => 'line'], Icon::show($word->icon), Html::div(['class' => 'grow'], Html::b(t((string) $word->title)), Html::div($text, ['class' => 'muted']), $how !== '' ? Html::div($how) : null, $helps ? Html::a($helps[1], ['href' => $helps[0], 'data-does' => 'ask']) : null),
            Html::span($states[$state], ['class' => "badge $state"]));
    }, array_keys($found), $found));
};
