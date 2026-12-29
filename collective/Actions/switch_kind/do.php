<?php
namespace Collective;

/**
 * Takes formats from the shelf, or puts them away. What people have added in them stays.
 *
 *     Kind::blank();
 *     $outcome = Action::run('switch_kind', null, ['kind' => ['photo', 'event']], cora());
 *     [$outcome->message, array_keys(Kind::used())]  →  ['In use: Photos and Events', ['photo', 'event']]
 *     Action::run('switch_kind', null, ['kind' => 'photo', 'state' => 'off'], cora())->message  →  'Taken away: Photos'
 *     array_keys(Kind::used())  →  ['event']
 *     [Action::run('switch_kind', null, ['kind' => 'person'], cora())->isGood(), Action::run('switch_kind', null, ['kind' => 'photo'], ada())->isGood()]  →  [false, false]
 */
return function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
    $isOn = ($values['state'] ?? 'on') !== 'off';
    $switches = (array) Setting::get('kinds', []);
    $kinds = array_map(static fn ($name) => Kinds::get($name), (array) $values['kind']);
    foreach ($kinds as $kind) { if ($isOn === (bool) $kind->on) { unset($switches[$kind->name]); } else { $switches[$kind->name] = $isOn; } }
    Setting::change(['kinds' => $switches], $outcome);
    $titles = Text::together(array_map(static fn ($kind) => $kind->called('Many'), $kinds));
    $outcome->message = $isOn ? t('In use: {title}', ['title' => $titles]) : t('Taken away: {title}', ['title' => $titles]);
    $outcome->go = Page::back((string) ($values['go'] ?? ''), '/manage/kinds');
};
