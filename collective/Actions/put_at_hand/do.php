<?php
namespace Collective;

/**
 * Puts a function into one's own local menu, or takes it out. Whoever has none yet gets one with it.
 *
 *     $say = static fn (string $what) => Action::run('put_at_hand', null, ['what' => $what], ada())->message;
 *     [$say('deed:follow'), $say('page:search'), $say('deed:follow')]  →  ['“Follow” stands in “My shortcuts” now.', '“Search” stands in “My shortcuts” now.', '“Follow” is taken out of “My shortcuts”.']
 *     $mine = Toolbar::mine(ada());
 *     [count($mine), $mine[0]->stands, $mine[0]->audience, array_column($mine[0]->entries, 'what')]  →  [1, 'local', 'me', ['page:search']]
 *     Action::run('put_at_hand', null, ['what' => 'page:search'], Person::guest())->isGood()  →  false
 *     $outcome = Action::run('put_at_hand', null, ['what' => 'page:discover'], ada());
 *     [Action::run('undo', null, ['step' => $outcome->step], ada())->isGood(), array_column(Toolbar::mine(ada())[0]->entries, 'what')]  →  [true, ['page:search']]
 */
return function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
    $toolbar = array_values(array_filter(Toolbar::mine($person), static fn ($one) => $one->stands === 'local' && $one->person === $person->id && ! $one->kinds))[0] ?? null;
    $name = ['title' => (string) Menu::at()->means($values['what']), 'toolbar' => t('My shortcuts')];
    $done = $toolbar ? Action::run('put_in', $toolbar, ['what' => $values['what']], $person, $outcome->via)
        : Action::run('publish', null, ['kind' => 'toolbar', 'stands' => 'local', 'title' => $name['toolbar'], 'entries' => [['what' => $values['what']]], 'audience' => 'me'], $person, $outcome->via);
    if (! $done->isGood()) { throw new Problem(implode(' ', $done->problems ?: $done->refused) ?: $done->message); }
    $outcome->step = $done->step; // what has been done can be taken back as it is
    $outcome->message = $toolbar ? $done->message : t('“{title}” stands in “{toolbar}” now.', $name);
};
